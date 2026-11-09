<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Unit;
use App\Services\IdReuseService;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::orderBy('name')->get();
        return view('medicines.units.index', compact('units'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:units,name',
        ]);

        app(IdReuseService::class)->create(\App\Models\Unit::class, [
            'name'   => ucfirst(trim($request->name)),
            'status' => 1,
        ], 'Unit created');

        return redirect()->route('units.index')->with('success', 'Unit "' . $request->name . '" added successfully.');
    }

    public function update(Request $request, Unit $unit)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:units,name,' . $unit->id,
        ]);

        $unit->update(['name' => ucfirst(trim($request->name))]);

        return redirect()->route('units.index')->with('success', 'Unit updated successfully.');
    }

    public function destroy(Unit $unit)
    {
        return DB::transaction(function () use ($unit) {
            $unit = Unit::where('id', $unit->id)->lockForUpdate()->first();
            if (!$unit) {
                return redirect()->route('units.index')->with('error', 'Unit not found.');
            }

            if ($unit->medicines()->count() > 0) {
                return redirect()->route('units.index')->with('error', 'Cannot delete unit — it is assigned to one or more medicines.');
            }

            if (\App\Models\InvItem::where('unit_id', $unit->id)->exists()) {
                return redirect()->route('units.index')->with('error', 'Cannot delete unit — it is assigned to one or more inventory items.');
            }

            app(IdReuseService::class)->release($unit, 'Unit deleted');
            $unit->delete();
            return redirect()->route('units.index')->with('success', 'Unit deleted successfully.');
        });
    }

    public function toggle(Unit $unit)
    {
        $unit->update(['status' => !$unit->status]);
        $state = $unit->status ? 'activated' : 'deactivated';
        return redirect()->route('units.index')->with('success', "Unit \"{$unit->name}\" {$state}.");
    }
}
