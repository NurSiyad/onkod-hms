<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LabReport;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Models\LabTest;

class LabReportController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = LabReport::with(['bill', 'patient', 'staff.user', 'technician', 'labTest', 'labTests']);

        if ($user->isDoctor()) {
            $query->whereHas('staff', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        } elseif ($user->isLabTechnician()) {
            $query->where('is_released', true);
        }

        $reports = $query->latest()->get();
        return view('lab_reports.index', compact('reports'));
    }

    public function create()
    {
        $patients = Patient::get();
        $doctorSlugs = \App\Models\Role::slugsForSystemRole('doctor');
        $doctors = Staff::with('user')
            ->where(function ($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhereHas('user', fn($uq) => $uq->whereIn('role', $doctorSlugs));
            })
            ->where('status', 1)
            ->get();
        $labTests = LabTest::where('status', true)->orderBy('name')->get();
        return view('lab_reports.create', compact('patients', 'doctors', 'labTests'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'staff_id' => 'nullable|exists:staff,id',
            'lab_test_ids' => 'required|array|min:1',
            'lab_test_ids.*' => 'required|exists:lab_tests,id',
            'test_date' => 'required|date',
            'result_summary' => 'nullable|string',
            'status' => 'nullable|in:pending,completed',
            'report_file' => 'nullable|file|mimes:pdf,jpg,png,jpeg|max:2048',
        ]);

        $filePath = null;
        if ($request->hasFile('report_file')) {
            $filePath = $request->file('report_file')->store('lab_reports', 'public');
        }

        $labReport = LabReport::create([
            'patient_id' => $request->patient_id,
            'staff_id' => $request->staff_id ?: null,
            'lab_test_id' => $request->lab_test_ids[0],
            'test_date' => $request->test_date,
            'result_summary' => $request->result_summary,
            'status' => $request->input('status', 'pending') ?: 'pending',
            'is_released' => false,
            'released_at' => null,
            'released_by' => null,
            'report_file' => $filePath,
            'created_by' => auth()->id(),
        ]);

        $labReport->labTests()->sync($request->lab_test_ids);

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('lab_reports.show', ['lab_report' => $labReport->id, 'print' => 'true'])->with('success', 'Lab report added successfully.');
        }

        return redirect()->route('lab_reports.index')->with('success', 'Lab report added successfully.');
    }

    public function show(LabReport $labReport)
    {
        // A3-guard: Lab Technicians cannot view unreleased requests via direct URL
        if (auth()->user()->isLabTechnician() && !$labReport->is_released) {
            abort(403, 'This laboratory request has not been released by Reception and is not yet available for lab processing.');
        }
        $labReport->load(['patient', 'staff.user', 'technician', 'labTest', 'labTests', 'componentResults']);
        return view('lab_reports.show', compact('labReport'));
    }

    public function edit(LabReport $labReport)
    {
        // A3-guard: Lab Technicians cannot edit unreleased requests
        if (auth()->user()->isLabTechnician() && !$labReport->is_released) {
            abort(403, 'This laboratory request has not been released by Reception.');
        }
        $patients = Patient::get();
        $doctorSlugs = \App\Models\Role::slugsForSystemRole('doctor');
        $doctors = Staff::with('user')
            ->where(function ($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhereHas('user', fn($uq) => $uq->whereIn('role', $doctorSlugs));
            })
            ->where('status', 1)
            ->get();
        
        $attachedTestIds = $labReport->labTests->pluck('id')->toArray();
        $labTests = LabTest::where('status', true)->orWhereIn('id', $attachedTestIds)->orderBy('name')->get();
        
        return view('lab_reports.edit', compact('labReport', 'patients', 'doctors', 'labTests', 'attachedTestIds'));
    }

    public function update(Request $request, LabReport $labReport)
    {
        // A3-guard: Lab Technicians cannot update unreleased requests
        if (auth()->user()->isLabTechnician() && !$labReport->is_released) {
            abort(403, 'This laboratory request has not been released by Reception.');
        }

        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'staff_id' => 'nullable|exists:staff,id',
            'lab_test_ids' => 'required|array|min:1',
            'lab_test_ids.*' => 'required|exists:lab_tests,id',
            'test_date' => 'required|date',
            'result_summary' => 'nullable|string',
            'status' => 'nullable|in:pending,completed',
            'report_file' => 'nullable|file|mimes:pdf,jpg,png,jpeg|max:2048',
        ]);

        $data = $request->only(['patient_id', 'staff_id', 'test_date', 'result_summary']);
        $data['status'] = $labReport->status;
        $data['lab_test_id'] = $request->lab_test_ids[0];

        if ($request->hasFile('report_file')) {
            $filePath = $request->file('report_file')->store('lab_reports', 'public');
            $data['report_file'] = $filePath;
        }

        $labReport->update($data);
        $labReport->labTests()->sync($request->lab_test_ids);

        return redirect()->route('lab_reports.show', $labReport->id)->with('success', 'Lab report updated successfully.');
    }

    public function destroy(LabReport $labReport)
    {
        // Fix D: Prevent hard-deletion from silently cascade-erasing finalized clinical component results.
        // If the report has any saved component results (structured test), use the Archivable archive()
        // workflow rather than a hard DELETE so that the lab_report_component_results rows survive.
        // Reports without structured component results (legacy single-result) are archived the same way
        // for consistency. Physical deletion is only allowed for reports that have never been completed
        // and carry no component result rows.
        $hasComponentResults = $labReport->componentResults()->exists();
        $isCompleted         = $labReport->status === 'completed';

        if ($hasComponentResults || $isCompleted) {
            // Archive instead of hard-delete so cascading FK does not wipe clinical data.
            $labReport->archive();
            return redirect()->route('lab_reports.index')
                ->with('success', 'Lab report archived. Clinical results have been retained.');
        }

        // Pending reports with no component results may be hard-deleted safely.
        $labReport->delete();
        return redirect()->route('lab_reports.index')
            ->with('success', 'Lab report deleted successfully.');
    }

    public function storeAjax(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'staff_id' => 'nullable|exists:staff,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'lab_test_ids' => 'required|array|min:1',
            'lab_test_ids.*' => 'required|exists:lab_tests,id',
            'test_date' => 'required|date',
            'result_summary' => 'nullable|string',
            'doctor_notes' => 'nullable|string',
            'status' => 'required|in:pending,completed',
            'report_file' => 'nullable|file|mimes:pdf,jpg,png,jpeg|max:2048',
        ]);

        $filePath = null;
        if ($request->hasFile('report_file')) {
            $filePath = $request->file('report_file')->store('lab_reports', 'public');
        }

        $isDoctor = auth()->user()->isDoctor();

        $labReport = LabReport::create([
            'patient_id' => $request->patient_id,
            'staff_id' => $request->staff_id ?: null,
            'appointment_id' => $request->appointment_id ?: null,
            'lab_test_id' => $request->lab_test_ids[0],
            'test_date' => $request->test_date,
            'result_summary' => $request->result_summary,
            'doctor_notes' => $isDoctor ? $request->doctor_notes : null,
            'status' => $request->status,
            'is_released' => false,
            'released_at' => null,
            'released_by' => null,
            'report_file' => $filePath,
            'created_by' => auth()->id(),
        ]);

        $labReport->labTests()->sync($request->lab_test_ids);

        return response()->json([
            'success'       => true,
            'message'       => 'Lab report added successfully.',
            'lab_report_id' => $labReport->id,
        ]);
    }

    public function getResults(LabReport $labReport)
    {
        // A3-guard: Lab Technicians cannot access unreleased request results
        if (auth()->user()->isLabTechnician() && !$labReport->is_released) {
            return response()->json([
                'success' => false,
                'message' => 'This laboratory request has not been released by Reception.'
            ], 403);
        }

        $labReport->load(['patient', 'staff.user', 'staff.department', 'labTests.components', 'componentResults']);
        
        $age = $labReport->patient->dob ? \Carbon\Carbon::parse($labReport->patient->dob)->age : 'N/A';
        
        return response()->json([
            'patient_id' => $labReport->patient->id,
            'patient_name' => $labReport->patient->full_name,
            'gender' => ucfirst($labReport->patient->gender),
            'age' => $age,
            'phone' => $labReport->patient->phone ?? 'N/A',
            
            'request_number' => 'LR-' . str_pad($labReport->id, 5, '0', STR_PAD_LEFT),
            'date' => $labReport->test_date ? $labReport->test_date : '',
            'doctor' => $labReport->staff ? $labReport->staff->full_name : 'N/A',
            'department' => $labReport->staff && $labReport->staff->department ? $labReport->staff->department->name : 'N/A',
            
            'conclusion' => $labReport->conclusion,
            'recommendation' => $labReport->recommendation,
            'result_summary' => $labReport->result_summary,
            'doctor_notes' => $labReport->doctor_notes,
            'report_file_url' => $labReport->report_file ? \Illuminate\Support\Facades\Storage::disk('public')->url($labReport->report_file) : null,
            
            'tests' => $labReport->labTests->map(function ($test) use ($labReport) {
                $savedCompResults = $labReport->componentResults->where('lab_test_id', $test->id);
                $hasComponents = $test->components->isNotEmpty() || $savedCompResults->isNotEmpty();

                $componentsData = [];
                if ($hasComponents) {
                    // Gather master components
                    $masterComps = $test->components;

                    // Load explicitly inactive sections for this test (lowercase map for fast lookup)
                    $inactiveSectionsMap = \App\Models\LabTestSection::where('lab_test_id', $test->id)
                        ->where('is_active', false)
                        ->pluck('name')
                        ->map(fn($n) => strtolower(trim($n)))
                        ->flip()
                        ->toArray();

                    foreach ($masterComps as $comp) {
                        $saved = $savedCompResults->firstWhere('component_id', $comp->id);

                        // Determine if component belongs to an explicitly inactive section
                        $compSecName = ($comp->section !== null && trim($comp->section) !== '')
                            ? strtolower(trim($comp->section))
                            : null;
                        $isSectionInactive = ($compSecName !== null) && isset($inactiveSectionsMap[$compSecName]);

                        // Requirement 5 & Lifecycle Rule: Inactive parameters and parameters under inactive
                        // sections must not appear in result entry unless a saved result already exists
                        if ((!$comp->is_active || $isSectionInactive) && !$saved) {
                            continue;
                        }

                        // Fix B: When a saved result already exists, use its frozen snapshot metadata
                        // (name, unit, normal_range, field_type, section) so that reopening the modal does NOT
                        // display current master-catalog values in place of historical ones.
                        // For components without a saved result yet, fall back to the current master.
                        $displayName   = $saved ? $saved->component_name : $comp->name;
                        $displayUnit   = $saved ? $saved->unit           : $comp->unit;
                        $displayRange  = $saved ? $saved->normal_range   : $comp->normal_range;
                        $displayType   = $saved ? $saved->field_type     : $comp->field_type;
                        $displaySec    = $saved ? $saved->section        : $comp->section;

                        // Options are always taken from the master component so the UI can build
                        // the correct dropdown even when the snapshot predates an option rename.
                        $displayOptions = $comp->options ?: ($comp->field_type === 'boolean_pos_neg'
                            ? ['Negative', 'Positive', 'Equivocal']
                            : []);

                        $componentsData[] = [
                            'id'           => $comp->id,
                            'name'         => $displayName,
                            'section'      => $displaySec,
                            'code'         => $comp->code,
                            'field_type'   => $displayType,
                            'unit'         => $displayUnit,
                            'normal_range' => $displayRange,
                            'min_value'    => $comp->min_value,
                            'max_value'    => $comp->max_value,
                            'options'      => $displayOptions,
                            'is_required'  => $comp->is_required,
                            'is_active'    => $comp->is_active,
                            'sort_order'   => $comp->sort_order,
                            'result_value' => $saved ? $saved->result_value : '',
                            'remarks'      => $saved ? $saved->remarks : '',
                            'interpretation' => $saved ? $saved->interpretation : '',
                        ];
                    }

                    // Check if there are historical results for components that were deleted or unlinked
                    $masterCompIds = $masterComps->pluck('id')->toArray();
                    foreach ($savedCompResults as $orphanedResult) {
                        if (!in_array($orphanedResult->component_id, $masterCompIds)) {
                            $componentsData[] = [
                                'id'           => $orphanedResult->component_id ?: ('hist_' . $orphanedResult->id),
                                'name'         => $orphanedResult->component_name . ' (Historical)',
                                'section'      => $orphanedResult->section,
                                'code'         => $orphanedResult->component_code,
                                'field_type'   => $orphanedResult->field_type,
                                'unit'         => $orphanedResult->unit,
                                'normal_range' => $orphanedResult->normal_range,
                                'options'      => [],
                                'is_required'  => false,
                                'is_active'    => false,
                                'sort_order'   => $orphanedResult->sort_order ?? 0,
                                'result_value' => $orphanedResult->result_value,
                                'remarks'      => $orphanedResult->remarks,
                                'interpretation' => $orphanedResult->interpretation,
                            ];
                        }
                    }

                    // Section Ordering Requirements:
                    // 1. Group parameters belonging to the same section together.
                    // 2. Order sections by explicit lab_test_sections.sort_order (fallback: min param sort_order).
                    // 3. Order parameters within each section by sort_order ASC, then id ASC.
                    // 4. NULL/empty-section parameters always appear last.
                    if (!empty($componentsData)) {
                        $grouped = [];
                        foreach ($componentsData as $item) {
                            $secKey = ($item['section'] !== null && trim($item['section']) !== '')
                                ? trim($item['section'])
                                : '__NO_SECTION__';
                            $grouped[$secKey][] = $item;
                        }

                        // Load explicit section sort_orders from the catalog for this test.
                        $catalogSections = \App\Models\LabTestSection::where('lab_test_id', $test->id)
                            ->pluck('sort_order', 'name'); // keyed by section name

                        $sectionMeta = [];
                        foreach ($grouped as $secKey => $items) {
                            if ($secKey === '__NO_SECTION__') {
                                $sectionMeta[$secKey] = PHP_INT_MAX; // unsectioned always last
                            } elseif (isset($catalogSections[$secKey])) {
                                $sectionMeta[$secKey] = (int) $catalogSections[$secKey]; // explicit sort_order
                            } else {
                                $sectionMeta[$secKey] = min(array_column($items, 'sort_order')); // fallback
                            }
                        }

                        uksort($grouped, function ($a, $b) use ($sectionMeta) {
                            if ($sectionMeta[$a] === $sectionMeta[$b]) {
                                return strcmp($a, $b);
                            }
                            return ($sectionMeta[$a] < $sectionMeta[$b]) ? -1 : 1;
                        });

                        $sortedComponents = [];
                        foreach ($grouped as $secKey => $items) {
                            usort($items, function ($a, $b) {
                                if ($a['sort_order'] === $b['sort_order']) {
                                    return ($a['id'] <=> $b['id']);
                                }
                                return ($a['sort_order'] < $b['sort_order']) ? -1 : 1;
                            });
                            foreach ($items as $sortedItem) {
                                $sortedComponents[] = $sortedItem;
                            }
                        }
                        $componentsData = $sortedComponents;
                    }
                }

                $legacyNormalRange = $test->pivot->normal_range ?? '';
                if ($legacyNormalRange === '' || $legacyNormalRange === null) {
                    // Pre-populate with the latest valid saved range for this test across reports if available.
                    // Orders by clinical report date (test_date DESC), then by pivot id DESC for deterministic tiebreaking.
                    $latestPivotRange = \Illuminate\Support\Facades\DB::table('lab_report_test')
                        ->join('lab_reports', 'lab_reports.id', '=', 'lab_report_test.lab_report_id')
                        ->where('lab_report_test.lab_test_id', $test->id)
                        ->whereNotNull('lab_report_test.normal_range')
                        ->where('lab_report_test.normal_range', '!=', '')
                        ->where(function ($q) {
                            $q->where('lab_reports.is_archived', false)
                              ->orWhereNull('lab_reports.is_archived');
                        })
                        ->orderByDesc('lab_reports.test_date')
                        ->orderByDesc('lab_report_test.id')
                        ->value('lab_report_test.normal_range');
                    if ($latestPivotRange !== null && $latestPivotRange !== '') {
                        $legacyNormalRange = $latestPivotRange;
                    }
                }

                return [
                    'id'             => $test->id,
                    'name'           => $test->name,
                    'category'       => $test->category,
                    'has_components' => !empty($componentsData),
                    'components'     => $componentsData,
                    'result_value'   => $test->pivot->result_value ?? '',
                    'normal_range'   => $legacyNormalRange,
                    'remarks'        => $test->pivot->remarks ?? '',
                    'interpretation' => $test->pivot->interpretation ?? '',
                ];
            }),
        ]);
    }

    public function storeResults(Request $request, LabReport $labReport)
    {
        // Enforce Request Release check: Lab technicians cannot enter results for unreleased requests
        if (!$labReport->is_released) {
            return response()->json([
                'success' => false,
                'message' => 'Laboratory request has not been released by Reception. Result entry is blocked until released.'
            ], 403);
        }

        // Enforce Lab Result/Summary permission server-side (#14)
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_reports.result')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to enter/submit Lab Results.'
            ], 403);
        }

        $request->validate([
            'tests'          => 'nullable|array',
            'components'     => 'nullable|array',
            'conclusion'     => 'nullable|string',
            'recommendation' => 'nullable|string',
            'result_summary' => 'nullable|string',
            'doctor_notes'   => 'nullable|string',
            'report_file'    => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf,doc,docx,zip,txt|max:10240',
        ]);

        // ── Phase 3A.1: Two-pass atomic validation ────────────────────────
        // Pass 1: validate ALL submitted components across ALL tests before
        // opening a write transaction.  If any component fails an ownership,
        // required-field, or field-type check we return 422 immediately — no
        // DB write has occurred yet, so there is nothing to roll back and no
        // partial save can exist.
        //
        // Pass 2 (inside DB::transaction): persist only the pre-validated
        // data.  Because every component already passed validation, no early
        // return is needed from inside the closure, eliminating the
        // savepoint-commit partial-save window that existed when return
        // response()->json(422) was issued mid-closure.
        // ─────────────────────────────────────────────────────────────────

        // Pre-load relationships once so both passes share the same data.
        $labReport->load('labTests.components');

        // $validatedComponents[testId][compId] = ['resVal'=>..., 'remarks'=>..., 'interp'=>..., 'comp'=>LabTestComponent]
        // $validatedLegacy[testId]             = ['result_value'=>..., ...]
        $validatedComponents = [];
        $validatedLegacy     = [];

        // ── Pass 1: full validation, zero writes ──────────────────────────
        foreach ($labReport->labTests as $test) {
            $hasSubmittedComponents  = $request->has("components.{$test->id}");
            $hasConfiguredComponents = $test->components->isNotEmpty();

            if ($hasSubmittedComponents || $hasConfiguredComponents) {
                $submittedComps = $request->input("components.{$test->id}", []);

                // Load explicitly inactive sections map for this test
                $inactiveSectionsMap = \App\Models\LabTestSection::where('lab_test_id', $test->id)
                    ->where('is_active', false)
                    ->pluck('name')
                    ->map(fn($n) => strtolower(trim($n)))
                    ->flip()
                    ->toArray();

                // Required-field check (iterates active master components not in inactive sections)
                foreach ($test->components->where('is_active', true) as $comp) {
                    $compSec = ($comp->section !== null && trim($comp->section) !== '') ? strtolower(trim($comp->section)) : null;
                    $isSecInactive = ($compSec !== null) && isset($inactiveSectionsMap[$compSec]);
                    if ($isSecInactive) {
                        // Skip required-field enforcement for components belonging to inactive sections
                        continue;
                    }

                    $compVal = isset($submittedComps[$comp->id]['result_value'])
                        ? trim((string)$submittedComps[$comp->id]['result_value'])
                        : '';

                    if ($comp->is_required && $compVal === '') {
                        return response()->json([
                            'success' => false,
                            'message' => "Field '{$comp->name}' under test '{$test->name}' is mandatory and cannot be empty.",
                        ], 422);
                    }
                }

                // Ownership, section status, and field-type validation (iterates submitted components)
                foreach ($submittedComps as $compId => $compData) {
                    $comp = \App\Models\LabTestComponent::find($compId);

                    // Fix C-A: Ownership validation — reject components that do not belong
                    // to the test currently being processed. A client cannot inject results
                    // for a Urinalysis parameter under a CBC order, etc.
                    if (!$comp || (int)$comp->lab_test_id !== (int)$test->id) {
                        return response()->json([
                            'success' => false,
                            'message' => "Invalid component ID {$compId} for test '{$test->name}'. Submission rejected.",
                        ], 422);
                    }

                    // Section status validation: reject submission for explicitly inactive section UNLESS
                    // this report already has a saved result for it (preserving corrections).
                    $compSec = ($comp->section !== null && trim($comp->section) !== '') ? strtolower(trim($comp->section)) : null;
                    $isSecInactive = ($compSec !== null) && isset($inactiveSectionsMap[$compSec]);
                    $hasSavedResult = $labReport->componentResults->contains(function ($r) use ($comp) {
                        return (int)$r->component_id === (int)$comp->id;
                    });

                    if ($isSecInactive && !$hasSavedResult) {
                        return response()->json([
                            'success' => false,
                            'message' => "Parameter '{$comp->name}' belongs to an inactive Sub-Test Section and cannot receive new results.",
                        ], 422);
                    }

                    $resVal     = isset($compData['result_value']) ? trim((string)$compData['result_value']) : null;
                    $normRange  = isset($compData['normal_range']) ? trim((string)$compData['normal_range']) : null;
                    $hasRemarks = array_key_exists('remarks', $compData);
                    $remarks    = $hasRemarks ? trim((string)$compData['remarks']) : null;
                    $hasInterp  = array_key_exists('interpretation', $compData);
                    $interp     = $hasInterp ? trim((string)$compData['interpretation']) : null;

                    if ($normRange !== null && mb_strlen($normRange) > 255) {
                        return response()->json([
                            'success' => false,
                            'message' => "Normal range for '{$comp->name}' must not exceed 255 characters.",
                        ], 422);
                    }

                    // Fix C-B: Field-type validation — validate the submitted value against
                    // the component's stored configuration. Use the master component definition
                    // for type/options (it governs what values are permissible) while keeping
                    // the snapshot's historical label/unit/range untouched.
                    if ($resVal !== null && $resVal !== '') {
                        switch ($comp->field_type) {
                            case 'numeric':
                                if (!is_numeric($resVal)) {
                                    return response()->json([
                                        'success' => false,
                                        'message' => "Value for '{$comp->name}' must be a number (received: '{$resVal}').",
                                    ], 422);
                                }
                                // Validate configured bounds with decimal precision
                                if ($comp->min_value !== null && (float)$resVal < (float)$comp->min_value) {
                                    return response()->json([
                                        'success' => false,
                                        'message' => "Value for '{$comp->name}' is below the minimum allowed ({$comp->min_value}).",
                                    ], 422);
                                }
                                if ($comp->max_value !== null && (float)$resVal > (float)$comp->max_value) {
                                    return response()->json([
                                        'success' => false,
                                        'message' => "Value for '{$comp->name}' exceeds the maximum allowed ({$comp->max_value}).",
                                    ], 422);
                                }
                                break;

                            case 'text':
                                if (mb_strlen($resVal) > 500) {
                                    return response()->json([
                                        'success' => false,
                                        'message' => "Value for '{$comp->name}' must not exceed 500 characters.",
                                    ], 422);
                                }
                                break;

                            case 'textarea':
                                if (mb_strlen($resVal) > 5000) {
                                    return response()->json([
                                        'success' => false,
                                        'message' => "Value for '{$comp->name}' must not exceed 5000 characters.",
                                    ], 422);
                                }
                                break;

                            case 'select':
                            case 'boolean_pos_neg':
                                // $comp->options is cast as 'array' in the model but the underlying
                                // column is longtext. Defensively decode if a raw JSON string is returned
                                // (can happen when options were stored via json_encode() directly).
                                $rawOptions = $comp->options;
                                if (is_string($rawOptions)) {
                                    $rawOptions = json_decode($rawOptions, true) ?: [];
                                }
                                $permittedOptions = is_array($rawOptions) ? $rawOptions : [];
                                if (!empty($permittedOptions) && !in_array($resVal, $permittedOptions, true)) {
                                    return response()->json([
                                        'success' => false,
                                        'message' => "Value '{$resVal}' is not a permitted option for '{$comp->name}'.",
                                    ], 422);
                                }
                                break;

                            default:
                                // Unsupported field type — reject rather than silently accept.
                                return response()->json([
                                    'success' => false,
                                    'message' => "Unsupported field type '{$comp->field_type}' for component '{$comp->name}'.",
                                ], 422);
                        }
                    }

                    // Accumulate validated payload (comp model retained to avoid re-query in Pass 2)
                    $validatedComponents[$test->id][$compId] = [
                        'comp'       => $comp,
                        'resVal'     => $resVal,
                        'normRange'  => $normRange,
                        'hasRemarks' => $hasRemarks,
                        'remarks'    => $remarks,
                        'hasInterp'  => $hasInterp,
                        'interp'     => $interp,
                    ];
                }

                // Mark this test as component-type for Pass 2
                if (!isset($validatedComponents[$test->id])) {
                    $validatedComponents[$test->id] = [];
                }
            } else {
                // Test without components: capture legacy pivot data for Pass 2
                $testData = $request->input("tests.{$test->id}", []);
                $legacyRange = isset($testData['normal_range']) ? trim((string)$testData['normal_range']) : null;
                if ($legacyRange !== null && mb_strlen($legacyRange) > 255) {
                    return response()->json([
                        'success' => false,
                        'message' => "Normal range for test '{$test->name}' must not exceed 255 characters.",
                    ], 422);
                }

                $legacyPayload = [
                    'result_value' => $testData['result_value'] ?? null,
                    'normal_range' => $legacyRange,
                ];

                if (array_key_exists('remarks', $testData)) {
                    $legacyPayload['remarks'] = $testData['remarks'];
                }
                if (array_key_exists('interpretation', $testData)) {
                    $legacyPayload['interpretation'] = $testData['interpretation'];
                }
                $validatedLegacy[$test->id] = $legacyPayload;
            }
        }
        // ── End Pass 1.  All validation passed.  No DB writes have occurred. ──

        // ── Pass 2: persist inside a single transaction ───────────────────
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $labReport, $validatedComponents, $validatedLegacy) {
            $isAlreadyCompleted = ($labReport->status === 'completed');
            $syncLegacyData = [];

            // Persist component results (structured tests)
            foreach ($validatedComponents as $testId => $comps) {
                foreach ($comps as $compId => $entry) {
                    $comp       = $entry['comp'];
                    $resVal     = $entry['resVal'];
                    $normRange  = $entry['normRange'];
                    $hasRemarks = $entry['hasRemarks'];
                    $remarks    = $entry['remarks'];
                    $hasInterp  = $entry['hasInterp'];
                    $interp     = $entry['interp'];

                    // Fix A: Snapshot immutability — look up any existing result row for this
                    // specific (report, test, component) triple BEFORE calling updateOrCreate.
                    $existingResult = \App\Models\LabReportComponentResult::where([
                        'lab_report_id' => $labReport->id,
                        'lab_test_id'   => $testId,
                        'component_id'  => $compId,
                    ])->first();

                    if ($existingResult) {
                        // Row already exists: update clinical data.
                        // On completed reports, historical snapshot metadata (normal_range, section, etc.) is FROZEN.
                        $updateData = [
                            'result_value' => $resVal,
                        ];
                        if (!$isAlreadyCompleted) {
                            if ($normRange !== null) {
                                $updateData['normal_range'] = $normRange;
                            }
                            $updateData['section'] = $comp->section;
                        }
                        // Only overwrite remarks/interpretation if explicitly submitted in payload
                        if ($hasRemarks) {
                            $updateData['remarks'] = $remarks;
                        }
                        if ($hasInterp) {
                            $updateData['interpretation'] = $interp;
                        }
                        $existingResult->update($updateData);
                    } else {
                        // Brand-new result: capture current master metadata as the snapshot,
                        // using submitted normal_range if present or master fallback.
                        $effectiveRange = ($normRange !== null) ? $normRange : $comp->normal_range;

                        \App\Models\LabReportComponentResult::create([
                            'lab_report_id'  => $labReport->id,
                            'lab_test_id'    => $testId,
                            'component_id'   => $compId,
                            'component_name' => $comp->name,
                            'component_code' => $comp->code,
                            'section'        => $comp->section,
                            'field_type'     => $comp->field_type,
                            'unit'           => $comp->unit,
                            'normal_range'   => $effectiveRange,
                            'result_value'   => $resVal,
                            'remarks'        => $hasRemarks ? $remarks : null,
                            'interpretation' => $hasInterp ? $interp : null,
                            'sort_order'     => $comp->sort_order,
                        ]);
                    }

                    // Requirement B: Remember the newly entered Normal Range as the latest default for future reports
                    // Only reports being completed for the first time update the master catalog default;
                    // resaving an already completed historical report must NOT alter master catalog defaults.
                    if (!$isAlreadyCompleted && $normRange !== null && $normRange !== '' && $normRange !== $comp->normal_range) {
                        $comp->update(['normal_range' => $normRange]);
                    }
                }

                // For tests with components, do not store duplicate text in the legacy pivot column
                $syncLegacyData[$testId] = [
                    'result_value'   => null,
                    'normal_range'   => null,
                    'remarks'        => null,
                    'interpretation' => null,
                ];
            }

            // Persist legacy pivot data (tests without components)
            foreach ($validatedLegacy as $testId => $pivotData) {
                if ($isAlreadyCompleted) {
                    $existingPivot = \Illuminate\Support\Facades\DB::table('lab_report_test')
                        ->where('lab_report_id', $labReport->id)
                        ->where('lab_test_id', $testId)
                        ->first();
                    if ($existingPivot) {
                        // Completed report protection: preserve existing historical normal_range snapshot!
                        $pivotData['normal_range'] = $existingPivot->normal_range;
                    }
                }
                $syncLegacyData[$testId] = $pivotData;
            }

            if (!empty($syncLegacyData)) {
                $labReport->labTests()->syncWithoutDetaching($syncLegacyData);
            }

            $updateData = [
                'conclusion'     => $request->conclusion,
                'recommendation' => $request->recommendation,
                'status'         => 'completed',
                'created_by'     => auth()->id(), // Track actual technician who submitted results
            ];

            // Only lab technicians (non-Doctors) may update the result_summary
            if (!auth()->user()->isDoctor()) {
                $updateData['result_summary'] = $request->result_summary;
            }

            // Handle file upload
            if ($request->hasFile('report_file')) {
                if ($labReport->report_file) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($labReport->report_file);
                }
                $updateData['report_file'] = $request->file('report_file')->store('lab_reports', 'public');
            }

            // Only doctors can update doctor_notes
            if (auth()->user()->isDoctor() && $request->filled('doctor_notes')) {
                $updateData['doctor_notes'] = $request->doctor_notes;
            } elseif (auth()->user()->isDoctor() && $request->has('doctor_notes')) {
                $updateData['doctor_notes'] = $request->doctor_notes;
            }

            $labReport->update($updateData);

            return response()->json([
                'success'       => true,
                'message'       => 'Lab results saved successfully.',
                'lab_report_id' => $labReport->id,
            ]);
        });
    }

    /**
     * Release a laboratory request to the laboratory.
     * Initiated by Receptionist or Admin. Payment is NOT required to release.
     */
    public function release(Request $request, LabReport $labReport)
    {
        $user = auth()->user();

        // Doctors and Lab Technicians cannot release
        if ($user->isDoctor() && !$user->isAdmin()) {
            abort(403, 'Doctors cannot release laboratory requests to the lab.');
        }
        if ($user->isLabTechnician() && !$user->isAdmin()) {
            abort(403, 'Lab Technicians cannot release laboratory requests to the lab.');
        }

        // Only Receptionists and Admins can release
        $isReceptionOrAdmin = $user->isRootAdmin() || $user->isAdmin() || in_array($user->role, ['receptionist', 'admin', 'super_admin', 'root_admin']);
        if (!$isReceptionOrAdmin) {
            abort(403, 'Unauthorized. Only Receptionists and Administrators can release laboratory requests.');
        }

        // Bill validation: Require a valid corresponding bill before release
        $billId = $request->filled('bill_id') ? (int) $request->bill_id : (int) $labReport->bill_id;

        if (!$billId) {
            $errorMessage = 'Cannot release laboratory request: A corresponding patient bill must be created before release.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422);
            }
            return redirect()->back()->with('error', $errorMessage);
        }

        $bill = \App\Models\Bill::find($billId);
        if (!$bill) {
            $errorMessage = 'Cannot release laboratory request: The specified bill does not exist.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422);
            }
            return redirect()->back()->with('error', $errorMessage);
        }

        // Mismatched patient validation
        if ((int)$bill->patient_id !== (int)$labReport->patient_id) {
            $errorMessage = 'Cannot release laboratory request: Bill #' . $bill->bill_number . ' belongs to a different patient.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422);
            }
            return redirect()->back()->with('error', $errorMessage);
        }

        // Do not allow caller to replace existing valid bill association with an unrelated bill
        if ($labReport->bill_id && (int)$labReport->bill_id !== (int)$bill->id) {
            $existingBill = \App\Models\Bill::find($labReport->bill_id);
            if ($existingBill && (int)$existingBill->patient_id === (int)$labReport->patient_id) {
                $errorMessage = 'Cannot replace existing bill association #' . $existingBill->bill_number . ' with a different bill.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errorMessage], 422);
                }
                return redirect()->back()->with('error', $errorMessage);
            }
        }

        // Verify that the bill actually covers or is linked to the relevant Lab Request
        $isLinked = ((int)$labReport->bill_id === (int)$bill->id) || $bill->labReports()->where('id', $labReport->id)->exists();
        if (!$isLinked && !empty($bill->notes)) {
            $decoded = json_decode($bill->notes, true);
            if (is_array($decoded) && !empty($decoded['items'])) {
                foreach ($decoded['items'] as $it) {
                    if ((isset($it['lab_report_id']) && (int)$it['lab_report_id'] === (int)$labReport->id) ||
                        (isset($it['type']) && $it['type'] === 'lab' && isset($it['id']) && (int)$it['id'] === (int)$labReport->id)) {
                        $isLinked = true;
                        break;
                    }
                }
            }
        }

        if (!$isLinked) {
            $errorMessage = 'Cannot release laboratory request: Bill #' . $bill->bill_number . ' is not associated with this specific lab request.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422);
            }
            return redirect()->back()->with('error', $errorMessage);
        }

        // Link and release (Note: payment_status is NOT restricted; unpaid/partial bills are valid)
        $labReport->update([
            'is_released' => true,
            'released_at' => now(),
            'released_by' => $user->id,
            'bill_id'     => $bill->id,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Laboratory request has been released to the Lab.',
                'lab_report_id' => $labReport->id,
            ]);
        }

        return redirect()->back()->with('success', 'Laboratory request has been released to the Lab.');
    }
}
