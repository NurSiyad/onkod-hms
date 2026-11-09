<?php

namespace App\Services;

class DocumentSequenceService
{
    /**
     * Get the next suggested sequential serial number for a given model.
     * Safely isolates purely numeric serials so custom alphanumeric/symbol
     * serial numbers (e.g. PV-001, PV#001, BIL-2026-001) do not break the
     * numeric auto-sequence continuation.
     *
     * @param string $modelClass The Eloquent model class name
     * @param string $column The serial number column name (default 'serial_number')
     * @param int $defaultStart Starting sequence number if no numeric records exist (default 1001)
     * @return int
     */
    public static function nextSerialNumber(string $modelClass, string $column = 'serial_number', int $defaultStart = 1001): int
    {
        try {
            // Find maximum purely numeric serial value in database using MySQL REGEXP
            $maxNumeric = $modelClass::whereNotNull($column)
                ->where($column, '!=', '')
                ->whereRaw("{$column} REGEXP '^[0-9]+$'")
                ->selectRaw("MAX(CAST({$column} AS UNSIGNED)) as max_num")
                ->value('max_num');

            if ($maxNumeric !== null && (int) $maxNumeric > 0) {
                return (int) $maxNumeric + 1;
            }
        } catch (\Throwable $e) {
            // Safe fallback for database drivers that do not support REGEXP
            $allSerials = $modelClass::whereNotNull($column)->where($column, '!=', '')->pluck($column);
            $maxNumeric = 0;
            foreach ($allSerials as $val) {
                $trimmed = trim((string) $val);
                if (ctype_digit($trimmed)) {
                    $num = (int) $trimmed;
                    if ($num > $maxNumeric) {
                        $maxNumeric = $num;
                    }
                }
            }
            if ($maxNumeric > 0) {
                return $maxNumeric + 1;
            }
        }

        return $defaultStart;
    }

    /**
     * Check if a serial number is already in use for this document type.
     *
     * @param string $modelClass
     * @param int|string|null $serialNumber
     * @param int|null $ignoreId
     * @param string $column
     * @return bool
     */
    public static function isDuplicate(string $modelClass, $serialNumber, ?int $ignoreId = null, string $column = 'serial_number'): bool
    {
        if ($serialNumber === null || trim((string) $serialNumber) === '') {
            return false;
        }

        $query = $modelClass::where($column, trim((string) $serialNumber));
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
