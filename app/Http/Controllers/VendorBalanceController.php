<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\PurchaseInvoice;
use App\Models\VendorPayment;
use Illuminate\Support\Facades\DB;

class VendorBalanceController extends Controller
{
    /**
     * REPORT 1 – Vendor Balance Summary
     * One row per vendor showing total invoiced, total paid, outstanding AP balance.
     * Prevents double-counting Opening Balance when an OPB purchase invoice exists.
     * READ-ONLY — no records created or modified.
     */
    public function summary(Request $request)
    {
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');
        $search   = $request->get('search');

        $piDateCond = '';
        $vpDateCond = '';
        $srDateCond = '';
        $pdo = DB::getPdo();

        if ($dateFrom) {
            $qFrom = $pdo->quote($dateFrom);
            $piDateCond .= " AND pi.invoice_date >= {$qFrom}";
            $vpDateCond .= " AND vp.payment_date >= {$qFrom}";
            $srDateCond .= " AND sr.return_date >= {$qFrom}";
        }
        if ($dateTo) {
            $qTo = $pdo->quote($dateTo);
            $piDateCond .= " AND pi.invoice_date <= {$qTo}";
            $vpDateCond .= " AND vp.payment_date <= {$qTo}";
            $srDateCond .= " AND sr.return_date <= {$qTo}";
        }

        $query = DB::table('vendors')
            ->select([
                'vendors.id',
                'vendors.vendor_code',
                'vendors.name',
                'vendors.company_name',
                'vendors.phone',
                'vendors.email',
                'vendors.opening_balance',
                DB::raw("(
                    SELECT COALESCE(SUM(pi.total), 0)
                    FROM purchase_invoices pi
                    WHERE pi.vendor_id = vendors.id
                      AND pi.status = 'approved' {$piDateCond}
                ) as total_invoiced"),
                DB::raw("(
                    SELECT COALESCE(SUM(vp.amount), 0)
                    FROM vendor_payments vp
                    WHERE vp.vendor_id = vendors.id {$vpDateCond}
                ) as total_paid"),
                DB::raw("(
                    SELECT COALESCE(SUM(sr.total_value), 0)
                    FROM supplier_returns sr
                    WHERE sr.vendor_id = vendors.id
                      AND sr.status = 'completed' {$srDateCond}
                ) as total_returned"),
                DB::raw("(
                    (
                        SELECT COALESCE(SUM(pi.total), 0)
                        FROM purchase_invoices pi
                        WHERE pi.vendor_id = vendors.id
                          AND pi.status = 'approved' {$piDateCond}
                    ) + (
                        CASE WHEN (
                            SELECT COUNT(*)
                            FROM purchase_invoices pi2
                            WHERE pi2.vendor_id = vendors.id
                              AND pi2.invoice_number LIKE 'OPB-%'
                        ) = 0 THEN COALESCE(vendors.opening_balance, 0) ELSE 0 END
                    ) - (
                        SELECT COALESCE(SUM(vp.amount), 0)
                        FROM vendor_payments vp
                        WHERE vp.vendor_id = vendors.id {$vpDateCond}
                    ) - (
                        SELECT COALESCE(SUM(sr.total_value), 0)
                        FROM supplier_returns sr
                        WHERE sr.vendor_id = vendors.id
                          AND sr.status = 'completed' {$srDateCond}
                    )
                ) as outstanding"),
            ]);

        // Optional date filter (scoped to invoice date)
        if ($dateFrom) {
            $query->whereExists(function ($sub) use ($dateFrom) {
                $sub->select(DB::raw(1))
                    ->from('purchase_invoices')
                    ->whereColumn('purchase_invoices.vendor_id', 'vendors.id')
                    ->whereDate('purchase_invoices.invoice_date', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $query->whereExists(function ($sub) use ($dateTo) {
                $sub->select(DB::raw(1))
                    ->from('purchase_invoices')
                    ->whereColumn('purchase_invoices.vendor_id', 'vendors.id')
                    ->whereDate('purchase_invoices.invoice_date', '<=', $dateTo);
            });
        }

        // Search by ID, Vendor Code, Name, Company, or Phone
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('vendors.id',           'like', "%{$search}%")
                  ->orWhere('vendors.vendor_code',  'like', "%{$search}%")
                  ->orWhere('vendors.name',         'like', "%{$search}%")
                  ->orWhere('vendors.company_name', 'like', "%{$search}%")
                  ->orWhere('vendors.phone',        'like', "%{$search}%");

                // Handle VND-0005 style ID search
                if (preg_match('/VND-?0*(\d+)/i', $search, $matches)) {
                    $q->orWhere('vendors.id', '=', (int)$matches[1]);
                }
            });
        }

        $vendors = $query->orderByDesc('outstanding')->get();

        // Only vendors who have any activity (invoices, payments, returns, or opening balance)
        $vendors = $vendors->filter(function ($v) {
            return (float)$v->outstanding != 0
                || (float)$v->total_invoiced > 0
                || (float)$v->total_paid > 0
                || (float)($v->total_returned ?? 0) > 0
                || (float)$v->opening_balance > 0;
        })->values();

        $totals = [
            'vendor_count'      => $vendors->count(),
            'total_invoiced'    => $vendors->sum('total_invoiced'),
            'total_paid'        => $vendors->sum('total_paid'),
            'total_returned'    => $vendors->sum('total_returned'),
            'total_outstanding' => $vendors->sum('outstanding'),
        ];

        return view('vendor_balance.summary', compact(
            'vendors', 'totals', 'dateFrom', 'dateTo', 'search'
        ));
    }

