<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use App\Models\Department;
use App\Models\ErpJournalLine;
use App\Services\FinancialReportingService;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CostCenterController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('finance.cost_center.view')) abort(403);
        $costCenters = CostCenter::with(['department', 'parent'])->orderBy('code')->get();
        return view('finance.cost_centers.index', compact('costCenters'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('finance.cost_center.create')) abort(403);
        $departments = Department::orderBy('name')->get();
        $parents     = CostCenter::orderBy('name')->get();
        return view('finance.cost_centers.create', compact('departments', 'parents'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.cost_center.create')) abort(403);

        $request->validate([
            'code'          => 'required|string|max:20|unique:fin_cost_centers,code',
            'name'          => 'required|string|max:255',
            'type'          => 'required|in:department,project,service',
            'parent_id'     => 'nullable|exists:fin_cost_centers,id',
            'department_id' => 'nullable|exists:departments,id',
            'description'   => 'nullable|string',
        ]);

        $data = array_merge($request->only([
            'code', 'name', 'type', 'parent_id', 'department_id', 'description',
        ]), ['created_by' => auth()->id(), 'is_active' => true]);

        app(IdReuseService::class)->create(CostCenter::class, $data, 'CostCenter created');

        return redirect()->route('finance.cost_centers.index')
            ->with('success', "Cost Center '{$request->name}' created successfully.");
    }

    public function edit(CostCenter $costCenter)
    {
        if (!auth()->user()->hasPermission('finance.cost_center.edit')) abort(403);
        if ($costCenter->is_system) {
            return back()->with('error', 'System cost centers cannot be edited.');
        }
        $departments = Department::orderBy('name')->get();
        $parents     = CostCenter::where('id', '!=', $costCenter->id)->orderBy('name')->get();
        return view('finance.cost_centers.edit', compact('costCenter', 'departments', 'parents'));
    }

    public function update(Request $request, CostCenter $costCenter)
    {
        if (!auth()->user()->hasPermission('finance.cost_center.edit')) abort(403);
        if ($costCenter->is_system) {
            return back()->with('error', 'System cost centers cannot be modified.');
        }

        $request->validate([
            'code'          => 'required|string|max:20|unique:fin_cost_centers,code,' . $costCenter->id,
            'name'          => 'required|string|max:255',
            'type'          => 'required|in:department,project,service',
            'parent_id'     => 'nullable|exists:fin_cost_centers,id',
            'department_id' => 'nullable|exists:departments,id',
            'description'   => 'nullable|string',
        ]);

        $costCenter->update($request->only([
            'code', 'name', 'type', 'parent_id', 'department_id', 'description',
        ]));

        return redirect()->route('finance.cost_centers.index')
            ->with('success', "Cost Center updated successfully.");
    }

    public function destroy(CostCenter $costCenter)
    {
        if (!auth()->user()->hasPermission('finance.cost_center.delete')) abort(403);

        return DB::transaction(function () use ($costCenter) {
            $lockedCostCenter = CostCenter::where('id', $costCenter->id)->lockForUpdate()->first();
            if (!$lockedCostCenter) {
                return redirect()->route('finance.cost_centers.index')->with('error', 'Cost Center not found.');
            }

            if ($costCenter->is_system || $lockedCostCenter->is_system) {
                return back()->with('error', 'System cost centers cannot be deleted.');
            }

            // Deletion safety: prevent deleting cost centers with child nodes or historical financial attribution
            if (CostCenter::where('parent_id', $costCenter->id)->exists()) {
                return back()->with('error', 'Cannot delete cost center because child cost centers are linked to it. Reassign or remove child cost centers first.');
            }

            if (ErpJournalLine::where('cost_center_id', $costCenter->id)->exists()) {
                return back()->with('error', 'Cannot delete cost center because posted ERP journal lines are attributed to it.');
            }

            if (Schema::hasTable('fin_budgets') &&
                DB::table('fin_budgets')->where('cost_center_id', $costCenter->id)->exists()) {
                return back()->with('error', 'Cannot delete cost center because budget records reference it.');
            }

            if (Schema::hasTable('budget_lines') &&
                DB::table('budget_lines')->where('cost_center_id', $costCenter->id)->exists()) {
                return back()->with('error', 'Cannot delete cost center because budget lines reference it.');
            }

            app(IdReuseService::class)->release($lockedCostCenter, 'CostCenter deleted');
            $costCenter->delete();

            return redirect()->route('finance.cost_centers.index')
                ->with('success', 'Cost Center deleted.');
        });
    }

    /**
     * Show cost center performance analysis.
     */
    public function show(CostCenter $costCenter, \Illuminate\Http\Request $request)
    {
        if (!auth()->user()->hasPermission('finance.cost_center.view')) abort(403);

        $from = $request->get('from', now()->startOfYear()->format('Y-m-d'));
        $to   = $request->get('to',   now()->format('Y-m-d'));

        $service  = app(FinancialReportingService::class);
        $analysis = $service->costCenterAnalysis($from, $to, $costCenter->id);

        $lines = \App\Models\ErpJournalLine::with(['entry', 'account'])
            ->where('cost_center_id', $costCenter->id)
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->latest('id')
            ->paginate(30);

        return view('finance.cost_centers.show', compact('costCenter', 'analysis', 'lines', 'from', 'to'));
    }
}
