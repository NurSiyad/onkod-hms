<?php

namespace App\Services\AttendanceAdapters;

use Carbon\Carbon;

class NormalizedPunch
{
    public function __construct(
        public string $deviceIdentifier,
        public string $externalUserId,
        public Carbon $punchTime,
        public string $rawHash,
        public string $punchState = 'unknown', // 'in', 'out', 'break_out', 'break_in', 'unknown'
        public ?string $verifyMode = null,
        public ?string $workcode = null,
        public array $rawPayload = []
    ) {}

    public function toArray(): array
    {
        return [
            'device_identifier' => $this->deviceIdentifier,
            'external_user_id'  => $this->externalUserId,
            'punch_time'        => $this->punchTime->toDateTimeString(),
            'punch_date'        => $this->punchTime->toDateString(),
            'punch_time_only'   => $this->punchTime->toTimeString(),
            'raw_hash'          => $this->rawHash,
            'punch_state'       => $this->punchState,
            'verify_mode'       => $this->verifyMode,
            'workcode'          => $this->workcode,
            'raw_payload'       => $this->rawPayload,
        ];
    }
}
