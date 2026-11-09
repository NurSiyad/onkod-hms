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
            if ($appointment) {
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
        } elseif ($patientId) {
            // Find patient's latest appointment
            $appointment = Appointment::where('patient_id', $patientId)
                ->latest('id')
                ->first();
                
            if ($appointment) {
                $amount = floatval($appointment->card_fee);
                if (!empty($appointment->account_id) && $amount > 0) {
                    $hasPaid = true;
                    $message = "The Consultation Fee of $" . number_format($amount, 2) . " was already paid for this patient's latest appointment (APT-{$appointment->id}).";
                } else {
                    $existingBills = Bill::where('appointment_id', $appointment->id)->get();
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
                            $message = "A bill (#{$eb->bill_number}) has already been generated for this patient's latest appointment (APT-{$appointment->id}).";
                            break;
                        }
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'has_paid' => $hasPaid,
            'amount' => $amount,
            'message' => $message
        ]);
    }

    public function getAppointmentServices(Request $request)
    {
        $appointmentId = $request->query('appointment_id');
        $patientId = $request->query('patient_id');
        $currentBillId = $request->query('bill_id');

        if (!$appointmentId && !$patientId) {
            return response()->json(['success' => false, 'services' => []]);
        }

        $appointment = $appointmentId ? Appointment::with(['bills'])->find($appointmentId) : null;
        if (!$appointment && $patientId) {
            $appointment = Appointment::where('patient_id', $patientId)->latest()->first();
        }

        $services = [];

        // 1. Consultation Fee
        if ($appointment) {
            $cardFee = floatval($appointment->card_fee);
            $hasPaid = !empty($appointment->account_id) && $cardFee > 0;
            
            $billedQuery = $appointment->bills();
            if ($currentBillId) {
                $billedQuery->where('id', '!=', $currentBillId);
            }

            $hasBilled = false;
            foreach ($billedQuery->get() as $eb) {
                if (!empty($eb->notes)) {
                    $decoded = is_array($eb->notes) ? $eb->notes : json_decode($eb->notes, true);
                    if (is_array($decoded) && !empty($decoded['items']) && is_array($decoded['items'])) {
                        foreach ($decoded['items'] as $item) {
                            $itemType = strtolower(trim($item['type'] ?? ''));
                            if (in_array($itemType, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee']) || str_contains(strtolower($item['name'] ?? ''), 'consultation')) {
                                $hasBilled = true;
                                break 2;
                            }
                        }
                    } else {
                        if (!$eb->labReports()->exists() && !$eb->radiologyRequests()->exists()) {
                            $hasBilled = true;
                            break;
                        }
                    }
                } else {
                    if (!$eb->labReports()->exists() && !$eb->radiologyRequests()->exists()) {
                        $hasBilled = true;
                        break;
                    }
                }
            }

            if ($cardFee > 0) {
                $services[] = [
                    'type' => 'consultation',
                    'id' => $appointment->id,
                    'name' => 'Doctor Consultation Fee (APT-' . $appointment->id . ')',
                    'cost' => $cardFee,
                    'is_paid' => $hasPaid,
                    'is_billed' => $hasBilled,
                    'default_checked' => (!$hasPaid && !$hasBilled),
                    'status_note' => $hasPaid ? 'Paid at booking' : ($hasBilled ? 'Already billed' : 'Unpaid'),
                ];
            }
        }

        // 2. Laboratory Tests for this appointment or patient (pending, in_progress, completed)
        $labQuery = \App\Models\LabReport::with(['labTest', 'labTests'])
            ->where(function($q) use ($currentBillId) {
                $q->whereNull('bill_id');
                if ($currentBillId) {
                    $q->orWhere('bill_id', $currentBillId);
                }
            });

        if ($appointment) {
            $labQuery->where(function($q) use ($appointment) {
                $q->where('appointment_id', $appointment->id)
                  ->orWhere('patient_id', $appointment->patient_id);
            });
        } elseif ($patientId) {
            $labQuery->where('patient_id', $patientId);
        }

        $labReports = $labQuery->latest()->get();
        foreach ($labReports as $lr) {
            $isThisBill = ($currentBillId && $lr->bill_id == $currentBillId);
            $statusLabel = ucfirst(str_replace('_', ' ', $lr->status ?? 'pending'));
            $isBilled = ($lr->bill_id && !$isThisBill);

            if ($lr->labTests && $lr->labTests->count() > 0) {
                foreach ($lr->labTests as $test) {
                    $services[] = [
                        'type'            => 'lab',
                        'id'              => $lr->id,
                        'lab_report_id'   => $lr->id,
                        'lab_test_id'     => $test->id,
                        'name'            => ($test->name ?: 'Diagnostic Test') . ' (LR-' . str_pad($lr->id, 5, '0', STR_PAD_LEFT) . ')',
                        'cost'            => floatval($test->cost ?? 0),
                        'is_paid'         => false,
                        'is_billed'       => $isBilled,
                        'default_checked' => (!$lr->bill_id || $isThisBill),
                        'status_note'     => $isThisBill ? 'Included in this Bill' : $statusLabel,
                    ];
                }
            } else {
                $cost = floatval($lr->labTest ? $lr->labTest->cost : 0);
                $testName = $lr->labTest->name ?? 'Diagnostic Test';
                $services[] = [
                    'type'            => 'lab',
                    'id'              => $lr->id,
                    'lab_report_id'   => $lr->id,
                    'lab_test_id'     => $lr->lab_test_id,
                    'name'            => $testName . ' (LR-' . str_pad($lr->id, 5, '0', STR_PAD_LEFT) . ')',
                    'cost'            => $cost,
                    'is_paid'         => false,
                    'is_billed'       => $isBilled,
                    'default_checked' => (!$lr->bill_id || $isThisBill),
                    'status_note'     => $isThisBill ? 'Included in this Bill' : $statusLabel,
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

        if ($appointment) {
            $radQuery->where(function($q) use ($appointment) {
                $q->where('appointment_id', $appointment->id)
                  ->orWhere('patient_id', $appointment->patient_id);
            });
        } elseif ($patientId) {
            $radQuery->where('patient_id', $patientId);
        }

        $radRequests = $radQuery->latest()->get();
        foreach ($radRequests as $rad) {
            $isThisBill = ($currentBillId && $rad->bill_id == $currentBillId);
            $isPaid = ($rad->payment_status === 'paid' && !$isThisBill);
            $statusLabel = ucfirst(str_replace('_', ' ', $rad->status ?? 'pending'));
            $services[] = [
                'type' => 'radiology',
                'id' => $rad->id,
                'name' => 'Radiology: ' . ($rad->service_name ?: 'Radiology Scan') . ' (' . $rad->request_number . ')',
                'cost' => floatval($rad->cost),
                'is_paid' => $isPaid,
                'is_billed' => ($rad->bill_id && !$isThisBill),
                'default_checked' => (!$isPaid && (!$rad->bill_id || $isThisBill)),
                'status_note' => $isThisBill ? 'Included in this Bill' : $statusLabel,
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
        $defaultFromDate = now()->startOfMonth()->toDateString();

        if ($request->filled('date_from')) {
            $dateFrom = $request->get('date_from');
            if ($userId) {
                \App\Models\Setting::set("user_{$userId}_billing_from_date", $dateFrom);
            }
        } else {
            $dateFrom = $userId
                ? \App\Models\Setting::get("user_{$userId}_billing_from_date", $defaultFromDate)
                : $defaultFromDate;
        }

        $dateTo = $request->get('date_to', now()->toDateString());

        $query = Bill::with(['patient', 'appointment', 'admission', 'account']);
        if ($dateFrom) {
            $query->where(function($q) use ($dateFrom) {
                $q->whereDate('bill_date', '>=', $dateFrom)
                  ->orWhere(function($sub) use ($dateFrom) {
                      $sub->whereNull('bill_date')
                          ->where(function($fallback) use ($dateFrom) {
                              $fallback->whereDate('due_date', '>=', $dateFrom)
                                       ->orWhereDate('created_at', '>=', $dateFrom);
                          });
                  });
            });
        }
        if ($dateTo) {
            $query->where(function($q) use ($dateTo) {
                $q->whereDate('bill_date', '<=', $dateTo)
                  ->orWhere(function($sub) use ($dateTo) {
                      $sub->whereNull('bill_date')
                          ->where(function($fallback) use ($dateTo) {
                              $fallback->whereDate('due_date', '<=', $dateTo)
                                       ->orWhereDate('created_at', '<=', $dateTo);
                          });
                  });
            });
        }

        $bills = $query->orderBy('id', 'desc')->get();
        $accounts = Account::orderBy('name')->get();

        // Calculate summary cards for the filtered query/date range (#16)
        $statsQuery = Bill::query();
        if ($dateFrom) {
            $statsQuery->where(function($q) use ($dateFrom) {
                $q->whereDate('bill_date', '>=', $dateFrom)
                  ->orWhere(function($sub) use ($dateFrom) {
                      $sub->whereNull('bill_date')
                          ->where(function($fallback) use ($dateFrom) {
                              $fallback->whereDate('due_date', '>=', $dateFrom)
                                       ->orWhereDate('created_at', '>=', $dateFrom);
                          });
                  });
            });
        }
        if ($dateTo) {
            $statsQuery->where(function($q) use ($dateTo) {
                $q->whereDate('bill_date', '<=', $dateTo)
                  ->orWhere(function($sub) use ($dateTo) {
                      $sub->whereNull('bill_date')
                          ->where(function($fallback) use ($dateTo) {
                              $fallback->whereDate('due_date', '<=', $dateTo)
                                       ->orWhereDate('created_at', '<=', $dateTo);
                          });
                  });
            });
        }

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
        $appointments = Appointment::with(['patient'])
                          ->where('status', 'completed')
                          ->orWhere('status', 'confirmed')
                          ->get();
        $accounts     = Account::orderBy('name')->get();
        $expenseAccounts = Account::withoutGlobalScope('payment_methods_only')
                          ->where('is_coa_only', true)
                          ->where(function ($q) {
                              $q->where('is_active', true)->orWhereNull('is_active');
                          })
                          ->whereIn('type', ['expense', 'revenue'])
                          ->orderBy('code')
                          ->get();
        $admissions   = \App\Models\Admission::with(['patient'])->whereNotIn('status', ['discharged'])->get();
        $selected_admission_id = $request->get('admission_id');
        $nextSerial   = Bill::nextSerialNumber();
        return view('bills.create', compact('patients', 'appointments', 'accounts', 'expenseAccounts', 'admissions', 'selected_admission_id', 'nextSerial'));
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
                        } elseif ($account->is_active !== null && !$account->is_active) {
                            $fail('The selected discount account is inactive.');
                        }
                    }
                },
            ],
            'tax'                 => 'nullable|numeric|min:0',
            'payment_status'      => 'required|in:unpaid,pending,paid,partial',
            'paid_amount'         => 'required_if:payment_status,paid,partial|nullable|numeric|min:0',
            'payment_method'      => 'nullable|in:cash,card,insurance,bank_transfer',
            'account_id'          => 'nullable|exists:accounts,id',
            'due_date'            => 'nullable|date',
            'notes'               => 'nullable|string',
            'radiology_requests'  => 'nullable|array',
            'lab_reports'         => 'nullable|array',
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        $amount   = $request->amount;
        $discount = $request->discount ?? 0;
        $tax      = $request->tax ?? 0;
        $total    = ($amount - $discount) + $tax;

        $paidAmount = 0;
        $paymentStatus = $request->payment_status;

        if ($paymentStatus === 'paid') {
            $paidAmount = $total;
        } elseif ($paymentStatus === 'partial') {
            $paidAmount = $request->paid_amount ?? 0;
            if ($paidAmount >= $total) {
                $paidAmount = $total;
                $paymentStatus = 'paid';
            }
        } else {
            $paidAmount = 0;
        }

        $billDate = $request->bill_date ?? date('Y-m-d');

        $bill = DB::transaction(function () use ($request, $amount, $discount, $tax, $total, $paymentStatus, $paidAmount, $billDate) {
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

            $bill = Bill::create([
                'serial_number'  => $request->serial_number ?: null,
                'patient_id'     => $request->patient_id,
                'appointment_id' => $request->appointment_id ?: null,
                'admission_id'   => $request->admission_id ?: null,
                'bill_number'    => Bill::generateBillNumber(),
                'bill_date'      => $billDate,
                'amount'         => $amount,
                'discount'       => $discount,
                'tax'            => $tax,
                'total'          => $total,
                'paid_amount'    => $paidAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => !in_array($paymentStatus, ['unpaid', 'pending']) ? $request->payment_method : null,
                'account_id'     => !in_array($paymentStatus, ['unpaid', 'pending']) ? $request->account_id : null,
                'due_date'       => $request->due_date,
                'notes'          => $notes,
            ]);

            // Update associated radiology requests
            if ($request->has('radiology_requests')) {
                foreach ($request->radiology_requests as $reqId => $reqData) {
                    $radReq = \App\Models\RadiologyRequest::find($reqId);
                    if ($radReq) {
                        $radReq->update([
                            'cost' => floatval($reqData['cost'] ?? 0),
                            'bill_id' => $bill->id,
                            'payment_status' => ($paymentStatus === 'paid' || $paymentStatus === 'partial') ? 'paid' : 'unpaid',
                        ]);
                    }
                }
            }

            // Update associated lab reports
            if ($request->has('lab_reports')) {
                foreach ($request->lab_reports as $repId => $repData) {
                    $labRep = \App\Models\LabReport::find($repId);
                    if ($labRep) {
                        $labRep->update([
                            'bill_id' => $bill->id,
                        ]);
                    }
                }
            }

            // If paid/partial, update account balance and create transaction
            if (!in_array($paymentStatus, ['unpaid', 'pending']) && $request->account_id && $paidAmount > 0) {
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
        $appointments = Appointment::with(['patient'])
                          ->where('status', 'completed')
                          ->orWhere('status', 'confirmed')
                          ->get();
        $accounts     = Account::orderBy('name')->get();
        $expenseAccounts = Account::withoutGlobalScope('payment_methods_only')
                          ->where('is_coa_only', true)
                          ->where(function ($q) {
                              $q->where('is_active', true)->orWhereNull('is_active');
                          })
                          ->whereIn('type', ['expense', 'revenue'])
                          ->orderBy('code')
                          ->get();
        $admissions   = \App\Models\Admission::with(['patient'])->get();
        return view('bills.edit', compact('bill', 'patients', 'appointments', 'accounts', 'expenseAccounts', 'admissions'));
    }

    public function update(Request $request, Bill $bill)
    {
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
                        } elseif ($account->is_active !== null && !$account->is_active) {
                            $fail('The selected discount account is inactive.');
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

        $amount   = (float) $request->amount;
        $discount = (float) ($request->discount ?? 0);
        $tax      = (float) ($request->tax ?? 0);
        $total    = round(($amount - $discount) + $tax, 2);

        // Item 14: Protection against reducing bill total below already paid amount
        $currentPaid = (float) $bill->paid_amount;
        if ($total < $currentPaid) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'amount' => "The bill total (\$" . number_format($total, 2) . ") cannot be reduced below the amount already paid (\$" . number_format($currentPaid, 2) . "). Please adjust or refund payments in the Payment History Ledger first.",
            ]);
        }

        DB::transaction(function () use ($request, $bill, $amount, $discount, $tax, $total) {
            // Concurrency safeguard: lock and re-verify paid_amount in the update transaction
            $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();
            $lockedPaid = (float) $lockedBill->paid_amount;
            if ($total < $lockedPaid) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => "The bill total (\$" . number_format($total, 2) . ") cannot be reduced below the amount already paid (\$" . number_format($lockedPaid, 2) . "). Please adjust or refund payments in the Payment History Ledger first.",
                ]);
            }

            $oldValue = $lockedBill->toArray();

            // PART 4: Backend Protection — Retain actual paid amount and payment details from existing bill / payment transactions
            $currentPaid = $lockedPaid;

            // Recalculate payment status strictly based on actual paid amount vs new total
            if ($currentPaid >= $total && $total > 0) {
                $newPaymentStatus = 'paid';
            } elseif ($currentPaid > 0) {
                $newPaymentStatus = 'partial';
            } else {
                $newPaymentStatus = 'unpaid';
            }

            // Format notes to include discount_account_id and items if present
            $existingNotes = $lockedBill->notes;
            $decodedExisting = json_decode($existingNotes, true);
            $notesPayload = is_array($decodedExisting) ? $decodedExisting : ['raw_notes' => $request->notes];
            $notesPayload['raw_notes'] = $request->notes;
            $notesPayload['discount_account_id'] = $request->discount_account_id ? (int)$request->discount_account_id : null;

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

            // Update the bill metadata without allowing unauthorized modification of payment fields from standard edit
            $lockedBill->update([
                'serial_number'  => $request->serial_number ?: $lockedBill->serial_number,
                'patient_id'     => $request->patient_id,
                'appointment_id' => $request->appointment_id ?: null,
                'admission_id'   => $request->admission_id ?: null,
                'amount'         => $amount,
                'discount'       => $discount,
                'tax'            => $tax,
                'total'          => $total,
                'payment_status' => $newPaymentStatus,
                'due_date'       => $request->due_date,
                'notes'          => $notes,
            ]);

            // Record edit in transaction_logs
            TransactionLog::create([
                'model_type' => Bill::class,
                'model_id'   => $lockedBill->id,
                'old_value'  => $oldValue,
                'new_value'  => $lockedBill->fresh()->toArray(),
                'edited_by'  => auth()->id(),
            ]);
        });

        return redirect()->route('bills.index')->with('success', 'Bill updated successfully.');
    }

    public function markPaid(Request $request, Bill $bill)
    {
        $request->validate([
            'account_id'     => 'required|exists:accounts,id',
            'payment_method' => 'required|in:cash,card,insurance,bank_transfer',
        ]);

        $outstanding = $bill->outstanding_balance;
        if ($outstanding <= 0) {
            return redirect()->back()->with('error', 'This bill is already fully paid.');
        }

        DB::transaction(function () use ($request, $bill) {
            $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();
            $lockedOutstanding = max(0, (float)$lockedBill->total - (float)$lockedBill->paid_amount);

            if ($lockedOutstanding <= 0) {
                throw new \Exception('This bill is already fully paid or was updated concurrently.');
            }

            $oldValue = $lockedBill->toArray();

            $lockedBill->paid_amount    = $lockedBill->total;
            $lockedBill->payment_status = 'paid';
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
                'description'    => 'Full Payment Received for Bill: ' . $lockedBill->bill_number,
                'created_by'     => auth()->id(),
            ]);

            // Post GL Journal Entry and link to transaction
            (new \App\Observers\AccountingObserver())->postBillPayment(
                $lockedBill,
                $lockedOutstanding,
                (int)$request->account_id,
                "Full Payment on Bill {$lockedBill->bill_number}",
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

        return redirect()->back()->with('success', 'Bill #' . $bill->bill_number . ' marked as fully paid.');
    }

    public function pay(Request $request, Bill $bill)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('billing.record_payment') && !auth()->user()->hasPermission('billing.manage') && !auth()->user()->hasPermission('billing.approve')) {
            abort(403, 'Unauthorized action. You do not have permission to collect or record payments.');
        }

        $outstanding = $bill->outstanding_balance;

        $request->validate([
            'rv_number'      => 'required|string|max:100|unique:account_transactions,rv_number',
            'amount'         => 'required|numeric|min:0.01|max:' . $outstanding,
            'account_id'     => 'required|exists:accounts,id',
            'payment_method' => 'required|in:cash,card,insurance,bank_transfer',
            'notes'          => 'nullable|string',
        ], [
            'rv_number.required' => 'RV Number is mandatory when collecting a payment.',
            'rv_number.unique'   => 'The RV Number "' . $request->rv_number . '" is already in use by another payment record.',
        ]);

        DB::transaction(function () use ($request, $bill) {
            // Concurrency safeguard: lock bill and revalidate against current outstanding balance
            $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();
            $amountPaid = (float) $request->amount;
            $currentOutstanding = max(0, (float)$lockedBill->total - (float)$lockedBill->paid_amount);

            if ($amountPaid > ($currentOutstanding + 0.005)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => "Payment amount (\$" . number_format($amountPaid, 2) . ") exceeds the current outstanding balance (\$" . number_format($currentOutstanding, 2) . "). The bill charges may have been modified concurrently.",
                ]);
            }

            $oldValue = $lockedBill->toArray();

            $newPaidAmount = (float)$lockedBill->paid_amount + $amountPaid;
            $newStatus = ($newPaidAmount >= (float)$lockedBill->total && (float)$lockedBill->total > 0) ? 'paid' : 'partial';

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

    public function destroy(Bill $bill)
    {
        DB::transaction(function () use ($bill) {
            // Reverse account balance of what was paid
            if (($bill->payment_status === 'paid' || $bill->payment_status === 'partial') && $bill->account_id && $bill->paid_amount > 0) {
                $account = Account::find($bill->account_id);
                if ($account) {
                    $account->decrement('balance', $bill->paid_amount);
                }
            }

            // Delete associated account transactions
            AccountTransaction::where('reference_type', Bill::class)
                ->where('reference_id', $bill->id)
                ->delete();

            // Disassociate associated radiology requests and lab reports
            \App\Models\RadiologyRequest::where('bill_id', $bill->id)->update(['bill_id' => null]);
            \App\Models\LabReport::where('bill_id', $bill->id)->update(['bill_id' => null]);

            $bill->delete();
        });

        return redirect()->route('bills.index')->with('success', 'Bill deleted successfully.');
    }
}
