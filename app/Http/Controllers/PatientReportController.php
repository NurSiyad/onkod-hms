<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Department;
use App\Models\Bill;

class PatientReportController extends Controller
{
    /**
     * Show the medical report search/filter page.
     */
    public function index(Request $request)
    {
        $patients    = Patient::orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        $doctors     = Staff::with('user')
                            ->where('designation', 'Doctor')
                            ->where('status', 1)
                            ->orderBy('first_name')
                            ->get();

        $report   = null;
        $patient  = null;
        $filters  = $request->only(['patient_id', 'date_from', 'date_to', 'type', 'department_id', 'staff_id']);

        if ($request->filled('patient_id')) {
            $patient = Patient::with([
                'appointments.staff',
                'appointments.department',
                'appointments.bills',
                'appointments.labReports.labTest',
                'appointments.prescriptions',
                'admissions.ward',
                'admissions.bed',
                'admissions.staff',
                'admissions.bills',
                'admissions.labReports.labTest',
                'admissions.prescriptions',
                'bills.radiologyRequests',
                'bills.labReports.labTest',
                'bills.labReports.labTests',
                'bills.appointment',
                'labReports.labTest',
                'labReports.labTests',
                'labReports.componentResults',
                'labReports.staff',
                'emergencyCases.staff',
                'emergencyCases.department',
                'emergencyCases.vitalSigns',
                'vitalSigns.recorder',
                'nursingNotes.nurse',
                'radiologyRequests.doctor',
                'radiologyRequests.technician',
                'operations.surgeon',
                'operations.department',
                'referrals.referringStaff',
                'referrals.referringDepartment',
                'referrals.receivingStaff',
                'referrals.receivingDepartment',
                'prescriptions.staff',
                'maternities.attendingDoctor',
                'maternities.attendingMidwife',
                'maternities.ancVisits.staff',
                'maternities.ancVisits.midwife',
                'maternities.deliveries.attendingDoctor',
                'maternities.deliveries.attendingMidwife',
                'maternities.deliveries.newborns',
                'maternities.newborns',
                'ancVisits.staff',
                'ancVisits.midwife',
                'deliveries.attendingDoctor',
                'deliveries.attendingMidwife',
                'deliveries.newborns',
                'deliveredNewborns',
                'partographs.doctor',
                'partographs.midwife',
                'partographs.observations.recordedBy',
                'maternities.partographs.doctor',
                'maternities.partographs.midwife',
                'maternities.partographs.latestObservation',
            ])->findOrFail($request->patient_id);

            // ── Filter appointments ───────────────────────────────────
            $appointments = $patient->appointments;

            if ($request->filled('date_from')) {
                $appointments = $appointments->where('appointment_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $appointments = $appointments->where('appointment_date', '<=', $request->date_to . ' 23:59:59');
            }
            if ($request->filled('department_id')) {
                $appointments = $appointments->where('department_id', $request->department_id);
            }
            if ($request->filled('staff_id')) {
                $appointments = $appointments->where('staff_id', $request->staff_id);
            }

            // ── Filter admissions ────────────────────────────────────
            $admissions = $patient->admissions;
            if ($request->filled('date_from')) {
                $admissions = $admissions->filter(function ($a) use ($request) {
                    return $a->admission_date >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $admissions = $admissions->filter(function ($a) use ($request) {
                    return $a->admission_date <= $request->date_to . ' 23:59:59';
                });
            }
            if ($request->filled('staff_id')) {
                $admissions = $admissions->where('staff_id', $request->staff_id);
            }

            // ── Filter emergency cases ────────────────────────────────
            $emergencyCases = $patient->emergencyCases;
            if ($request->filled('date_from')) {
                $emergencyCases = $emergencyCases->filter(function ($e) use ($request) {
                    return $e->arrival_at >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $emergencyCases = $emergencyCases->filter(function ($e) use ($request) {
                    return $e->arrival_at <= $request->date_to . ' 23:59:59';
                });
            }
            if ($request->filled('department_id')) {
                $emergencyCases = $emergencyCases->where('department_id', $request->department_id);
            }
            if ($request->filled('staff_id')) {
                $emergencyCases = $emergencyCases->where('staff_id', $request->staff_id);
            }

            // ── Filter vital signs ────────────────────────────────────
            $vitalSigns = $patient->vitalSigns;
            if ($request->filled('date_from')) {
                $vitalSigns = $vitalSigns->filter(function ($v) use ($request) {
                    return $v->recorded_at >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $vitalSigns = $vitalSigns->filter(function ($v) use ($request) {
                    return $v->recorded_at <= $request->date_to . ' 23:59:59';
                });
            }

            // ── Filter nursing notes ──────────────────────────────────
            $nursingNotes = $patient->nursingNotes;
            if ($request->filled('date_from')) {
                $nursingNotes = $nursingNotes->filter(function ($n) use ($request) {
                    return $n->noted_at >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $nursingNotes = $nursingNotes->filter(function ($n) use ($request) {
                    return $n->noted_at <= $request->date_to . ' 23:59:59';
                });
            }

            // ── Filter radiology requests ─────────────────────────────
            $radiologyRequests = $patient->radiologyRequests;
            if ($request->filled('date_from')) {
                $radiologyRequests = $radiologyRequests->filter(function ($r) use ($request) {
                    return $r->request_date >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $radiologyRequests = $radiologyRequests->filter(function ($r) use ($request) {
                    return $r->request_date <= $request->date_to . ' 23:59:59';
                });
            }
            if ($request->filled('staff_id')) {
                $radiologyRequests = $radiologyRequests->where('staff_id', $request->staff_id);
            }

            // ── Filter operations ─────────────────────────────────────
            $operations = $patient->operations;
            if ($request->filled('date_from')) {
                $operations = $operations->filter(function ($o) use ($request) {
                    return $o->operation_date >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $operations = $operations->filter(function ($o) use ($request) {
                    return $o->operation_date <= $request->date_to . ' 23:59:59';
                });
            }
            if ($request->filled('department_id')) {
                $operations = $operations->where('department_id', $request->department_id);
            }
            if ($request->filled('staff_id')) {
                $operations = $operations->where('surgeon_id', $request->staff_id);
            }

            // ── Filter referrals ──────────────────────────────────────
            $referrals = $patient->referrals;
            if ($request->filled('date_from')) {
                $referrals = $referrals->filter(function ($r) use ($request) {
                    return $r->referral_date >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $referrals = $referrals->filter(function ($r) use ($request) {
                    return $r->referral_date <= $request->date_to . ' 23:59:59';
                });
            }
            if ($request->filled('department_id')) {
                $referrals = $referrals->filter(function ($r) use ($request) {
                    return $r->referring_department_id == $request->department_id || $r->receiving_department_id == $request->department_id;
                });
            }
            if ($request->filled('staff_id')) {
                $referrals = $referrals->filter(function ($r) use ($request) {
                    return $r->referring_staff_id == $request->staff_id || $r->receiving_staff_id == $request->staff_id;
                });
            }

            // ── Apply type filter ────────────────────────────────────
            if ($request->type === 'outpatient') {
                $admissions = collect();
                $nursingNotes = collect();
                $operations = collect();
            } elseif ($request->type === 'inpatient') {
                $appointments = collect();
                $emergencyCases = collect();
            }

            // ── Filter prescriptions ─────────────────────────────────
            $prescriptions = $patient->prescriptions;
            if ($request->filled('date_from')) {
                $prescriptions = $prescriptions->where('prescribed_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $prescriptions = $prescriptions->where('prescribed_date', '<=', $request->date_to . ' 23:59:59');
            }
            if ($request->filled('staff_id')) {
                $prescriptions = $prescriptions->where('staff_id', $request->staff_id);
            }

            // ── Filter lab reports ───────────────────────────────────
            $labReports = $patient->labReports;
            if ($request->filled('date_from')) {
                $labReports = $labReports->where('test_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $labReports = $labReports->where('test_date', '<=', $request->date_to . ' 23:59:59');
            }
            if ($request->filled('staff_id')) {
                $labReports = $labReports->where('staff_id', $request->staff_id);
            }

            // ── Filter pharmacy sales ────────────────────────────────
            $pharmacySalesQuery = \App\Models\PharmacySale::with(['items.medicine'])
                                    ->where('patient_id', $patient->id);
            if ($request->filled('date_from')) {
                $pharmacySalesQuery->where('sale_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $pharmacySalesQuery->where('sale_date', '<=', $request->date_to . ' 23:59:59');
            }
            $pharmacySales = $pharmacySalesQuery->latest()->get();

            // ── Filter bills ─────────────────────────────────────────
            $allBills = $patient->bills;
            if ($request->filled('date_from')) {
                $allBills = $allBills->where('created_at', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $allBills = $allBills->where('created_at', '<=', $request->date_to . ' 23:59:59');
            }

            // ── Billing summary (Bills + Pharmacy Sales) ─────────────
            $billsCount    = $allBills->count() + $pharmacySales->count();
            $totalBilled   = $allBills->sum('total') + $pharmacySales->sum('total_amount');
            $totalPaid     = $allBills->sum('paid_amount') + $pharmacySales->sum('paid_amount');
            $totalOutstanding = max(0, $totalBilled - $totalPaid);

            // ── Filter maternities ────────────────────────────────────
            $maternities = $patient->maternities;
            if ($request->filled('date_from')) {
                $maternities = $maternities->filter(function ($m) use ($request) {
                    return ($m->created_at && $m->created_at->format('Y-m-d') >= $request->date_from)
                        || ($m->lmp && $m->lmp->format('Y-m-d') >= $request->date_from)
                        || ($m->edd && $m->edd->format('Y-m-d') >= $request->date_from);
                });
            }
            if ($request->filled('date_to')) {
                $maternities = $maternities->filter(function ($m) use ($request) {
                    return ($m->created_at && $m->created_at->format('Y-m-d') <= $request->date_to)
                        || ($m->lmp && $m->lmp->format('Y-m-d') <= $request->date_to);
                });
            }
            if ($request->filled('staff_id')) {
                $maternities = $maternities->filter(function ($m) use ($request) {
                    return $m->attending_doctor_id == $request->staff_id || $m->attending_midwife_id == $request->staff_id;
                });
            }

            // ── Filter ANC visits ─────────────────────────────────────
            $ancVisits = $patient->ancVisits;
            if ($request->filled('date_from')) {
                $ancVisits = $ancVisits->filter(function ($a) use ($request) {
                    return $a->visit_date && $a->visit_date->format('Y-m-d') >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $ancVisits = $ancVisits->filter(function ($a) use ($request) {
                    return $a->visit_date && $a->visit_date->format('Y-m-d') <= $request->date_to;
                });
            }
            if ($request->filled('staff_id')) {
                $ancVisits = $ancVisits->filter(function ($a) use ($request) {
                    return $a->staff_id == $request->staff_id || $a->midwife_id == $request->staff_id;
                });
            }

            // ── Filter deliveries ─────────────────────────────────────
            $deliveries = $patient->deliveries;
            if ($request->filled('date_from')) {
                $deliveries = $deliveries->filter(function ($d) use ($request) {
                    return $d->delivery_date && $d->delivery_date->format('Y-m-d') >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $deliveries = $deliveries->filter(function ($d) use ($request) {
                    return $d->delivery_date && $d->delivery_date->format('Y-m-d') <= $request->date_to;
                });
            }
            if ($request->filled('staff_id')) {
                $deliveries = $deliveries->filter(function ($d) use ($request) {
                    return $d->attending_doctor_id == $request->staff_id || $d->attending_midwife_id == $request->staff_id;
                });
            }

            // ── Filter newborns ───────────────────────────────────────
            $newborns = $patient->deliveredNewborns;
            if ($request->filled('date_from')) {
                $newborns = $newborns->filter(function ($n) use ($request) {
                    return $n->birth_date_time && $n->birth_date_time->format('Y-m-d') >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $newborns = $newborns->filter(function ($n) use ($request) {
                    return $n->birth_date_time && $n->birth_date_time->format('Y-m-d') <= $request->date_to;
                });
            }

            // ── Filter partographs ────────────────────────────────────
            $partographs = $patient->partographs;
            if ($request->filled('date_from')) {
                $partographs = $partographs->filter(function ($pg) use ($request) {
                    return $pg->start_time && $pg->start_time->format('Y-m-d') >= $request->date_from;
                });
            }
            if ($request->filled('date_to')) {
                $partographs = $partographs->filter(function ($pg) use ($request) {
                    return $pg->start_time && $pg->start_time->format('Y-m-d') <= $request->date_to;
                });
            }
            if ($request->filled('staff_id')) {
                $partographs = $partographs->filter(function ($pg) use ($request) {
                    return $pg->doctor_id == $request->staff_id || $pg->midwife_id == $request->staff_id;
                });
            }

            $report = [
                'appointments'     => $appointments->sortByDesc('appointment_date'),
                'admissions'       => $admissions->sortByDesc('admission_date'),
                'billing_summary'  => [
                    'total_bills'      => $billsCount,
                    'total_billed'     => $totalBilled,
                    'total_paid'       => $totalPaid,
                    'total_outstanding'=> $totalOutstanding,
                ],
                'bills'            => $allBills->sortByDesc('created_at'),
                'prescriptions'    => $prescriptions->sortByDesc('prescribed_date'),
                'lab_reports'      => $labReports->sortByDesc('test_date'),
                'pharmacy_sales'   => $pharmacySales,
                'emergency_cases'  => $emergencyCases->sortByDesc('arrival_at'),
                'vital_signs'      => $vitalSigns->sortByDesc('recorded_at'),
                'nursing_notes'    => $nursingNotes->sortByDesc('noted_at'),
                'radiology_requests'=> $radiologyRequests->sortByDesc('request_date'),
                'operations'       => $operations->sortByDesc('operation_date'),
                'referrals'        => $referrals->sortByDesc('referral_date'),
                'maternities'      => $maternities->sortByDesc('created_at'),
                'anc_visits'       => $ancVisits->sortByDesc('visit_date'),
                'partographs'      => $partographs->sortByDesc('start_time'),
                'deliveries'       => $deliveries->sortByDesc('delivery_date'),
                'newborns'         => $newborns->sortByDesc('birth_date_time'),
            ];
        }

        return view('reports.medical_report', compact(
            'patients', 'departments', 'doctors',
            'patient', 'report', 'filters'
        ));
    }
}