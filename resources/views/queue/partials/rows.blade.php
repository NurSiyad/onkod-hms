@forelse($appointments as $appointment)
<tr class="{{ $appointment->status === 'in_progress' ? 'table-warning' : '' }}">
    <td class="ps-4 fw-bold text-dark">{{ $appointment->time_slot ? \Carbon\Carbon::parse($appointment->time_slot)->format('h:i A') : 'N/A' }}</td>
    <td class="text-center">
        @if($appointment->token_card_no)
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold fs-6 px-2 py-1 border border-primary" style="min-width:36px;">{{ $appointment->token_card_no }}</span>
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
     <td>
        <div class="fw-semibold">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name ?? '' }}</div>
    </td>
    <td>{{ $appointment->staff->first_name }} {{ $appointment->staff->last_name ?? '' }}</td>
    <td>{{ $appointment->department->name ?? 'N/A' }}</td>
    <td>
        @php
        // Lab technicians must never see unreleased lab reports in the queue badge
        $labCollection = $appointment->labReports;
        if (auth()->user()->isLabTechnician()) {
            $labCollection = $labCollection->where('is_released', true);
        }
        $latestLab = $labCollection->sortByDesc('id')->first();
        $labStatus = $latestLab ? strtolower($latestLab->status) : null;
    @endphp
        @if($labStatus === 'pending')
            <span class="badge bg-secondary">Pending</span>
        @elseif($labStatus === 'in_progress' || $labStatus === 'in progress')
            <span class="badge bg-warning text-dark">In Progress</span>
        @elseif($labStatus === 'completed')
            <span class="badge bg-success">Completed</span>
        @elseif($labStatus === 'cancelled')
            <span class="badge bg-danger">Cancelled</span>
        @elseif($latestLab)
            <span class="badge bg-secondary">{{ ucfirst($labStatus) }}</span>
        @else
            <span class="badge bg-light text-muted">N/A</span>
        @endif
    </td>
    <td>
        @php
            $latestRad = $appointment->radiologyRequests->sortByDesc('id')->first();
            if (!$latestRad) {
                $latestRad = \App\Models\RadiologyRequest::where('patient_id', $appointment->patient_id)
                    ->whereDate('request_date', \Carbon\Carbon::today())
                    ->orderBy('id', 'desc')
                    ->first();
            }
            $radStatus = $latestRad ? strtolower($latestRad->status) : null;
        @endphp
        @if($radStatus === 'pending')
            <span class="badge bg-warning text-dark">Pending</span>
        @elseif($radStatus === 'in_progress')
            <span class="badge bg-info text-dark">In Progress</span>
        @elseif($radStatus === 'completed')
            <span class="badge bg-success">Completed</span>
        @elseif($radStatus === 'cancelled')
            <span class="badge bg-danger">Cancelled</span>
        @elseif($latestRad)
            <span class="badge bg-secondary">{{ ucfirst($radStatus) }}</span>
        @else
            <span class="badge bg-light text-muted">N/A</span>
        @endif
    </td>
    <td>
        @php
            $latestPres = $appointment->prescriptions->sortByDesc('id')->first();
            $presStatus = $latestPres ? strtolower($latestPres->status) : null;
        @endphp
        @if($presStatus === 'pending' || $presStatus === 'active')
            <span class="badge bg-secondary">Pending</span>
        @elseif($presStatus === 'completed' || $presStatus === 'dispensed')
            <span class="badge bg-success">Completed</span>
        @elseif($presStatus === 'cancelled')
            <span class="badge bg-danger">Cancelled</span>
        @elseif($latestPres)
            <span class="badge bg-secondary">{{ ucfirst($presStatus) }}</span>
        @else
            <span class="badge bg-light text-muted">N/A</span>
        @endif
    </td>
    <td>
        @if($appointment->status === 'pending')
            <span class="badge bg-secondary"><i class="fa-solid fa-clock me-1"></i> Pending</span>
        @elseif($appointment->status === 'confirmed')
            <span class="badge bg-primary"><i class="fa-solid fa-thumbs-up me-1"></i> Confirmed</span>
            @elseif($appointment->status === 'in_progress')
            <span class="badge bg-warning text-dark"><i class="fa-solid fa-spinner fa-spin me-1"></i> In Progress</span>
            @elseif($appointment->status === 'completed')
            <span class="badge bg-success"><i class="fa-solid fa-check-double me-1"></i> Completed</span>
            @else
            <span class="badge bg-danger"><i class="fa-solid fa-ban me-1"></i> Cancelled</span>
            @endif
    </td>
    @php
        $qUser = auth()->user();
        $canReleaseLab = !$qUser->isDoctor()
            && !$qUser->isLabTechnician()
            && ($qUser->isRootAdmin() || $qUser->isAdmin() || $qUser->isReceptionist() || in_array($qUser->role, ['receptionist', 'admin', 'super_admin', 'root_admin']));
        $canReleaseRad = $qUser->isRootAdmin()
            || $qUser->isAdmin()
            || ($qUser->isReceptionist() && !$qUser->isDoctor() && !$qUser->isRadiologyTechnician());
        $canShowQueueReleaseCol = ($qUser->isRootAdmin() || $qUser->isAdmin() || $qUser->isReceptionist())
            && !$qUser->isDoctor()
            && (!$qUser->isLabTechnician() || !$qUser->isRadiologyTechnician());
    @endphp
    @if($qUser->canShowAnyAction('appointments.start', 'appointments.complete', 'appointments.cancel', 'billing.create', 'prescriptions.create', 'lab_reports.create', 'radiology.create') || $canShowQueueReleaseCol)
    <td class="text-end pe-4" style="width: 260px; min-width: 260px; white-space: nowrap;">
        <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-wrap">
            @if(in_array($appointment->status, ['pending', 'confirmed']))
                @if(auth()->user()->canShowAction('appointments.start'))
                <form action="{{ route('queue.updateStatus', $appointment) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="status" value="in_progress">
                    <button type="submit" class="btn btn-sm btn-warning shadow-sm" title="Mark In Progress">
                        <i class="fa-solid fa-play"></i> Start
                    </button>
                </form>
                @endif
            @endif

            @if($appointment->status === 'in_progress')
                @if(auth()->user()->canShowAction('appointments.complete'))
                <form action="{{ route('queue.updateStatus', $appointment) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-sm btn-success shadow-sm" title="Complete Appointment">
                        <i class="fa-solid fa-check"></i> Complete
                    </button>
                </form>
                @endif
            @endif

            @if(!in_array($appointment->status, ['completed', 'cancelled']))
                @if(auth()->user()->canShowAction('appointments.cancel'))
                <form action="{{ route('queue.updateStatus', $appointment) }}" method="POST" class="d-inline delete-form">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm" title="Cancel">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </form>
                @endif
            @endif

            @php
                $releasableLabs = $canReleaseLab
                    ? $appointment->labReports->filter(fn($lr) => !$lr->is_released && !empty($lr->bill_id))->sortBy('id')->values()
                    : collect();
                $releasableRads = $canReleaseRad
                    ? $appointment->radiologyRequests->filter(fn($rad) => !$rad->is_released && !empty($rad->bill_id))->sortBy('id')->values()
                    : collect();
            @endphp

            @foreach($releasableLabs as $relLab)
                <button type="button"
                    class="btn btn-sm btn-success text-white shadow-sm queue-release-btn"
                    data-release-type="lab"
                    data-id="{{ $relLab->id }}"
                    data-request-number="{{ $relLab->report_number }}"
                    data-bill-id="{{ $relLab->bill_id }}"
                    data-url="{{ route('lab_reports.release', $relLab->id) }}"
                    title="Release Lab Request #{{ $relLab->report_number }} to Lab">
                    <i class="fa-solid fa-paper-plane me-1"></i> {{ $releasableLabs->count() > 1 ? 'Release Lab #' . $relLab->report_number : 'Release Lab' }}
                </button>
            @endforeach

            @foreach($releasableRads as $relRad)
                <button type="button"
                    class="btn btn-sm btn-info text-dark shadow-sm queue-release-btn"
                    data-release-type="radiology"
                    data-id="{{ $relRad->id }}"
                    data-request-number="{{ $relRad->request_number }}"
                    data-bill-id="{{ $relRad->bill_id }}"
                    data-url="{{ route('radiology.release', $relRad->id) }}"
                    title="Release Radiology Request #{{ $relRad->request_number }} to Radiology">
                    <i class="fa-solid fa-paper-plane me-1"></i> {{ $releasableRads->count() > 1 ? 'Release Radiology #' . $relRad->request_number : 'Release Radiology' }}
                </button>
            @endforeach

            @php
                $canGenBill = auth()->user()->canShowAction('billing.create');
                $canPrescribe = auth()->user()->canShowAction('prescriptions.create');
                $canLabReport = auth()->user()->canShowAction('lab_reports.create');
                $canRadiology = auth()->user()->canShowAction('radiology.create');
                $hasAnyDropdownAction = $canGenBill || $canPrescribe || $canLabReport || $canRadiology;
            @endphp

            @if($hasAnyDropdownAction)
                <div class="dropdown d-inline-block">
                    <button class="btn btn-sm btn-light border dropdown-toggle no-caret" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="actionMenu{{ $appointment->id }}">
                        <i class="fa-solid fa-ellipsis"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="actionMenu{{ $appointment->id }}">
                        @if($canGenBill)
                            <li>
                                @php
                                    $cardFeePaid = (!empty($appointment->account_id) && floatval($appointment->card_fee) > 0)
                                        || ($appointment->bills->count() > 0 && floatval($appointment->card_fee) > 0);
                                    $existingBillCount = $appointment->bills->count();
                                @endphp
                                <button type="button" class="dropdown-item text-success open-generate-bill-btn fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#generateBillModal"
                                    data-appointment-id="{{ $appointment->id }}"
                                    data-patient-id="{{ $appointment->patient->id }}"
                                    data-patient-name="{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name ?? '' }}"
                                    data-doctor-name="{{ $appointment->staff->first_name }} {{ $appointment->staff->last_name ?? '' }}"
                                    data-department="{{ $appointment->department->name ?? 'N/A' }}"
                                    data-date="{{ $appointment->appointment_date }}"
                                    data-card-fee="{{ $appointment->card_fee }}"
                                    data-card-fee-paid="{{ $cardFeePaid ? '1' : '0' }}"
                                    data-existing-bill="{{ $existingBillCount > 0 ? '1' : '0' }}">
                                    <i class="fa-solid fa-file-invoice-dollar me-2"></i> Generate Bill
                                </button>
                            </li>
                        @endif

                        @if($canPrescribe)
                            <li>
                                <button type="button" class="dropdown-item text-primary open-prescription-btn"
                                    data-appointment-id="{{ $appointment->id }}"
                                    data-patient-id="{{ $appointment->patient->id }}"
                                    data-patient-name="{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name ?? '' }}"
                                    data-doctor-id="{{ $appointment->staff->id }}"
                                    data-doctor-name="{{ $appointment->staff->first_name }} {{ $appointment->staff->last_name ?? '' }}"
                                    data-department-name="{{ $appointment->department->name ?? 'N/A' }}"
                                    data-date="{{ $appointment->appointment_date }}">
                                    <i class="fa-solid fa-prescription me-2"></i> Prescription
                                </button>
                            </li>
                        @endif

                        @if($canLabReport)
                            <li>
                                <button type="button" class="dropdown-item text-info open-lab-report-btn"
                                    data-appointment-id="{{ $appointment->id }}"
                                    data-patient-id="{{ $appointment->patient->id }}"
                                    data-patient-name="{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name ?? '' }}"
                                    data-patient-age="{{ $appointment->patient->dob ? \Carbon\Carbon::parse($appointment->patient->dob)->age : 'N/A' }}"
                                    data-patient-gender="{{ ucfirst($appointment->patient->gender ?? 'N/A') }}"
                                    data-doctor-id="{{ $appointment->staff->id }}"
                                    data-doctor-name="{{ $appointment->staff->first_name }} {{ $appointment->staff->last_name ?? '' }}"
                                    data-date="{{ $appointment->appointment_date }}">
                                    <i class="fa-solid fa-flask me-2"></i> Lab Report
                                </button>
                            </li>
                        @endif

                        @if($canRadiology)
                            <li>
                                <button type="button" class="dropdown-item text-warning open-radiology-request-btn"
                                    data-appointment-id="{{ $appointment->id }}"
                                    data-patient-id="{{ $appointment->patient->id }}"
                                    data-patient-name="{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name ?? '' }}"
                                    data-patient-age="{{ $appointment->patient->dob ? \Carbon\Carbon::parse($appointment->patient->dob)->age : 'N/A' }}"
                                    data-patient-gender="{{ ucfirst($appointment->patient->gender) }}"
                                    data-doctor-id="{{ $appointment->staff->id }}"
                                    data-doctor-name="{{ $appointment->staff->first_name }} {{ $appointment->staff->last_name ?? '' }}"
                                    data-date="{{ $appointment->appointment_date }}">
                                    <i class="fa-solid fa-x-ray me-2"></i> Radiology Request
                                </button>
                            </li>
                        @endif
                    </ul>
                </div>
            @endif
        </div>
    </td>
    @endif
</tr>
@empty
<tr>
    <td colspan="9" class="text-center py-5 text-muted">
        <i class="fa-solid fa-mug-hot fs-1 text-light mb-3 d-block"></i>
        No patients in the queue for today.
    </td>
</tr>
@endforelse
