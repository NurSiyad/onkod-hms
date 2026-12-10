<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Medicine;
use App\Models\LabTest;
use App\Models\Account;
use Carbon\Carbon;

class QueueController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Lab technicians may only see released lab reports; use a constrained eager load
        $labReportsEager = $user->isLabTechnician()
            ? ['labReports' => fn($q) => $q->where('is_released', true)]
            : ['labReports'];

        $query = Appointment::with(array_merge(
                    $labReportsEager,
                    ['patient', 'staff.user', 'department', 'prescriptions', 'bills', 'radiologyRequests']
                ))
                ->whereDate('appointment_date', Carbon::today());

        // If doctor, only show their own queue
        if ($user->isDoctor()) {
            $query->whereHas('staff', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        // Sort queue: in_progress first, then confirmed, then pending, then others
        $appointments = $query->get()->sortBy(function($appointment) {
            $statusOrder = [
                'in_progress' => 1,
                'confirmed' => 2,
                'pending' => 3,
                'completed' => 4,
                'cancelled' => 5,
            ];
            return $statusOrder[$appointment->status] ?? 99;
        })->values();

        $medicines = Medicine::where('status', 1)->orderBy('name')->get();
        $labTests = LabTest::where('status', true)->orderBy('name')->get();
        $accounts = Account::selectableActive()->orderBy('name')->get();
        $discountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();
        $radiologyServiceTypes = \App\Models\RadiologyServiceType::where('status', true)->orderBy('name')->get();
        $technicians = \App\Models\User::with('staff')->where('status', 1)->get()->filter(function($u) {
            return !$u->isRootAdmin() && $u->isRadiologyTechnician() && $u->hasPermission('radiology.assignable');
        })->sortBy('name')->values();

        // Emergency Cases for Today's Queue (#35)
        $canViewEmergency = $user->isRootAdmin() || ($user->hasPermission('emergency.view') && $user->canShowAction('queue.emergency_cases'));
        if ($canViewEmergency) {
            $emgQuery = \App\Models\EmergencyCase::with(['patient', 'staff.user', 'department'])
                ->whereDate('arrival_at', Carbon::today());

            if ($user->isDoctor()) {
                $staffId = $user->staff?->id;
                $emgQuery->where('staff_id', $staffId ?? -1);
            }

            $emergencyCases = $emgQuery->orderBy('arrival_at', 'desc')->get();
        } else {
            $emergencyCases = collect();
        }

        // Phase 4: Pass user's discount limit percent for client-side intercept in generateBillModal.
        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit($user);
        $discountLimitPct = $userLimit ? (float)$userLimit->max_discount_percent : null;

        return view('queue.index', compact('appointments', 'medicines', 'labTests', 'accounts', 'discountAccounts', 'radiologyServiceTypes', 'technicians', 'emergencyCases', 'discountLimitPct'));
    }

    public function liveJson()
    {
        $user = auth()->user();

        // Lab technicians may only see released lab reports; use a constrained eager load
        $labReportsEager = $user->isLabTechnician()
            ? ['labReports' => fn($q) => $q->where('is_released', true)]
            : ['labReports'];

        $query = Appointment::with(array_merge(
                    $labReportsEager,
                    ['patient', 'staff.user', 'department', 'prescriptions', 'bills', 'radiologyRequests']
                ))
                ->whereDate('appointment_date', Carbon::today());

        if ($user->isDoctor()) {
            $query->whereHas('staff', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        $appointments = $query->get()->sortBy(function($appointment) {
            $statusOrder = [
                'in_progress' => 1,
                'confirmed' => 2,
                'pending' => 3,
                'completed' => 4,
                'cancelled' => 5,
            ];
            return $statusOrder[$appointment->status] ?? 99;
        })->values();

        $html = view('queue.partials.rows', compact('appointments'))->render();

        return response()->json([
            'html' => $html,
            'hash' => md5($html)
        ]);
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,in_progress,completed,cancelled'
        ]);

        // Enforce action-level permissions for cancel and complete
        if ($request->status === 'cancelled' && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('appointments.cancel')) {
            abort(403, 'Unauthorized action. You do not have permission to cancel appointments.');
        }
        if ($request->status === 'completed' && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('appointments.complete')) {
            abort(403, 'Unauthorized action. You do not have permission to complete appointments.');
        }

        $appointment->update([
            'status' => $request->status
        ]);

        return redirect()->route('queue.index')->with('success', 'Queue status updated successfully.');
    }

    public function getTodayLabTests(\App\Models\Patient $patient, Request $request)
    {
        $appointmentId = $request->query('appointment_id');

        $query = \App\Models\LabReport::where('patient_id', $patient->id)
            ->whereNull('bill_id');

        // Lab technicians must only see released lab requests
        if (auth()->user()->isLabTechnician()) {
            $query->where('is_released', true);
        }

        if ($appointmentId) {
            $query->where('appointment_id', $appointmentId);
        } else {
            $query->whereDate('test_date', Carbon::today());
        }

        $reports = $query->with('labTests')->get();

        $canViewPrices = auth()->user()->canViewLabPrices();

        $tests = [];
        foreach ($reports as $report) {
            if ($report->labTests->isNotEmpty()) {
                foreach ($report->labTests as $test) {
                    $item = [
                        'id' => $test->id,
                        'report_id' => $report->id,
                        'name' => $test->name,
                    ];
                    if ($canViewPrices) {
                        $item['cost'] = floatval($test->cost);
                    }
                    $tests[] = $item;
                }
            } elseif ($report->lab_test_id) {
                $test = $report->labTest;
                if ($test) {
                    $item = [
                        'id' => $test->id,
                        'report_id' => $report->id,
                        'name' => $test->name,
                    ];
                    if ($canViewPrices) {
                        $item['cost'] = floatval($test->cost);
                    }
                    $tests[] = $item;
                }
            }
        }

        return response()->json([
            'success' => true,
            'tests' => $tests
        ]);
    }

    public function getTodayRadiologyRequests(\App\Models\Patient $patient, Request $request)
    {
        $appointmentId = $request->query('appointment_id');

        $query = \App\Models\RadiologyRequest::where('patient_id', $patient->id)
            ->whereNull('bill_id')
            ->where('payment_status', 'unpaid');

        if ($appointmentId) {
            $query->where('appointment_id', $appointmentId);
        } else {
            $query->whereDate('request_date', Carbon::today());
        }

        $requests = $query->get();

        $rads = [];
        foreach ($requests as $req) {
            $rads[] = [
                'id' => $req->id,
                'name' => $req->serviceTypeLabel() . ': ' . $req->service_name,
                'cost' => floatval($req->cost),
            ];
        }

        return response()->json([
            'success' => true,
            'requests' => $rads
        ]);
    }
}
