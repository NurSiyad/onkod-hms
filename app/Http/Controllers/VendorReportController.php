<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseInvoice;
use App\Models\VendorPayment;
use Carbon\Carbon;

class VendorReportController extends Controller
{
    public function balances()
    {
        $vendors = Vendor::withCount(['purchaseOrders', 'purchaseInvoices'])
            ->withSum('payments', 'amount')
            ->orderBy('balance_due', 'desc')
            ->get();

        $totalBalance = app(\App\Services\FinancialBalanceService::class)->getAccountsPayable();

        return view('vendor_reports.balances', compact('vendors', 'totalBalance'));
    }

    public function purchases(Request $request)
    {
        $from = $request->get('from', Carbon::now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   Carbon::now()->endOfMonth()->toDateString());
        $vendorId = $request->get('vendor_id');

        $poQuery = PurchaseOrder::with('vendor')->whereBetween('order_date', [$from, $to]);
        $invQuery = PurchaseInvoice::with('vendor')->whereBetween('invoice_date', [$from, $to]);

        if ($vendorId) {
            $poQuery->where('vendor_id', $vendorId);
            $invQuery->where('vendor_id', $vendorId);
        }

        $purchaseOrders = $poQuery->latest()->get();
        $purchaseInvoices = $invQuery->latest()->get();

        $vendors = Vendor::where('status', 'active')->orderBy('name')->get();

        $summary = [
            'po_total' => $purchaseOrders->sum('total'),
            'po_count' => $purchaseOrders->count(),
            'inv_total' => $purchaseInvoices->sum('total'),
            'inv_count' => $purchaseInvoices->count(),
        ];

        return view('vendor_reports.purchases', compact('purchaseOrders', 'purchaseInvoices', 'vendors', 'from', 'to', 'vendorId', 'summary'));
    }
}
