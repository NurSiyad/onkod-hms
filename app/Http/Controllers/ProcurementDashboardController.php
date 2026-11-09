<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseOrder;
use App\Models\GoodsReceiptNote;
use App\Models\PurchaseInvoice;
use App\Models\VendorPayment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ProcurementDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $stats = [
            'total_vendors' => Vendor::count(),
            'open_prs' => PurchaseRequisition::whereIn('status', ['draft', 'submitted'])->count(),
            'pending_approvals' => PurchaseRequisition::where('status', 'submitted')->count() + PurchaseOrder::where('status', 'draft')->count() + PurchaseInvoice::where('status', 'pending')->count(),
            'active_pos' => PurchaseOrder::whereIn('status', ['approved', 'sent'])->count(),
            'goods_awaiting_receipt' => PurchaseOrder::whereIn('status', ['sent', 'partial'])->count(),
            'outstanding_payments' => app(\App\Services\FinancialBalanceService::class)->getAccountsPayable(),
        ];

        // Recent Activities
        $recentPrs = PurchaseRequisition::with(['requester', 'department'])->latest()->take(5)->get();
        $recentPos = PurchaseOrder::with(['vendor', 'creator'])->latest()->take(5)->get();
        $recentGrns = GoodsReceiptNote::with(['vendor', 'purchaseOrder'])->latest()->take(5)->get();
        $recentPayments = VendorPayment::with(['vendor', 'creator'])->latest()->take(5)->get();

        // Simple monthly purchase order values for a chart
        $monthlyData = PurchaseOrder::selectRaw('MONTH(order_date) as month, SUM(total) as total')
            ->whereYear('order_date', Carbon::now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $chartLabels = [];
        $chartValues = [];
        for ($m = 1; $m <= 12; $m++) {
            $chartLabels[] = Carbon::create(null, $m)->format('M');
            $chartValues[] = $monthlyData[$m] ?? 0;
        }

        return view('procurement.dashboard', compact('stats', 'recentPrs', 'recentPos', 'recentGrns', 'recentPayments', 'chartLabels', 'chartValues'));
    }
}
