<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Designation;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

class DesignationController extends Controller
{
    // ── List all designations ─────────────────────────────────────────────────
    public function index(Request $request)
    {
        $query = Designation::withCount('staff');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $designations = $query->orderBy('name')->get();

        return view('hrm.designations.index', compact('designations'));
    }

    // ── Show create form ──────────────────────────────────────────────────────
    public function create()
    {
        return view('hrm.designations.create');
    }

    // ── Store new designation ─────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'name'   => 'required|string|max:255|unique:designations,name',
            'status' => 'required|in:active,inactive',
        ]);

        Designation::create([
            'name'   => trim($request->name),
            'status' => $request->status,
        ]);

        return redirect()->route('designations.index')
                         ->with('success', "Designation \"{$request->name}\" created successfully.");
    }

    // ── Show edit form ────────────────────────────────────────────────────────
    public function edit(Designation $designation)
    {
        return view('hrm.designations.edit', compact('designation'));
    }

    // ── Update designation ────────────────────────────────────────────────────
    public function update(Request $request, Designation $designation)
    {
        $request->validate([
            'name'   => 'required|string|max:255|unique:designations,name,' . $designation->id,
            'status' => 'required|in:active,inactive',
        ]);

        $designation->update([
            'name'   => trim($request->name),
            'status' => $request->status,
        ]);

        return redirect()->route('designations.index')
                         ->with('success', "Designation \"{$designation->name}\" updated successfully.");
    }

    // ── Toggle active / inactive ──────────────────────────────────────────────
    public function toggleStatus(Designation $designation)
    {
        $designation->update([
            'status' => $designation->status === 'active' ? 'inactive' : 'active',
        ]);

        $label = $designation->status === 'active' ? 'activated' : 'deactivated';
        return redirect()->route('designations.index')
                         ->with('success', "Designation \"{$designation->name}\" {$label}.");
    }

    // ── Safe delete ───────────────────────────────────────────────────────────
    public function destroy(Designation $designation)
    {
        // Prevent deletion if staff members use this designation
        $usageCount = Staff::where('designation', $designation->name)->count();

        if ($usageCount > 0) {
            return redirect()->route('designations.index')
                             ->with('error', "Cannot delete \"{$designation->name}\" — it is assigned to {$usageCount} staff member(s). Deactivate it instead.");
        }

        $name = $designation->name;
        $designation->delete();

        return redirect()->route('designations.index')
                         ->with('success', "Designation \"{$name}\" deleted successfully.");
    }
}
