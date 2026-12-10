<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\ErpAccountingPeriod;
use App\Models\ErpFiscalYear;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Services\FinancialPostingEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErpJournalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query = ErpJournalEntry::with(['period.fiscalYear', 'creator', 'lines'])
            ->orderBy('entry_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('entry_number', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('reference_number', 'like', "%{$s}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('entry_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('entry_date', '<=', $request->date_to);
        }
        if ($request->filled('source_module')) {
            $query->where('source_module', $request->source_module);
        }

        $entries = $query->paginate(25)->withQueryString();

        $stats = [
            'total'  => ErpJournalEntry::count(),
            'manual' => ErpJournalEntry::where('is_manual', true)->count(),
            'auto'   => ErpJournalEntry::where('is_manual', false)->count(),
        ];

        return view('erp.journals.index', compact('entries', 'stats'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('erp.create')) {
            abort(403, 'Unauthorized action.');
        }

        $accounts = Account::withoutGlobalScope('payment_methods_only')
            ->selectableActive()
            ->orderBy('code')
            ->get();

        $openPeriods = ErpAccountingPeriod::where('status', 'open')
            ->with('fiscalYear')
            ->orderBy('start_date', 'desc')
            ->get();

        return view('erp.journals.create', compact('accounts', 'openPeriods'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'entry_date'           => 'required|date',
            'description'          => 'required|string|max:500',
            'reference_number'     => 'nullable|string|max:100',
            'lines'                => 'required|array|min:2',
            'lines.*.account_id'   => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $account = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($account && !$account->isOperationalActive()) {
                        $fail("Account {$account->code} ({$account->name}) is {$account->status} and cannot receive new manual journal entries.");
                    }
                },
            ],
            'lines.*.debit'        => 'required|numeric|min:0',
            'lines.*.credit'       => 'required|numeric|min:0',
            'lines.*.description'  => 'nullable|string|max:255',
        ]);

        // Validate balance
        $totalDebit  = collect($request->lines)->sum(fn($l) => (float)$l['debit']);
        $totalCredit = collect($request->lines)->sum(fn($l) => (float)$l['credit']);

        if (abs($totalDebit - $totalCredit) >= 0.01) {
            return back()->withInput()->with('error', "Unbalanced entry: Debits ({$totalDebit}) ≠ Credits ({$totalCredit}). Please balance the journal entry.");
        }

        if ($totalDebit == 0) {
            return back()->withInput()->with('error', 'Journal entry cannot have zero total. Please enter amounts.');
        }

        // Validate each line has only debit OR credit
        foreach ($request->lines as $i => $line) {
            $deb  = (float)$line['debit'];
            $cred = (float)$line['credit'];
            if ($deb > 0 && $cred > 0) {
                return back()->withInput()->with('error', 'Line ' . ($i+1) . ': A single line cannot have both a debit and a credit.');
            }
            if ($deb == 0 && $cred == 0) {
                return back()->withInput()->with('error', 'Line ' . ($i+1) . ': Each line must have either a debit or credit amount.');
            }
        }

        try {
            DB::transaction(function () use ($request, $totalDebit, $totalCredit) {
                // Find open period for date
                $period = ErpAccountingPeriod::where('status', 'open')
                    ->where('start_date', '<=', $request->entry_date)
                    ->where('end_date', '>=', $request->entry_date)
                    ->first();

                if (!$period) {
                    throw new \Exception('No open accounting period found for the selected date. Please open an accounting period first.');
                }

                $entry = ErpJournalEntry::create([
                    'entry_date'       => $request->entry_date,
                    'fiscal_period_id' => $period->id,
                    'description'      => $request->description,
                    'reference_number' => $request->reference_number,
                    'source_module'    => 'manual',
                    'source_id'        => null,
                    'is_manual'        => true,
                    'created_by'       => auth()->id(),
                ]);

                foreach ($request->lines as $line) {
                    ErpJournalLine::create([
                        'journal_entry_id' => $entry->id,
                        'account_id'       => $line['account_id'],
                        'debit'            => (float)$line['debit'],
                        'credit'           => (float)$line['credit'],
                        'description'      => $line['description'] ?? null,
                    ]);
                }
            });

            return redirect()->route('erp.journal-entries.index')->with('success', 'Manual journal entry posted successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show($id)
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        $entry = ErpJournalEntry::with(['lines.account', 'period.fiscalYear', 'creator'])->findOrFail($id);

        if (!$entry->is_manual && !auth()->user()->canShowAction('systematic_journals.view')) {
            abort(403, 'Unauthorized action.');
        }

        return view('erp.journals.show', compact('entry'));
    }

    public function edit($id)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $entry = ErpJournalEntry::with('lines.account')->findOrFail($id);

        if (!$entry->is_manual) {
            return redirect()->route('erp.journal-entries.index')
                ->with('error', 'System-generated journal entries cannot be edited.');
        }

        $accounts = Account::withoutGlobalScope('payment_methods_only')
            ->selectableActive()
            ->orderBy('code')
            ->get();

        $openPeriods = ErpAccountingPeriod::where('status', 'open')
            ->with('fiscalYear')
            ->orderBy('start_date', 'desc')
            ->get();

        return view('erp.journals.edit', compact('entry', 'accounts', 'openPeriods'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $entry = ErpJournalEntry::findOrFail($id);

        if (!$entry->is_manual) {
            return redirect()->route('erp.journal-entries.index')
                ->with('error', 'System-generated journal entries cannot be edited.');
        }

        $request->validate([
            'entry_date'           => 'required|date',
            'description'          => 'required|string|max:500',
            'reference_number'     => 'nullable|string|max:100',
            'lines'                => 'required|array|min:2',
            'lines.*.account_id'   => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $account = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($account && !$account->isOperationalActive()) {
                        $fail("Account {$account->code} ({$account->name}) is {$account->status} and cannot receive new manual journal entries.");
                    }
                },
            ],
            'lines.*.debit'        => 'required|numeric|min:0',
            'lines.*.credit'       => 'required|numeric|min:0',
            'lines.*.description'  => 'nullable|string|max:255',
        ]);

        $totalDebit  = collect($request->lines)->sum(fn($l) => (float)$l['debit']);
        $totalCredit = collect($request->lines)->sum(fn($l) => (float)$l['credit']);

        if (abs($totalDebit - $totalCredit) >= 0.01) {
            return back()->withInput()->with('error', "Unbalanced entry: Debits ({$totalDebit}) ≠ Credits ({$totalCredit}). Please balance the journal entry.");
        }

        if ($totalDebit == 0) {
            return back()->withInput()->with('error', 'Journal entry cannot have zero total. Please enter amounts.');
        }

        foreach ($request->lines as $i => $line) {
            $deb  = (float)$line['debit'];
            $cred = (float)$line['credit'];
            if ($deb > 0 && $cred > 0) {
                return back()->withInput()->with('error', 'Line ' . ($i+1) . ': A single line cannot have both a debit and a credit.');
            }
            if ($deb == 0 && $cred == 0) {
                return back()->withInput()->with('error', 'Line ' . ($i+1) . ': Each line must have either a debit or credit amount.');
            }
        }

        try {
            DB::transaction(function () use ($request, $entry) {
                $period = ErpAccountingPeriod::where('status', 'open')
                    ->where('start_date', '<=', $request->entry_date)
                    ->where('end_date', '>=', $request->entry_date)
                    ->first();

                if (!$period) {
                    throw new \Exception('No open accounting period found for the selected date. Please open an accounting period first.');
                }

                // Delete existing lines via model instance to trigger deletion events and adjust balances
                foreach ($entry->lines as $line) {
                    $line->delete();
                }

                $entry->update([
                    'entry_date'       => $request->entry_date,
                    'fiscal_period_id' => $period->id,
                    'description'      => $request->description,
                    'reference_number' => $request->reference_number,
                ]);

                foreach ($request->lines as $line) {
                    ErpJournalLine::create([
                        'journal_entry_id' => $entry->id,
                        'account_id'       => $line['account_id'],
                        'debit'            => (float)$line['debit'],
                        'credit'           => (float)$line['credit'],
                        'description'      => $line['description'] ?? null,
                    ]);
                }
            });

            return redirect()->route('erp.journal-entries.index')->with('success', 'Journal entry updated successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasPermission('erp.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $entry = ErpJournalEntry::findOrFail($id);

        if (!$entry->is_manual) {
            return redirect()->route('erp.journal-entries.index')
                ->with('error', 'System-generated journal entries cannot be deleted.');
        }

        try {
            DB::transaction(function () use ($entry) {
                // Delete lines via model instance to trigger deletion events and adjust balances
                foreach ($entry->lines as $line) {
                    $line->delete();
                }
                $entry->delete();
            });

            return redirect()->route('erp.journal-entries.index')->with('success', 'Journal entry deleted successfully.');

        } catch (\Exception $e) {
            return redirect()->route('erp.journal-entries.index')->with('error', $e->getMessage());
        }
    }
}
