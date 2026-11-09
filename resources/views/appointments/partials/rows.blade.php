@forelse($appointments as $appointment)
<tr>
    <td class="ps-4 text-muted small">
        <span class="fw-semibold text-dark d-block">APT-{{ str_pad($appointment->id, 5, '0', STR_PAD_LEFT) }}</span>
        @if($appointment->token_card_no)
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 fw-semibold" style="font-size: 0.72rem;">Token #{{ $appointment->token_card_no }}</span>
        @endif
    </td>
    <td>
        <div class="d-flex align-items-center">
            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase fw-bold" style="width:36px;height:36px;font-size:.7rem;">
                {{ substr($appointment->patient->first_name ?? 'P', 0, 1) }}{{ substr($appointment->patient->last_name ?? '', 0, 1) }}
            </div>
            <div>
                <h6 class="mb-0 fw-semibold">{{ ($appointment->patient->first_name ?? '') . ' ' . ($appointment->patient->last_name ?? 'Unknown') }}</h6>
                <small class="text-muted d-block" style="font-size:0.75rem;">PT-{{ str_pad($appointment->patient_id, 5, '0', STR_PAD_LEFT) }}</small>
            </div>
        </div>
    </td>
    <td>{{ $appointment->patient->phone ?? 'N/A' }}</td>
    <td>{{ $appointment->staff ? $appointment->staff->first_name . ' ' . $appointment->staff->last_name : 'N/A' }}</td>
    <td><span class="badge bg-secondary bg-opacity-10 text-dark border">{{ $appointment->department->name ?? 'N/A' }}</span></td>
    <td>
        <div class="fw-semibold">{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</div>
        @if($appointment->time_slot)
            <small class="text-danger"><i class="fa-regular fa-clock me-1"></i> {{ \Carbon\Carbon::parse($appointment->time_slot)->format('h:i A') }}</small>
        @endif
    </td>
    <td>
        @php $sc = ['pending'=>'warning text-dark','confirmed'=>'primary','in_progress'=>'info text-dark','completed'=>'success','cancelled'=>'danger']; @endphp
        <span class="badge bg-{{ $sc[$appointment->status] ?? 'secondary' }}">{{ ucwords(str_replace('_', ' ', $appointment->status)) }}</span>
    </td>
    <td>
        @php
            $rowBill = $appointment->card_fee_bill;
            $billPaid = $rowBill ? (float)$rowBill->paid_amount : ($appointment->account_id ? (float)$appointment->card_fee : 0);
            $billTotal = $rowBill ? (float)$rowBill->total : (float)$appointment->card_fee;
            $billStatus = $rowBill ? $rowBill->payment_status : ($appointment->account_id ? 'paid' : 'pending');
            $isPaid = ($billStatus === 'paid') || ($billTotal > 0 && $billPaid >= $billTotal);
            $isPartial = ($billStatus === 'partial') || ($billPaid > 0 && $billPaid < $billTotal);
        @endphp
        @if($appointment->card_fee && $appointment->card_fee > 0)
            <div class="fw-semibold">${{ number_format($appointment->card_fee, 2) }}</div>
            @if($isPaid)
                <span class="badge bg-success" style="font-size:0.65rem">Paid</span>
            @elseif($isPartial)
                <span class="badge bg-warning text-dark" style="font-size:0.65rem">Partial — Paid: ${{ number_format($billPaid, 2) }}</span>
            @else
                <span class="badge bg-danger" style="font-size:0.65rem">Unpaid</span>
            @endif
        @else
            <span class="text-muted small">—</span>
        @endif
    </td>
    @if(auth()->user()->canShowAnyAction('appointments.view', 'appointments.edit', 'appointments.delete', 'appointments.print'))
    <td class="text-end pe-4">
        @if(auth()->user()->canShowAction('appointments.view'))
        <a href="{{ route('patients.show', $appointment->patient_id) }}" class="btn btn-sm btn-light border text-primary" title="View Patient"><i class="fa-solid fa-eye"></i></a>
        @endif
        @if(auth()->user()->canShowAction('appointments.print'))
        <a href="{{ route('appointments.show', $appointment->id) }}?print=true" class="btn btn-sm btn-light border text-secondary" title="Print Slip" target="_blank"><i class="fa-solid fa-print"></i></a>
        @endif
        @if(auth()->user()->canShowAction('appointments.edit'))
        <a href="{{ route('appointments.edit', $appointment->id) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
        @endif
        @if(auth()->user()->canShowAction('appointments.delete'))
        <form action="{{ route('appointments.destroy', $appointment->id) }}" method="POST" class="d-inline delete-form">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
        </form>
        @endif
    </td>
    @endif
</tr>
@empty
<tr>
    <td colspan="9" class="text-center py-5 text-muted">
        <i class="fa-regular fa-calendar-xmark fs-1 text-danger mb-3 d-block"></i>
        <h5 class="fw-semibold text-dark">No Appointments Found</h5>
        <p class="small mb-0">Click "Book Appointment" to schedule one.</p>
    </td>
</tr>
@endforelse
