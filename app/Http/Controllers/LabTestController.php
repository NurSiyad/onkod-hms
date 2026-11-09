<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Services\IdReuseService;
use Illuminate\Support\Facades\DB;

class LabTestController extends Controller
{
    public function index()
    {
        $labTests = LabTest::with('testCategory')->withCount('components')->latest()->get();
        return view('lab_tests.index', compact('labTests'));
    }

    public function create()
    {
        $categories = LabTestCategory::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return view('lab_tests.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'category_id' => 'nullable|exists:lab_test_categories,id',
            'category'    => 'nullable|string|max:255',
            'cost'        => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'status'      => 'nullable|boolean',
        ]);

        $data = [
            'name'        => trim($request->name),
            'cost'        => $request->filled('cost') ? (float)$request->cost : 0.00,
            'description' => $request->description ? trim($request->description) : null,
            'status'      => $request->has('status') ? (bool)$request->status : true,
        ];

        // Resolve and synchronize category
        if ($request->filled('category_id')) {
            $cat = LabTestCategory::find($request->category_id);
            $data['category_id'] = $cat?->id;
            $data['category']    = $cat?->name;
        } elseif ($request->filled('category')) {
            $rawCat = trim($request->category);
            $cat = LabTestCategory::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($rawCat)])->first();
            $data['category_id'] = $cat?->id;
            $data['category']    = $cat ? $cat->name : $rawCat;
        } else {
            $data['category_id'] = null;
            $data['category']    = null;
        }

        app(IdReuseService::class)->create(LabTest::class, $data, 'LabTest created');

        return redirect()->route('lab_tests.index')->with('success', 'Lab Test created successfully.');
    }

    public function edit(LabTest $labTest)
    {
        $categories = LabTestCategory::where('is_active', true)
            ->orWhere('id', $labTest->category_id)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return view('lab_tests.edit', compact('labTest', 'categories'));
    }

    public function update(Request $request, LabTest $labTest)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'category_id' => 'nullable|exists:lab_test_categories,id',
            'category'    => 'nullable|string|max:255',
            'cost'        => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'status'      => 'nullable|boolean',
        ]);

        $data = [
            'name'        => trim($request->name),
            'cost'        => $request->filled('cost') ? (float)$request->cost : 0.00,
            'description' => $request->description ? trim($request->description) : null,
            'status'      => $request->has('status') ? (bool)$request->status : false,
        ];

        // Resolve and synchronize category
        if ($request->filled('category_id')) {
            $cat = LabTestCategory::find($request->category_id);
            $data['category_id'] = $cat?->id;
            $data['category']    = $cat?->name;
        } elseif ($request->filled('category')) {
            $rawCat = trim($request->category);
            $cat = LabTestCategory::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($rawCat)])->first();
            $data['category_id'] = $cat?->id;
            $data['category']    = $cat ? $cat->name : $rawCat;
        } else {
            $data['category_id'] = null;
            $data['category']    = null;
        }

        $labTest->update($data);

        return redirect()->route('lab_tests.index')->with('success', 'Lab Test updated successfully.');
    }

    public function destroy(LabTest $labTest)
    {
        return DB::transaction(function () use ($labTest) {
            $test = LabTest::where('id', $labTest->id)->lockForUpdate()->first();

            if (!$test) {
                return redirect()->route('lab_tests.index')->with('error', 'Lab Test not found.');
            }

            // Check if related lab reports exist in singular FK (including archived), pivot table, or component results table
            $hasReport = DB::table('lab_reports')->where('lab_test_id', $test->id)->exists()
                || DB::table('lab_report_test')->where('lab_test_id', $test->id)->exists()
                || DB::table('lab_report_component_results')->where('lab_test_id', $test->id)->exists();

            if ($hasReport) {
                return back()->with('error', 'Cannot delete Lab Test because there are lab reports or recorded patient results associated with it.');
            }

            // Check if child components or sections exist in catalog to prevent un-audited cascade deletion
            if (DB::table('lab_test_components')->where('lab_test_id', $test->id)->exists()
                || DB::table('lab_test_sections')->where('lab_test_id', $test->id)->exists()) {
                return back()->with('error', 'Cannot delete Lab Test because it still contains sub-test sections or components. Please remove all components and sections first.');
            }

            app(IdReuseService::class)->release($test, 'LabTest deleted');
            $test->delete();

            return redirect()->route('lab_tests.index')->with('success', 'Lab Test deleted successfully.');
        });
    }

    public function toggle(LabTest $labTest)
    {
        $labTest->update(['status' => !$labTest->status]);
        return redirect()->route('lab_tests.index')->with('success', 'Lab Test status toggled successfully.');
    }
}
