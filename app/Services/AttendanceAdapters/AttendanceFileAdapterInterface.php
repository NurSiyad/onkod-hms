<?php

namespace App\Services\AttendanceAdapters;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

interface AttendanceFileAdapterInterface
{
    /**
     * Determine if this adapter can parse the given uploaded file.
     */
    public function canParse(UploadedFile $file): bool;

    /**
     * Extract or guess device identifier from the file if present (e.g. filename).
     */
    public function extractDeviceIdentifier(UploadedFile $file): ?string;

    /**
     * Parse the file into a Collection of NormalizedPunch instances.
     * Throws an exception or logs malformed rows gracefully.
     *
     * @param UploadedFile $file
     * @param string $fallbackDeviceIdentifier
     * @return Collection<int, NormalizedPunch>
     */
    public function parse(UploadedFile $file, string $fallbackDeviceIdentifier): Collection;
}
