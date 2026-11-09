@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('wards.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Wards
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-bed text-danger me-2"></i> {{ $ward->name }}</h2>
        </div>
        <a href="{{ route('wards.edit', $ward) }}" class="btn btn-danger-custom">
            <i class="fa-solid fa-pen me-1"></i> Edit Ward
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Ward Info -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info text-danger me-2"></i>Ward Details</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Ward Name</span>
                            <span class="fw-semibold">{{ $ward->name }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Type</span>
                            <span class="badge bg-primary text-capitalize">{{ $ward->ward_type }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Department</span>
                            <span class="fw-semibold">{{ $ward->department->name ?? 'N/A' }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Status</span>
                            <span class="badge {{ $ward->status ? 'bg-success' : 'bg-secondary' }}">
                                {{ $ward->status ? 'Active' : 'Inactive' }}
                            </span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Assigned Patient</span>
                            <span class="fw-semibold">{{ $ward->patient ? ($ward->patient->first_name . ' ' . $ward->patient->last_name) : 'None' }}</span>
                        </li>
                        @if($ward->notes)
                        <li class="py-2">
                            <span class="text-muted small d-block mb-1">Notes</span>
                            <span>{{ $ward->notes }}</span>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        <!-- Bed Occupancy -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-bed text-danger me-2"></i>Bed Occupancy</h5>
                </div>
                <div class="card-body">
                    @php
                        $percent  = $ward->total_beds > 0 ? round(($ward->occupied_beds / $ward->total_beds) * 100) : 0;
                        $barColor = $percent >= 90 ? 'danger' : ($percent >= 60 ? 'warning' : 'success');
                    @endphp
                    <div class="text-center mb-4">
                        <div class="display-4 fw-bold text-{{ $barColor }}">{{ $percent }}%</div>
                        <p class="text-muted">Occupancy Rate</p>
                    </div>
                    <div class="progress mb-4" style="height:12px;border-radius:6px;">
                        <div class="progress-bar bg-{{ $barColor }}" style="width:{{ $percent }}%"></div>
                    </div>
                    <div class="row text-center g-3">
                        <div class="col-4">
                            <div class="bg-light rounded p-3">
                                <div class="fw-bold fs-4">{{ $ward->total_beds }}</div>
                                <div class="text-muted small">Total</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-success bg-opacity-10 rounded p-3">
                                <div class="fw-bold fs-4 text-success">{{ $ward->available_beds }}</div>
                                <div class="text-muted small">Available</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-danger bg-opacity-10 rounded p-3">
                                <div class="fw-bold fs-4 text-danger">{{ $ward->occupied_beds }}</div>
                                <div class="text-muted small">Occupied</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-sliders text-danger me-2"></i>Actions</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="{{ route('wards.edit', $ward) }}" class="btn btn-outline-primary w-100">
                        <i class="fa-solid fa-pen me-2"></i> Edit Ward
                    </a>
                    <form action="{{ route('wards.destroy', $ward) }}" method="POST" class="delete-form">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="fa-solid fa-trash me-2"></i> Delete Ward
                        </button>
                    </form>
                </div>
            </div>

            <!-- Timestamps -->
            <div class="card shadow-sm border-0 rounded-3 mt-3">
                <div class="card-body">
                    <p class="mb-1 small text-muted"><i class="fa-solid fa-clock me-1"></i> Created: {{ $ward->created_at->format('M d, Y') }}</p>
                    <p class="mb-0 small text-muted"><i class="fa-solid fa-pen-to-square me-1"></i> Updated: {{ $ward->updated_at->format('M d, Y') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Beds Management -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-hotel text-danger me-2"></i>Beds in this Ward</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <!-- Bed List Column -->
                        <div class="col-lg-8 border-end">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Bed Number</th>
                                            <th>Status</th>
                                            <th>Occupied By</th>
                                            <th>Notes</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($ward->beds as $bed)
                                        <tr>
                                            <td class="fw-bold text-primary">{{ $bed->bed_number }}</td>
                                            <td>
                                                @if($bed->status === 'available')
                                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Available</span>
                                                @elseif($bed->status === 'occupied')
                                                    <span class="badge bg-danger"><i class="fa-solid fa-hospital-user me-1"></i>Occupied</span>
                                                @else
                                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-trowel-bricks me-1"></i>Maintenance</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($bed->status === 'occupied' && $bed->admission)
                                                    <a href="{{ route('admissions.show', $bed->admission->id) }}" class="fw-semibold text-decoration-none">
                                                        {{ $bed->admission->patient->full_name }}
                                                    </a>
                                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Adm: {{ $bed->admission->admission_number }}</small>
                                                @else
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                            <td class="text-muted small">{{ $bed->notes ?? '—' }}</td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-light border text-success edit-bed-btn" 
                                                        data-id="{{ $bed->id }}" 
                                                        data-number="{{ $bed->bed_number }}" 
                                                        data-status="{{ $bed->status }}" 
                                                        data-notes="{{ $bed->notes }}" 
                                                        data-url="{{ route('beds.update', $bed->id) }}">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                                @if($bed->status !== 'occupied')
                                                <form action="{{ route('beds.destroy', $bed->id) }}" method="POST" class="d-inline delete-form">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-light border text-danger"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                <i class="fa-solid fa-ban fs-3 mb-2 d-block text-light"></i>
                                                No beds registered in this ward yet. Use the form to add one.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Add Bed Column -->
                        <div class="col-lg-4">
                            <h6 class="fw-bold mb-3"><i class="fa-solid fa-plus text-danger me-2"></i>Add New Bed</h6>
                            <form action="{{ route('beds.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="ward_id" value="{{ $ward->id }}">
                                
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Bed Number <span class="text-danger">*</span></label>
                                    <input type="text" name="bed_number" class="form-control" placeholder="e.g. Bed-101" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                                    <select name="status" class="form-select" required>
                                        <option value="available">Available</option>
                                        <option value="maintenance">Maintenance</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Notes (Optional)</label>
                                    <textarea name="notes" class="form-control" rows="3" placeholder="Additional details..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-danger-custom w-100 shadow-sm">
                                    <i class="fa-solid fa-circle-plus me-1"></i> Add Bed
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Bed Modal -->
    <div class="modal fade" id="editBedModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content text-dark">
                <form id="editBedForm" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Bed</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Bed Number <span class="text-danger">*</span></label>
                            <input type="text" id="edit_bed_number" name="bed_number" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                            <select id="edit_bed_status" name="status" class="form-select" required>
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Notes</label>
                            <textarea id="edit_bed_notes" name="notes" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger-custom">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('.edit-bed-btn').on('click', function() {
        var id = $(this).data('id');
        var number = $(this).data('number');
        var status = $(this).data('status');
        var notes = $(this).data('notes');
        var url = $(this).data('url');

        $('#editBedForm').attr('action', url);
        $('#edit_bed_number').val(number);
        $('#edit_bed_status').val(status);
        $('#edit_bed_notes').val(notes);

        // Disallow setting occupied manually from modal if it's not occupied
        if (status !== 'occupied') {
            $('#edit_bed_status option[value="occupied"]').attr('disabled', true);
        } else {
            $('#edit_bed_status option[value="occupied"]').attr('disabled', false);
        }

        var editModal = new bootstrap.Modal(document.getElementById('editBedModal'));
        editModal.show();
    });
});
</script>
@endpush
@endsection
