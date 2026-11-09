<?php

namespace App\Http\Controllers;

use App\Models\FixedAsset;
use App\Models\FixedAssetTransfer;
use App\Models\Department;
use App\Models\Staff;
use App\Models\Ward;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetTransferController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $query = FixedAssetTransfer::with(['asset', 'requester', 'approver'])->orderBy('created_at', 'desc');

        if ($request->filled('status')) $query->where('status', $request->status);

        $transfers = $query->paginate(20)->appends($request->query());

        return view('assets.transfers.index', compact('transfers'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.transfer')) abort(403);

        $assets      = FixedAsset::whereNotIn('status', ['disposed', 'retired'])->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $staffList   = Staff::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
        $wards       = Ward::orderBy('name')->get();
        $warehouses  = Warehouse::where('status', 'active')->orderBy('name')->get();

        // Pre-select asset from query param
        $selectedAsset = $request->filled('asset_id')
            ? FixedAsset::find($request->asset_id)
            : null;

        return view('assets.transfers.create', compact('assets', 'departments', 'staffList', 'wards', 'warehouses', 'selectedAsset'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('assets.transfer')) abort(403);

        $request->validate([
            'fixed_asset_id' => 'required|exists:fixed_assets,id',
            'from_type'      => 'nullable|string',
            'from_id'        => 'nullable|integer',
            'from_location'  => 'nullable|string|max:255',
            'to_type'        => 'required|string',
            'to_id'          => 'nullable|integer',
            'to_location'    => 'nullable|string|max:255',
            'transfer_date'  => 'required|date',
            'reason'         => 'nullable|string',
        ]);

        FixedAssetTransfer::create([
            'fixed_asset_id' => $request->fixed_asset_id,
            'from_type'      => $request->from_type,
            'from_id'        => $request->from_id,
            'from_location'  => $request->from_location,
            'to_type'        => $request->to_type,
            'to_id'          => $request->to_id,
            'to_location'    => $request->to_location,
            'transfer_date'  => $request->transfer_date,
            'reason'         => $request->reason,
            'status'         => 'pending',
            'requested_by'   => auth()->id(),
        ]);

        return redirect()->route('assets.transfers.index')->with('success', 'Transfer request created.');
    }

    public function show(FixedAssetTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('assets.view')) abort(403);

        $transfer->load(['asset', 'requester', 'approver']);

        return view('assets.transfers.show', compact('transfer'));
    }

    public function approve(FixedAssetTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('assets.transfer')) abort(403);

        if ($transfer->status !== 'pending') {
            return back()->with('error', 'Transfer is no longer pending.');
        }

        DB::transaction(function () use ($transfer) {
            $transfer->update([
                'status'      => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Update asset location snapshot
            $transfer->asset->update([
                'assigned_to'       => $transfer->to_type,
                'assigned_id'       => $transfer->to_id,
                'assigned_location' => $transfer->to_location,
            ]);
        });

        return back()->with('success', 'Transfer approved.');
    }

    public function reject(FixedAssetTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('assets.transfer')) abort(403);

        if ($transfer->status !== 'pending') {
            return back()->with('error', 'Transfer is no longer pending.');
        }

        $transfer->update([
            'status'      => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Transfer rejected.');
    }

    public function destroy(FixedAssetTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('assets.delete')) abort(403);

        if ($transfer->status !== 'pending') {
            return back()->with('error', 'Only pending transfers can be deleted.');
        }

        $transfer->delete();

        return redirect()->route('assets.transfers.index')->with('success', 'Transfer deleted.');
    }
}
