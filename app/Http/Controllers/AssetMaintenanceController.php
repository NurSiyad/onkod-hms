<?php

namespace App\Http\Controllers;

use App\Models\FixedAsset;
use App\Models\FixedAssetMaintenance;
use App\Models\Staff;
use Illuminate\Http\Request;

class AssetMaintenanceController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $query = FixedAssetMaintenance::with(['asset', 'technicianStaff', 'creator'])->orderBy('scheduled_date', 'desc');

        if ($request->filled('status'))  $query->where('status', $request->status);
        if ($request->filled('type'))    $query->where('maintenance_type', $request->type);
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('maintenance_number', 'like', "%$s%")
                  ->orWhereHas('asset', fn($a) => $a->where('name', 'like', "%$s%")->orWhere('asset_number', 'like', "%$s%"));
            });
        }

        $maintenances = $query->paginate(20)->appends($request->query());

        return view('assets.maintenances.index', compact('maintenances'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.maintenance')) abort(403);

        $assets    = FixedAsset::whereNotIn('status', ['disposed', 'retired'])->orderBy('name')->get();
        $staffList = Staff::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();

        $selectedAsset = $request->filled('asset_id')
            ? FixedAsset::find($request->asset_id)
            : null;

        return view('assets.maintenances.create', compact('assets', 'staffList', 'selectedAsset'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.maintenance')) abort(403);

        $request->validate([
            'fixed_asset_id'      => 'required|exists:fixed_assets,id',
            'maintenance_type'    => 'required|in:preventive,corrective,emergency',
            'technician_staff_id' => 'nullable|exists:staff,id',
            'technician_name'     => 'nullable|string|max:255',
            'scheduled_date'      => 'required|date',
            'cost'                => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string',
        ]);

        $maintenance = FixedAssetMaintenance::create([
            'maintenance_number'  => FixedAssetMaintenance::generateMaintenanceNumber(),
            'fixed_asset_id'      => $request->fixed_asset_id,
            'maintenance_type'    => $request->maintenance_type,
            'technician_staff_id' => $request->technician_staff_id,
            'technician_name'     => $request->technician_name,
            'scheduled_date'      => $request->scheduled_date,
            'cost'                => $request->cost ?? 0,
            'status'              => 'scheduled',
            'notes'               => $request->notes,
            'created_by'          => auth()->id(),
        ]);

        // Mark asset as under maintenance
        FixedAsset::where('id', $request->fixed_asset_id)->update(['status' => 'under_maintenance']);

        return redirect()->route('assets.maintenances.show', $maintenance)
            ->with('success', "Maintenance {$maintenance->maintenance_number} scheduled.");
    }

    public function show(FixedAssetMaintenance $maintenance)
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $maintenance->load(['asset', 'technicianStaff', 'creator']);

        return view('assets.maintenances.show', compact('maintenance'));
    }

    public function edit(FixedAssetMaintenance $maintenance)
    {
        if (!auth()->user()->hasPermission('assets.maintenance')) abort(403);

        $staffList = Staff::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();

        return view('assets.maintenances.edit', compact('maintenance', 'staffList'));
    }

    public function update(Request $request, FixedAssetMaintenance $maintenance)
    {
        if (!auth()->user()->hasPermission('assets.maintenance')) abort(403);

        $request->validate([
            'maintenance_type'    => 'required|in:preventive,corrective,emergency',
            'technician_staff_id' => 'nullable|exists:staff,id',
            'technician_name'     => 'nullable|string|max:255',
            'scheduled_date'      => 'required|date',
            'completion_date'     => 'nullable|date|after_or_equal:scheduled_date',
            'cost'                => 'nullable|numeric|min:0',
            'status'              => 'required|in:scheduled,in_progress,completed,closed',
            'notes'               => 'nullable|string',
        ]);

        $maintenance->update($request->only(
            'maintenance_type', 'technician_staff_id', 'technician_name',
            'scheduled_date', 'completion_date', 'cost', 'status', 'notes'
        ));

        // If completed/closed — restore asset status
        if (in_array($request->status, ['completed', 'closed'])) {
            $maintenance->asset->update(['status' => 'available']);
        }

        return redirect()->route('assets.maintenances.show', $maintenance)->with('success', 'Maintenance updated.');
    }

    public function updateStatus(Request $request, FixedAssetMaintenance $maintenance)
    {
        if (!auth()->user()->hasPermission('assets.maintenance')) abort(403);

        $request->validate(['status' => 'required|in:in_progress,completed,closed']);

        $data = ['status' => $request->status];
        if ($request->status === 'completed') {
            $data['completion_date'] = now()->toDateString();
        }

        $maintenance->update($data);

        if (in_array($request->status, ['completed', 'closed'])) {
            $maintenance->asset->update(['status' => 'available']);
        }

        return back()->with('success', 'Maintenance status updated.');
    }

    public function destroy(FixedAssetMaintenance $maintenance)
    {
        if (!auth()->user()->hasPermission('assets.delete')) abort(403);

        if (!in_array($maintenance->status, ['scheduled'])) {
            return back()->with('error', 'Only scheduled maintenance can be deleted.');
        }

        $maintenance->delete();

        return redirect()->route('assets.maintenances.index')->with('success', 'Maintenance deleted.');
    }
}
