<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\LabTestSection;
use App\Models\LabReportComponentResult;
use App\Services\IdReuseService;
use Illuminate\Support\Facades\DB;

class LabTestComponentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(LabTest $labTest)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasAnyPermission('lab_tests.view', 'lab_tests.edit', 'lab_tests.create')) {
            abort(403, 'Unauthorized action.');
        }

        $labTest->load('testCategory');

        // Load sections ordered by sort_order ASC, id ASC — used for dropdown + display
        $sections = $labTest->sections()->get();

        // Load components; we'll group them server-side for the hierarchy view
        $components = $labTest->components()
            ->withCount('patientResults')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Build grouped hierarchy for display:
        // Sections ordered by lab_test_sections.sort_order ASC, id ASC
        // Parameters within each section ordered by sort_order ASC, id ASC
        // Unsectioned parameters placed last in a '__NO_SECTION__' group
        $sectionedGroups = [];

        // Map of canonical section name → section record for display info
        $sectionMap = $sections->keyBy(fn($s) => strtolower(trim($s->name)));

        foreach ($sections as $sec) {
            $sectionedGroups[$sec->name] = [
                'section'    => $sec,
                'parameters' => collect(),
            ];
        }

        $unsectionedParams = collect();

        foreach ($components as $comp) {
            $secName = ($comp->section !== null && trim($comp->section) !== '')
                ? trim($comp->section)
                : null;

            if ($secName === null) {
                $unsectionedParams->push($comp);
            } elseif (array_key_exists($secName, $sectionedGroups)) {
                $sectionedGroups[$secName]['parameters']->push($comp);
            } else {
                // Section exists on component but not yet in lab_test_sections catalog
                // (edge case: legacy data added before this migration). Display as orphan group.
                $sectionedGroups['__orphan__' . $secName] = [
                    'section'    => (object)['name' => $secName, 'sort_order' => 9999, 'id' => 0],
                    'parameters' => collect([$comp]),
                ];
            }
        }

        // existingSections still provided for any backward-compat template usage
        $existingSections = $sections;

        return view('lab_tests.components', compact(
            'labTest', 'components', 'existingSections', 'sections', 'sectionedGroups', 'unsectionedParams'
        ));
    }

    public function storeSection(Request $request, LabTest $labTest)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit') && !auth()->user()->hasPermission('lab_tests.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'section_name'       => 'required|string|max:100',
            'section_sort_order' => 'required|integer|min:0',
            'is_active'          => 'nullable|boolean',
        ]);

        $rawName = trim($request->section_name);

        // Enforce uniqueness against lab_test_sections (case-insensitive per parent test)
        $exists = LabTestSection::where('lab_test_id', $labTest->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($rawName)])
            ->exists();

        if ($exists) {
            return redirect()->route('lab_tests.components.index', $labTest)
                ->with('error', "Section \"{$rawName}\" already exists for this test. Use a unique name.")
                ->withInput();
        }

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        app(IdReuseService::class)->create(LabTestSection::class, [
            'lab_test_id' => $labTest->id,
            'name'        => $rawName,
            'sort_order'  => (int) $request->section_sort_order,
            'is_active'   => $isActive,
        ], 'LabTestSection created');

        return redirect()->route('lab_tests.components.index', $labTest)
            ->with('success', "Sub-Test Section \"{$rawName}\" created successfully.");
    }

    public function updateSection(Request $request, LabTest $labTest, LabTestSection $section)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if ($section->lab_test_id !== $labTest->id) {
            abort(404, 'Section does not belong to this Lab Test.');
        }

        $request->validate([
            'section_name'       => 'required|string|max:100',
            'section_sort_order' => 'required|integer|min:0',
            'is_active'          => 'nullable|boolean',
        ]);

        $rawName = trim($request->section_name);

        // Duplicate-name validation scoped to Parent Test, case-insensitive, excluding current section ID
        $exists = LabTestSection::where('lab_test_id', $labTest->id)
            ->where('id', '!=', $section->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($rawName)])
            ->exists();

        if ($exists) {
            return redirect()->route('lab_tests.components.index', $labTest)
                ->with('error', "Section \"{$rawName}\" already exists for this test. Use a unique name.")
                ->withInput();
        }

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        DB::transaction(function () use ($labTest, $section, $rawName, $request, $isActive) {
            $oldName = $section->name;

            $section->update([
                'name'        => $rawName,
                'sort_order'  => (int) $request->section_sort_order,
                'is_active'   => $isActive,
            ]);

            // Synchronize child parameters if section was renamed
            if ($oldName !== $rawName) {
                LabTestComponent::where('lab_test_id', $labTest->id)
                    ->where('section', $oldName)
                    ->update(['section' => $rawName]);
            }
        });

        return redirect()->route('lab_tests.components.index', $labTest)
            ->with('success', "Sub-Test Section \"{$rawName}\" updated successfully.");
    }

    public function destroySection(LabTest $labTest, LabTestSection $section)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.delete') && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        return DB::transaction(function () use ($labTest, $section) {
            $lockedSection = LabTestSection::where('id', $section->id)
                ->where('lab_test_id', $labTest->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedSection) {
                abort(404, 'Section does not belong to this Lab Test.');
            }

            // Gate 1: Check for active or inactive child parameters in master catalog
            $componentCount = LabTestComponent::where('lab_test_id', $labTest->id)
                ->whereRaw('LOWER(TRIM(section)) = ?', [strtolower(trim($lockedSection->name))])
                ->count();

            if ($componentCount > 0) {
                return redirect()->route('lab_tests.components.index', $labTest)
                    ->with('error', "Cannot delete Sub-Test Section '{$lockedSection->name}' because {$componentCount} parameter(s) are currently assigned to it. Please reassign or delete the parameters first, or set the section to Inactive to hide it.");
            }

            // Gate 2: Check for historical clinical records in patient reports
            $clinicalCount = LabReportComponentResult::where('lab_test_id', $labTest->id)
                ->whereRaw('LOWER(TRIM(section)) = ?', [strtolower(trim($lockedSection->name))])
                ->count();

            if ($clinicalCount > 0) {
                return redirect()->route('lab_tests.components.index', $labTest)
                    ->with('error', "Cannot delete Sub-Test Section '{$lockedSection->name}' because historical patient lab reports have recorded results under this section. To preserve clinical audit integrity, deletion is permanently blocked. Please set the section to Inactive instead.");
            }

            // Gate 3: Purely empty, unreferenced catalog entry - safe to delete
            $sectionName = $lockedSection->name;
            app(IdReuseService::class)->release($lockedSection, 'LabTestSection deleted');
            $lockedSection->delete();

            return redirect()->route('lab_tests.components.index', $labTest)
                ->with('success', "Sub-Test Section '{$sectionName}' deleted successfully.");
        });
    }

    public function store(Request $request, LabTest $labTest)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit') && !auth()->user()->hasPermission('lab_tests.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name'         => 'required|string|max:255',
            'section'      => 'nullable|string|max:100',
            'code'         => 'nullable|string|max:50',
            'field_type'   => 'required|in:numeric,text,textarea,select,boolean_pos_neg',
            'unit'         => 'nullable|string|max:50',
            'normal_range' => 'nullable|string|max:255',
            'min_value'    => 'nullable|numeric',
            'max_value'    => 'nullable|numeric',
            'options'      => 'nullable',
            'is_required'  => 'nullable|boolean',
            'sort_order'   => 'nullable|integer|min:0',
            'is_active'    => 'nullable|boolean',
        ]);

        $section = $request->filled('section') ? trim($request->section) : null;
        if ($section === '') {
            $section = null;
        } elseif ($section !== null) {
            // Validate that the submitted section name belongs to this Parent Test's catalog.
            // Also canonicalize casing from the catalog record.
            $catalogSection = LabTestSection::where('lab_test_id', $labTest->id)
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($section)])
                ->first();

            if (!$catalogSection) {
                return redirect()->route('lab_tests.components.index', $labTest)
                    ->with('error', "Section \"{$section}\" is not registered for this test. Please create the section first using 'Add Sub-Test Section'.")
                    ->withInput();
            }

            // Inactive sections cannot receive new parameters
            if (!$catalogSection->is_active) {
                return redirect()->route('lab_tests.components.index', $labTest)
                    ->with('error', "Section \"{$catalogSection->name}\" is currently inactive and cannot receive new parameters. Please activate the section first.")
                    ->withInput();
            }

            $section = $catalogSection->name; // canonical name from catalog
        }

        $options = $this->parseOptions($request->field_type, $request->input('options'));

        app(IdReuseService::class)->create(LabTestComponent::class, [
            'lab_test_id'  => $labTest->id,
            'name'         => trim($request->name),
            'section'      => $section,
            'code'         => $request->filled('code') ? strtoupper(trim($request->code)) : null,
            'field_type'   => $request->field_type,
            'unit'         => $request->filled('unit') ? trim($request->unit) : null,
            'normal_range' => $request->filled('normal_range') ? trim($request->normal_range) : null,
            'min_value'    => $request->filled('min_value') ? (float)$request->min_value : null,
            'max_value'    => $request->filled('max_value') ? (float)$request->max_value : null,
            'options'      => $options,
            'is_required'  => $request->has('is_required') ? (bool)$request->is_required : false,
            'sort_order'   => $request->filled('sort_order') ? (int)$request->sort_order : 0,
            'is_active'    => $request->has('is_active') ? (bool)$request->is_active : true,
        ], 'LabTestComponent created');

        return redirect()->route('lab_tests.components.index', $labTest)
            ->with('success', "Component '{$request->name}' added successfully.");
    }

    public function update(Request $request, LabTest $labTest, LabTestComponent $component)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if ($component->lab_test_id !== $labTest->id) {
            abort(404, 'Component does not belong to this Lab Test.');
        }

        $request->validate([
            'name'         => 'required|string|max:255',
            'section'      => 'nullable|string|max:100',
            'code'         => 'nullable|string|max:50',
            'field_type'   => 'required|in:numeric,text,textarea,select,boolean_pos_neg',
            'unit'         => 'nullable|string|max:50',
            'normal_range' => 'nullable|string|max:255',
            'min_value'    => 'nullable|numeric',
            'max_value'    => 'nullable|numeric',
            'options'      => 'nullable',
            'is_required'  => 'nullable|boolean',
            'sort_order'   => 'nullable|integer|min:0',
            'is_active'    => 'nullable|boolean',
        ]);

        $section = $request->filled('section') ? trim($request->section) : null;
        if ($section === '') {
            $section = null;
        } elseif ($section !== null) {
            // Validate against catalog; canonicalize from catalog record.
            $catalogSection = LabTestSection::where('lab_test_id', $labTest->id)
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($section)])
                ->first();

            if (!$catalogSection) {
                return redirect()->route('lab_tests.components.index', $labTest)
                    ->with('error', "Section \"{$section}\" is not registered for this test. Please create the section first using 'Add Sub-Test Section'.")
                    ->withInput();
            }

            // If section is inactive, allow ONLY IF this parameter is already assigned to this exact section
            $isCurrentSection = $component->section !== null && strtolower(trim($component->section)) === strtolower(trim($catalogSection->name));
            if (!$catalogSection->is_active && !$isCurrentSection) {
                return redirect()->route('lab_tests.components.index', $labTest)
                    ->with('error', "Section \"{$catalogSection->name}\" is currently inactive and cannot be assigned to this parameter. Please select an active section.")
                    ->withInput();
            }

            $section = $catalogSection->name;
        }

        $options = $this->parseOptions($request->field_type, $request->input('options'));

        $component->update([
            'name'         => trim($request->name),
            'section'      => $section,
            'code'         => $request->filled('code') ? strtoupper(trim($request->code)) : null,
            'field_type'   => $request->field_type,
            'unit'         => $request->filled('unit') ? trim($request->unit) : null,
            'normal_range' => $request->filled('normal_range') ? trim($request->normal_range) : null,
            'min_value'    => $request->filled('min_value') ? (float)$request->min_value : null,
            'max_value'    => $request->filled('max_value') ? (float)$request->max_value : null,
            'options'      => $options,
            'is_required'  => $request->has('is_required') ? (bool)$request->is_required : false,
            'sort_order'   => $request->filled('sort_order') ? (int)$request->sort_order : 0,
            'is_active'    => $request->has('is_active') ? (bool)$request->is_active : false,
        ]);

        return redirect()->route('lab_tests.components.index', $labTest)
            ->with('success', "Component '{$component->name}' updated successfully.");
    }

    public function toggle(LabTest $labTest, LabTestComponent $component)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if ($component->lab_test_id !== $labTest->id) {
            abort(404);
        }

        $component->update(['is_active' => !$component->is_active]);

        $statusStr = $component->is_active ? 'activated' : 'deactivated';
        return redirect()->route('lab_tests.components.index', $labTest)
            ->with('success', "Component '{$component->name}' {$statusStr} successfully.");
    }

    public function destroy(LabTest $labTest, LabTestComponent $component)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.delete') && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        return DB::transaction(function () use ($labTest, $component) {
            $lockedComponent = LabTestComponent::where('id', $component->id)
                ->where('lab_test_id', $labTest->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedComponent) {
                abort(404, 'Component does not belong to this Lab Test.');
            }

            // Deletion guard: block deletion if historical patient records reference this component
            $hasResults = LabReportComponentResult::where('component_id', $lockedComponent->id)->exists();
            if ($hasResults) {
                return back()->with('error', "Cannot delete component '{$lockedComponent->name}' because patient lab reports have already recorded results for it. Please deactivate the component instead to preserve medical audit records.");
            }

            $componentName = $lockedComponent->name;
            app(IdReuseService::class)->release($lockedComponent, 'LabTestComponent deleted');
            $lockedComponent->delete();

            return redirect()->route('lab_tests.components.index', $labTest)
                ->with('success', "Component '{$componentName}' deleted successfully.");
        });
    }

    public function reorder(Request $request, LabTest $labTest)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'orders'   => 'required|array',
            'orders.*' => 'required|integer',
        ]);

        DB::transaction(function () use ($request, $labTest) {
            foreach ($request->orders as $id => $order) {
                LabTestComponent::where('id', $id)
                    ->where('lab_test_id', $labTest->id)
                    ->update(['sort_order' => (int)$order]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Component order updated successfully.']);
    }

    private function parseOptions(string $fieldType, $rawOptions): ?array
    {
        if ($fieldType === 'select') {
            if (is_array($rawOptions)) {
                return array_values(array_filter(array_map('trim', $rawOptions)));
            } elseif (is_string($rawOptions) && trim($rawOptions) !== '') {
                // Split by newline or comma
                $parts = preg_split('/[\r\n,]+/', $rawOptions);
                return array_values(array_filter(array_map('trim', $parts)));
            }
            return [];
        }

        if ($fieldType === 'boolean_pos_neg') {
            if (is_array($rawOptions) && !empty($rawOptions)) {
                return array_values(array_filter(array_map('trim', $rawOptions)));
            } elseif (is_string($rawOptions) && trim($rawOptions) !== '') {
                $parts = preg_split('/[\r\n,]+/', $rawOptions);
                return array_values(array_filter(array_map('trim', $parts)));
            }
            return ['Negative', 'Positive', 'Equivocal'];
        }

        return null;
    }
}