    /**
     * REPORT 2 – Vendor Balance Detail
     * Full AP transaction ledger for a single vendor.
     * Prevents double-counting Opening Balance when an OPB invoice exists.
     * Newest transactions displayed first (LATEST FIRST).
     * READ-ONLY — no records created or modified.
     */
    public function detail(Request $request, $vendorId)
    {
        $vendor   = Vendor::findOrFail($vendorId);
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        // ── Fetch all approved purchase invoices for this vendor ──────────
        $invoices = PurchaseInvoice::where('vendor_id', $vendorId)
            ->where('status', 'approved')
            ->orderBy('invoice_date')
            ->orderBy('created_at')
            ->get();

        // ── Fetch all vendor payments for this vendor ──────────────────────
        $payments = VendorPayment::where('vendor_id', $vendorId)
            ->orderBy('payment_date')
            ->orderBy('created_at')
            ->get();

        // ── Fetch all completed supplier returns for this vendor ──────────
        $returns = \App\Models\SupplierReturn::where('vendor_id', $vendorId)
            ->where('status', 'completed')
            ->orderBy('return_date')
            ->orderBy('created_at')
            ->get();

        // ── Check if an OPB (Opening Balance) invoice exists in $invoices ─
        $hasOpbInvoice = $invoices->contains(function ($inv) {
            return str_starts_with($inv->invoice_number, 'OPB-');
        });

        // ── Build unified chronological ledger ────────────────────────────
        $ledger = collect();

        // 1. Opening balance row — ONLY if NO OPB invoice exists and vendor has opening_balance > 0
        if (!$hasOpbInvoice && (float)$vendor->opening_balance > 0) {
            $ledger->push([
                'date'        => $vendor->created_at ?? now(),
                'type'        => 'Vendor Opening Balance',
                'reference'   => $vendor->vendor_code,
                'description' => 'Vendor opening balance',
                'debit'       => (float) $vendor->opening_balance,
                'credit'      => 0.00,
                'source_id'   => null,
                'source_type' => 'opening_balance',
                'drill_url'   => null,
            ]);
        }

        // 2. Purchase Invoice rows — Debit (liability to vendor increases)
        foreach ($invoices as $invoice) {
            $isOpb = str_starts_with($invoice->invoice_number, 'OPB-');
            $type  = $isOpb ? 'Vendor Opening Balance' : 'Purchase Invoice';

            $ledger->push([
                'date'        => $invoice->invoice_date ?? $invoice->created_at,
                'type'        => $type,
                'reference'   => $invoice->invoice_number,
                'description' => $isOpb ? 'Vendor opening balance' : ('Purchase Invoice' . ($invoice->notes ? ' – ' . \Illuminate\Support\Str::limit($invoice->notes, 60) : '')),
                'debit'       => (float) $invoice->total,
                'credit'      => 0.00,
                'source_id'   => $invoice->id,
                'source_type' => 'purchase_invoice',
                'drill_url'   => route('purchase_invoices.show', $invoice->id),
            ]);
        }

        // 3. Vendor Payment rows — Credit (liability to vendor decreases)
        foreach ($payments as $payment) {
            $drillUrl = null;
            if ($payment->purchase_invoice_id) {
                $drillUrl = route('purchase_invoices.show', $payment->purchase_invoice_id);
            }

            $ledger->push([
                'date'        => $payment->payment_date ?? $payment->created_at,
                'type'        => 'Vendor Payment',
                'reference'   => $payment->reference_number ?? ('PMT-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT)),
                'description' => $payment->notes ?? 'Vendor payment',
                'debit'       => 0.00,
                'credit'      => (float) $payment->amount,
                'source_id'   => $payment->id,
                'source_type' => 'vendor_payment',
                'drill_url'   => $drillUrl,
            ]);
        }

        // 4. Supplier Return rows — Credit (liability to vendor decreases)
        foreach ($returns as $return) {
            $drillUrl = route('supplier-returns.show', $return->id);

            $ledger->push([
                'date'        => $return->return_date ?? $return->created_at,
                'type'        => 'Supplier Return',
                'reference'   => $return->return_number,
                'description' => 'Supplier Return' . ($return->return_reason ? ' – ' . \Illuminate\Support\Str::limit($return->return_reason, 60) : ''),
                'debit'       => 0.00,
                'credit'      => (float) $return->total_value,
                'source_id'   => $return->id,
                'source_type' => 'supplier_return',
                'drill_url'   => $drillUrl,
            ]);
        }

        // Sort chronologically (ASC) to calculate accurate historical running balance
        $ledger = $ledger->sortBy(fn($r) => $r['date'])->values();

        $runningBalance = 0.00;
        $ledgerWithBalance = $ledger->map(function ($row) use (&$runningBalance) {
            $runningBalance += $row['debit'] - $row['credit'];
            $row['running_balance'] = $runningBalance;
            return $row;
        });

        // Apply Date Filtering on Detail if requested
        if ($dateFrom) {
            $ledgerWithBalance = $ledgerWithBalance->filter(function ($row) use ($dateFrom) {
                return \Carbon\Carbon::parse($row['date'])->format('Y-m-d') >= $dateFrom;
            });
        }
        if ($dateTo) {
            $ledgerWithBalance = $ledgerWithBalance->filter(function ($row) use ($dateTo) {
                return \Carbon\Carbon::parse($row['date'])->format('Y-m-d') <= $dateTo;
            });
        }

        // Sort DESCENDING so LATEST TRANSACTION APPEARS FIRST
        $ledgerWithBalance = $ledgerWithBalance->sortByDesc(fn($r) => $r['date'])->values();

        // Calculate totals from date-scoped ledger
        $totalDebit   = $ledgerWithBalance->sum('debit');
        $totalCredit  = $ledgerWithBalance->sum('credit');
        $finalBalance = $totalDebit - $totalCredit;

        // Vendor header summary scoped to date filter
        if ($dateFrom || $dateTo) {
            $totalInvoiced = $ledgerWithBalance->where('source_type', 'purchase_invoice')->sum('debit');
            $totalPaid     = $ledgerWithBalance->where('source_type', 'vendor_payment')->sum('credit');
            $totalReturned = $ledgerWithBalance->where('source_type', 'supplier_return')->sum('credit');
            $vendorSummary = [
                'opening_balance' => (float) $vendor->opening_balance,
                'total_invoiced'  => $totalInvoiced,
                'total_paid'      => $totalPaid,
                'total_returned'  => $totalReturned,
                'outstanding'     => $finalBalance,
            ];
        } else {
            $vendorSummary = [
                'opening_balance' => (float) $vendor->opening_balance,
                'total_invoiced'  => $invoices->sum('total'),
                'total_paid'      => $payments->sum('amount'),
                'total_returned'  => $returns->sum('total_value'),
                'outstanding'     => $finalBalance,
            ];
        }

        return view('vendor_balance.detail', compact(
            'vendor', 'ledgerWithBalance', 'totalDebit', 'totalCredit',
            'finalBalance', 'vendorSummary', 'dateFrom', 'dateTo'
        ));
    }
}
