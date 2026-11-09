<?php

namespace App\Http\Controllers;

use App\Models\InvCategory;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $categories = InvCategory::with('parent')->withCount('items')->get();
        $parentCategories = InvCategory::whereNull('parent_id')->orderBy('name')->get();

        return view('inventory.categories.index', compact('categories', 'parentCategories'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:inv_categories,id',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        app(IdReuseService::class)->create(InvCategory::class, $validated, 'InvCategory created');

        return redirect()->route('inv.categories.index')->with('success', 'Category created successfully.');
    }

    public function update(Request $request, InvCategory $category)
    {
        if (!auth()->user()->hasPermission('inventory.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:inv_categories,id',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $category->update($validated);

        return redirect()->route('inv.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(InvCategory $category)
    {
        if (!auth()->user()->hasPermission('inventory.delete')) {
            abort(403, 'Unauthorized action.');
        }

        return DB::transaction(function () use ($category) {
            $lockedCategory = InvCategory::where('id', $category->id)->lockForUpdate()->first();
            if (!$lockedCategory) {
                return redirect()->route('inv.categories.index')->with('error', 'Category not found.');
            }

            if (DB::table('inv_items')->where('category_id', $lockedCategory->id)->exists()) {
                return back()->with('error', 'Cannot delete category with associated items.');
            }

            if (DB::table('inv_categories')->where('parent_id', $lockedCategory->id)->exists()) {
                return back()->with('error', 'Cannot delete category with associated subcategories.');
            }

            app(IdReuseService::class)->release($lockedCategory, 'InvCategory deleted');
            $lockedCategory->delete();

            return redirect()->route('inv.categories.index')->with('success', 'Category deleted successfully.');
        });
    }
}
