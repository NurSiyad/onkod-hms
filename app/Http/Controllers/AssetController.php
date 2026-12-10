<?php

namespace App\Http\Controllers;

use App\Models\FixedAsset;
use App\Models\AssetCategory;
use App\Models\AssetType;
use App\Models\Department;
use App\Models\Staff;
use App\Models\Ward;
use App\Models\Ambulance;
use App\Models\Vendor;
use App\Models\Account;
use App\Models\GoodsReceiptItem;
use App\Models\FixedAssetAssignment;
use App\Models\FixedAssetDisposal;
use App\Services\AssetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\IdReuseService;

class AssetController extends Controller
{
    public function __construct(protected AssetService $assetService) {}

    // ─────────────────────────────── REGISTER ───────────────────────────────

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $query = FixedAsset::with(['category', 'department'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('asset_number', 'like', "%$s%")
                  ->orWhere('name', 'like', "%$s%")
                  ->orWhere('serial_number', 'like', "%$s%")
                  ->orWhere('brand', 'like', "%$s%");
            });
        }
        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('category_id')) $query->where('category_id', $request->category_id);

        $assets     = $query->paginate(20)->appends($request->query());
        $categories = AssetCategory::orderBy('name')->get();

        return view('assets.items.index', compact('assets', 'categories'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.create')) abort(403);

        $categories      = AssetCategory::where('status', 'active')->orderBy('name')->get();
        $assetTypes      = AssetType::where('status', 'active')->orderBy('name')->get();
        $departments     = Department::orderBy('name')->get();
        $vendors         = Vendor::orderBy('name')->get();
        $paymentAccounts = Account::withoutGlobalScopes()->where('is_coa_only', true)->selectableActive()->orderBy('name')->get();

        // Pre-fill from GRN item
        $prefill = null;
        if ($request->filled('grn_item_id')) {
            $grnItem = GoodsReceiptItem::with('goodsReceiptNote.vendor')->find($request->grn_item_id);
            if ($grnItem && $grnItem->goodsReceiptNote) {
                $grn = $grnItem->goodsReceiptNote;
                $prefill = [
                    'name'          => $grnItem->item_name,
                    'purchase_cost' => $grnItem->unit_price,
                    'purchase_date' => $grn->receipt_date,
                    'vendor_id'     => $grn->vendor_id,
                    'notes'         => "Registered from GRN {$grn->grn_number}",
                    'grn_number'    => $grn->grn_number,
                ];
            }
        }

        return view('assets.items.create', compact('categories', 'assetTypes', 'departments', 'vendors', 'paymentAccounts', 'prefill'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.create')) abort(403);

        $isDepreciable = $request->boolean('is_depreciable', true);

        $rules = [
            'name'                => 'required|string|max:255',
            'category_id'         => 'required|exists:fixed_asset_categories,id',
            'asset_type'          => 'required|string',
            'brand'               => 'nullable|string|max:255',
            'model'               => 'nullable|string|max:255',
            'serial_number'       => 'nullable|string|max:255',
            'barcode_or_qr'       => 'nullable|string|max:255',
            'purchase_date'       => 'required|date',
            'purchase_cost'       => 'required|numeric|min:0',
            'salvage_value'       => 'nullable|numeric|min:0',
            'vendor_id'           => 'nullable|exists:vendors,id',
            'payment_account_id'  => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot be used.");
                        }
                    }
                },
            ],
            'supplier_name'       => 'nullable|string|max:255',
            'status'              => 'required|string',
            'warranty_start'      => 'nullable|date',
            'warranty_expiry'     => 'nullable|date|after_or_equal:warranty_start',
            'warranty_details'    => 'nullable|string',
            'department_id'       => 'nullable|exists:departments,id',
            'notes'               => 'nullable|string',
        ];

        if ($isDepreciable) {
            $rules['useful_life']         = 'required|integer|min:1';
            $rules['depreciation_method'] = 'required|string';
        } else {
            $rules['useful_life']         = 'nullable|integer|min:0';
            $rules['depreciation_method'] = 'nullable|string';
        }

        $validated = $request->validate($rules);

        $validated['is_depreciable'] = $isDepreciable;
        if (!$isDepreciable) {
            $validated['useful_life']         = 0;
            $validated['depreciation_method'] = 'none';
            $validated['salvage_value']       = 0.00;
        } else {
            $validated['salvage_value']       = $validated['salvage_value'] ?? 0.00;
        }

        $validated['asset_number'] = FixedAsset::generateAssetNumber();
        $validated['current_value'] = $validated['purchase_cost'];
        $validated['created_by']   = auth()->id();

        $asset = app(IdReuseService::class)->create(FixedAsset::class, $validated, 'FixedAsset created');

        return redirect()->route('assets.items.show', $asset)
            ->with('success', "Asset {$asset->asset_number} registered successfully.");
    }

    public function show(FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $asset->load(['category', 'department', 'vendor', 'paymentAccount', 'assignments', 'transfers', 'maintenances', 'depreciations.period', 'disposal']);
        $deprecInfo = $this->assetService->calculateDepreciation($asset);

        return view('assets.items.show', compact('asset', 'deprecInfo'));
    }

    public function edit(FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.edit')) abort(403);

        $categories      = AssetCategory::where('status', 'active')->orderBy('name')->get();
        $assetTypes      = AssetType::where('status', 'active')->orderBy('name')->get();
        $departments     = Department::orderBy('name')->get();
        $vendors         = Vendor::orderBy('name')->get();
        $paymentAccounts = Account::withoutGlobalScopes()->where('is_coa_only', true)->selectableActive()->orderBy('name')->get();

        return view('assets.items.edit', compact('asset', 'categories', 'assetTypes', 'departments', 'vendors', 'paymentAccounts'));
    }

    public function update(Request $request, FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.edit')) abort(403);

        $isDepreciable = $request->boolean('is_depreciable', true);

        $rules = [
            'name'                => 'required|string|max:255',
            'category_id'         => 'required|exists:fixed_asset_categories,id',
            'asset_type'          => 'required|string',
            'brand'               => 'nullable|string|max:255',
            'model'               => 'nullable|string|max:255',
            'serial_number'       => 'nullable|string|max:255',
            'barcode_or_qr'       => 'nullable|string|max:255',
            'purchase_date'       => 'required|date',
            'purchase_cost'       => 'required|numeric|min:0',
            'salvage_value'       => 'nullable|numeric|min:0',
            'vendor_id'           => 'nullable|exists:vendors,id',
            'payment_account_id'  => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot be used.");
                        }
                    }
                },
            ],
            'supplier_name'       => 'nullable|string|max:255',
            'status'              => 'required|string',
            'warranty_start'      => 'nullable|date',
            'warranty_expiry'     => 'nullable|date|after_or_equal:warranty_start',
            'warranty_details'    => 'nullable|string',
            'department_id'       => 'nullable|exists:departments,id',
            'notes'               => 'nullable|string',
        ];

        if ($isDepreciable) {
            $rules['useful_life']         = 'required|integer|min:1';
            $rules['depreciation_method'] = 'required|string';
        } else {
            $rules['useful_life']         = 'nullable|integer|min:0';
            $rules['depreciation_method'] = 'nullable|string';
        }

        $validated = $request->validate($rules);

        $validated['is_depreciable'] = $isDepreciable;
        if (!$isDepreciable) {
            $validated['useful_life']         = 0;
            $validated['depreciation_method'] = 'none';
            $validated['salvage_value']       = 0.00;
        } else {
            $validated['salvage_value']       = $validated['salvage_value'] ?? 0.00;
        }

        $asset->update($validated);

        return redirect()->route('assets.items.show', $asset)->with('success', 'Asset updated.');
    }

    public function destroy(FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.delete')) abort(403);

        return \DB::transaction(function() use ($asset) {
            $lockedAsset = FixedAsset::where('id', $asset->id)->lockForUpdate()->first();
            if (!$lockedAsset) {
                return redirect()->route('assets.items.index')->with('error', 'Asset not found.');
            }

            if (in_array($asset->status, ['in_use', 'under_maintenance']) || in_array($lockedAsset->status, ['in_use', 'under_maintenance'])) {
                return back()->with('error', 'Cannot delete an asset that is currently in use or under maintenance.');
            }

            // Strict historical integrity: block deletion if ANY historical or financial record depends on this asset
            if ($asset->depreciations()->exists() || \DB::table('fixed_asset_depreciations')->where('fixed_asset_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: Depreciation history has already been recorded for this asset.');
            }

            if ($asset->transfers()->exists() || \DB::table('fixed_asset_transfers')->where('fixed_asset_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: Department/location transfer history exists for this asset.');
            }

            if ($asset->maintenances()->exists() || \DB::table('fixed_asset_maintenances')->where('fixed_asset_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: Maintenance or service history exists for this asset.');
            }

            if ($asset->disposal()->exists() || \DB::table('fixed_asset_disposals')->where('fixed_asset_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: A disposal record exists for this asset.');
            }

            if ($asset->assignments()->exists() || \DB::table('fixed_asset_assignments')->where('fixed_asset_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: Staff/department assignment history exists for this asset.');
            }

            // F4B-01 Fix: Check supplier_return_assets child table where fixed_asset_id actually exists
            if (\Illuminate\Support\Facades\Schema::hasTable('supplier_return_assets') &&
                \DB::table('supplier_return_assets')->where('fixed_asset_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: A supplier return record references this asset.');
            }

            // Financial ERP journal entries linked to this asset across all supported source modules
            $fixedAssetSourceModules = [
                'fixed_assets_purchase',
                'fixed_assets',
                'fixed_assets_disposal',
                'fixed_asset',
                'asset_depreciation',
                'asset_disposal',
            ];

            if (\App\Models\ErpJournalEntry::whereIn('source_module', $fixedAssetSourceModules)
                ->where('source_id', $asset->id)->exists()) {
                return back()->with('error', 'Cannot delete asset: Financial ERP journal entries are linked to this asset.');
            }

            app(\App\Services\IdReuseService::class)->release($lockedAsset, 'FixedAsset deleted');
            $asset->delete();

            return redirect()->route('assets.items.index')->with('success', 'Asset deleted.');
        });
    }

    // ─────────────────────────────── ASSIGNMENT ──────────────────────────────

    public function assignForm(FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.assign')) abort(403);

        $departments = Department::orderBy('name')->get();
        $staffList   = Staff::where(function($q) { $q->where('status', 1)->orWhere('status', 'active')->orWhereNull('status'); })->orderBy('first_name')->orderBy('last_name')->get();
        $wards       = Ward::orderBy('name')->get();
        $ambulances  = Ambulance::where('status', 'available')->orderBy('vehicle_number')->get();

        return view('assets.items.assign', compact('asset', 'departments', 'staffList', 'wards', 'ambulances'));
    }

    public function assign(Request $request, FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.assign')) abort(403);

        $request->validate([
            'assigned_to'       => 'required|in:department,staff,ward,bed,ambulance,room',
            'assigned_id'       => 'nullable|integer',
            'assigned_location' => 'nullable|string|max:255',
            'assigned_date'     => 'required|date',
            'notes'             => 'nullable|string',
        ]);

        try {
            $this->assetService->assignAsset($asset, $request->only(
                'assigned_to', 'assigned_id', 'assigned_location', 'assigned_date', 'notes'
            ));
            return redirect()->route('assets.items.show', $asset)->with('success', 'Asset assigned successfully.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function returnAsset(Request $request, FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.assign')) abort(403);

        $request->validate(['returned_date' => 'required|date']);

        FixedAssetAssignment::where('fixed_asset_id', $asset->id)
            ->whereNull('returned_date')
            ->update(['returned_date' => $request->returned_date]);

        $asset->update([
            'assigned_to'       => null,
            'assigned_id'       => null,
            'assigned_location' => null,
            'status'            => 'available',
        ]);

        return redirect()->route('assets.items.show', $asset)->with('success', 'Asset returned successfully.');
    }

    public function assignmentsIndex()
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $assets = FixedAsset::with(['category', 'department', 'assignments.assigner'])
            ->whereNotNull('assigned_to')
            ->orderBy('name')
            ->get();

        return view('assets.reports.assignments', compact('assets'));
    }

    // ─────────────────────────────── DEPRECIATION ────────────────────────────

    public function depreciationsIndex()
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $assets = FixedAsset::with(['category', 'depreciations'])
            ->whereNotIn('status', ['disposed', 'retired'])
            ->orderBy('name')
            ->get()
            ->map(function ($asset) {
                $info = $this->assetService->calculateDepreciation($asset);
                $asset->deprec_info = $info;
                return $asset;
            });

        return view('assets.depreciations.index', compact('assets'));
    }

    public function postDepreciation(Request $request, FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.edit')) abort(403);

        $request->validate(['depreciation_date' => 'required|date']);

        try {
            $this->assetService->postMonthlyDepreciation($asset, $request->depreciation_date);
            return back()->with('success', "Monthly depreciation posted for {$asset->asset_number}.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ─────────────────────────────── DISPOSAL ────────────────────────────────

    public function disposalsIndex()
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $disposals = FixedAssetDisposal::with(['asset', 'approver'])->latest()->paginate(20);

        return view('assets.disposals.index', compact('disposals'));
    }

    public function disposeForm(FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.dispose')) abort(403);

        if ($asset->status === 'disposed') {
            return redirect()->route('assets.items.show', $asset)->with('error', 'Asset is already disposed.');
        }

        $paymentAccounts = Account::selectableActive()->orderBy('name')->get();
        $deprecInfo      = $this->assetService->calculateDepreciation($asset);

        return view('assets.items.dispose', compact('asset', 'paymentAccounts', 'deprecInfo'));
    }

    public function dispose(Request $request, FixedAsset $asset)
    {
        if (!auth()->user()->hasPermission('assets.dispose')) abort(403);

        $request->validate([
            'disposal_method'    => 'required|in:sale,scrap,donation,write_off',
            'disposal_date'      => 'required|date',
            'proceeds'           => 'nullable|numeric|min:0',
            'payment_account_id' => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot be used.");
                        }
                    }
                },
            ],
            'notes'              => 'nullable|string',
        ]);

        try {
            $this->assetService->disposeAsset($asset, $request->all());
            return redirect()->route('assets.disposals.index')->with('success', "Asset {$asset->asset_number} disposed.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
