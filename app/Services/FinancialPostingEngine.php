<?php

namespace App\Services;

use App\Models\ErpAccountingPeriod;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use Illuminate\Support\Facades\DB;
use Exception;

class FinancialPostingEngine
{
    /**
     * Post a balanced journal entry to the General Ledger.
     *
     * @param string $date Date of the transaction (Y-m-d)
     * @param string $description Description of the transaction
     * @param string $sourceModule Name of the source module (e.g., billing, pharmacy)
     * @param int|null $sourceId ID of the source transaction entity
     * @param string|null $referenceNumber External reference number
     * @param array $lines Array of lines, each with 'account_id', 'debit', 'credit', and optional 'description'
     * @param int|null $createdBy User ID who triggered the transaction
     * @return ErpJournalEntry
     * @throws Exception
     */
    public function post(
        string $date,
        string $description,
        string $sourceModule,
        ?int $sourceId,
        ?string $referenceNumber,
        array $lines,
        ?int $createdBy = null
    ): ErpJournalEntry {
        // 1. Verify and automatically ensure accounting period is open for this date
        $period = self::ensurePeriodExists($date);

        // 2. Validate balanced entry
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $line) {
            $totalDebit += (float) ($line['debit'] ?? 0);
            $totalCredit += (float) ($line['credit'] ?? 0);
            
            // Validate debit/credit values are positive and not both set
            $deb = (float) ($line['debit'] ?? 0);
            $cred = (float) ($line['credit'] ?? 0);
            if ($deb < 0 || $cred < 0) {
                throw new Exception("Debit and credit amounts must be positive.");
            }
            if ($deb > 0 && $cred > 0) {
                throw new Exception("A single journal line cannot contain both a debit and a credit.");
            }
            if ($deb === 0.0 && $cred === 0.0) {
                throw new Exception("Each journal line must have either a debit or a credit amount.");
            }
        }

        if (abs($totalDebit - $totalCredit) >= 0.01) {
            throw new Exception("Unbalanced Journal Entry. Total Debits ({$totalDebit}) must equal Total Credits ({$totalCredit}).");
        }

        // 3. Database Transaction to insert header and lines
        return DB::transaction(function () use ($date, $description, $sourceModule, $sourceId, $referenceNumber, $lines, $period, $createdBy) {
            $userId = $createdBy ?? auth()->id();
            if ($userId && !\App\Models\User::where('id', $userId)->exists()) {
                $userId = \App\Models\User::first()?->id;
            }

            $entry = ErpJournalEntry::create([
                'entry_date'        => $date,
                'fiscal_period_id'  => $period->id,
                'description'       => $description,
                'source_module'     => $sourceModule,
                'source_id'         => $sourceId,
                'reference_number'  => $referenceNumber,
                'is_manual'         => false,
                'created_by'        => $userId,
            ]);

            foreach ($lines as $line) {
                ErpJournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id'       => $line['account_id'],
                    'debit'            => $line['debit'] ?? 0.00,
                    'credit'           => $line['credit'] ?? 0.00,
                    'description'      => $line['description'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    /**
     * Ensure a fiscal year and accounting period exist and are open for the given date.
     */
    public static function ensurePeriodExists(string $date): ErpAccountingPeriod
    {
        $time = strtotime($date);
        $year = date('Y', $time);
        $month = date('m', $time);

        // Check if period already exists
        $period = ErpAccountingPeriod::where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();

        if ($period) {
            // Make sure status is open
            if ($period->status !== 'open') {
                $period->update(['status' => 'open']);
            }
            $fy = $period->fiscalYear;
            if ($fy && $fy->status !== 'open') {
                $fy->update(['status' => 'open']);
            }
            return $period;
        }

        // Period doesn't exist. Find or create the fiscal year first.
        $fiscalYearName = "FY {$year}";
        $fyStart = "{$year}-01-01";
        $fyEnd = "{$year}-12-31";

        $fy = \App\Models\ErpFiscalYear::where('name', $fiscalYearName)->first();
        if (!$fy) {
            $fy = \App\Models\ErpFiscalYear::create([
                'name' => $fiscalYearName,
                'start_date' => $fyStart,
                'end_date' => $fyEnd,
                'status' => 'open',
                'created_by' => (auth()->id() && \App\Models\User::where('id', auth()->id())->exists()) ? auth()->id() : \App\Models\User::first()?->id,
            ]);
        } else {
            if ($fy->status !== 'open') {
                $fy->update(['status' => 'open']);
            }
        }

        // Create 12 periods for this fiscal year if they don't exist
        $createdPeriod = null;
        for ($m = 1; $m <= 12; $m++) {
            $pStart = sprintf('%04d-%02d-01', $year, $m);
            $pEnd = date('Y-m-t', strtotime($pStart));
            $pName = date('F Y', strtotime($pStart));

            $p = ErpAccountingPeriod::where('fiscal_year_id', $fy->id)
                ->where('start_date', $pStart)
                ->first();

            if (!$p) {
                $p = ErpAccountingPeriod::create([
                    'fiscal_year_id' => $fy->id,
                    'name' => $pName,
                    'start_date' => $pStart,
                    'end_date' => $pEnd,
                    'status' => 'open',
                ]);
            }

            if ($m == (int)$month) {
                $createdPeriod = $p;
            }
        }

        return $createdPeriod;
    }
}
