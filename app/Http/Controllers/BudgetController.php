<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\CostCenter;
use App\Models\Account;
use App\Models\ErpFiscalYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\IdReuseService;

class BudgetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.budget.view')) abort(403);

        $status   = $request->get('status', 'all');
        $type     = $request->get('type');
        $query    = Budget::with(['fiscalYear', 'costCenter', 'creator'])->latest();

        if ($status !== 'all') $query->where('status', $status);
        if ($type) $query->where('budget_type', $type);

        $budgets = $query->paginate(20)->withQueryString();

        return view('finance.budgets.index', compact('budgets', 'status', 'type'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('finance.budget.create')) abort(403);

        $fiscalYears  = ErpFiscalYear::orderByDesc('start_date')->get();
        $costCenters  = CostCenter::where('is_active', true)->orderBy('name')->get();
        $accounts     = Account::withoutGlobalScope('payment_methods_only')
            ->selectableActive()->orderBy('code')->get();

        return view('finance.budgets.create', compact('fiscalYears', 'costCenters', 'accounts'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.budget.create')) abort(403);

        $request->validate([
            'name'           => 'required|string|max:255',
            'budget_type'    => 'required|in:annual,quarterly,monthly,project,department',
            'start_date'     => 'required|date',
            'end_date'       => 'required|date|after:start_date',
            'fiscal_year_id' => 'nullable|exists:erp_fiscal_years,id',
            'cost_center_id' => 'nullable|exists:fin_cost_centers,id',
            'notes'          => 'nullable|string',
            'lines'          => 'required|array|min:1',
            'lines.*.account_id'       => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("Budget account {$acc->code} is {$acc->status} and cannot be budgeted.");
                    }
                },
            ],
            'lines.*.budgeted_amount'  => 'required|numeric|min:0',
            'lines.*.description'      => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            $budgetData = array_merge($request->only([
                'name', 'budget_type', 'start_date', 'end_date',
                'fiscal_year_id', 'cost_center_id', 'notes',
            ]), [
                'status'       => 'draft',
                'total_amount' => 0,
                'created_by'   => auth()->id(),
            ]);

            $budget = app(IdReuseService::class)->create(Budget::class, $budgetData, 'Budget created');

            foreach ($request->lines as $line) {
                if (!empty($line['account_id']) && isset($line['budgeted_amount']) && $line['budgeted_amount'] > 0) {
                    BudgetLine::create([
                        'budget_id'       => $budget->id,
                        'account_id'      => $line['account_id'],
                        'description'     => $line['description'] ?? null,
                        'budgeted_amount' => $line['budgeted_amount'],
                        'month'           => $line['month'] ?? null,
                        'quarter'         => $line['quarter'] ?? null,
                    ]);
                }
            }

            $budget->recalculateTotal();
        });

        return redirect()->route('finance.budgets.index')
            ->with('success', 'Budget created successfully.');
    }

    public function show(Budget $budget)
    {
        if (!auth()->user()->hasPermission('finance.budget.view')) abort(403);

        $budget->load(['lines.account', 'fiscalYear', 'costCenter', 'creator']);

        $totalActual   = 0;
        $totalBudgeted = $budget->lines->sum('budgeted_amount');
        $linesWithData = [];

        foreach ($budget->lines as $line) {
            $actual   = $line->actual_amount;
            $variance = $line->budgeted_amount - $actual;
            $pct      = $line->budgeted_amount > 0 ? round(($actual / $line->budgeted_amount) * 100, 1) : 0;
            $totalActual += $actual;

            $linesWithData[] = [
                'line'     => $line,
                'actual'   => $actual,
                'variance' => $variance,
                'pct'      => $pct,
            ];
        }

        return view('finance.budgets.show', compact('budget', 'linesWithData', 'totalActual', 'totalBudgeted'));
    }

    public function edit(Budget $budget)
    {
        if (!auth()->user()->hasPermission('finance.budget.edit')) abort(403);
        if ($budget->status !== 'draft') {
            return back()->with('error', 'Only draft budgets can be edited.');
        }

        $fiscalYears = ErpFiscalYear::orderByDesc('start_date')->get();
        $costCenters = CostCenter::where('is_active', true)->orderBy('name')->get();
        $accounts    = Account::withoutGlobalScope('payment_methods_only')
            ->selectableActive()->orderBy('code')->get();
        $budget->load('lines');

        return view('finance.budgets.edit', compact('budget', 'fiscalYears', 'costCenters', 'accounts'));
    }

    public function update(Request $request, Budget $budget)
    {
        if (!auth()->user()->hasPermission('finance.budget.edit')) abort(403);
        if ($budget->status !== 'draft') {
            return back()->with('error', 'Only draft budgets can be edited.');
        }

        $request->validate([
            'name'       => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
            'lines'      => 'required|array|min:1',
            'lines.*.account_id'      => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("Budget account {$acc->code} is {$acc->status} and cannot be budgeted.");
                    }
                },
            ],
            'lines.*.budgeted_amount' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $budget) {
            $budget->update($request->only([
                'name', 'budget_type', 'start_date', 'end_date',
                'fiscal_year_id', 'cost_center_id', 'notes',
            ]));

            $budget->lines()->delete();

            foreach ($request->lines as $line) {
                if (!empty($line['account_id']) && isset($line['budgeted_amount']) && $line['budgeted_amount'] > 0) {
                    BudgetLine::create([
                        'budget_id'       => $budget->id,
                        'account_id'      => $line['account_id'],
                        'description'     => $line['description'] ?? null,
                        'budgeted_amount' => $line['budgeted_amount'],
                        'month'           => $line['month'] ?? null,
                        'quarter'         => $line['quarter'] ?? null,
                    ]);
                }
            }

            $budget->recalculateTotal();
        });

        return redirect()->route('finance.budgets.show', $budget)
            ->with('success', 'Budget updated successfully.');
    }

    public function activate(Budget $budget)
    {
        if (!auth()->user()->hasPermission('finance.budget.edit')) abort(403);
        if ($budget->status !== 'draft') {
            return back()->with('error', 'Only draft budgets can be activated.');
        }
        $budget->update(['status' => 'active']);
        return back()->with('success', 'Budget activated successfully.');
    }

    public function destroy(Budget $budget)
    {
        if (!auth()->user()->hasPermission('finance.budget.delete')) abort(403);

        return DB::transaction(function () use ($budget) {
            $lockedBudget = Budget::where('id', $budget->id)->lockForUpdate()->first();
            if (!$lockedBudget) {
                return redirect()->route('finance.budgets.index')->with('error', 'Budget not found.');
            }

            if ($budget->status !== 'draft' || $lockedBudget->status !== 'draft') {
                return back()->with('error', 'Only draft budgets can be deleted.');
            }

            // Explicit cleanup of child budget lines inside transaction before releasing ID
            DB::table('fin_budget_lines')->where('budget_id', $lockedBudget->id)->delete();

            app(IdReuseService::class)->release($lockedBudget, 'Budget deleted');
            $budget->delete();

            return redirect()->route('finance.budgets.index')->with('success', 'Budget deleted.');
        });
    }
}
