<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Bed;
use App\Models\Ward;
use App\Services\IdReuseService;

class BedController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'ward_id'    => 'required|exists:wards,id',
            'bed_number' => 'required|string|max:20',
            'status'     => 'required|in:available,occupied,maintenance',
            'notes'      => 'nullable|string',
        ]);

        // Check for duplicate bed number in same ward
        $exists = Bed::where('ward_id', $request->ward_id)
                     ->where('bed_number', $request->bed_number)->exists();
        if ($exists) {
            return back()->withErrors(['bed_number' => 'This bed number already exists in this ward.'])->withInput();
        }

        app(\App\Services\IdReuseService::class)->create(
            \App\Models\Bed::class,
            $request->only('ward_id', 'bed_number', 'status', 'notes'),
            'Bed created'
        );

        // Sync ward available_beds count
        $this->syncWardBedCount($request->ward_id);

        return back()->with('success', 'Bed added successfully.');
    }

    public function update(Request $request, Bed $bed)
    {
        $request->validate([
            'bed_number' => 'required|string|max:20',
            'status'     => 'required|in:available,occupied,maintenance',
            'notes'      => 'nullable|string',
        ]);

        $bed->update($request->only('bed_number', 'status', 'notes'));

        // Sync ward available_beds count
        $this->syncWardBedCount($bed->ward_id);

        return back()->with('success', 'Bed updated successfully.');
    }

    public function destroy(Bed $bed)
    {
        return DB::transaction(function () use ($bed) {
            $bed = Bed::where('id', $bed->id)->lockForUpdate()->first();

            if (!$bed) {
                return back();
            }

            if ($bed->status === 'occupied') {
                return back()->with('error', 'Cannot delete an occupied bed. Please discharge the patient first.');
            }

            if (\App\Models\Admission::where('bed_id', $bed->id)->exists()) {
                return back()->with('error', 'Cannot delete bed because historical admission records are associated with it.');
            }

            $wardId = $bed->ward_id;

            app(\App\Services\IdReuseService::class)->release($bed, 'Bed deleted');

            $bed->delete();

            // Sync ward bed counts
            $this->syncWardBedCount($wardId);

            return back()->with('success', 'Bed deleted successfully.');
        });
    }

    /**
     * AJAX: Return available beds for a given ward as JSON.
     */
    public function getAvailableBeds(Ward $ward)
    {
        $beds = $ward->beds()->where('status', 'available')->orderBy('bed_number')->get(['id', 'bed_number', 'status']);
        return response()->json($beds);
    }

    /**
     * Sync the ward's total_beds and available_beds from the beds table.
     */
    private function syncWardBedCount(int $wardId): void
    {
        $ward = Ward::find($wardId);
        if ($ward) {
            $total     = Bed::where('ward_id', $wardId)->count();
            $available = Bed::where('ward_id', $wardId)->where('status', 'available')->count();
            $ward->update(['total_beds' => $total, 'available_beds' => $available]);
        }
    }
}
