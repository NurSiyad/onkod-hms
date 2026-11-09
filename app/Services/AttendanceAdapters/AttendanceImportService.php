<?php

namespace App\Services\AttendanceAdapters;

use App\Models\Attendance;
use App\Models\AttendanceDevice;
use App\Models\AttendanceImportBatch;
use App\Models\BiometricPunchLog;
use App\Models\Staff;
use App\Models\StaffDeviceMapping;
use App\Services\Attendance\AttendanceCalculationService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceImportService
{
    /**
     * Registered file adapters.
     */
    protected array $adapters = [];

    public function __construct()
    {
        // Register default adapters
        $this->adapters = [
            new ZkDatFileAdapter(),
        ];
    }

    /**
     * Resolve appropriate adapter for the uploaded file.
     */
    public function resolveAdapter(UploadedFile $file): ?AttendanceFileAdapterInterface
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->canParse($file)) {
                return $adapter;
            }
        }
        return null;
    }

    /**
     * Process an uploaded file into an interactive Preview structure WITHOUT modifying core Attendance yet.
     */
    public function preview(
        UploadedFile $file,
        AttendanceDevice $device,
        Carbon $startDate,
        Carbon $endDate,
        ?int $userId = null
    ): array {
        $adapter = $this->resolveAdapter($file);
        if (!$adapter) {
            throw new \InvalidArgumentException('Unsupported file format. No adapter could parse this file.');
        }

        // Parse file via adapter
        $punches = $adapter->parse($file, $device->device_identifier);

        // Preload active staff mappings for this device
        $mappings = StaffDeviceMapping::with('staff.department', 'staff.shift')
            ->where('attendance_device_id', $device->id)
            ->get()
            ->keyBy('external_user_id');

        // Check for existing raw punch hashes to identify Level 1 duplicates
        $rawHashes = $punches->pluck('rawHash')->all();
        $existingHashes = BiometricPunchLog::where('attendance_device_id', $device->id)
            ->whereIn('raw_hash', $rawHashes)
            ->pluck('raw_hash')
            ->flip();

        $matchedPunches   = 0;
        $unmappedPunches  = 0;
        $duplicatePunches = 0;
        $outOfRangeCount  = 0;

        // Group punches by [staff_id, punch_date] for in-range, mapped, non-duplicate punches
        $dailyCandidatePunches = []; // key: "staffId_date" => array of NormalizedPunch
        $previewPunches = []; // detailed punch rows for inspection

        foreach ($punches as $punch) {
            $isDuplicate = isset($existingHashes[$punch->rawHash]);
            $isDateInRange = $punch->punchTime->toDateString() >= $startDate->toDateString()
                && $punch->punchTime->toDateString() <= $endDate->toDateString();

            $mapping = $mappings->get($punch->externalUserId);
            $staff = $mapping?->staff;

            if ($isDuplicate) {
                $status = 'duplicate_event';
                $duplicatePunches++;
            } elseif (!$isDateInRange) {
                $status = 'out_of_range';
                $outOfRangeCount++;
            } elseif (!$mapping || !$mapping->is_active) {
                $status = 'unmapped_pin';
                $unmappedPunches++;
            } elseif (!$staff || !$staff->status) {
                $status = 'inactive_staff';
                $unmappedPunches++;
            } else {
                $status = 'matched';
                $matchedPunches++;

                $groupKey = $staff->id . '_' . $punch->punchTime->toDateString();
                $dailyCandidatePunches[$groupKey][] = $punch;
            }

            // Keep preview record (limit detailed rows to avoid UI bloat if file has 5000+ rows)
            if (count($previewPunches) < 500) {
                $previewPunches[] = [
                    'external_user_id' => $punch->externalUserId,
                    'punch_time'       => $punch->punchTime->toDateTimeString(),
                    'punch_date'       => $punch->punchTime->toDateString(),
                    'punch_time_only'  => $punch->punchTime->toTimeString(),
                    'status'           => $status,
                    'staff_name'       => $staff ? $staff->full_name : null,
                    'department'       => $staff?->department?->name,
                    'raw_hash'         => $punch->rawHash,
                ];
            }
        }

        // Aggregate daily candidates into proposed Daily Attendance Records
        $dailyRecords = [];
        $manualConflictCount = 0;

        foreach ($dailyCandidatePunches as $groupKey => $pList) {
            [$staffId, $dateStr] = explode('_', $groupKey);
            $staff = $mappings->first(fn($m) => $m->staff_id == $staffId)?->staff;
            if (!$staff) continue;

            // Sort chronological
            usort($pList, fn($a, $b) => $a->punchTime->timestamp <=> $b->punchTime->timestamp);

            $earliest = $pList[0]->punchTime;
            $latest   = count($pList) > 1 ? $pList[count($pList) - 1]->punchTime : null;

            $clockIn  = $earliest->format('H:i:s');
            $clockOut = $latest ? $latest->format('H:i:s') : null;

            // Check existing core attendance
            $existingAtt = Attendance::where('staff_id', $staffId)
                ->whereDate('attendance_date', $dateStr)
                ->first();

            $hasManualConflict = false;
            $conflictType = null;
            $conflictMessage = null;

            if ($existingAtt) {
                if ($existingAtt->status === 'absent') {
                    $hasManualConflict = true;
                    $conflictType = 'manual_absent';
                    $conflictMessage = 'Staff was manually marked Absent. Confirm whether to overwrite with device clock-in time.';
                    $manualConflictCount++;
                } elseif (in_array($existingAtt->status, ['leave', 'holiday', 'sick'])) {
                    $hasManualConflict = true;
                    $conflictType = 'protected_status';
                    $conflictMessage = 'Staff is marked on ' . ucfirst($existingAtt->status) . '. Protected: clock times will be updated while preserving ' . ucfirst($existingAtt->status) . ' status.';
                    $manualConflictCount++;
                } else {
                    $conflictType = 'existing_record';
                    $conflictMessage = 'Existing record present (' . ucfirst($existingAtt->status) . '). Will update punch times.';
                }
            }

            // Proposed status using core determineStatus logic
            $proposedStatus = AttendanceCalculationService::determineStatus($staff, $clockIn, $clockOut);
            $hoursWorked    = AttendanceCalculationService::calculateHoursWorked($clockIn, $clockOut);

            $dailyRecords[] = [
                'staff_id'           => $staff->id,
                'staff_name'         => $staff->full_name,
                'department'         => $staff->department?->name ?? '—',
                'attendance_date'    => $dateStr,
                'clock_in'           => $clockIn,
                'clock_out'          => $clockOut,
                'punch_count'        => count($pList),
                'proposed_status'    => $proposedStatus,
                'hours_worked'       => $hoursWorked,
                'existing_status'    => $existingAtt?->status,
                'existing_clock_in'  => $existingAtt?->clock_in,
                'existing_clock_out' => $existingAtt?->clock_out,
                'has_conflict'       => $hasManualConflict,
                'conflict_type'      => $conflictType,
                'conflict_message'   => $conflictMessage,
            ];
        }

        // Compute SHA256 of file for batch reference
        $fileHash = hash_file('sha256', $file->getRealPath());

        return [
            'device'                 => $device,
            'filename'               => $file->getClientOriginalName(),
            'file_hash'              => $fileHash,
            'start_date'             => $startDate->toDateString(),
            'end_date'               => $endDate->toDateString(),
            'total_rows'             => $punches->count(),
            'matched_punches'        => $matchedPunches,
            'unmapped_punches'       => $unmappedPunches,
            'duplicate_punches'      => $duplicatePunches,
            'out_of_range_punches'   => $outOfRangeCount,
            'conflict_records'       => $manualConflictCount,
            'daily_records_count'    => count($dailyRecords),
            'daily_records'          => $dailyRecords,
            'preview_punches'        => $previewPunches,
        ];
    }

    /**
     * Commit confirmed import records into BiometricPunchLog (permanent raw store)
     * and Existing Core Attendance table.
     */
    public function commit(
        UploadedFile $file,
        AttendanceDevice $device,
        Carbon $startDate,
        Carbon $endDate,
        array $confirmedStaffDates, // keys: "staffId_date" => 'import' or 'keep_manual'
        int $userId
    ): AttendanceImportBatch {
        $adapter = $this->resolveAdapter($file);
        if (!$adapter) {
            throw new \InvalidArgumentException('Unsupported file format.');
        }

        $punches = $adapter->parse($file, $device->device_identifier);
        $fileHash = hash_file('sha256', $file->getRealPath());

        // Preload active mappings
        $mappings = StaffDeviceMapping::with('staff')
            ->where('attendance_device_id', $device->id)
            ->get()
            ->keyBy('external_user_id');

        return DB::transaction(function () use (
            $file, $device, $startDate, $endDate, $confirmedStaffDates, $userId, $punches, $fileHash, $mappings
        ) {
            // 1. Create Import Batch
            $batchRef = 'IMP-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            $batch = AttendanceImportBatch::create([
                'batch_reference'      => $batchRef,
                'attendance_device_id' => $device->id,
                'uploaded_filename'    => $file->getClientOriginalName(),
                'file_hash'            => $fileHash,
                'date_range_start'     => $startDate->toDateString(),
                'date_range_end'       => $endDate->toDateString(),
                'total_rows'           => $punches->count(),
                'status'               => 'committed',
                'imported_by'          => $userId,
            ]);

            $newPunchesCount       = 0;
            $duplicatePunchesCount = 0;
            $matchedPunchesCount   = 0;
            $unmappedPunchesCount  = 0;
            $importedAttendances   = 0;

            // Preload existing punch hashes
            $rawHashes = $punches->pluck('rawHash')->all();
            $existingHashes = BiometricPunchLog::where('attendance_device_id', $device->id)
                ->whereIn('raw_hash', $rawHashes)
                ->pluck('raw_hash')
                ->flip();

            $dailyPunchesToCommit = [];

            // 2. Persist Raw Punches
            foreach ($punches as $punch) {
                $isDuplicate = isset($existingHashes[$punch->rawHash]);
                $isDateInRange = $punch->punchTime->toDateString() >= $startDate->toDateString()
                    && $punch->punchTime->toDateString() <= $endDate->toDateString();

                $mapping = $mappings->get($punch->externalUserId);
                $staff = $mapping?->staff;

                if ($isDuplicate) {
                    $mappingStatus = 'duplicate_event';
                    $duplicatePunchesCount++;
                } elseif (!$isDateInRange) {
                    $mappingStatus = 'out_of_range';
                } elseif (!$mapping || !$mapping->is_active) {
                    $mappingStatus = 'unmapped_pin';
                    $unmappedPunchesCount++;
                } elseif (!$staff || !$staff->status) {
                    $mappingStatus = 'inactive_staff';
                    $unmappedPunchesCount++;
                } else {
                    $mappingStatus = 'matched';
                    $matchedPunchesCount++;

                    $groupKey = $staff->id . '_' . $punch->punchTime->toDateString();
                    $dailyPunchesToCommit[$groupKey][] = $punch;
                }

                // Insert into permanent BiometricPunchLog if not already duplicate
                if (!$isDuplicate) {
                    BiometricPunchLog::create([
                        'attendance_import_batch_id' => $batch->id,
                        'attendance_device_id'       => $device->id,
                        'external_user_id'           => $punch->externalUserId,
                        'staff_id'                   => $staff?->id,
                        'punch_time'                 => $punch->punchTime,
                        'punch_date'                 => $punch->punchTime->toDateString(),
                        'punch_time_only'            => $punch->punchTime->toTimeString(),
                        'punch_state'                => $punch->punchState,
                        'verify_mode'                => $punch->verifyMode,
                        'workcode'                   => $punch->workcode,
                        'raw_hash'                   => $punch->rawHash,
                        'raw_payload'                => $punch->rawPayload,
                        'mapping_status'             => $mappingStatus,
                    ]);
                    $newPunchesCount++;
                }
            }

            // 3. Commit to Core Attendances table
            foreach ($dailyPunchesToCommit as $groupKey => $pList) {
                [$staffId, $dateStr] = explode('_', $groupKey);

                // Check admin decision for this record
                $decision = $confirmedStaffDates[$groupKey] ?? 'import';
                if ($decision === 'skip' || $decision === 'keep_manual') {
                    continue;
                }

                $staff = $mappings->first(fn($m) => $m->staff_id == $staffId)?->staff;
                if (!$staff) continue;

                // Chronological sort
                usort($pList, fn($a, $b) => $a->punchTime->timestamp <=> $b->punchTime->timestamp);
                $earliest = $pList[0]->punchTime;
                $latest   = count($pList) > 1 ? $pList[count($pList) - 1]->punchTime : null;

                $clockIn  = $earliest->format('H:i:s');
                $clockOut = $latest ? $latest->format('H:i:s') : null;

                $existingAtt = Attendance::where('staff_id', $staffId)
                    ->whereDate('attendance_date', $dateStr)
                    ->first();

                // If existing record has protected status (leave, holiday, sick), strictly preserve the manual status
                $status = AttendanceCalculationService::determineStatus($staff, $clockIn, $clockOut);
                if ($existingAtt && in_array($existingAtt->status, ['leave', 'holiday', 'sick'])) {
                    $status = $existingAtt->status;
                }

                $hoursWorked = AttendanceCalculationService::calculateHoursWorked($clockIn, $clockOut);

                Attendance::updateOrCreate(
                    ['staff_id' => $staffId, 'attendance_date' => $dateStr],
                    [
                        'status'       => $status,
                        'clock_in'     => $clockIn,
                        'clock_out'    => $clockOut,
                        'hours_worked' => $hoursWorked,
                        'notes'        => 'Imported from ' . $device->device_name . ' (' . $batch->batch_reference . ')',
                        'marked_by'    => $userId,
                    ]
                );

                $importedAttendances++;
            }

            // Update batch counts
            $batch->update([
                'new_punches'          => $newPunchesCount,
                'duplicate_punches'    => $duplicatePunchesCount,
                'matched_punches'      => $matchedPunchesCount,
                'unmapped_punches'     => $unmappedPunchesCount,
                'imported_attendances' => $importedAttendances,
            ]);

            return $batch;
        });
    }
}
