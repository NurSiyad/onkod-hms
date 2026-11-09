@extends('layouts.app')

@section('title', 'Appointments')

@section('content')
<style>
.live-pulse {
    display: inline-block;
    width: 8px;
    height: 8px;
    background-color: #198754;
    border-radius: 50%;
    margin-left: 8px;
    animation: pulse 1.5s infinite;
    vertical-align: middle;
}
@keyframes pulse {
    0% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
    }
    70% {
        transform: scale(1);
        box-shadow: 0 0 0 5px rgba(25, 135, 84, 0);
    }
    100% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0);
    }
}
</style>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-regular fa-calendar-check text-danger me-2"></i> Appointments <span class="live-pulse" title="Live Polling Active"></span></h2>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->canShowAction('appointments.quick_book'))
            <button type="button" class="btn btn-outline-danger shadow-sm"
                    data-bs-toggle="modal" data-bs-target="#quickAppointmentModal"
                    title="Register a new patient and book an appointment in one step">
                <i class="fa-solid fa-bolt me-1"></i> Quick Appointment
            </button>
            @endif
            @if(auth()->user()->canShowAction('appointments.book'))
            <a href="{{ route('appointments.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Book Appointment
            </a>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0" id="appointmentsCardBody">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-order='[[0,"desc"]]'>
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Patient</th>
                            <th>Phone</th>
                            <th>Doctor / Staff</th>
                            <th>Department</th>
                            <th>Date &amp; Time</th>
                            <th>Status</th>
                            <th>Card Fee</th>
                            @if(auth()->user()->canShowAnyAction('appointments.view', 'appointments.edit', 'appointments.delete', 'appointments.print'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="appointmentsTableBody">
                        @include('appointments.partials.rows', ['appointments' => $appointments])
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Real-Time Appointments Polling
    // Use the server-computed md5 hash of the initial rendered rows (same algorithm as liveJson()).
    // This allows the very first poll to immediately detect and apply changes made since page load
    // (e.g. a bill payment edited in another tab while this page was open).
    let currentApptsHash = '{{ $initialHash }}';

    function rebuildTable(html) {
        let table = $('.datatable').DataTable();
        let state = {
            search: table.search(),
            page: table.page()
        };
        table.destroy();
        $('#appointmentsTableBody').html(html);
        let newTable = $('.datatable').DataTable({
            responsive: true,
            order: [[0, 'desc']],
            pageLength: 10,
            dom: '<"row align-items-center mb-3"<"col-md-4"l><"col-md-4 text-md-center text-start mb-2 mb-md-0"B><"col-md-4 text-md-end text-start"f>><"row"<"col-12"rt>><"row mt-2"<"col-sm-5"i><"col-sm-7"p>>',
            buttons: [
                {
                    extend: 'excel',
                    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-sm btn-success me-1',
                    exportOptions: { columns: ':not(:last-child)' }
                },
                {
                    extend: 'pdf',
                    text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF',
                    className: 'btn btn-sm btn-danger me-1',
                    exportOptions: { columns: ':not(:last-child)' }
                },
                {
                    extend: 'print',
                    text: '<i class="fa-solid fa-print me-1"></i> Print',
                    className: 'btn btn-sm btn-secondary',
                    exportOptions: { columns: ':not(:last-child)' }
                }
            ],
            language: {
                search: "<i class='fa-solid fa-magnifying-glass text-muted me-1'></i>",
                searchPlaceholder: "Search records...",
                lengthMenu: 'Show _MENU_ entries'
            }
        });
        if (state.search) { newTable.search(state.search); }
        if (state.page)   { newTable.page(state.page); }
        newTable.draw(false);
    }

    function pollAppointments() {
        $.ajax({
            url: "{{ route('appointments.live') }}",
            type: "GET",
            dataType: "json",
            success: function(data) {
                // Always compare against the last known hash — including on the first poll.
                // This ensures that if a bill was edited after page load, the very first
                // poll will detect the change and refresh the table immediately.
                if (data.hash !== currentApptsHash) {
                    currentApptsHash = data.hash;
                    rebuildTable(data.html);
                }
            },
            error: function(err) {
                console.error("Appointments poll failed:", err);
            }
        });
    }

    // Poll every 10 seconds for faster Card Fee status refresh
    setInterval(pollAppointments, 10000);
});
</script>
@endpush

@if(auth()->user()->canShowAction('appointments.quick_book'))
@include('appointments.partials.quick_appointment_modal')
@endif

@endsection
