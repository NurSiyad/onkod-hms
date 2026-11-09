<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LabTestCategory;
use App\Models\LabTest;
use App\Services\IdReuseService;
use Illuminate\Support\Facades\DB;

class LabTestCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasAnyPermission('lab_tests.view', 'lab_tests.create', 'lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $query = LabTestCategory::withCount('labTests')
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $categories = $query->get();

        return view('lab_test_categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name'        => 'required|string|max:191',
            'code'        => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        $trimmedName = trim($request->name);

        // Case-insensitive duplicate check
        $exists = LabTestCategory::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($trimmedName)])->exists();
        if ($exists) {
            return back()->withInput()->with('error', "Category '{$trimmedName}' already exists.");
        }

        $cleanCode = $request->filled('code')
            ? strtoupper(trim($request->code))
            : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $trimmedName), 0, 10));

        app(IdReuseService::class)->create(LabTestCategory::class, [
            'name'        => $trimmedName,
            'code'        => $cleanCode ?: null,
            'description' => $request->description ? trim($request->description) : null,
            'sort_order'  => $request->filled('sort_order') ? (int)$request->sort_order : 0,
            'is_active'   => $request->has('is_active') ? (bool)$request->is_active : true,
        ], 'LabTestCategory created');

        return redirect()->route('lab_test_categories.index')->with('success', 'Lab Test Category created successfully.');
    }

    public function storeAjax(Request $request)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.create')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action. You lack permission to create categories.'
            ], 403);
        }

        $request->validate([
            'name'        => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
        ]);

        $trimmedName = trim($request->name);

        if ($trimmedName === '') {
            return response()->json([
                'success' => false,
                'message' => 'Category name cannot be empty.'
            ], 422);
        }

        // Case-insensitive duplicate check
        $exists = LabTestCategory::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($trimmedName)])->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => "Category '{$trimmedName}' already exists."
            ], 422);
        }

        $cleanCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $trimmedName), 0, 10));

        $category = app(IdReuseService::class)->create(LabTestCategory::class, [
            'name'        => $trimmedName,
            'code'        => $cleanCode ?: null,
            'description' => $request->description ? trim($request->description) : null,
            'sort_order'  => 0,
            'is_active'   => true,
        ], 'LabTestCategory created via AJAX');

        return response()->json([
            'success'  => true,
            'message'  => 'Category created successfully.',
            'category' => [
                'id'   => $category->id,
                'name' => $category->name,
                'code' => $category->code,
            ],
        ]);
    }

    public function update(Request $request, LabTestCategory $labTestCategory)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name'        => 'required|string|max:191',
            'code'        => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        $trimmedName = trim($request->name);

        // Case-insensitive duplicate check excluding self
        $exists = LabTestCategory::where('id', '!=', $labTestCategory->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($trimmedName)])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', "Another category named '{$trimmedName}' already exists.");
        }

        $cleanCode = $request->filled('code')
            ? strtoupper(trim($request->code))
            : $labTestCategory->code;

        $labTestCategory->update([
            'name'        => $trimmedName,
            'code'        => $cleanCode ?: null,
            'description' => $request->description ? trim($request->description) : null,
            'sort_order'  => $request->filled('sort_order') ? (int)$request->sort_order : 0,
            'is_active'   => $request->has('is_active') ? (bool)$request->is_active : false,
        ]);

        // Keep legacy category string synchronized in all assigned lab_tests
        LabTest::where('category_id', $labTestCategory->id)->update([
            'category' => $trimmedName,
        ]);

        return redirect()->route('lab_test_categories.index')->with('success', 'Lab Test Category updated successfully.');
    }

    public function toggle(LabTestCategory $labTestCategory)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $labTestCategory->update([
            'is_active' => !$labTestCategory->is_active
        ]);

        $statusStr = $labTestCategory->is_active ? 'activated' : 'deactivated';
        return redirect()->route('lab_test_categories.index')->with('success', "Category '{$labTestCategory->name}' {$statusStr} successfully.");
    }

    public function destroy(LabTestCategory $labTestCategory)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('lab_tests.delete')) {
            abort(403, 'Unauthorized action.');
        }

        return DB::transaction(function () use ($labTestCategory) {
            $category = LabTestCategory::where('id', $labTestCategory->id)->lockForUpdate()->first();

            if (!$category) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Lab Test Category not found.'], 404);
                }
                return redirect()->route('lab_test_categories.index')->with('error', 'Lab Test Category not found.');
            }

            // Strict deletion check: cannot delete if tests reference this category
            $testCount = LabTest::where('category_id', $category->id)->count();
            if ($testCount > 0) {
                $msg = "Cannot delete category '{$category->name}' because {$testCount} lab test(s) are assigned to it. Please reassign those tests first, or deactivate the category.";
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->with('error', $msg);
            }

            app(IdReuseService::class)->release($category, 'LabTestCategory deleted');
            $category->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Lab Test Category deleted successfully.']);
            }

            return redirect()->route('lab_test_categories.index')->with('success', 'Lab Test Category deleted successfully.');
        });
    }
}
