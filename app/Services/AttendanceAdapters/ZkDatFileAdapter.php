<?php

namespace App\Services\AttendanceAdapters;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class ZkDatFileAdapter implements AttendanceFileAdapterInterface
{
    /**
     * Supports .dat files, text files, or specific ZKTeco attlog naming conventions.
     */
    public function canParse(UploadedFile $file): bool
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $name = strtolower($file->getClientOriginalName());

        return in_array($ext, ['dat', 'txt']) || str_contains($name, 'attlog');
    }

    /**
     * Extract hardware serial from filename if matches `{Serial}_attlog.dat`.
     */
    public function extractDeviceIdentifier(UploadedFile $file): ?string
    {
        $name = $file->getClientOriginalName();
        if (preg_match('/^([A-Za-z0-9]+)_attlog\./i', $name, $matches)) {
            return $matches[1];
        }
        return null;
    }

    /**
     * Parse K14 tab-delimited attendance log.
     *
     * Six columns observed:
     * Col 0: PIN / User ID (trimmed, preserves leading zeros)
     * Col 1: DateTime (YYYY-MM-DD HH:MM:SS)
     * Col 2: Status (Constant 1 in K14 USB)
     * Col 3: Verify Mode (1=Fingerprint, 4=Password, 63=Any, etc.)
     * Col 4: Workcode / punch related (0=In, 1=Out, 2=Break in some docs; treated as unknown direction fallback)
     * Col 5: Reserved (0)
     */
    public function parse(UploadedFile $file, string $fallbackDeviceIdentifier): Collection
    {
        $deviceIdentifier = $this->extractDeviceIdentifier($file) ?: $fallbackDeviceIdentifier;
        $content = file_get_contents($file->getRealPath());
        $lines = preg_split('/\r\n|\r|\n/', $content);

        $punches = collect();

        foreach ($lines as $lineIndex => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Split on tab character
            $cols = explode("\t", $line);

            // Expect at least 2 columns: PIN and DateTime
            if (count($cols) < 2) {
                // Malformed row: ignore or skip
                continue;
            }

            $rawPin = trim($cols[0]);
            $rawTime = trim($cols[1]);

            // Validate datetime parsing
            try {
                $punchTime = Carbon::createFromFormat('Y-m-d H:i:s', $rawTime);
            } catch (\Exception $e) {
                // Invalid time string
                continue;
            }

            $verifyModeRaw = $cols[3] ?? null;
            $verifyMode = match ($verifyModeRaw) {
                '1'     => 'fingerprint',
                '4'     => 'password',
                '5'     => 'face',
                '63'    => 'any',
                null    => null,
                default => 'mode_' . $verifyModeRaw,
            };

            // In K14 USB, Column 5 is overwhelmingly '1' (96%) and cannot be universally trusted for in/out direction.
            // Normalize direction as 'unknown' so the chronological pairing engine handles it reliably.
            $punchState = 'unknown';

            $workcode = isset($cols[4]) ? trim($cols[4]) : null;

            // Deterministic hash for Level 1 duplicate detection
            $rawHash = hash('sha256', "{$deviceIdentifier}|{$rawPin}|{$punchTime->toDateTimeString()}");

            $punches->push(new NormalizedPunch(
                deviceIdentifier: $deviceIdentifier,
                externalUserId:   $rawPin,
                punchTime:        $punchTime,
                rawHash:          $rawHash,
                punchState:       $punchState,
                verifyMode:       $verifyMode,
                workcode:         $workcode,
                rawPayload:       [
                    'line_number' => $lineIndex + 1,
                    'raw_line'    => $line,
                    'col3_status' => $cols[2] ?? null,
                    'col5_workcode' => $cols[4] ?? null,
                    'col6_reserved' => $cols[5] ?? null,
                ]
            ));
        }

        return $punches;
    }
}
