<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;

class PatientBalanceController extends Controller
{
    /**
     * REPORT 1 – Patient Balance Summary
     * One row per patient showing total billed, total paid, outstanding AR balance.
     * Sorted by outstanding balance descending (highest first).
     */
    public function summary(Request $request)
    {
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');
        $search   = $request->get('search');

        // Subquery for bills totals per patient
        // Exclude cancelled bills. For pending_approval bills: exclude brand-new draft bills
        // (paid_amount == 0), but include bills with legitimate prior payments (paid_amount > 0)
        // so their original invoice and collected payments remain accurately reflected in AR.
        $billsSub = DB::table('bills')
            ->whereNotIn('payment_status', ['cancelled', 'rejected'])
            ->where(function ($q) {
                $q->where('payment_status', '!=', 'pending_approval')
                  ->orWhere('paid_amount', '>', 0);
            })
            ->select('patient_id',
                DB::raw('COUNT(id) as total_bills'),
                DB::raw('SUM(CASE WHEN is_insured = 1 THEN patient_copay ELSE total END) as bills_billed'),
                DB::raw('SUM(paid_amount) as bills_paid'),
                DB::raw('SUM(CASE WHEN is_insured = 1 THEN GREATEST(0, patient_copay - paid_amount) ELSE GREATEST(0, total - paid_amount) END) as bills_outstanding')
            );
        if ($dateFrom) { $billsSub->whereDate('created_at', '>=', $dateFrom); }
        if ($dateTo)   { $billsSub->whereDate('created_at', '<=', $dateTo); }
        $billsSub->groupBy('patient_id');

        // Subquery for pharmacy sales totals per patient
        // Exclude pending_approval sales (discount not yet approved) and cancelled sales.
        $pharmSub = DB::table('pharmacy_sales')
            ->where(function($q) {
                $q->whereNull('status')
                  ->orWhere(function($q2) {
                      $q2->where('status', '!=', 'cancelled')
                         ->where('status', '!=', 'pending_approval');
                  });
            })
            ->select('patient_id',
                DB::raw('COUNT(id) as total_pharmacy_sales'),
                DB::raw('SUM(total_amount) as pharmacy_billed'),
                DB::raw('SUM(paid_amount) as pharmacy_paid')
            );
        if ($dateFrom) { $pharmSub->whereDate('created_at', '>=', $dateFrom); }
        if ($dateTo)   { $pharmSub->whereDate('created_at', '<=', $dateTo); }
        $pharmSub->groupBy('patient_id');

        // Subquery for pharmacy returns totals per patient
        $retSub = DB::table('pharmacy_returns')
            ->where('status', 'completed')
            ->select('patient_id',
                DB::raw('SUM(total_amount) as pharmacy_returned'),
                DB::raw('SUM(refund_amount) as pharmacy_refunded')
            );
        if ($dateFrom) { $retSub->whereDate('created_at', '>=', $dateFrom); }
        if ($dateTo)   { $retSub->whereDate('created_at', '<=', $dateTo); }
        $retSub->groupBy('patient_id');

        // Combine patients with bills, pharmacy sales, and pharmacy returns
        $query = DB::table('patients')
            ->leftJoinSub($billsSub, 'b', 'b.patient_id', '=', 'patients.id')
            ->leftJoinSub($pharmSub, 'p', 'p.patient_id', '=', 'patients.id')
            ->leftJoinSub($retSub, 'r', 'r.patient_id', '=', 'patients.id')
            ->where(function($q) {
                $q->whereNotNull('b.patient_id')->orWhereNotNull('p.patient_id')->orWhereNotNull('r.patient_id');
            })
            ->select([
                'patients.id',
                'patients.first_name',
                'patients.last_name',
                'patients.phone',
                DB::raw('COALESCE(b.total_bills, 0) + COALESCE(p.total_pharmacy_sales, 0) as total_bills'),
                DB::raw('COALESCE(b.bills_billed, 0) + (COALESCE(p.pharmacy_billed, 0) - COALESCE(r.pharmacy_returned, 0)) as total_billed'),
                DB::raw('COALESCE(b.bills_paid, 0) + (COALESCE(p.pharmacy_paid, 0) - COALESCE(r.pharmacy_refunded, 0)) as total_paid'),
                DB::raw('COALESCE(b.bills_outstanding, 0) + ((COALESCE(p.pharmacy_billed, 0) - COALESCE(r.pharmacy_returned, 0)) - (COALESCE(p.pharmacy_paid, 0) - COALESCE(r.pharmacy_refunded, 0))) as outstanding'),
            ]);

        // Optional search by ID, name, or phone
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('patients.id',         'like', "%{$search}%")
                  ->orWhere('patients.first_name', 'like', "%{$search}%")
                  ->orWhere('patients.last_name',  'like', "%{$search}%")
                  ->orWhere('patients.phone',       'like', "%{$search}%");

                if (preg_match('/PAT-?0*(\d+)/i', $search, $matches)) {
                    $q->orWhere('patients.id', '=', (int)$matches[1]);
                }
            });
        }

        $patients = $query->orderByDesc('outstanding')->get();

        $totals = [
            'patient_count'     => $patients->count(),
            'total_billed'      => $patients->sum('total_billed'),
            'total_paid'        => $patients->sum('total_paid'),
            'total_outstanding' => $patients->sum('outstanding'),
        ];

        return view('patient_balance.summary', compact('patients', 'totals', 'dateFrom', 'dateTo', 'search'));
    }

    /**
     * REPORT 2 – Patient Balance Detail
     * Full AR transaction ledger for a single patient across all services (Bills + Pharmacy).
     */
    public function detail(Request $request, $patientId)
    {
        $patient  = Patient::findOrFail($patientId);
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        // Fetch all financially-settled bills for this patient.
        // Exclude cancelled bills. For pending_approval bills: exclude brand-new draft bills
        // (paid_amount == 0), but include bills with legitimate prior payments (paid_amount > 0)
        // so their invoice debit matches prior payment credits in the running balance ledger.
        $bills = Bill::where('patient_id', $patientId)
            ->whereNotIn('payment_status', ['cancelled', 'rejected'])
            ->where(function ($q) {
                $q->where('payment_status', '!=', 'pending_approval')
                  ->orWhere('paid_amount', '>', 0);
            })
            ->orderBy('created_at')
            ->get();

        $billIds = $bills->pluck('id')->toArray();

        // Also collect ALL bill IDs (including pending_approval/cancelled) for payment-entry lookup.
        // This ensures that any AccountTransaction payments posted against a bill *before* it entered
        // pending_approval remain visible in the ledger as legitimate credits.
        $allBillIds = Bill::where('patient_id', $patientId)->pluck('id')->toArray();

        // Fetch all financially-settled pharmacy sales for this patient.
        // Exclude pending_approval sales (discount not yet approved) and cancelled sales.
        $pharmacySales = \App\Models\PharmacySale::where('patient_id', $patientId)
            ->where(function($q) {
                $q->whereNull('status')
                  ->orWhere(function($q2) {
                      $q2->where('status', '!=', 'cancelled')
                         ->where('status', '!=', 'pending_approval');
                  });
            })
            ->orderBy('created_at')
            ->get();

        $pharmacySaleIds = $pharmacySales->pluck('id')->toArray();

        // Build a unified chronological ledger
        $ledger = collect();

        foreach ($bills as $bill) {
            $patientCharge = $bill->is_insured ? (float)$bill->patient_copay : (float)$bill->total;
            $desc = $bill->is_insured
                ? 'Bill raised — Patient Responsibility (Insured; Gross: $' . number_format((float)$bill->total, 2) . ', Insurer: $' . number_format((float)$bill->insurer_share, 2) . ')'
                : 'Bill raised for services rendered';
            $ledger->push([
                'date'        => $bill->created_at,
                'type'        => 'Invoice',
                'service'     => $bill->admission_id ? 'Admission / IPD' : ($bill->appointment_id ? 'Consultation' : 'General Bill'),
                'reference'   => $bill->bill_number,
                'description' => $desc,
                'debit'       => $patientCharge,
                'credit'      => 0.00,
                'bill_id'     => $bill->id,
            ]);
        }

        foreach ($pharmacySales as $sale) {
            $ledger->push([
                'date'             => $sale->created_at,
                'type'             => 'Invoice',
                'service'          => 'Pharmacy',
                'reference'        => $sale->invoice_number,
                'description'      => 'Pharmacy sale invoice',
                'debit'            => (float) $sale->total_amount,
                'credit'           => 0.00,
                'bill_id'          => null,          // no bill; keeps uniform key contract for Blade
                'pharmacy_sale_id' => $sale->id,
            ]);
        }

        // Bill Payment entries – query against ALL bill IDs to preserve payment history
        // even for bills that temporarily entered pending_approval before this ledger was generated.
        $billPayments = AccountTransaction::whereIn('reference_id', $allBillIds)
            ->where('reference_type', Bill::class)
            ->orderBy('created_at')
            ->get();

        foreach ($billPayments as $payment) {
            $relatedBill = $bills->firstWhere('id', $payment->reference_id);
            $ledger->push([
                'date'             => $payment->created_at,
                'type'             => 'Payment',
                'service'          => 'Bill Payment',
                'reference'        => $payment->rv_number ?? ($relatedBill ? $relatedBill->bill_number : 'N/A'),
                'description'      => $payment->description ?? 'Bill payment received',
                'debit'            => 0.00,
                'credit'           => (float) $payment->amount,
                'bill_id'          => $payment->reference_id,
                'pharmacy_sale_id' => null,
                'payment_id'       => $payment->id,
            ]);
        }

        // Pharmacy Payment entries
        $pharmacyPayments = AccountTransaction::whereIn('reference_id', $pharmacySaleIds)
            ->where('reference_type', \App\Models\PharmacySale::class)
            ->orderBy('created_at')
            ->get();

        foreach ($pharmacyPayments as $payment) {
            $relatedSale = $pharmacySales->firstWhere('id', $payment->reference_id);
            $ledger->push([
                'date'             => $payment->created_at,
                'type'             => 'Payment',
                'service'          => 'Pharmacy Payment',
                'reference'        => $payment->rv_number ?? ($relatedSale ? $relatedSale->invoice_number : 'N/A'),
                'description'      => $payment->description ?? 'Pharmacy payment received',
                'debit'            => 0.00,
                'credit'           => (float) $payment->amount,
                'bill_id'          => null,          // no bill; keeps uniform key contract for Blade
                'pharmacy_sale_id' => $payment->reference_id,
                'payment_id'       => $payment->id,
            ]);
        }

        // Pharmacy Returns (Credit Notes) and Refunds
        $pharmacyReturns = \App\Models\PharmacyReturn::where('patient_id', $patientId)
            ->where('status', 'completed')
            ->orderBy('created_at')
            ->get();

        foreach ($pharmacyReturns as $ret) {
            $ledger->push([
                'date'               => $ret->created_at,
                'type'               => 'Credit Note',
                'service'            => 'Pharmacy Return',
                'reference'          => $ret->return_number,
                'description'        => "Pharmacy return credit note ({$ret->return_number})",
                'debit'              => 0.00,
                'credit'             => (float) $ret->total_amount,
                'bill_id'            => null,
                'pharmacy_sale_id'   => $ret->pharmacy_sale_id,
                'pharmacy_return_id' => $ret->id,
            ]);

            if ((float) $ret->refund_amount > 0) {
                $ledger->push([
                    'date'               => $ret->created_at,
                    'type'               => 'Refund',
                    'service'            => 'Pharmacy Refund',
                    'reference'          => $ret->return_number,
                    'description'        => "Pharmacy refund paid ({$ret->return_number})",
                    'debit'              => (float) $ret->refund_amount,
                    'credit'             => 0.00,
                    'bill_id'            => null,
                    'pharmacy_sale_id'   => $ret->pharmacy_sale_id,
                    'pharmacy_return_id' => $ret->id,
                ]);
            }
        }

        // Sort by date ascending to calculate accurate historical running balance
        $ledger = $ledger->sortBy('date')->values();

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
        $ledgerWithBalance = $ledgerWithBalance->sortByDesc('date')->values();

        // Calculate totals from date-scoped ledger
        $totalDebit   = $ledgerWithBalance->sum('debit');
        $totalCredit  = $ledgerWithBalance->sum('credit');
        $finalBalance = $totalDebit - $totalCredit;

        // Breakdown by service/source
        $patientReturnsTotal = $pharmacyReturns->sum('total_amount');
        $patientRefundsTotal = $pharmacyReturns->sum('refund_amount');
        $netPharmacyBilled   = max(0, $pharmacySales->sum('total_amount') - $patientReturnsTotal);
        $netPharmacyPaid     = max(0, $pharmacySales->sum('paid_amount') - $patientRefundsTotal);

        $billBilledFn = fn($b) => $b->is_insured ? (float)$b->patient_copay : (float)$b->total;
        $billsPatientBilled = $bills->sum($billBilledFn);
        $billsPatientOutstanding = $bills->sum(fn($b) => $b->patient_balance);

        $breakdown = [
            'consultation' => round($bills->whereNotNull('appointment_id')->sum(fn($b) => $b->patient_balance), 2),
            'admission'    => round($bills->whereNotNull('admission_id')->sum(fn($b) => $b->patient_balance), 2),
            'pharmacy'     => max(0, $netPharmacyBilled - $netPharmacyPaid),
            'other_bills'  => round($bills->whereNull('appointment_id')->whereNull('admission_id')->sum(fn($b) => $b->patient_balance), 2),
        ];

        $patientSummary = [
            'total_billed' => round($billsPatientBilled + $netPharmacyBilled, 2),
            'total_paid'   => round($bills->sum('paid_amount') + $netPharmacyPaid, 2),
            'outstanding'  => round($billsPatientOutstanding + max(0, $netPharmacyBilled - $netPharmacyPaid), 2),
            'breakdown'    => $breakdown,
        ];

        return view('patient_balance.detail', compact(
            'patient', 'ledgerWithBalance', 'totalDebit', 'totalCredit',
            'finalBalance', 'patientSummary', 'dateFrom', 'dateTo'
        ));
    }
}
