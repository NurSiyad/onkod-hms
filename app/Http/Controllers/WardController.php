<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Ward;
use App\Models\Department;
use App\Models\Patient;
use App\Services\IdReuseService;

class WardController extends Controller
{
    public function index()
    {
        $wards = Ward::with(['department', 'patient', 'beds'])->latest()->get();
        $stats = [
            'total_wards'   => Ward::count(),
            'total_beds'    => Ward::sum('total_beds'),
            'available'     => Ward::sum('available_beds'),
            'occupied'      => Ward::sum('total_beds') - Ward::sum('available_beds'),
        ];
        return view('wards.index', compact('wards', 'stats'));
    }

    public function create()
    {
        $departments = Department::where('status', 1)->get();
        $patients    = Patient::get();
        return view('wards.create', compact('departments', 'patients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'ward_type'     => 'required|in:general,ICU,maternity,pediatric,surgical',
            'department_id' => 'nullable|exists:departments,id',
            'notes'         => 'nullable|string',
        ]);

        app(\App\Services\IdReuseService::class)->create(
            \App\Models\Ward::class,
            [
                'name'           => $request->name,
                'ward_type'      => $request->ward_type,
                'total_beds'     => 0,
                'available_beds' => 0,
                'department_id'  => $request->department_id,
                'notes'          => $request->notes,
            ],
            'Ward created'
        );

        return redirect()->route('wards.index')->with('success', 'Ward created successfully.');
    }

    public function edit(Ward $ward)
    {
        $departments = Department::where('status', 1)->get();
        $patients    = Patient::get();
        return view('wards.edit', compact('ward', 'departments', 'patients'));
    }

    public function update(Request $request, Ward $ward)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'total_beds'     => 'required|integer|min:1',
            'available_beds' => 'required|integer|min:0',
        ]);

        $ward->update($request->only([
            'name', 'ward_type', 'total_beds', 'available_beds',
            'department_id', 'patient_id', 'notes', 'status'
        ]));

        return redirect()->route('wards.index')->with('success', 'Ward updated successfully.');
    }

    public function show(Ward $ward)
    {
        $ward->load(['department', 'patient', 'beds.admission.patient']);
        return view('wards.show', compact('ward'));
    }

    public function destroy(Ward $ward)
    {
        return DB::transaction(function () use ($ward) {
            $ward = Ward::where('id', $ward->id)->lockForUpdate()->first();

            if (!$ward) {
                return redirect()->route('wards.index');
            }

            if ($ward->beds()->exists()) {
                return back()->with('error', 'Cannot delete ward because it contains beds. Remove or reassign beds first.');
            }

            if (\App\Models\Admission::where('ward_id', $ward->id)->exists()) {
                return back()->with('error', 'Cannot delete ward because historical admission records are associated with it.');
            }

            app(\App\Services\IdReuseService::class)->release($ward, 'Ward deleted');

            $ward->delete();
            return redirect()->route('wards.index')->with('success', 'Ward deleted successfully.');
        });
    }
}
