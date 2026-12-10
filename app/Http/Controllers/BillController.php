<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bill;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\TransactionLog;
use App\Models\ErpJournalEntry;
use Illuminate\Support\Facades\DB;

class BillController extends Controller
{
    public function checkConsultationFee(Request $request)
    {
        $patientId = $request->query('patient_id');
        $appointmentId = $request->query('appointment_id');

        $hasPaid = false;
        $amount = 0.00;
        $message = '';

        if ($appointmentId) {
            $appointment = Appointment::with(['bills'])->find($appointmentId);
            if (!$appointment) {
                return response()->json([
                    'success' => false,
                    'has_paid' => false,
                    'amount' => 0.00,
                    'message' => 'The selected appointment does not exist.'
                ], 422);
            }
            if ($patientId && (int)$appointment->patient_id !== (int)$patientId) {
                return response()->json([
                    'success' => false,
                    'has_paid' => false,
                    'amount' => 0.00,
                    'message' => 'The selected appointment does not belong to the selected patient.'
                ], 422);
            }

            $amount = floatval($appointment->card_fee);
                // Case 1: Paid at booking (account_id is set)
                if (!empty($appointment->account_id) && $amount > 0) {
                    $hasPaid = true;
                    $message = "The Consultation Fee of $" . number_format($amount, 2) . " was already paid during appointment booking.";
                } 
                // Case 2: Already billed in a previous bill for this appointment
                else {
                    $existingBills = $appointment->bills()->get();
                    foreach ($existingBills as $eb) {
                        $hasBilledConsult = false;
                        if (!empty($eb->notes)) {
                            $decoded = is_array($eb->notes) ? $eb->notes : json_decode($eb->notes, true);
                            if (is_array($decoded) && !empty($decoded['items']) && is_array($decoded['items'])) {
                                foreach ($decoded['items'] as $item) {
                                    $itemType = strtolower(trim($item['type'] ?? ''));
                                    if (in_array($itemType, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee']) || str_contains(strtolower($item['name'] ?? ''), 'consultation')) {
                                        $hasBilledConsult = true;
                                        break;
                                    }
                                }
                            } else {
                                if (!$eb->labReports()->exists() && !$eb->radiologyRequests()->exists()) {
                                    $hasBilledConsult = true;
                                }
                            }
                        } else {
                            if (!$eb->labReports()->exists() && !$eb->radiologyRequests()->exists()) {
                                $hasBilledConsult = true;
                            }
                        }

                        if ($hasBilledConsult) {
                            $hasPaid = true;
                            $message = "A bill (#{$eb->bill_number}) has already been generated for this appointment, which includes the consultation.";
                            break;
                        }
                    }
                }
            }
        // When no explicit appointment ID is supplied, do NOT silently infer or bind
        // to the patient's latest appointment. Patient-only billing must not unexpectedly
        // import consultation fees from historical appointments.

        return response()->json([
            'success' => true,
            'has_paid' => $hasPaid,
            'amount' => $amount,
            'message' => $message
        ]);
    }

    /**
     * D1 Fix: AJAX endpoint returning appointments for a specific patient only.
     * Replaces the full system-wide pre-load in create() / edit() that exposed
     * all patients' appointment metadata in the rendered HTML.
     *
     * Returns only confirmed and completed appointments — the original eligible
     * billing statuses preserved from before the undocumented Phase 2 broadening.
     */
    public function getPatientAppointments(Request $request)
    {
        $patientId = $request->query('patient_id');

        if (!$patientId) {
            return response()->json([]);
        }

        // Verify patient exists.
        if (!\App\Models\Patient::where('id', $patientId)->exists()) {
            return response()->json(['error' => 'Patient not found.'], 422);
        }

        // Phase 4 D1: Return only confirmed/completed appointments for this patient.
        // Excludes pending, in_progress, and cancelled — restoring the original billing eligibility policy.
        $appointments = Appointment::where('patient_id', $patientId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->latest('appointment_date')
            ->get(['id', 'patient_id', 'appointment_date', 'status']);

        return response()->json($appointments->map(fn($apt) => [
            'id'               => $apt->id,
            'patient_id'       => $apt->patient_id,
            'appointment_date' => $apt->appointment_date,
            'status'           => $apt->status,
            'label'            => 'APT-' . $apt->id . ' — ' . \Carbon\Carbon::parse($apt->appointment_date)->format('M d, Y') . ' (' . ucfirst($apt->status) . ')',
        ]));
    }

    public function getAppointmentServices(Request $request)
    {
        $appointmentId = $request->query('appointment_id');
        $patientId = $request->query('patient_id');
        $currentBillId = $request->query('bill_id');
        $scope = $request->query('scope'); // 'all' for patient-wide discovery

        if (!$appointmentId && !$patientId) {
            return response()->json(['success' => false, 'services' => []]);
        }

        $appointment = null;
        if ($appointmentId) {
            $appointment = Appointment::with(['bills'])->find($appointmentId);
            if (!$appointment) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected appointment does not exist.'
                ], 422);
            }
            if ($patientId && (int)$appointment->patient_id !== (int)$patientId) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected appointment does not belong to the selected patient.'
                ], 422);
            }
        }

        $services = [];
        $isPatientWide = ($scope === 'all' && empty($appointmentId) && !empty($patientId));

        // Discover eligible appointments for patient-wide mode
        $eligibleAppointments = collect();
        $eligibleAppointmentIds = [];
        // For lab/radiology discovery we use ALL patient appointments (any status),
        // matching Today's Queue behaviour which does not filter by appointment status.
        // Consultation fees remain restricted to confirmed/completed appointments only.
        $serviceEligibleAppointmentIds = [];
        if ($isPatientWide) {
            $eligibleAppointments = Appointment::where('patient_id', $patientId)
                ->whereIn('status', ['confirmed', 'completed'])
                ->with(['bills'])
                ->get();
            $eligibleAppointmentIds = $eligibleAppointments->pluck('id')->toArray();

            // All non-cancelled appointment IDs for this patient — used for lab/radiology discovery only.
            // Excludes cancelled appointments, while including active visits (pending, in_progress, confirmed, completed).
            // Matches Today's Queue behaviour where services ordered for active patients are billable.
            $serviceEligibleAppointmentIds = Appointment::where('patient_id', $patientId)
                ->whereNotIn('status', ['cancelled'])
                ->pluck('id')
                ->toArray();
        }

        // Helper to check if an appointment's consultation fee has already been billed
        $checkConsultationBilled = function(Appointment $apt) use ($currentBillId): bool {
            $billedQuery = $apt->bills();
            if ($currentBillId) {
                $billedQuery->where('id', '!=', $currentBillId);
            }
            foreach ($billedQuery->get() as $eb) {
                if (!empty($eb->notes)) {
                    $decoded = is_array($eb->notes) ? $eb->notes : json_decode($eb->notes, true);
                    if (is_array($decoded) && !empty($decoded['items']) && is_array($decoded['items'])) {
                        foreach ($decoded['items'] as $item) {
                            $itemType = strtolower(trim($item['type'] ?? ''));
                            if (in_array($itemType, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee']) || str_contains(strtolower($item['name'] ?? ''), 'consultation')) {
                                return true;
                            }
                        }
                    } else {
                        if (!$eb->labReports()->exists() && !$eb->radiologyRequests()->exists()) {
                            return true;
                        }
                    }
                } else {
                    if (!$eb->labReports()->exists() && !$eb->radiologyRequests()->exists()) {
                        return true;
                    }
                }
            }
            // Check patient bills where notes refer to this appointment ID (consolidated bills)
            if (!empty($apt->patient_id)) {
                $pattern = 'APT-' . $apt->id;
                $pBills = Bill::where('patient_id', $apt->patient_id);
                if ($currentBillId) {
                    $pBills->where('id', '!=', $currentBillId);
                }
                foreach ($pBills->where('notes', 'LIKE', '%' . $pattern . '%')->get() as $pb) {
                    if (!empty($pb->notes)) {
                        $decoded = is_array($pb->notes) ? $pb->notes : json_decode($pb->notes, true);
                        if (is_array($decoded) && !empty($decoded['items']) && is_array($decoded['items'])) {
                            foreach ($decoded['items'] as $item) {
                                if (($item['type'] ?? '') === 'consultation' && (($item['id'] ?? null) == $apt->id || str_contains($item['name'] ?? '', $pattern))) {
                                    return true;
                                }
                            }
                        }
                    }
                }
            }
            return false;
        };

        // 1. Consultation Fee
        if ($isPatientWide) {
            // Patient-wide mode: evaluate consultation fee for every confirmed/completed appointment
            foreach ($eligibleAppointments as $eApt) {
                $cardFee = floatval($eApt->card_fee);
                $hasPaid = !empty($eApt->account_id) && $cardFee > 0;
                $hasBilled = $checkConsultationBilled($eApt);

                if ($cardFee > 0) {
                    $services[] = [
                        'type'              => 'consultation',
                        'id'                => $eApt->id,
                        'appointment_id'    => $eApt->id,
                        'appointment_label' => 'APT-' . $eApt->id,
                        'name'              => 'Doctor Consultation Fee (APT-' . $eApt->id . ')',
                        'cost'              => $cardFee,
                        'is_paid'           => $hasPaid,
                        'is_billed'         => $hasBilled,
                        'default_checked'   => (!$hasPaid && !$hasBilled),
                        'status_note'       => $hasPaid ? 'Paid at booking' : ($hasBilled ? 'Already billed' : 'Unpaid'),
                    ];
                }
            }
        } elseif ($appointment) {
            // Explicit single-appointment mode
            $cardFee = floatval($appointment->card_fee);
            $hasPaid = !empty($appointment->account_id) && $cardFee > 0;
            $hasBilled = $checkConsultationBilled($appointment);

            if ($cardFee > 0) {
                $services[] = [
                    'type'              => 'consultation',
                    'id'                => $appointment->id,
                    'appointment_id'    => $appointment->id,
                    'appointment_label' => 'APT-' . $appointment->id,
                    'name'              => 'Doctor Consultation Fee (APT-' . $appointment->id . ')',
                    'cost'              => $cardFee,
                    'is_paid'           => $hasPaid,
                    'is_billed'         => $hasBilled,
                    'default_checked'   => (!$hasPaid && !$hasBilled),
                    'status_note'       => $hasPaid ? 'Paid at booking' : ($hasBilled ? 'Already billed' : 'Unpaid'),
                ];
            }
        }
        // Legacy patient-only mode (patientId only, scope != 'all'): no consultation fee returned (R1 preserved)

        // 2. Laboratory Tests for this appointment or patient (pending, in_progress, completed)
        $labQuery = \App\Models\LabReport::with(['labTest', 'labTests'])
            ->where(function($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($isPatientWide) {
            // Patient-wide mode: include unlinked + ALL patient appointments (any status).
            // $serviceEligibleAppointmentIds covers every appointment for this patient,
            // which matches Today's Queue behaviour (no status filter on lab/radiology discovery).
            // Consultation fees continue to use $eligibleAppointmentIds (confirmed/completed only).
            $labQuery->where('patient_id', $patientId)
                ->where(function($q) use ($serviceEligibleAppointmentIds) {
                    $q->whereNull('appointment_id');
                    if (!empty($serviceEligibleAppointmentIds)) {
                        $q->orWhereIn('appointment_id', $serviceEligibleAppointmentIds);
                    }
                });
        } elseif ($appointment) {
            // Explicit single-appointment mode
            $labQuery->where(function($q) use ($appointment) {
                $q->where('appointment_id', $appointment->id)
                  ->orWhere(function($q2) use ($appointment) {
                      $q2->whereNull('appointment_id')
                         ->where('patient_id', $appointment->patient_id);
                  });
            });
        } elseif ($patientId) {
            // Legacy patient-only mode: strictly whereNull('appointment_id') (R1 preserved)
            $labQuery->whereNull('appointment_id')->where('patient_id', $patientId);
        }

        $labReports = $labQuery->latest()->get();
        foreach ($labReports as $lr) {
            $isThisBill = ($currentBillId && $lr->bill_id == $currentBillId);
            $statusLabel = ucfirst(str_replace('_', ' ', $lr->status ?? 'pending'));
            $isBilled = ($lr->bill_id && !$isThisBill);
            $apptLabel = $lr->appointment_id ? ('APT-' . $lr->appointment_id) : 'Direct / Walk-in';

            if ($lr->labTests && $lr->labTests->count() > 0) {
                foreach ($lr->labTests as $test) {
                    $services[] = [
                        'type'              => 'lab',
                        'id'                => $lr->id,
                        'lab_report_id'     => $lr->id,
                        'lab_test_id'       => $test->id,
                        'appointment_id'    => $lr->appointment_id,
                        'appointment_label' => $apptLabel,
                        'name'              => ($test->name ?: 'Diagnostic Test') . ' (LR-' . str_pad($lr->id, 5, '0', STR_PAD_LEFT) . ')',
                        'cost'              => floatval($test->cost ?? 0),
                        'is_paid'           => false,
                        'is_billed'         => $isBilled,
                        'default_checked'   => (!$lr->bill_id || $isThisBill),
                        'status_note'       => $isThisBill ? 'Included in this Bill' : $statusLabel,
                    ];
                }
            } else {
                $cost = floatval($lr->labTest ? $lr->labTest->cost : 0);
                $testName = $lr->labTest->name ?? 'Diagnostic Test';
                $services[] = [
                    'type'              => 'lab',
                    'id'                => $lr->id,
                    'lab_report_id'     => $lr->id,
                    'lab_test_id'       => $lr->lab_test_id,
                    'appointment_id'    => $lr->appointment_id,
                    'appointment_label' => $apptLabel,
                    'name'              => $testName . ' (LR-' . str_pad($lr->id, 5, '0', STR_PAD_LEFT) . ')',
                    'cost'              => $cost,
                    'is_paid'           => false,
                    'is_billed'         => $isBilled,
                    'default_checked'   => (!$lr->bill_id || $isThisBill),
                    'status_note'       => $isThisBill ? 'Included in this Bill' : $statusLabel,
                ];
            }
        }

        // 3. Radiology Requests for this appointment or patient (pending, in_progress, completed)
        $radQuery = \App\Models\RadiologyRequest::query()
            ->where(function($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($isPatientWide) {
            // Patient-wide mode: include unlinked + ALL patient appointments (any status).
            // Mirrors the lab-query change: use $serviceEligibleAppointmentIds (all appointment
            // statuses) so radiology linked to pending/in_progress appointments is discoverable.
            $radQuery->where('patient_id', $patientId)
                ->where(function($q) use ($serviceEligibleAppointmentIds) {
                    $q->whereNull('appointment_id');
                    if (!empty($serviceEligibleAppointmentIds)) {
                        $q->orWhereIn('appointment_id', $serviceEligibleAppointmentIds);
                    }
                });
        } elseif ($appointment) {
            // Explicit single-appointment mode
            $radQuery->where(function($q) use ($appointment) {
                $q->where('appointment_id', $appointment->id)
                  ->orWhere(function($q2) use ($appointment) {
                      $q2->whereNull('appointment_id')
                         ->where('patient_id', $appointment->patient_id);
                  });
            });
        } elseif ($patientId) {
            // Legacy patient-only mode: strictly whereNull('appointment_id') (R1 preserved)
            $radQuery->whereNull('appointment_id')->where('patient_id', $patientId);
        }

        $radRequests = $radQuery->latest()->get();
        foreach ($radRequests as $rad) {
            $isThisBill = ($currentBillId && $rad->bill_id == $currentBillId);
            $isPaid = ($rad->payment_status === 'paid' && !$isThisBill);
            $statusLabel = ucfirst(str_replace('_', ' ', $rad->status ?? 'pending'));
            $isUnpriced = (floatval($rad->cost) <= 0);
            $apptLabel = $rad->appointment_id ? ('APT-' . $rad->appointment_id) : 'Direct / Walk-in';
            $services[] = [
                'type'              => 'radiology',
                'id'                => $rad->id,
                'appointment_id'    => $rad->appointment_id,
                'appointment_label' => $apptLabel,
                'name'              => 'Radiology: ' . ($rad->service_name ?: 'Radiology Scan') . ' (' . $rad->request_number . ')',
                'cost'              => floatval($rad->cost),
                'is_paid'           => $isPaid,
                'is_billed'         => ($rad->bill_id && !$isThisBill),
                'default_checked'   => (!$isPaid && (!$rad->bill_id || $isThisBill) && !$isUnpriced),
                'status_note'       => $isUnpriced ? 'Unpriced (Assign Price to Bill)' : ($isThisBill ? 'Included in this Bill' : $statusLabel),
            ];
        }

        // 4. Operations for this patient (scheduled, in_progress, completed)
        $opQuery = \App\Models\Operation::query()
            ->where(function ($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $opQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $opQuery->where('patient_id', $patientId);
        }

        $operations = $opQuery->latest()->get();
        foreach ($operations as $op) {
            $isThisBill = ($currentBillId && $op->bill_id == $currentBillId);
            $statusLabel = ucfirst(str_replace('_', ' ', $op->status ?? 'scheduled'));
            $services[] = [
                'type'          => 'operation',
                'id'            => $op->id,
                'name'          => 'Operation: ' . ($op->operation_type ?? 'Surgical Procedure') . ' (' . $op->operation_number . ')',
                'cost'          => 0.00,
                'is_paid'       => false,
                'is_billed'     => ($op->bill_id && !$isThisBill),
                'default_checked' => !($op->bill_id && !$isThisBill),
                'status_note'   => $isThisBill ? 'Included in this Bill' : $statusLabel,
            ];
        }

        // 5. Ambulance Requests / Trips for this patient
        $ambTripQuery = \App\Models\AmbulanceTrip::with(['request'])
            ->where(function ($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $ambTripQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $ambTripQuery->where('patient_id', $patientId);
        }

        $ambTrips = $ambTripQuery->latest()->get();
        $billedTripIds = [];
        foreach ($ambTrips as $trip) {
            $isThisBill = ($currentBillId && $trip->bill_id == $currentBillId);
            $isPaid = ($trip->payment_status === 'paid' && !$isThisBill);
            $tripFee = floatval($trip->charges ?? 0);
            $billedTripIds[] = $trip->ambulance_request_id;
            $services[] = [
                'type'          => 'ambulance',
                'id'            => $trip->id,
                'name'          => 'Ambulance Trip: ' . $trip->trip_number . ' (' . ($trip->request->pickup_location ?? 'Pickup') . ' → ' . ($trip->request->destination ?? 'Destination') . ')',
                'cost'          => $tripFee,
                'is_paid'       => $isPaid,
                'is_billed'     => ($trip->bill_id && !$isThisBill),
                'default_checked' => (!$isPaid && (!$trip->bill_id || $isThisBill)),
                'status_note'   => $isThisBill ? 'Included in this Bill' : ($trip->arrival_time ? 'Completed' : 'In Transit'),
            ];
        }

        // Also check unfulfilled / pending ambulance requests without a trip record yet
        $ambReqQuery = \App\Models\AmbulanceRequest::query();
        if ($appointment) {
            $ambReqQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $ambReqQuery->where('patient_id', $patientId);
        }
        $ambReqs = $ambReqQuery->whereNotIn('id', array_filter($billedTripIds))->latest()->get();
        foreach ($ambReqs as $ambReq) {
            $statusLabel = ucfirst(str_replace('_', ' ', $ambReq->status ?? 'pending'));
            $services[] = [
                'type'          => 'ambulance',
                'id'            => $ambReq->id,
                'name'          => 'Ambulance Request: ' . $ambReq->request_number . ' (' . ($ambReq->pickup_location ?? 'N/A') . ' → ' . ($ambReq->destination ?? 'N/A') . ')',
                'cost'          => 0.00,
                'is_paid'       => false,
                'is_billed'     => false,
                'default_checked' => false,
                'status_note'   => $statusLabel,
            ];
        }

        // 6. Blood Bank Issues for this patient (pending, unbilled)
        $bloodIssueQuery = \App\Models\BloodIssue::with(['bloodRequest'])
            ->where(function ($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $bloodIssueQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $bloodIssueQuery->where('patient_id', $patientId);
        }

        $bloodIssues = $bloodIssueQuery->latest()->get();
        foreach ($bloodIssues as $bIssue) {
            $isThisBill = ($currentBillId && $bIssue->bill_id == $currentBillId);
            $isPaid = ($bIssue->billing_status === 'paid' && !$isThisBill);
            $services[] = [
                'type'          => 'blood_bank',
                'id'            => $bIssue->id,
                'name'          => 'Blood Issue: ' . $bIssue->issue_number . ' (' . $bIssue->blood_group . ', ' . $bIssue->units_issued . ' Unit(s))',
                'cost'          => 0.00,
                'is_paid'       => $isPaid,
                'is_billed'     => ($bIssue->bill_id && !$isThisBill),
                'default_checked' => (!$isPaid && (!$bIssue->bill_id || $isThisBill)),
                'status_note'   => $isThisBill ? 'Included in this Bill' : ucfirst($bIssue->billing_status ?? 'issued'),
            ];
        }

        // 7. Emergency Case (ER charges if patient was admitted/treated via ER and unbilled)
        $erQuery = \App\Models\EmergencyCase::query()
            ->where(function ($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $erQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $erQuery->where('patient_id', $patientId);
        }

        $erCases = $erQuery->latest()->get();
        foreach ($erCases as $erCase) {
            $isThisBill = ($currentBillId && $erCase->bill_id == $currentBillId);
            $services[] = [
                'type'          => 'emergency',
                'id'            => $erCase->id,
                'name'          => 'Emergency ER Case: ' . $erCase->case_number . ' (' . ucfirst($erCase->triage_level ?? 'Normal') . ')',
                'cost'          => 0.00,
                'is_paid'       => false,
                'is_billed'     => ($erCase->bill_id && !$isThisBill),
                'default_checked' => (!$erCase->bill_id || $isThisBill),
                'status_note'   => $isThisBill ? 'Included in this Bill' : ucfirst(str_replace('_', ' ', $erCase->status ?? 'admitted')),
            ];
        }

        // 8. Maternity — ANC Visits (unbilled or included in this bill)
        $ancQuery = \App\Models\MaternityAncVisit::query()
            ->where(function ($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $ancQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $ancQuery->where('patient_id', $patientId);
        }

        $ancVisits = $ancQuery->latest('visit_date')->get();
        foreach ($ancVisits as $anc) {
            $isThisBill = ($currentBillId && $anc->bill_id == $currentBillId);
            $services[] = [
                'type'            => 'anc_visit',
                'id'              => $anc->id,
                'name'            => 'ANC Visit: ' . $anc->visit_number . ' (' . ($anc->visit_date ? $anc->visit_date->format('d M Y') : 'N/A') . ')',
                'cost'            => floatval($anc->charges ?? 0),
                'is_paid'         => ($anc->payment_status === 'paid' && !$isThisBill),
                'is_billed'       => ($anc->bill_id && !$isThisBill),
                'default_checked' => ($anc->payment_status !== 'paid' && (!$anc->bill_id || $isThisBill)),
                'status_note'     => $isThisBill ? 'Included in this Bill' : ucfirst($anc->payment_status ?? 'unpaid'),
            ];
        }

        // 9. Maternity — Deliveries (unbilled or included in this bill)
        $deliveryQuery = \App\Models\MaternityDelivery::query()
            ->where(function ($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $deliveryQuery->where('patient_id', $appointment->patient_id);
        } elseif ($patientId) {
            $deliveryQuery->where('patient_id', $patientId);
        }

        $deliveries = $deliveryQuery->latest('delivery_date')->get();
        foreach ($deliveries as $delivery) {
            $isThisBill = ($currentBillId && $delivery->bill_id == $currentBillId);
            $services[] = [
                'type'            => 'delivery',
                'id'              => $delivery->id,
                'name'            => 'Delivery: ' . $delivery->delivery_number . ' — ' . $delivery->delivery_type . ' (' . ($delivery->delivery_date ? $delivery->delivery_date->format('d M Y') : 'N/A') . ')',
                'cost'            => floatval($delivery->charges ?? 0),
                'is_paid'         => false,
                'is_billed'       => ($delivery->bill_id && !$isThisBill),
                'default_checked' => (!$delivery->bill_id || $isThisBill),
                'status_note'     => $isThisBill ? 'Included in this Bill' : ucfirst($delivery->delivery_status ?? 'successful'),
            ];
        }

        return response()->json([
            'success' => true,
            'services' => $services
        ]);
    }

    public function index(Request $request)
    {
        $userId = auth()->id();

        if ($request->boolean('clear')) {
            if ($userId) {
                $prefKey = "user_{$userId}_billing_from_date";
                \App\Models\Setting::where('key', $prefKey)->delete();
                \Illuminate\Support\Facades\Cache::forget("setting.{$prefKey}");
            }
            return redirect()->route('bills.index');
        }

        $hasExplicitDateFilter = $request->filled('date_from') || $request->filled('date_to');
        $dateFrom = $request->filled('date_from') ? $request->get('date_from') : null;
        $dateTo   = $request->filled('date_to') ? $request->get('date_to') : null;

        if ($dateFrom && $userId) {
            \App\Models\Setting::set("user_{$userId}_billing_from_date", $dateFrom);
        }

        $applyDateBounds = function ($builder, ?string $from, ?string $to): void {
            if ($from) {
                $builder->where(function ($q) use ($from) {
                    $q->whereDate('bill_date', '>=', $from)
                      ->orWhere(function ($sub) use ($from) {
                          $sub->whereNull('bill_date')
                              ->where(function ($fallback) use ($from) {
                                  $fallback->whereDate('due_date', '>=', $from)
                                           ->orWhereDate('created_at', '>=', $from);
                              });
                      });
                });
            }
            if ($to) {
                $builder->where(function ($q) use ($to) {
                    $q->whereDate('bill_date', '<=', $to)
                      ->orWhere(function ($sub) use ($to) {
                          $sub->whereNull('bill_date')
                              ->where(function ($fallback) use ($to) {
                                  $fallback->whereDate('due_date', '<=', $to)
                                           ->orWhereDate('created_at', '<=', $to);
                              });
                      });
                });
            }
        };

        $query = Bill::with(['patient', 'appointment', 'admission', 'account', 'discountRequests']);
        $applyDateBounds($query, $dateFrom, $dateTo);

        $bills = $query->orderBy('id', 'desc')->get();
        $accounts = Account::selectableActive()->orderBy('name')->get();

        // Preserve existing summary-card default period (current month) when list is unfiltered (#16),
        // and reflect the explicitly selected date range when filtering.
        $statsFromDate = $hasExplicitDateFilter ? $dateFrom : now()->startOfMonth()->toDateString();
        $statsToDate   = $hasExplicitDateFilter ? $dateTo   : now()->toDateString();

        $statsQuery = Bill::query();
        $applyDateBounds($statsQuery, $statsFromDate, $statsToDate);

        $allScopedBills = $statsQuery->get();

        $paidBills = $allScopedBills->where('payment_status', 'paid');
        $partialBills = $allScopedBills->where('payment_status', 'partial');
        $unpaidBills = $allScopedBills->filter(fn($b) => in_array($b->payment_status, ['unpaid', 'pending']));

        $partialCount = $partialBills->count();
        $partialOutstanding = $partialBills->sum(function ($bill) {
            return max(0, (float)$bill->total - (float)$bill->paid_amount);
        });

        $totalRevenue = $paidBills->sum('total') + $partialBills->sum('paid_amount');
        $totalOutstanding = $unpaidBills->sum('total') + $partialOutstanding;

        $stats = [
            'paid_count'          => $paidBills->count(),
            'paid_total'          => $paidBills->sum('total'),
            'partial_count'       => $partialCount,
            'partial_outstanding' => $partialOutstanding,
            'partial_total'       => $partialBills->sum('paid_amount'),
            'unpaid_count'        => $unpaidBills->count(),
            'unpaid_total'        => $unpaidBills->sum('total'),
            'pending_count'       => $unpaidBills->count(), // alias for backwards compatibility
            'pending_total'       => $unpaidBills->sum('total'),
            'total_revenue'       => $totalRevenue,
            'outstanding'         => $totalOutstanding,
        ];
        return view('bills.index', compact('bills', 'stats', 'accounts', 'dateFrom', 'dateTo'));
    }

    public function create(Request $request)
    {
        $patients     = Patient::get();
        $accounts     = Account::selectableActive()->orderBy('name')->get();
        $expenseAccounts = Account::withoutGlobalScope('payment_methods_only')
                          ->where('is_coa_only', true)
                          ->selectableActive()
                          ->whereIn('type', ['expense', 'revenue'])
                          ->orderBy('code')
                          ->get();
        $admissions   = \App\Models\Admission::with(['patient'])->whereNotIn('status', ['discharged'])->get();
        $selected_admission_id = $request->get('admission_id');
        $nextSerial   = Bill::nextSerialNumber();

        $today = date('Y-m-d');
        $patientInsurances = \App\Models\PatientInsurance::with(['provider', 'plan'])
            ->where('is_active', true)
            ->where('valid_from', '<=', $today)
            ->where('valid_to', '>=', $today)
            ->get();

        // Phase 4: Pass user's discount limit percent to the view for client-side intercept.
        // null = no limit configured (high authority), use a large sentinel so no intercept fires.
        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit(auth()->user());
        $userDiscountLimitPercent = $userLimit ? (float)$userLimit->max_discount_percent : null;

        // D1 Fix: If ?appointment_id=X is in the URL (e.g. from Lab Reports or Today's Queue),
        // resolve the owning patient_id server-side so the patient selector is pre-selected securely.
        $preselectedPatientId = $request->get('patient_id');
        if (!$preselectedPatientId && $request->get('appointment_id')) {
            $apt = Appointment::select(['id', 'patient_id'])
                ->whereIn('status', ['confirmed', 'completed'])
                ->find($request->get('appointment_id'));
            if ($apt) {
                $preselectedPatientId = $apt->patient_id;
            }
        }

        return view('bills.create', compact('patients', 'accounts', 'expenseAccounts', 'admissions', 'selected_admission_id', 'nextSerial', 'patientInsurances', 'userDiscountLimitPercent', 'preselectedPatientId'));
    }

    public function store(Request $request)
    {
        // Field aliasing: queue modal uses discount_amount / tax_percent
        if (!$request->has('bill_date') || !$request->input('bill_date')) {
            if ($request->has('due_date') && $request->input('due_date')) {
                $request->merge(['bill_date' => $request->input('due_date')]);
            } elseif ($request->has('date') && $request->input('date')) {
                $request->merge(['bill_date' => $request->input('date')]);
            } else {
                $request->merge(['bill_date' => date('Y-m-d')]);
            }
        }

        if ($request->has('discount_amount') && !$request->has('discount')) {
            $request->merge(['discount' => $request->input('discount_amount')]);
        }
        if ($request->has('tax_percent') && !$request->has('tax')) {
            $taxPct   = floatval($request->input('tax_percent'));
            $amount   = floatval($request->input('amount', 0));
            $discount = floatval($request->input('discount', 0));
            $request->merge(['tax' => max($amount - $discount, 0) * ($taxPct / 100)]);
        }

        // Auto-derive payment_status if not sent (queue modal sends payment_method only)
        if (!$request->has('payment_status') || !$request->input('payment_status')) {
            $method = $request->input('payment_method');
            if ($method === 'credit' || !$method) {
                $request->merge(['payment_status' => 'unpaid']);
            } else {
                $request->merge(['payment_status' => 'paid']);
            }
        }
        // Normalize 'pending' to 'unpaid'
        if ($request->input('payment_status') === 'pending') {
            $request->merge(['payment_status' => 'unpaid']);
        }
        // For credit (unpaid), nullify payment method
        if ($request->input('payment_method') === 'credit') {
            $request->merge(['payment_method' => null]);
        }

        $discountVal = (float) ($request->discount ?? 0);

        $request->validate([
            'serial_number'       => 'nullable|string|max:100|unique:bills,serial_number',
            'patient_id'          => 'required|exists:patients,id',
            'appointment_id'      => 'nullable|exists:appointments,id',
            'admission_id'        => 'nullable|exists:admissions,id',
            'bill_date'           => 'required|date',
            'amount'              => 'required|numeric|min:0',
            'discount'            => 'nullable|numeric|min:0',
            'discount_account_id' => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $value)
                            ->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected account cannot be a payment method account.');
                        } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                            $fail('The discount account must be an expense or revenue account.');
                        } elseif (!$account->isOperationalActive()) {
                            $fail('The selected discount account is inactive or locked.');
                        }
                    }
                },
            ],
            'tax'                 => 'nullable|numeric|min:0',
            'payment_status'      => 'required|in:unpaid,pending,paid,partial',
            'paid_amount'         => 'required_if:payment_status,paid,partial|nullable|numeric|min:0',
            'payment_method'      => 'nullable|in:cash,card,insurance,bank_transfer',
            'account_id'          => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot accept new transactions.");
                        }
                    }
                },
            ],
            'due_date'            => 'nullable|date',
            'notes'               => 'nullable|string',
            'radiology_requests'  => 'nullable|array',
            'lab_reports'         => 'nullable|array',
            'patient_insurance_id'=> 'nullable|exists:patient_insurances,id',
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        // D2 Fix: Reject mismatched patient_id / appointment_id on write paths.
        if ($request->filled('appointment_id')) {
            $apt = Appointment::find($request->appointment_id);
            if (!$apt || (int)$apt->patient_id !== (int)$request->patient_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'appointment_id' => 'The selected appointment does not belong to the selected patient.',
                ]);
            }
            if (!in_array($apt->status, ['confirmed', 'completed'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'appointment_id' => 'Only confirmed or completed appointments can be billed.',
                ]);
            }
        }

        // Server-Side Item Ownership & Eligibility Validation
        $currentBillId = null;
        if ($request->has('radiology_requests') && is_array($request->radiology_requests)) {
            foreach ($request->radiology_requests as $reqId => $reqData) {
                $radReq = \App\Models\RadiologyRequest::find($reqId);
                if (!$radReq || (int)$radReq->patient_id !== (int)$request->patient_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'radiology_requests' => "One or more selected radiology requests do not belong to the selected patient.",
                    ]);
                }
                if ($radReq->bill_id !== null && (int)$radReq->bill_id !== (int)$currentBillId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'radiology_requests' => "Radiology request #{$radReq->request_number} has already been billed.",
                    ]);
                }
                if ($radReq->appointment_id) {
                    $reqApt = Appointment::find($radReq->appointment_id);
                    if (!$reqApt || (int)$reqApt->patient_id !== (int)$request->patient_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'radiology_requests' => "Radiology request #{$radReq->request_number} is linked to an appointment that does not belong to the selected patient.",
                        ]);
                    }
                    if ($reqApt->status === 'cancelled') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'radiology_requests' => "Radiology request #{$radReq->request_number} belongs to appointment #{$reqApt->id} which is cancelled.",
                        ]);
                    }
                }
                $assignedCost = floatval($reqData['cost'] ?? $radReq->cost ?? 0);
                if ($assignedCost <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'radiology_requests' => "Radiology request #{$radReq->request_number} ({$radReq->service_name}) is unpriced. Reception must assign a valid service price before generating the bill.",
                    ]);
                }
            }
        }

        if ($request->has('lab_reports') && is_array($request->lab_reports)) {
            foreach ($request->lab_reports as $repId => $repData) {
                $labRep = \App\Models\LabReport::find($repId);
                if (!$labRep || (int)$labRep->patient_id !== (int)$request->patient_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'lab_reports' => "One or more selected lab tests do not belong to the selected patient.",
                    ]);
                }
                if ($labRep->bill_id !== null && (int)$labRep->bill_id !== (int)$currentBillId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'lab_reports' => "Lab test #{$labRep->report_number} has already been billed.",
                    ]);
                }
                if ($labRep->appointment_id) {
                    $repApt = Appointment::find($labRep->appointment_id);
                    if (!$repApt || (int)$repApt->patient_id !== (int)$request->patient_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'lab_reports' => "Lab test #{$labRep->report_number} is linked to an appointment that does not belong to the selected patient.",
                        ]);
                    }
                    if ($repApt->status === 'cancelled') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'lab_reports' => "Lab test #{$labRep->report_number} belongs to appointment #{$repApt->id} which is cancelled.",
                        ]);
                    }
                }
            }
        }

        // SEC-P3-01: Validate items_json payload (consultation and all non-lab/radiology categories)
        $validatedItems = $this->validateItemsJson($request, null);

        $needsDiscountApproval = false;
        // Enforcement: Staff discount authorization limit check
        if ($discountVal > 0) {
            $currentUser = auth()->user() ?? \App\Models\User::first();
            $discountService = app(\App\Services\DiscountControlService::class);
            $grossAmt = (float)$request->amount;
            if ($discountService->requiresApproval($currentUser, $discountVal, $grossAmt)) {
                $needsDiscountApproval = true;
                // Phase 4: Server-side confirmation guard.
                // If the discount exceeds the user's limit and no explicit confirmation was sent,
                // reject the submission so the client-side confirmation modal can intercept it.
                if (!$request->boolean('confirm_discount_approval')) {
                    $discountPct = $grossAmt > 0 ? round(($discountVal / $grossAmt) * 100, 2) : 0;
                    $msg = 'The entered discount exceeds your authorization limit and requires manager approval. Please confirm you wish to submit for approval.';
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'requires_approval_confirmation' => true,
                            'discount_amount'  => $discountVal,
                            'discount_percent' => $discountPct,
                            'message'          => $msg,
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['discount' => $msg]);
                }
            }
        }

        // Enforcement: Insurance policy validation (eligibility and validity check)
        if ($request->filled('patient_insurance_id')) {
            $policy = \App\Models\PatientInsurance::where('id', $request->patient_insurance_id)
                ->where('patient_id', $request->patient_id)
                ->where('is_active', true)
                ->first();
            if (!$policy) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_insurance_id' => 'The selected insurance policy does not belong to the selected patient or is inactive.',
                ]);
            }
            if (!$policy->isValidNow()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_insurance_id' => 'The selected insurance policy is expired or not currently effective.',
                ]);
            }
        }

        $amount   = $request->amount;
        $discount = $needsDiscountApproval ? 0.00 : ($request->discount ?? 0);
        $tax      = $request->tax ?? 0;
        $total    = round(($amount - $discount) + $tax, 2);

        $isInsured = (bool)($request->is_insured ?? false) || !empty($request->patient_insurance_id);
        $patientInsuranceId = $request->patient_insurance_id ? (int)$request->patient_insurance_id : null;
        $patientCopay = 0.00;
        $insurerShare = 0.00;

        if ($isInsured && $patientInsuranceId) {
            $policy = \App\Models\PatientInsurance::find($patientInsuranceId);
            if ($policy) {
                $cov = app(\App\Services\InsuranceService::class)->calculateCoverage($policy, (float)$total);
                $patientCopay = (float)$cov['patient_copay_amount'];
                $insurerShare = (float)$cov['insurer_claim_amount'];
            } else {
                $isInsured = false;
            }
        } else {
            $isInsured = false;
        }

        $patientPayableCap = $isInsured ? $patientCopay : $total;
        $paidAmount = 0.00;
        $requestedStatus = $request->payment_status;

        if ($needsDiscountApproval) {
            $paidAmount = 0.00;
            $paymentStatus = 'pending_approval';
        } elseif ($requestedStatus === 'paid') {
            if ($request->filled('paid_amount') && (float)$request->paid_amount > ($patientPayableCap + 0.005)) {
                $errMsg = $isInsured
                    ? 'Payment amount ($' . number_format((float)$request->paid_amount, 2) . ') exceeds the patient\'s allocated responsibility ($' . number_format($patientPayableCap, 2) . '). The remaining balance belongs to the insurer.'
                    : 'Payment amount ($' . number_format((float)$request->paid_amount, 2) . ') exceeds the bill total ($' . number_format($patientPayableCap, 2) . ').';
                throw \Illuminate\Validation\ValidationException::withMessages(['paid_amount' => $errMsg]);
            }
            $paidAmount = $patientPayableCap;
            $paymentStatus = ($isInsured && $insurerShare > 0)
                ? ($paidAmount > 0 ? 'partial' : 'unpaid')
                : (($total > 0 && $paidAmount >= ($total - 0.005)) ? 'paid' : 'unpaid');
        } elseif ($requestedStatus === 'partial') {
            $paidAmount = round((float)($request->paid_amount ?? 0), 2);
            if ($paidAmount > ($patientPayableCap + 0.005)) {
                $errMsg = $isInsured
                    ? 'Payment amount ($' . number_format($paidAmount, 2) . ') exceeds the patient\'s allocated responsibility ($' . number_format($patientPayableCap, 2) . '). The remaining balance belongs to the insurer.'
                    : 'Payment amount ($' . number_format($paidAmount, 2) . ') exceeds the bill total ($' . number_format($patientPayableCap, 2) . ').';
                throw \Illuminate\Validation\ValidationException::withMessages(['paid_amount' => $errMsg]);
            }
            $paymentStatus = ($isInsured && $insurerShare > 0)
                ? ($paidAmount > 0 ? 'partial' : 'unpaid')
                : (($total > 0 && $paidAmount >= ($total - 0.005)) ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid'));
        } else {
            $paidAmount = 0.00;
            $paymentStatus = 'unpaid';
        }

        $billDate = $request->bill_date ?? date('Y-m-d');

        $bill = DB::transaction(function () use ($request, $amount, $discount, $tax, $total, $paymentStatus, $paidAmount, $billDate, $needsDiscountApproval, $discountVal, $isInsured, $patientInsuranceId, $patientCopay, $insurerShare) {
            $notesPayload = [
                'raw_notes' => $request->notes,
                'discount_account_id' => $request->discount_account_id ? (int)$request->discount_account_id : null,
            ];

            if ($request->has('items_json') && !empty($request->items_json)) {
                $rawItems = $request->items_json;
                if (is_string($rawItems) && str_starts_with($rawItems, '%')) {
                    $rawItems = urldecode($rawItems);
                }
                $items = is_array($rawItems) ? $rawItems : json_decode($rawItems, true);
                if ($items) {
                    $notesPayload['items'] = $items;
                }
            }
            $notes = json_encode($notesPayload);

            $hasRecordedPayment = !in_array($paymentStatus, ['unpaid', 'pending', 'pending_approval'], true) && $paidAmount > 0;

            $bill = Bill::create([
                'serial_number'       => $request->serial_number ?: null,
                'patient_id'          => $request->patient_id,
                'appointment_id'      => $request->appointment_id ?: null,
                'admission_id'        => $request->admission_id ?: null,
                'bill_number'         => Bill::generateBillNumber(),
                'bill_date'           => $billDate,
                'amount'              => $amount,
                'discount'            => $discount,
                'discount_account_id' => $request->discount_account_id ? (int)$request->discount_account_id : null,
                'tax'                 => $tax,
                'total'               => $total,
                'paid_amount'         => $paidAmount,
                'payment_status'      => $paymentStatus,
                'payment_method'      => $hasRecordedPayment ? $request->payment_method : null,
                'account_id'          => $hasRecordedPayment ? $request->account_id : null,
                'is_insured'          => $isInsured,
                'patient_insurance_id'=> $patientInsuranceId,
                'patient_copay'       => $patientCopay,
                'insurer_share'       => $insurerShare,
                'due_date'            => $request->due_date,
                'notes'               => $notes,
            ]);

            // Submit discount request if limit exceeded
            if ($needsDiscountApproval) {
                $discountPercent = ($amount > 0) ? round(($discountVal / $amount) * 100, 2) : 0;
                $discAccId = (int)($request->discount_account_id ?: (\App\Models\Account::where('account_code', '508000')->value('id') ?? \App\Models\Account::where('account_type', 'expense')->value('id') ?? 1));
                $currentUser = auth()->user() ?? \App\Models\User::first();
                app(\App\Services\DiscountControlService::class)->submitDiscountRequest(
                    $currentUser,
                    $bill,
                    null,
                    $discountVal,
                    $discountPercent,
                    $discAccId,
                    $request->notes ?: ('Discount authorization requested during bill generation #' . $bill->bill_number)
                );
            }

            // If insured and not pending approval, automatically create and submit insurance claim
            if ($isInsured && $patientInsuranceId && $insurerShare > 0 && !$needsDiscountApproval) {
                $policy = \App\Models\PatientInsurance::find($patientInsuranceId);
                if ($policy) {
                    app(\App\Services\InsuranceService::class)->submitClaim($bill, $policy, $insurerShare, $patientCopay, 'Auto-generated on bill checkout');
                }
            }

            // Update associated radiology requests (with CONC-P5-01 concurrency protection)
            if ($request->has('radiology_requests')) {
                foreach ($request->radiology_requests as $reqId => $reqData) {
                    $radReq = \App\Models\RadiologyRequest::find($reqId);
                    if ($radReq) {
                        $assignedCost = floatval($reqData['cost'] ?? $radReq->cost ?? 0);
                        if ($assignedCost <= 0) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'radiology_requests' => "Radiology request #{$radReq->request_number} ({$radReq->service_name}) is unpriced. Reception must assign a valid service price before generating the bill.",
                            ]);
                        }
                        $affected = \App\Models\RadiologyRequest::where('id', $reqId)
                            ->whereNull('bill_id')
                            ->update([
                                'cost' => $assignedCost,
                                'bill_id' => $bill->id,
                                'payment_status' => ($paymentStatus === 'paid' || $paymentStatus === 'partial') ? 'paid' : 'unpaid',
                            ]);
                        if ($affected === 0) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'radiology_requests' => "Radiology request #{$radReq->request_number} was concurrently billed by another transaction.",
                            ]);
                        }
                    }
                }
            }

            // Update associated lab reports (with CONC-P5-01 concurrency protection)
            if ($request->has('lab_reports')) {
                foreach ($request->lab_reports as $repId => $repData) {
                    $affected = \App\Models\LabReport::where('id', $repId)
                        ->whereNull('bill_id')
                        ->update([
                            'bill_id' => $bill->id,
                        ]);
                    if ($affected === 0) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'lab_reports' => "Lab report #{$repId} was concurrently billed by another transaction.",
                        ]);
                    }
                }
            }

            // FIN-P3-02 & CONC-P5-01: Persist bill_id on eligible non-lab/radiology source records with atomic concurrency check
            if (!empty($items) && is_array($items)) {
                $categoryModelMap = [
                    'operation'  => \App\Models\Operation::class,
                    'ambulance'  => \App\Models\AmbulanceTrip::class,
                    'blood_bank' => \App\Models\BloodIssue::class,
                    'emergency'  => \App\Models\EmergencyCase::class,
                    'anc_visit'  => \App\Models\MaternityAncVisit::class,
                    'delivery'   => \App\Models\MaternityDelivery::class,
                ];
                foreach ($items as $item) {
                    $type = $item['type'] ?? '';
                    $itemId = $item['id'] ?? null;
                    if (isset($categoryModelMap[$type]) && $itemId) {
                        $modelClass = $categoryModelMap[$type];
                        $affected = $modelClass::where('id', (int)$itemId)
                            ->whereNull('bill_id')
                            ->update(['bill_id' => $bill->id]);
                        if ($affected === 0) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'items_json' => "The selected {$type} record #{$itemId} was concurrently billed by another session.",
                            ]);
                        }
                    }
                }
            }

            // If paid/partial, update account balance and create transaction
            if (!in_array($paymentStatus, ['unpaid', 'pending', 'pending_approval']) && $request->account_id && $paidAmount > 0) {
                $account = Account::findOrFail($request->account_id);
                $account->increment('balance', $paidAmount);

                $tx = AccountTransaction::create([
                    'account_id'     => $request->account_id,
                    'type'           => 'income',
                    'amount'         => $paidAmount,
                    'reference_type' => Bill::class,
                    'reference_id'   => $bill->id,
                    'description'    => 'Bill Payment: ' . $bill->bill_number,
                    'created_by'     => auth()->id(),
                ]);

                // Link to the initial payment journal entry created by billCreated observer
                $entry = ErpJournalEntry::where('source_module', 'billing_payment')
                    ->where('source_id', $bill->id)
                    ->latest('id')
                    ->first();
                if ($entry) {
                    $tx->journal_entry_id = $entry->id;
                    $tx->saveQuietly();
                }
            }

            return $bill;
        });

        if ($needsDiscountApproval) {
            $msg = "Bill #{$bill->bill_number} has been generated with status Pending Discount Approval. A discount authorization request for $" . number_format($discountVal, 2) . " has been submitted for manager approval.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'       => true,
                    'message'       => $msg,
                    'bill_id'       => $bill->id,
                    'bill_number'   => $bill->bill_number,
                    'status'        => 'pending_approval',
                ]);
            }
            return redirect()->route('bills.show', $bill)->with('warning', $msg);
        }

        // AJAX request: return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'       => true,
                'message'       => 'Bill #' . $bill->bill_number . ' generated successfully.',
                'bill_id'       => $bill->id,
                'bill_number'   => $bill->bill_number,
            ]);
        }

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('bills.show', ['bill' => $bill->id, 'print' => 'true'])->with('success', 'Bill generated successfully.');
        }

        return redirect()->route('bills.show', $bill)->with('success', 'Bill generated successfully.');
    }

    public function show(Bill $bill)
    {
        $bill->load(['patient', 'appointment.staff.user', 'admission', 'account']);
        // Fetch transaction history for this bill
        $payments = AccountTransaction::where('reference_type', Bill::class)
            ->where('reference_id', $bill->id)
            ->with('creator', 'account')
            ->latest()
            ->get();
        $accounts = Account::orderBy('name')->get();
        return view('bills.show', compact('bill', 'payments', 'accounts'));
    }

    public function edit(Bill $bill)
    {
        $patients     = Patient::get();
        $accounts     = Account::selectableActive()->orderBy('name')->get();
        $expenseAccounts = Account::withoutGlobalScope('payment_methods_only')
                          ->where('is_coa_only', true)
                          ->selectableActive()
                          ->whereIn('type', ['expense', 'revenue'])
                          ->orderBy('code')
                          ->get();
        $admissions   = \App\Models\Admission::with(['patient'])->get();

        $today = date('Y-m-d');
        $patientInsurances = \App\Models\PatientInsurance::with(['provider', 'plan'])
            ->where(function ($q) use ($today, $bill) {
                $q->where('is_active', true)
                  ->where('valid_from', '<=', $today)
                  ->where('valid_to', '>=', $today);
                if ($bill->patient_insurance_id) {
                    $q->orWhere('id', $bill->patient_insurance_id);
                }
            })
            ->get();

        // D1 Fix: Load only the appointment currently linked to this bill (if any) for the edit form.
        // All other appointment options are fetched client-side via getPatientAppointments() AJAX.
        $linkedAppointment = $bill->appointment_id
            ? Appointment::with(['patient'])->find($bill->appointment_id)
            : null;

        // Pass user's discount limit percent for client-side over-limit approval confirmation.
        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit(auth()->user());
        $isUnlimitedAdmin = auth()->user()->isRootAdmin() || auth()->user()->role === 'super_admin';
        $userDiscountLimitPercent = $userLimit ? (float)$userLimit->max_discount_percent : ($isUnlimitedAdmin ? null : 0.0);

        $hasApprovedDiscount = \App\Models\DiscountRequest::where('bill_id', $bill->id)
            ->where('status', 'approved')
            ->exists();

        $pendingDiscountRequest = \App\Models\DiscountRequest::where('bill_id', $bill->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        $hasPendingDiscount = !$hasApprovedDiscount && (
            $bill->payment_status === 'pending_approval' || $pendingDiscountRequest !== null
        );

        $isProtectedAppointmentDiscountBill = $bill->isProtectedAppointmentDiscountBill();
        $lockedCardFeeAmount = $isProtectedAppointmentDiscountBill
            ? $bill->resolveAppointmentCardFee()
            : 0.0;

        return view('bills.edit', compact(
            'bill',
            'patients',
            'linkedAppointment',
            'accounts',
            'expenseAccounts',
            'admissions',
            'patientInsurances',
            'userDiscountLimitPercent',
            'hasApprovedDiscount',
            'hasPendingDiscount',
            'pendingDiscountRequest',
            'isProtectedAppointmentDiscountBill',
            'lockedCardFeeAmount'
        ));
    }

    public function update(Request $request, Bill $bill)
    {
        $isProtectedAppointmentBill = $bill->isProtectedAppointmentDiscountBill();
        $canEditWhilePending = ($bill->payment_status === 'pending_approval' && $isProtectedAppointmentBill);

        if (in_array($bill->payment_status, ['cancelled', 'rejected'])
            || ($bill->payment_status === 'pending_approval' && !$canEditWhilePending)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "This bill is {$bill->payment_status} and cannot be modified.",
                ], 422);
            }
            return redirect()->route('bills.show', $bill)->with('error', "This bill is {$bill->payment_status} and cannot be modified.");
        }

        // FIN-P5-02: Prevent service-item composition changes on financially settled bills.
        // A settled bill (payment_status = paid/partial, or any amount already received) must not
        // have its service items added, removed, or replaced through the ordinary edit workflow.
        // Metadata-only updates (notes, due_date, serial_number, discount — without items_json /
        // radiology_requests / lab_reports) are still permitted.
        $isFinanciallySettled = ($bill->paid_amount > 0)
            || in_array($bill->payment_status, ['paid', 'partial']);

        if ($isFinanciallySettled) {
            $hasItemChanges = $request->has('items_json')
                || $request->has('radiology_requests')
                || $request->has('lab_reports');

            if ($hasItemChanges) {
                $msg = 'Service items on a paid or partially paid bill cannot be changed through ordinary bill editing. '
                     . 'Please process a refund or credit note before modifying the service composition.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $msg,
                    ], 422);
                }
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items_json' => $msg,
                ]);
            }
        }

        $discountVal = (float) ($request->discount ?? 0);

        $request->validate([
            'serial_number'       => 'nullable|string|max:100|unique:bills,serial_number,' . $bill->id,
            'patient_id'          => 'required|exists:patients,id',
            'appointment_id'      => 'nullable|exists:appointments,id',
            'admission_id'        => 'nullable|exists:admissions,id',
            'amount'              => 'required|numeric|min:0',
            'discount'            => 'nullable|numeric|min:0',
            'discount_account_id' => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $value)
                            ->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected account cannot be a payment method account.');
                        } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                            $fail('The discount account must be an expense or revenue account.');
                        } elseif (!$account->isOperationalActive()) {
                            $fail('The selected discount account is inactive or locked.');
                        }
                    }
                },
            ],
            'tax'                 => 'nullable|numeric|min:0',
            'due_date'            => 'nullable|date',
            'notes'               => 'nullable|string',
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        // D2 Fix: Reject mismatched patient_id / appointment_id on write paths.
        if ($request->filled('appointment_id')) {
            $apt = Appointment::find($request->appointment_id);
            if (!$apt || (int)$apt->patient_id !== (int)$request->patient_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'appointment_id' => 'The selected appointment does not belong to the selected patient.',
                ]);
            }
            if (!in_array($apt->status, ['confirmed', 'completed'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'appointment_id' => 'Only confirmed or completed appointments can be billed.',
                ]);
            }
        }

        // Server-Side Item Ownership & Eligibility Validation
        $currentBillId = (int)$bill->id;
        if ($request->has('radiology_requests') && is_array($request->radiology_requests)) {
            foreach ($request->radiology_requests as $reqId => $reqData) {
                $radReq = \App\Models\RadiologyRequest::find($reqId);
                if (!$radReq || (int)$radReq->patient_id !== (int)$request->patient_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'radiology_requests' => "One or more selected radiology requests do not belong to the selected patient.",
                    ]);
                }
                if ($radReq->bill_id !== null && (int)$radReq->bill_id !== (int)$currentBillId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'radiology_requests' => "Radiology request #{$radReq->request_number} has already been billed.",
                    ]);
                }
                if ($radReq->appointment_id) {
                    $reqApt = Appointment::find($radReq->appointment_id);
                    if (!$reqApt || (int)$reqApt->patient_id !== (int)$request->patient_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'radiology_requests' => "Radiology request #{$radReq->request_number} is linked to an appointment that does not belong to the selected patient.",
                        ]);
                    }
                    if ($reqApt->status === 'cancelled') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'radiology_requests' => "Radiology request #{$radReq->request_number} belongs to appointment #{$reqApt->id} which is cancelled.",
                        ]);
                    }
                }
                $assignedCost = floatval($reqData['cost'] ?? $radReq->cost ?? 0);
                if ($assignedCost <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'radiology_requests' => "Radiology request #{$radReq->request_number} ({$radReq->service_name}) is unpriced. Reception must assign a valid service price before generating the bill.",
                    ]);
                }
            }
        }

        if ($request->has('lab_reports') && is_array($request->lab_reports)) {
            foreach ($request->lab_reports as $repId => $repData) {
                $labRep = \App\Models\LabReport::find($repId);
                if (!$labRep || (int)$labRep->patient_id !== (int)$request->patient_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'lab_reports' => "One or more selected lab tests do not belong to the selected patient.",
                    ]);
                }
                if ($labRep->bill_id !== null && (int)$labRep->bill_id !== (int)$currentBillId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'lab_reports' => "Lab test #{$labRep->report_number} has already been billed.",
                    ]);
                }
                if ($labRep->appointment_id) {
                    $repApt = Appointment::find($labRep->appointment_id);
                    if (!$repApt || (int)$repApt->patient_id !== (int)$request->patient_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'lab_reports' => "Lab test #{$labRep->report_number} is linked to an appointment that does not belong to the selected patient.",
                        ]);
                    }
                    if ($repApt->status === 'cancelled') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'lab_reports' => "Lab test #{$labRep->report_number} belongs to appointment #{$repApt->id} which is cancelled.",
                        ]);
                    }
                }
            }
        }

        // SEC-P3-01: Validate items_json payload (consultation and all non-lab/radiology categories)
        $validatedItems = $this->validateItemsJson($request, (int)$bill->id);

        $hasApprovedDiscount = \App\Models\DiscountRequest::where('bill_id', $bill->id)
            ->where('status', 'approved')
            ->exists();

        $pendingDiscountRequest = \App\Models\DiscountRequest::where('bill_id', $bill->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        $isPendingDiscount = !$hasApprovedDiscount && (
            $bill->payment_status === 'pending_approval' || $pendingDiscountRequest !== null
        );

        $lockedCardFee = $isProtectedAppointmentBill ? $bill->resolveAppointmentCardFee() : 0.0;
        $expectedDiscount = $hasApprovedDiscount
            ? (float)$bill->discount
            : (($isPendingDiscount && $pendingDiscountRequest)
                ? (float)$pendingDiscountRequest->discount_amount
                : (float)$bill->discount);

        if ($isProtectedAppointmentBill) {
            if ((int)$request->patient_id !== (int)$bill->patient_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_id' => 'Patient cannot be changed on a protected Appointment Bill.',
                ]);
            }
            if ((int)round($discountVal * 100) !== (int)round($expectedDiscount * 100)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'discount' => 'Discount amount cannot be changed on a protected Appointment Bill.',
                ]);
            }
        }

        if ($isProtectedAppointmentBill && $lockedCardFee > 0) {
            if ((float)$request->amount + 0.005 < $lockedCardFee) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Charges amount cannot be reduced below the locked Appointment Card Fee ($' . number_format($lockedCardFee, 2) . ').',
                ]);
            }

            if ($request->has('items_json')) {
                $submittedConsultSum = 0.0;
                $hasConsultItem = false;
                foreach ($validatedItems as $vItem) {
                    $vType = strtolower(trim((string)($vItem['type'] ?? '')));
                    $vName = strtolower((string)($vItem['name'] ?? ''));
                    if (in_array($vType, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee'], true)
                        || str_contains($vName, 'consultation')) {
                        $hasConsultItem = true;
                        $submittedConsultSum += (float)($vItem['amount'] ?? 0);
                    }
                }
                if (!$hasConsultItem || (int)round($submittedConsultSum * 100) !== (int)round($lockedCardFee * 100)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => 'Appointment Card Fee cannot be removed or modified on a protected Appointment Bill.',
                    ]);
                }
            }
        }

        if (($hasApprovedDiscount || $isPendingDiscount || $isProtectedAppointmentBill) && $expectedDiscount > 0) {
            if ((float)$request->amount + 0.005 < $expectedDiscount) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Bill charges ($' . number_format((float)$request->amount, 2) . ') cannot be less than the discount amount ($' . number_format($expectedDiscount, 2) . ').',
                ]);
            }
        }

        $needsDiscountApproval = false;
        // Enforcement: Staff discount authorization limit check on edit/update.
        // Do not re-trigger approval when the bill already has an approved or pending discount request.
        if (!$hasApprovedDiscount && !$isPendingDiscount && $discountVal > 0) {
            $currentUser = auth()->user() ?? \App\Models\User::first();
            $discountService = app(\App\Services\DiscountControlService::class);
            $grossAmt = (float)$request->amount;
            if ($discountService->requiresApproval($currentUser, $discountVal, $grossAmt)) {
                $needsDiscountApproval = true;
                // Phase 4: Server-side confirmation guard for bill update.
                if (!$request->boolean('confirm_discount_approval')) {
                    $discountPct = $grossAmt > 0 ? round(($discountVal / $grossAmt) * 100, 2) : 0;
                    $msg = 'The entered discount exceeds your authorization limit and requires manager approval. Please confirm you wish to submit for approval.';
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'requires_approval_confirmation' => true,
                            'discount_amount'  => $discountVal,
                            'discount_percent' => $discountPct,
                            'message'          => $msg,
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['discount' => $msg]);
                }
            }
        }

        $amount   = (float) $request->amount;
        $discount = $isPendingDiscount ? 0.00 : (float) ($request->discount ?? 0);
        $tax      = (float) ($request->tax ?? 0);
        $total    = $isPendingDiscount ? round($amount + $tax, 2) : round(($amount - $discount) + $tax, 2);

        // Item 14: Protection against reducing bill total below already paid amount
        $currentPaid = (float) $bill->paid_amount;
        if ($total < $currentPaid) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'amount' => "The bill total (\$" . number_format($total, 2) . ") cannot be reduced below the amount already paid (\$" . number_format($currentPaid, 2) . "). Please adjust or refund payments in the Payment History Ledger first.",
            ]);
        }

        $didUpdateWhilePending = false;

        try {
            DB::transaction(function () use ($request, $bill, $amount, $discount, $tax, $total, $needsDiscountApproval, $discountVal, $validatedItems, &$didUpdateWhilePending) {
                // Concurrency safeguard: lock and re-verify paid_amount in the update transaction
                $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();

                // Canonical lock order: Bill first, then all DiscountRequest rows in ascending ID order.
                $lockedAllRequests = \App\Models\DiscountRequest::where('bill_id', $lockedBill->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $lockedApprovedRequests = $lockedAllRequests->where('status', 'approved')->values();
                $lockedPendingRequests  = $lockedAllRequests->where('status', 'pending')->values();

                $isLockedProtectedAppt = $lockedBill->isProtectedAppointmentDiscountBill();
                $isLockedPendingState  = $lockedApprovedRequests->isEmpty() && (
                    $lockedBill->payment_status === 'pending_approval' || $lockedPendingRequests->isNotEmpty()
                );
                $didUpdateWhilePending = $isLockedPendingState;

                $lockedPendingDrq = $lockedPendingRequests->last();
                $expectedLockedDiscount = $lockedApprovedRequests->isNotEmpty()
                    ? (float)$lockedBill->discount
                    : (($isLockedPendingState && $lockedPendingDrq)
                        ? (float)$lockedPendingDrq->discount_amount
                        : (float)$lockedBill->discount);

                if ($isLockedProtectedAppt) {
                    if ((int)$request->patient_id !== (int)$lockedBill->patient_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'patient_id' => 'Patient cannot be changed on a protected Appointment Bill.',
                        ]);
                    }
                    if ((int)round($discountVal * 100) !== (int)round($expectedLockedDiscount * 100)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'discount' => 'Discount amount cannot be changed on a protected Appointment Bill.',
                        ]);
                    }
                }

                $lockedCardFee = $isLockedProtectedAppt ? $lockedBill->resolveAppointmentCardFee() : 0.0;
                if ($isLockedProtectedAppt && $lockedCardFee > 0) {
                    if ($amount + 0.005 < $lockedCardFee) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'amount' => 'Charges amount cannot be reduced below the locked Appointment Card Fee ($' . number_format($lockedCardFee, 2) . ').',
                        ]);
                    }
                    if ($request->has('items_json')) {
                        $submittedConsultSum = 0.0;
                        $hasConsultItem = false;
                        foreach ($validatedItems as $vItem) {
                            $vType = strtolower(trim((string)($vItem['type'] ?? '')));
                            $vName = strtolower((string)($vItem['name'] ?? ''));
                            if (in_array($vType, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee'], true)
                                || str_contains($vName, 'consultation')) {
                                $hasConsultItem = true;
                                $submittedConsultSum += (float)($vItem['amount'] ?? 0);
                            }
                        }
                        if (!$hasConsultItem || (int)round($submittedConsultSum * 100) !== (int)round($lockedCardFee * 100)) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'items_json' => 'Appointment Card Fee cannot be removed or modified on a protected Appointment Bill.',
                            ]);
                        }
                    }
                }

                if (($lockedApprovedRequests->isNotEmpty() || $isLockedPendingState || $isLockedProtectedAppt) && $expectedLockedDiscount > 0) {
                    if ($amount + 0.005 < $expectedLockedDiscount) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'amount' => 'Bill charges ($' . number_format($amount, 2) . ') cannot be less than the discount amount ($' . number_format($expectedLockedDiscount, 2) . ').',
                        ]);
                    }
                }

                $effectiveTotal = ($isLockedPendingState || ($needsDiscountApproval && !$isLockedPendingState))
                    ? round($amount + $tax, 2)
                    : $total;

                $lockedPaid = (float) $lockedBill->paid_amount;
                if ($effectiveTotal < $lockedPaid) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => "The bill total (\$" . number_format($effectiveTotal, 2) . ") cannot be reduced below the amount already paid (\$" . number_format($lockedPaid, 2) . "). Please adjust or refund payments in the Payment History Ledger first.",
                    ]);
                }

                // FIN-P5-02 (Phase 8): Re-evaluate financial settlement status against the freshly locked database record.
                // Protects against race conditions where an asynchronous payment transitioned the bill to paid/partial
                // after route model binding but before row locking was acquired.
                $isLockedSettled = ($lockedPaid > 0)
                    || in_array($lockedBill->payment_status, ['paid', 'partial']);

                if ($isLockedSettled) {
                    $hasItemChanges = $request->has('items_json')
                        || $request->has('radiology_requests')
                        || $request->has('lab_reports');

                    if ($hasItemChanges) {
                        $msg = 'Service items on a paid or partially paid bill cannot be changed through ordinary bill editing. '
                             . 'Please process a refund or credit note before modifying the service composition.';
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'items_json' => $msg,
                        ]);
                    }
                }

                $oldValue = $lockedBill->toArray();

            // PART 4: Backend Protection — Retain actual paid amount and payment details from existing bill / payment transactions
            $currentPaid = $lockedPaid;

            $lockedClaim = \App\Models\InsuranceClaim::where('bill_id', $lockedBill->id)->lockForUpdate()->first();
            $claimHasActivity = $lockedClaim && (
                (float)$lockedClaim->remitted_amount > 0
                || (float)$lockedClaim->adjudicated_amount > 0
                || (float)$lockedClaim->disallowed_amount > 0
                || (float)$lockedClaim->disputed_amount > 0
                || (float)$lockedClaim->written_off_amount > 0
                || (float)$lockedClaim->patient_transferred_amount > 0
                || in_array($lockedClaim->status, ['adjudicated', 'partially_adjudicated', 'disputed', 'partially_remitted', 'settled'], true)
            );

            $isInsured = (bool)($request->is_insured ?? false) || !empty($request->patient_insurance_id) || $lockedBill->is_insured;
            $patientInsuranceId = $request->has('patient_insurance_id') ? ($request->patient_insurance_id ? (int)$request->patient_insurance_id : null) : $lockedBill->patient_insurance_id;
            $patientCopay = (float)$lockedBill->patient_copay;
            $insurerShare = (float)$lockedBill->insurer_share;

            if ($claimHasActivity && ((int)$patientInsuranceId !== (int)$lockedBill->patient_insurance_id || abs($effectiveTotal - (float)$lockedBill->total) >= 0.01)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Cannot change bill total or insurance policy because the linked insurance claim (#'.$lockedClaim->claim_number.') already has adjudication, dispute, or remittance activity.',
                ]);
            }

            if ($patientInsuranceId && ($patientInsuranceId != $lockedBill->patient_insurance_id || $effectiveTotal != (float)$lockedBill->total)) {
                $policy = \App\Models\PatientInsurance::find($patientInsuranceId);
                if ($policy) {
                    $cov = app(\App\Services\InsuranceService::class)->calculateCoverage($policy, (float)$effectiveTotal);
                    $patientCopay = (float)$cov['patient_copay_amount'];
                    $insurerShare = (float)$cov['insurer_claim_amount'];
                }
            } elseif (!$patientInsuranceId) {
                $isInsured = false;
                $patientCopay = 0.00;
                $insurerShare = 0.00;
            }

            if ($isInsured && $currentPaid > ($patientCopay + 0.005)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'The recalculated patient responsibility ($' . number_format($patientCopay, 2) . ') cannot be less than the amount already paid by the patient ($' . number_format($currentPaid, 2) . ').',
                ]);
            }

            if ($lockedClaim && !$claimHasActivity && $isInsured && $patientInsuranceId) {
                $oldClaimAmount = (float)$lockedClaim->claim_amount;
                $lockedClaim->update([
                    'insurance_provider_id' => \App\Models\PatientInsurance::where('id', $patientInsuranceId)->value('insurance_provider_id') ?? $lockedClaim->insurance_provider_id,
                    'patient_insurance_id'  => $patientInsuranceId,
                    'total_bill_amount'     => $effectiveTotal,
                    'patient_copay_amount'  => $patientCopay,
                    'claim_amount'          => $insurerShare,
                ]);
                $claimDelta = round($insurerShare - $oldClaimAmount, 2);
                if ($claimDelta != 0 && ($policyForDelta = \App\Models\PatientInsurance::find($patientInsuranceId))) {
                    $policyForDelta->increment('utilized_amount', $claimDelta);
                }
            }

            // Recalculate payment status strictly using independent Patient and Insurer allocations
            $insurerSettled = $isInsured ? (float)$lockedBill->insurer_settled_amount : 0.00;
            if ($isLockedPendingState || $needsDiscountApproval) {
                $newPaymentStatus = 'pending_approval';
            } else {
                $newPaymentStatus = $lockedBill->resolveSettlementStatus(
                    $currentPaid,
                    $insurerSettled,
                    $effectiveTotal,
                    $isInsured,
                    $patientCopay,
                    $insurerShare
                );
            }

            // Format notes to include discount_account_id and items if present
            $existingNotes = $lockedBill->notes;
            $decodedExisting = json_decode($existingNotes, true);
            $notesPayload = is_array($decodedExisting) ? $decodedExisting : ['raw_notes' => $request->notes];
            $notesPayload['raw_notes'] = $request->notes;
            $effectiveDiscountAccountId = $request->discount_account_id
                ? (int)$request->discount_account_id
                : ($lockedBill->discount_account_id
                    ? (int)$lockedBill->discount_account_id
                    : (!empty($notesPayload['discount_account_id']) ? (int)$notesPayload['discount_account_id'] : null));
            $notesPayload['discount_account_id'] = $effectiveDiscountAccountId;

            if ($request->has('items_json') && !empty($request->items_json)) {
                $rawItems = $request->items_json;
                if (is_string($rawItems) && str_starts_with($rawItems, '%')) {
                    $rawItems = urldecode($rawItems);
                }
                $items = is_array($rawItems) ? $rawItems : json_decode($rawItems, true);
                if ($items) {
                    $notesPayload['items'] = $items;
                }
            }
            $notes = json_encode($notesPayload);

            $persistedDiscount = $isLockedPendingState
                ? 0.00
                : ($isLockedProtectedAppt
                    ? (float)$lockedBill->discount
                    : ($needsDiscountApproval ? 0.00 : $discount));

            // Update the bill metadata without allowing unauthorized modification of payment fields from standard edit
            $lockedBill->update([
                'serial_number'       => $request->serial_number ?: $lockedBill->serial_number,
                'patient_id'          => $isLockedProtectedAppt ? $lockedBill->patient_id : $request->patient_id,
                'appointment_id'      => ($isLockedProtectedAppt && $lockedBill->appointment_id) ? $lockedBill->appointment_id : ($request->appointment_id ?: null),
                'admission_id'        => $request->admission_id ?: null,
                'amount'              => $amount,
                'discount'            => $persistedDiscount,
                'discount_account_id' => $effectiveDiscountAccountId,
                'tax'                 => $tax,
                'total'               => $effectiveTotal,
                'is_insured'          => $isInsured,
                'patient_insurance_id'=> $patientInsuranceId,
                'patient_copay'       => $patientCopay,
                'insurer_share'       => $insurerShare,
                'payment_status'      => $newPaymentStatus,
                'due_date'            => $request->due_date,
                'notes'               => $notes,
            ]);

            // Synchronize linked approved DiscountRequest expense account(s) atomically inside this transaction
            if ($lockedApprovedRequests->isNotEmpty() && $effectiveDiscountAccountId) {
                foreach ($lockedApprovedRequests as $approvedDrq) {
                    if ((int)$approvedDrq->discount_account_id !== (int)$effectiveDiscountAccountId) {
                        $approvedDrq->update([
                            'discount_account_id' => $effectiveDiscountAccountId,
                        ]);
                    }
                }
            }

            // Synchronize pending DiscountRequest calculation percentage / expense account if charges changed during pending review
            if ($isLockedPendingState && $lockedPendingRequests->isNotEmpty()) {
                foreach ($lockedPendingRequests as $pendingDrq) {
                    $drqUpdates = [];
                    if ($effectiveDiscountAccountId && (int)$pendingDrq->discount_account_id !== (int)$effectiveDiscountAccountId) {
                        $drqUpdates['discount_account_id'] = $effectiveDiscountAccountId;
                    }
                    $recalcPct = ($amount > 0) ? round(((float)$pendingDrq->discount_amount / $amount) * 100, 2) : 0.00;
                    if ((int)round(((float)$pendingDrq->discount_percent) * 100) !== (int)round($recalcPct * 100)) {
                        $drqUpdates['discount_percent'] = $recalcPct;
                    }
                    if (!empty($drqUpdates)) {
                        $pendingDrq->update($drqUpdates);
                    }
                }
            }

            // FIN-P3-02: Synchronize associated non-lab/radiology source records on update
            if ($request->has('items_json')) {
                $categoryModelMap = [
                    'operation'  => \App\Models\Operation::class,
                    'ambulance'  => \App\Models\AmbulanceTrip::class,
                    'blood_bank' => \App\Models\BloodIssue::class,
                    'emergency'  => \App\Models\EmergencyCase::class,
                    'anc_visit'  => \App\Models\MaternityAncVisit::class,
                    'delivery'   => \App\Models\MaternityDelivery::class,
                ];

                $submittedIdsByCategory = [
                    'operation'  => [],
                    'ambulance'  => [],
                    'blood_bank' => [],
                    'emergency'  => [],
                    'anc_visit'  => [],
                    'delivery'   => [],
                ];

                if (!empty($items) && is_array($items)) {
                    foreach ($items as $item) {
                        $type = $item['type'] ?? '';
                        $itemId = $item['id'] ?? null;
                        if (isset($submittedIdsByCategory[$type]) && $itemId) {
                            $submittedIdsByCategory[$type][] = (int)$itemId;
                        }
                    }
                }

                foreach ($categoryModelMap as $type => $modelClass) {
                    $submittedIds = $submittedIdsByCategory[$type];

                    // 1. Unlink records previously associated with this bill that were removed
                    $modelClass::where('bill_id', $lockedBill->id)
                        ->whereNotIn('id', $submittedIds)
                        ->update(['bill_id' => null]);

                    // 2. Link newly added or retained records belonging to this bill
                    if (!empty($submittedIds)) {
                        $modelClass::whereIn('id', $submittedIds)
                            ->where(function ($q) use ($lockedBill) {
                                $q->whereNull('bill_id')->orWhere('bill_id', $lockedBill->id);
                            })
                            ->update(['bill_id' => $lockedBill->id]);
                    }
                }
            }

            // Submit discount request if limit exceeded (never duplicate an already pending request)
            if ($needsDiscountApproval && !$isLockedPendingState) {
                $discountPercent = ($amount > 0) ? round(($discountVal / $amount) * 100, 2) : 0;
                $discAccId = (int)($request->discount_account_id ?: ($lockedBill->discount_account_id ?? \App\Models\Account::where('account_code', '508000')->value('id') ?? 1));
                $currentUser = auth()->user() ?? \App\Models\User::first();
                app(\App\Services\DiscountControlService::class)->submitDiscountRequest(
                    $currentUser,
                    $lockedBill,
                    null,
                    $discountVal,
                    $discountPercent,
                    $discAccId,
                    $request->notes ?: ('Discount authorization requested during bill update #' . $lockedBill->bill_number)
                );
            }

                // Record edit in transaction_logs
                TransactionLog::create([
                    'model_type' => Bill::class,
                    'model_id'   => $lockedBill->id,
                    'old_value'  => $oldValue,
                    'new_value'  => $lockedBill->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                $errors = $e->errors();
                return response()->json([
                    'success' => false,
                    'message' => $errors['items_json'][0] ?? ($e->validator ? $e->validator->errors()->first() : $e->getMessage()),
                    'errors'  => $errors,
                ], 422);
            }
            throw $e;
        }

        if ($needsDiscountApproval && !$didUpdateWhilePending) {
            return redirect()->route('bills.show', $bill)->with('warning', "Bill #{$bill->bill_number} has been updated with status Pending Discount Approval. A discount authorization request has been submitted for manager approval.");
        }

        return redirect()->route('bills.index')->with('success', 'Bill updated successfully.');
    }

    public function markPaid(Request $request, Bill $bill)
    {
        if (in_array($bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
            return redirect()->back()->with('error', "This bill is {$bill->payment_status} and cannot receive payments.");
        }

        $request->validate([
            'account_id'     => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot accept payments.");
                    }
                },
            ],
            'payment_method' => 'required|in:cash,card,insurance,bank_transfer',
        ]);

        $patientOutstanding = $bill->patient_balance;
        if ($patientOutstanding <= 0) {
            $msg = $bill->is_insured && $bill->insurer_balance > 0
                ? 'The patient\'s responsibility ($' . number_format((float)$bill->patient_copay, 2) . ') is already settled. The remaining balance belongs to the insurer.'
                : 'This bill is already fully paid.';
            return redirect()->back()->with('error', $msg);
        }

        DB::transaction(function () use ($request, $bill) {
            $lockedBill = Bill::with('insuranceClaim')->where('id', $bill->id)->lockForUpdate()->firstOrFail();
            $lockedOutstanding = $lockedBill->patient_balance;

            if ($lockedOutstanding <= 0) {
                $msg = $lockedBill->is_insured && $lockedBill->insurer_balance > 0
                    ? 'The patient\'s responsibility is already settled. The remaining balance belongs to the insurer.'
                    : 'This bill is already fully paid or was updated concurrently.';
                throw new \Exception($msg);
            }

            $oldValue = $lockedBill->toArray();

            $newPaidAmount = round((float)$lockedBill->paid_amount + $lockedOutstanding, 2);
            $newStatus     = $lockedBill->resolveSettlementStatus($newPaidAmount);

            $lockedBill->paid_amount    = $newPaidAmount;
            $lockedBill->payment_status = $newStatus;
            $lockedBill->payment_method = $request->payment_method;
            $lockedBill->account_id     = $request->account_id;
            $lockedBill->saveQuietly();

            // Update Account balance
            $account = Account::findOrFail($request->account_id);
            $account->increment('balance', $lockedOutstanding);

            // Create Account Transaction
            $transaction = AccountTransaction::create([
                'account_id'     => $request->account_id,
                'type'           => 'income',
                'amount'         => $lockedOutstanding,
                'reference_type' => Bill::class,
                'reference_id'   => $lockedBill->id,
                'description'    => ($lockedBill->is_insured ? 'Patient Copay Payment Received for Bill: ' : 'Full Payment Received for Bill: ') . $lockedBill->bill_number,
                'created_by'     => auth()->id(),
            ]);

            // Post GL Journal Entry and link to transaction
            (new \App\Observers\AccountingObserver())->postBillPayment(
                $lockedBill,
                $lockedOutstanding,
                (int)$request->account_id,
                "Patient Payment on Bill {$lockedBill->bill_number}",
                $transaction
            );

            // Record log
            TransactionLog::create([
                'model_type' => Bill::class,
                'model_id'   => $lockedBill->id,
                'old_value'  => $oldValue,
                'new_value'  => $lockedBill->fresh()->toArray(),
                'edited_by'  => auth()->id(),
            ]);
        });

        return redirect()->back()->with('success', 'Patient payment for Bill #' . $bill->bill_number . ' recorded successfully.');
    }

    public function pay(Request $request, Bill $bill)
    {
        if (in_array($bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
            return redirect()->back()->with('error', "This bill is {$bill->payment_status} and cannot receive payments.");
        }
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('billing.record_payment') && !auth()->user()->hasPermission('billing.manage') && !auth()->user()->hasPermission('billing.approve')) {
            abort(403, 'Unauthorized action. You do not have permission to collect or record payments.');
        }

        $patientOutstanding = $bill->patient_balance;
        if ($patientOutstanding <= 0) {
            $errMsg = $bill->is_insured && $bill->insurer_balance > 0
                ? 'The patient\'s allocated responsibility ($' . number_format((float)$bill->patient_copay, 2) . ') is already fully settled. The remaining balance ($' . number_format((float)$bill->insurer_balance, 2) . ') belongs to the insurer.'
                : 'This bill is already fully paid.';
            return redirect()->back()->withErrors(['amount' => $errMsg])->with('error', $errMsg);
        }

        $maxAmountMsg = $bill->is_insured
            ? 'Payment amount exceeds the patient\'s allocated responsibility ($' . number_format($patientOutstanding, 2) . '). The remaining amount belongs to the insurer.'
            : 'Payment amount cannot exceed the remaining bill balance ($' . number_format($patientOutstanding, 2) . ').';

        $request->validate([
            'rv_number'      => 'required|string|max:100|unique:account_transactions,rv_number',
            'amount'         => 'required|numeric|min:0.01|max:' . number_format($patientOutstanding, 2, '.', ''),
            'account_id'     => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot accept payments.");
                    }
                },
            ],
            'payment_method' => 'required|in:cash,card,insurance,bank_transfer',
            'notes'          => 'nullable|string',
        ], [
            'rv_number.required' => 'RV Number is mandatory when collecting a payment.',
            'rv_number.unique'   => 'The RV Number "' . $request->rv_number . '" is already in use by another payment record.',
            'amount.max'         => $maxAmountMsg,
        ]);

        DB::transaction(function () use ($request, $bill) {
            // Concurrency safeguard: lock bill and revalidate strictly against patient collectible allocation
            $lockedBill = Bill::with('insuranceClaim')->where('id', $bill->id)->lockForUpdate()->firstOrFail();
            $amountPaid = round((float) $request->amount, 2);
            $currentPatientOutstanding = $lockedBill->patient_balance;

            if ($amountPaid > ($currentPatientOutstanding + 0.005)) {
                $errMsg = $lockedBill->is_insured
                    ? "Payment amount (\$" . number_format($amountPaid, 2) . ") exceeds the patient's allocated responsibility (\$" . number_format($currentPatientOutstanding, 2) . "). The remaining balance belongs to the insurer."
                    : "Payment amount (\$" . number_format($amountPaid, 2) . ") exceeds the current outstanding balance (\$" . number_format($currentPatientOutstanding, 2) . "). The bill charges may have been modified concurrently.";
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => $errMsg,
                ]);
            }

            $oldValue = $lockedBill->toArray();

            $newPaidAmount = round((float)$lockedBill->paid_amount + $amountPaid, 2);
            $newStatus     = $lockedBill->resolveSettlementStatus($newPaidAmount);

            $lockedBill->paid_amount    = $newPaidAmount;
            $lockedBill->payment_status = $newStatus;
            $lockedBill->payment_method = $request->payment_method;
            $lockedBill->account_id     = $request->account_id;
            $lockedBill->saveQuietly();

            // Update Account balance
            $account = Account::findOrFail($request->account_id);
            $account->increment('balance', $amountPaid);

            // Create Account Transaction
            $transaction = AccountTransaction::create([
                'account_id'     => $request->account_id,
                'type'           => 'income',
                'amount'         => $amountPaid,
                'reference_type' => Bill::class,
                'reference_id'   => $lockedBill->id,
                'rv_number'      => trim($request->rv_number),
                'description'    => 'Payment Received for Bill: ' . $lockedBill->bill_number . ($request->notes ? ' (' . $request->notes . ')' : ''),
                'created_by'     => auth()->id(),
            ]);

            // Post GL Journal Entry and associate directly with transaction
            (new \App\Observers\AccountingObserver())->postBillPayment(
                $lockedBill,
                $amountPaid,
                (int)$request->account_id,
                "Payment receipt for Bill {$lockedBill->bill_number}",
                $transaction
            );

            // Record log
            TransactionLog::create([
                'model_type' => Bill::class,
                'model_id'   => $lockedBill->id,
                'old_value'  => $oldValue,
                'new_value'  => $lockedBill->fresh()->toArray(),
                'edited_by'  => auth()->id(),
            ]);
        });

        return redirect()->back()->with('success', 'Payment of $' . number_format($request->amount, 2) . ' recorded successfully.');
    }

    /**
     * SEC-P3-01: Validate items_json payload for consultation and non-lab/radiology service items.
     * Enforces existence, patient ownership, eligible status, and prevents cross-bill duplication.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|null  $currentBillId
     * @return array
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function validateItemsJson(Request $request, ?int $currentBillId = null): array
    {
        if (!$request->has('items_json') || empty($request->items_json)) {
            return [];
        }

        $rawItems = $request->items_json;
        if (is_string($rawItems) && str_starts_with($rawItems, '%')) {
            $rawItems = urldecode($rawItems);
        }
        $items = is_array($rawItems) ? $rawItems : json_decode($rawItems, true);

        if (!is_array($items)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'items_json' => 'Invalid items_json format: expected a JSON array of service items.',
            ]);
        }

        $categoryModelMap = [
            'operation'  => \App\Models\Operation::class,
            'ambulance'  => \App\Models\AmbulanceTrip::class,
            'blood_bank' => \App\Models\BloodIssue::class,
            'emergency'  => \App\Models\EmergencyCase::class,
            'anc_visit'  => \App\Models\MaternityAncVisit::class,
            'delivery'   => \App\Models\MaternityDelivery::class,
        ];

        $seenItems = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items_json' => 'Malformed service item in items_json.',
                ]);
            }

            $type = $item['type'] ?? '';

            // 1. Consultation items validation (preserving verified Phase 4 / R1 logic)
            if ($type === 'consultation') {
                $aptId = $item['id'] ?? null;
                if (!$aptId || !is_numeric($aptId) || (int)$aptId <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => 'Missing or invalid appointment ID for consultation item.',
                    ]);
                }
                $cApt = Appointment::find($aptId);
                if (!$cApt || (int)$cApt->patient_id !== (int)$request->patient_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "Consultation fee appointment #{$aptId} does not belong to the selected patient.",
                    ]);
                }
                if (!in_array($cApt->status, ['confirmed', 'completed'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "Consultation fee appointment #{$aptId} is not confirmed or completed.",
                    ]);
                }
            }

            // 2. Non-lab/radiology service categories (SEC-P3-01)
            elseif (isset($categoryModelMap[$type])) {
                if (!isset($item['id']) || !is_numeric($item['id']) || (int)$item['id'] <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "Invalid or missing source ID for {$type} service item.",
                    ]);
                }
                $itemId = (int)$item['id'];

                $itemKey = "{$type}:{$itemId}";
                if (isset($seenItems[$itemKey])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "Duplicate {$type} service #{$itemId} included in bill items.",
                    ]);
                }
                $seenItems[$itemKey] = true;

                $modelClass = $categoryModelMap[$type];
                $record = $modelClass::find($itemId);

                if (!$record) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "The selected {$type} record #{$itemId} does not exist.",
                    ]);
                }

                // Verify patient ownership (reject cross-patient manipulation)
                if ((int)$record->patient_id !== (int)$request->patient_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "The selected {$type} record #{$itemId} does not belong to the selected patient.",
                    ]);
                }

                // Verify not already linked to another bill
                if ($record->bill_id !== null && (int)$record->bill_id !== (int)$currentBillId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items_json' => "The selected {$type} record #{$itemId} has already been billed.",
                    ]);
                }

                // Category-specific billing restrictions
                if ($type === 'ambulance') {
                    if ($record->payment_status === 'paid' && ($currentBillId === null || (int)$record->bill_id !== (int)$currentBillId)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'items_json' => "Ambulance trip #{$itemId} has already been paid.",
                        ]);
                    }
                } elseif ($type === 'blood_bank') {
                    if ($record->billing_status === 'paid' && ($currentBillId === null || (int)$record->bill_id !== (int)$currentBillId)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'items_json' => "Blood issue #{$itemId} has already been paid.",
                        ]);
                    }
                } elseif ($type === 'anc_visit') {
                    if ($record->payment_status === 'paid' && ($currentBillId === null || (int)$record->bill_id !== (int)$currentBillId)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'items_json' => "Maternity ANC visit #{$itemId} has already been paid.",
                        ]);
                    }
                } elseif ($type === 'operation') {
                    if (isset($record->status) && $record->status === 'cancelled') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'items_json' => "Operation #{$itemId} is cancelled and cannot be billed.",
                        ]);
                    }
                }
            }
        }

        return $items;
    }

    public function destroy(Request $request, Bill $bill)
    {
        try {
            DB::transaction(function () use ($bill) {
                $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();
                $lockedBill->lockAndPrepareForDeletion();

                // Reverse account balance of what was paid
                if (($lockedBill->payment_status === 'paid' || $lockedBill->payment_status === 'partial') && $lockedBill->account_id && $lockedBill->paid_amount > 0) {
                    $account = Account::find($lockedBill->account_id);
                    if ($account) {
                        $account->decrement('balance', $lockedBill->paid_amount);
                    }
                }

                // Delete associated account transactions
                AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $lockedBill->id)
                    ->delete();

                // Disassociate associated clinical records
                \App\Models\RadiologyRequest::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\LabReport::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\Operation::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\AmbulanceTrip::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\BloodIssue::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\EmergencyCase::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\MaternityAncVisit::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);
                \App\Models\MaternityDelivery::where('bill_id', $lockedBill->id)->update(['bill_id' => null]);

                $lockedBill->delete();
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: $e->getMessage();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors'  => $e->errors(),
                ], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Bill deleted successfully.',
            ]);
        }

        return redirect()->route('bills.index')->with('success', 'Bill deleted successfully.');
    }
}
