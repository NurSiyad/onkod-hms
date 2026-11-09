<?php

namespace App\Http\Controllers;

use App\Models\ErpFiscalYear;
use App\Models\ErpAccountingPeriod;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ErpFiscalYearController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        $fiscalYears = ErpFiscalYear::with('periods')->orderBy('start_date', 'desc')->get();
        return view('erp.periods.index', compact('fiscalYears'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name'       => 'required|string|max:255|unique:erp_fiscal_years,name',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
        ]);

        \DB::transaction(function () use ($request) {
            $fy = ErpFiscalYear::create([
                'name'       => $request->name,
                'start_date' => $request->start_date,
                'end_date'   => $request->end_date,
                'status'     => 'open',
                'created_by' => auth()->id(),
            ]);

            // Auto-generate monthly periods
            $start = Carbon::parse($request->start_date);
            $end = Carbon::parse($request->end_date);
            
            // Loop through each month between start and end
            $current = $start->copy()->startOfMonth();
            while ($current->lte($end)) {
                $pStart = $current->copy();
                if ($pStart->lt($start)) {
                    $pStart = $start->copy();
                }

                $pEnd = $current->copy()->endOfMonth();
                if ($pEnd->gt($end)) {
                    $pEnd = $end->copy();
                }

                ErpAccountingPeriod::create([
                    'fiscal_year_id' => $fy->id,
                    'name'           => $current->format('F Y'),
                    'start_date'     => $pStart->format('Y-m-d'),
                    'end_date'       => $pEnd->format('Y-m-d'),
                    'status'         => 'open',
                ]);

                $current->addMonth();
            }
        });

        return redirect()->route('erp.fiscal-years.index')->with('success', 'Fiscal year and accounting periods created successfully.');
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $fy = ErpFiscalYear::findOrFail($id);

        $request->validate([
            'status' => 'required|in:open,closed'
        ]);

        $fy->update([
            'status' => $request->status
        ]);

        return redirect()->route('erp.fiscal-years.index')->with('success', 'Fiscal year status updated.');
    }

    public function togglePeriod($fiscalYearId, $periodId)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $period = ErpAccountingPeriod::where('fiscal_year_id', $fiscalYearId)->findOrFail($periodId);
        $period->status = $period->status === 'open' ? 'closed' : 'open';
        $period->save();

        return redirect()->route('erp.fiscal-years.index')->with('success', "Accounting period status changed to " . strtoupper($period->status) . ".");
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasPermission('erp.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $fy = ErpFiscalYear::findOrFail($id);

        // Check if there are journal entries posted in any period
        $hasEntries = \App\Models\ErpJournalEntry::whereIn('fiscal_period_id', $fy->periods->pluck('id'))->exists();
        if ($hasEntries) {
            return redirect()->route('erp.fiscal-years.index')->with('error', 'Cannot delete a fiscal year with posted transaction history.');
        }

        $fy->delete(); // Cascades to periods

        return redirect()->route('erp.fiscal-years.index')->with('success', 'Fiscal year deleted successfully.');
    }

    public function create()
    {
        return redirect()->route('erp.fiscal-years.index');
    }

    public function show($id)
    {
        return redirect()->route('erp.fiscal-years.index');
    }

    public function edit($id)
    {
        return redirect()->route('erp.fiscal-years.index');
    }
}
