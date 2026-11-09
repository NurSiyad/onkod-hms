<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use App\Models\AttendanceImportBatch;
use App\Services\AttendanceAdapters\AttendanceImportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttendanceImportController extends Controller
{
    public function __construct(
        protected AttendanceImportService $importService
    ) {}

    /**
     * Step 1: Show Import Form (Device selection, File upload, Date range).
     */
    public function index()
    {
        if (!auth()->user()->hasPermission('attendance_import.view')) {
            abort(403, 'Unauthorized action. You do not have permission to view import device data.');
        }

        $devices = AttendanceDevice::where('status', 'active')->orderBy('device_name')->get();
        $recentBatches = AttendanceImportBatch::with('attendanceDevice', 'importedBy')
            ->latest()
            ->limit(10)
            ->get();

        // Defaults: Current month start -> today
        $defaultStartDate = Carbon::now()->startOfMonth()->toDateString();
        $defaultEndDate   = Carbon::now()->toDateString();

        return view('hrm.attendance_import.index', compact(
            'devices',
            'recentBatches',
            'defaultStartDate',
            'defaultEndDate'
        ));
    }

    /**
     * Step 2: Parse uploaded file and show Interactive Preview before committing.
     */
    public function preview(Request $request)
    {
        if (!auth()->user()->hasPermission('attendance_import.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import device data.');
        }

        $request->validate([
            'attendance_device_id' => 'required|exists:attendance_devices,id',
            'attendance_file'      => 'required|file|max:20480', // max 20MB
            'start_date'           => 'required|date',
            'end_date'             => 'required|date|after_or_equal:start_date',
        ]);

        $device = AttendanceDevice::findOrFail($request->attendance_device_id);
        $file = $request->file('attendance_file');
        $startDate = Carbon::parse($request->start_date);
        $endDate   = Carbon::parse($request->end_date);

        // Store file temporarily in session/temp storage for Step 3 confirmation
        $tempPath = $file->store('temp_attendance_imports');

        try {
            $previewData = $this->importService->preview($file, $device, $startDate, $endDate, auth()->id());
        } catch (\Exception $e) {
            Storage::delete($tempPath);
            return back()->withInput()->withErrors(['attendance_file' => $e->getMessage()]);
        }

        // Pass temp file path to preview view
        return view('hrm.attendance_import.preview', array_merge($previewData, [
            'temp_path'  => $tempPath,
            'device_id'  => $device->id,
            'start_date' => $startDate->toDateString(),
            'end_date'   => $endDate->toDateString(),
        ]));
    }

    /**
     * Step 3: Confirm and Commit imported records into Core Attendances and Raw Punch Logs.
     */
    public function confirm(Request $request)
    {
        if (!auth()->user()->hasPermission('attendance_import.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import device data.');
        }
        $request->validate([
            'attendance_device_id' => 'required|exists:attendance_devices,id',
            'temp_path'            => 'required|string',
            'start_date'           => 'required|date',
            'end_date'             => 'required|date|after_or_equal:start_date',
            'decisions'            => 'nullable|array', // key: staffId_date => decision
        ]);

        if (!Storage::exists($request->temp_path)) {
            return redirect()->route('attendance.import.index')
                ->with('error', 'Import session expired. Please upload the file again.');
        }

        $fullPath = Storage::path($request->temp_path);
        $file = new \Illuminate\Http\UploadedFile(
            $fullPath,
            basename($request->temp_path),
            mime_content_type($fullPath),
            null,
            true // test mode to accept local path
        );

        $device = AttendanceDevice::findOrFail($request->attendance_device_id);
        $startDate = Carbon::parse($request->start_date);
        $endDate   = Carbon::parse($request->end_date);
        $decisions = $request->decisions ?? [];

        try {
            $batch = $this->importService->commit(
                $file,
                $device,
                $startDate,
                $endDate,
                $decisions,
                auth()->id()
            );
        } catch (\Exception $e) {
            Storage::delete($request->temp_path);
            return redirect()->route('attendance.import.index')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }

        // Clean up temporary file
        Storage::delete($request->temp_path);

        return redirect()->route('attendance.import.index')->with(
            'success',
            "Attendance Import Complete ({$batch->batch_reference}): " .
            "{$batch->imported_attendances} daily attendance records created/updated, " .
            "{$batch->new_punches} raw punches logged, {$batch->duplicate_punches} duplicates skipped."
        );
    }
}
