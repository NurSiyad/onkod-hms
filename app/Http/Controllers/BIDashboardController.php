<?php

namespace App\Http\Controllers;

use App\Services\FinancialReportingService;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\PharmacySale;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\InvWarehouseStock;
use App\Models\FixedAsset;
use App\Models\ErpFiscalYear;
use App\Models\CostCenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BIDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function service(): FinancialReportingService
    {
        return app(FinancialReportingService::class);
    }

    private function getDateRange(Request $request): array
    {
        $period = $request->get('period', 'this_month');
        $from   = $request->get('from');
        $to     = $request->get('to');

        if (!$from || !$to) {
            [$from, $to] = match($period) {
                'today'        => [now()->format('Y-m-d'), now()->format('Y-m-d')],
                'this_week'    => [now()->startOfWeek()->format('Y-m-d'), now()->endOfWeek()->format('Y-m-d')],
                'this_month'   => [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')],
                'this_quarter' => [now()->startOfQuarter()->format('Y-m-d'), now()->endOfQuarter()->format('Y-m-d')],
                'this_year'    => [now()->startOfYear()->format('Y-m-d'), now()->endOfYear()->format('Y-m-d')],
                default        => [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')],
            };
        }

        return [$from, $to, $period];
    }

    /**
     * Executive BI Dashboard.
     */
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.bi.view')) abort(403);

        [$from, $to, $period] = $this->getDateRange($request);

        $summary = $this->service()->financialSummary($from, $to);
        $revenueByModule = collect($this->service()->revenueByModule($from, $to));
        $monthlyTrend    = $this->service()->monthlyTrend(now()->year);
        $dailyTrend      = collect($this->service()->dailyRevenueTrend(30));

        // Clinical KPIs
        $totalPatients    = Patient::count();
        $newPatients      = Patient::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();
        $totalBills       = Bill::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();
        $pendingBills     = Bill::where('payment_status', 'pending')->count();
        $pharmacySales    = PharmacySale::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->sum('total_amount');
        $pharmacyCount    = PharmacySale::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();
        $totalExpenses    = Expense::whereBetween('expense_date', [$from, $to])->sum('amount');

        // Asset and Inventory values
        $fixedAssetValue  = FixedAsset::where('status', '!=', 'disposed')->sum('current_value');
        $inventoryValue   = InvWarehouseStock::join('inv_items', 'inv_warehouse_stock.item_id', '=', 'inv_items.id')
            ->selectRaw('SUM(inv_warehouse_stock.quantity * COALESCE(inv_warehouse_stock.unit_cost, inv_items.purchase_price, 0)) as total')
            ->value('total') ?? 0;

        // Cost center analysis
        $costCenterData = $this->service()->costCenterAnalysis($from, $to);

        return view('finance.bi.dashboard', compact(
            'summary', 'revenueByModule', 'monthlyTrend', 'dailyTrend',
            'totalPatients', 'newPatients', 'totalBills', 'pendingBills',
            'pharmacySales', 'pharmacyCount', 'totalExpenses',
            'fixedAssetValue', 'inventoryValue', 'costCenterData',
            'from', 'to', 'period'
        ));
    }

    /**
     * KPI Analytics Dashboard.
     */
    public function kpi(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.kpi.view')) abort(403);

        [$from, $to, $period] = $this->getDateRange($request);

        $currentYear = (int) date('Y');
        $monthlyTrend = $this->service()->monthlyTrend($currentYear);

        // Revenue KPIs
        $dailyRevenue   = $this->service()->dailyRevenueTrend(30);
        $todayRevenue   = collect($dailyRevenue)->last()['revenue'] ?? 0;
        $weekRevenue    = collect($this->service()->dailyRevenueTrend(7))->sum('revenue');
        $monthRevenue   = $monthlyTrend[(int) date('n') - 1]['revenue'] ?? 0;
        $yearRevenue    = collect($monthlyTrend)->sum('revenue');

        // Clinical performance
        $totalAppointments = DB::table('appointments')->whereBetween('appointment_date', [$from, $to])->count();
        $totalLabTests     = DB::table('lab_reports')->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();
        $totalAdmissions   = DB::table('admissions')->whereBetween('admitted_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();
        $totalPharmSales   = PharmacySale::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();

        // Collection rate
        $totalBilled       = Bill::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->sum('total');
        $totalCollected    = Bill::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->sum('paid_amount');
        $collectionRate    = $totalBilled > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 0;

        // Bed occupancy
        $totalBeds         = DB::table('beds')->count();
        $occupiedBeds      = DB::table('beds')->where('status', 'occupied')->count();
        $bedOccupancyRate  = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) : 0;

        // Operating margin
        $summary      = $this->service()->financialSummary($from, $to);
        $opMargin     = $summary['profit_margin'];

        return view('finance.bi.kpi', compact(
            'monthlyTrend', 'dailyRevenue',
            'todayRevenue', 'weekRevenue', 'monthRevenue', 'yearRevenue',
            'totalAppointments', 'totalLabTests', 'totalAdmissions', 'totalPharmSales',
            'totalBilled', 'totalCollected', 'collectionRate',
            'totalBeds', 'occupiedBeds', 'bedOccupancyRate',
            'summary', 'opMargin',
            'from', 'to', 'period'
        ));
    }

    /**
     * Financial Analytics — Revenue breakdown by department, doctor, service.
     */
    public function analytics(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.bi.view')) abort(403);

        [$from, $to, $period] = $this->getDateRange($request);

        $revenueByModule   = $this->service()->revenueByModule($from, $to);
        $costCenterData    = $this->service()->costCenterAnalysis($from, $to);

        // Revenue by doctor
        $revenueByDoctor = DB::table('bills')
            ->join('appointments', 'bills.appointment_id', '=', 'appointments.id')
            ->join('staff', 'appointments.staff_id', '=', 'staff.id')
            ->whereBetween('bills.created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->selectRaw("CONCAT(staff.first_name, ' ', staff.last_name) as doctor, SUM(bills.total) as total")
            ->groupBy('staff.first_name', 'staff.last_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Expense categories
        $expenseByCategory = Expense::whereBetween('expense_date', [$from, $to])
            ->selectRaw('title, SUM(amount) as total')
            ->groupBy('title')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Vendor spending
        $vendorSpending = DB::table('purchase_invoices')
            ->join('vendors', 'purchase_invoices.vendor_id', '=', 'vendors.id')
            ->whereBetween('purchase_invoices.created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->selectRaw('vendors.name as vendor, SUM(purchase_invoices.total) as total')
            ->groupBy('vendors.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Pharmacy revenue breakdown
        $pharmacyRevenue = PharmacySale::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->selectRaw('DATE(created_at) as sale_date, SUM(total_amount) as total')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('sale_date')
            ->get();

        $summary = $this->service()->financialSummary($from, $to);

        return view('finance.bi.analytics', compact(
            'revenueByModule', 'costCenterData', 'revenueByDoctor',
            'expenseByCategory', 'vendorSpending', 'pharmacyRevenue',
            'summary', 'from', 'to', 'period'
        ));
    }
}
