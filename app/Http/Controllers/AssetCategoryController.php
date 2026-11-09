<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Models\AssetType;
use App\Models\Account;
use App\Models\FixedAsset;
use Illuminate\Http\Request;

class AssetCategoryController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.view')) {
            abort(403, 'Unauthorized.');
        }

        $categories = AssetCategory::with(['assetAccount', 'accumDepreciationAccount', 'depreciationExpenseAccount'])->withCount('assets')->orderBy('name')->get();
        $types      = AssetType::orderBy('name')->get()->map(function ($t) {
            $t->assets_count = FixedAsset::where('asset_type', $t->code)->orWhere('asset_type', $t->name)->count();
            return $t;
        });
        $accounts   = Account::withoutGlobalScopes()->where('status', 'active')->orderBy('name')->get();
        $activeTab  = $request->get('tab', 'categories');

        return view('assets.categories.index', compact('categories', 'types', 'accounts', 'activeTab'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.create')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'name'                              => 'required|string|max:255|unique:fixed_asset_categories,name',
            'description'                       => 'nullable|string',
            'asset_account_id'                  => 'required|exists:accounts,id',
            'accum_depreciation_account_id'     => 'required|exists:accounts,id',
            'depreciation_expense_account_id'   => 'required|exists:accounts,id',
        ]);

        AssetCategory::create($validated + ['status' => 'active']);

        return redirect()->route('assets.categories.index', ['tab' => 'categories'])->with('success', 'Asset category created successfully.');
    }

    public function update(Request $request, AssetCategory $category)
    {
        if (!auth()->user()->hasPermission('assets.edit')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'name'                              => 'required|string|max:255|unique:fixed_asset_categories,name,' . $category->id,
            'description'                       => 'nullable|string',
            'asset_account_id'                  => 'required|exists:accounts,id',
            'accum_depreciation_account_id'     => 'required|exists:accounts,id',
            'depreciation_expense_account_id'   => 'required|exists:accounts,id',
            'status'                            => 'required|in:active,inactive',
        ]);

        $category->update($validated);

        return redirect()->route('assets.categories.index', ['tab' => 'categories'])->with('success', 'Asset category updated.');
    }

    public function destroy(AssetCategory $category)
    {
        if (!auth()->user()->hasPermission('assets.delete')) {
            abort(403, 'Unauthorized.');
        }

        if ($category->assets()->exists()) {
            return redirect()->route('assets.categories.index', ['tab' => 'categories'])->with('error', 'Cannot delete a category that has assets assigned to it.');
        }

        $category->delete();

        return redirect()->route('assets.categories.index', ['tab' => 'categories'])->with('success', 'Category deleted.');
    }

    // ─────────────────────────────── ASSET TYPES ───────────────────────────────

    public function storeType(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.create')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:fixed_asset_types,name',
            'code'        => 'nullable|string|max:50|unique:fixed_asset_types,code',
            'description' => 'nullable|string',
        ]);

        if (empty($validated['code'])) {
            $validated['code'] = \Illuminate\Support\Str::slug($validated['name']);
        }

        AssetType::create($validated + ['status' => 'active']);

        return redirect()->route('assets.categories.index', ['tab' => 'types'])->with('success', 'Asset type created successfully.');
    }

    public function updateType(Request $request, AssetType $type)
    {
        if (!auth()->user()->hasPermission('assets.edit')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:fixed_asset_types,name,' . $type->id,
            'code'        => 'nullable|string|max:50|unique:fixed_asset_types,code,' . $type->id,
            'description' => 'nullable|string',
            'status'      => 'required|in:active,inactive',
        ]);

        $type->update($validated);

        return redirect()->route('assets.categories.index', ['tab' => 'types'])->with('success', 'Asset type updated.');
    }

    public function destroyType(AssetType $type)
    {
        if (!auth()->user()->hasPermission('assets.delete')) {
            abort(403, 'Unauthorized.');
        }

        $isUsed = FixedAsset::where('asset_type', $type->code)->orWhere('asset_type', $type->name)->exists();
        if ($isUsed) {
            return redirect()->route('assets.categories.index', ['tab' => 'types'])->with('error', 'Cannot delete an asset type that is assigned to existing assets.');
        }

        $type->delete();

        return redirect()->route('assets.categories.index', ['tab' => 'types'])->with('success', 'Asset type deleted.');
    }
}
