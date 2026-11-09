@extends('layouts.app')

@section('title', 'Financial Audit Logs')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark">
            <i class="fa-solid fa-clock-rotate-left text-danger me-2"></i> Financial Audit Logs
        </h2>
        <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Accounts
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            @if($logs->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-history fs-1 text-danger mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Audit Logs Found</h5>
                    <p class="small mb-0">No system events or transactions recorded yet.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Timestamp</th>
                                <th>Model Type</th>
                                <th>Record ID</th>
                                <th>Edited By</th>
                                <th>Details of Changes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                            <tr>
                                <td class="ps-4 text-muted">{{ $log->created_at->format('M d, Y h:i A') }}</td>
                                <td>
                                    <span class="badge bg-secondary">
                                        {{ class_basename($log->model_type) }}
                                    </span>
                                </td>
                                <td class="fw-bold text-primary">#{{ $log->model_id }}</td>
                                <td>{{ $log->editor->name ?? 'System' }}</td>
                                <td>
                                    <div class="small p-2 bg-light rounded" style="max-height: 200px; overflow-y: auto; font-family: monospace;">
                                        @php
                                            $old = $log->old_value ?? [];
                                            $new = $log->new_value ?? [];
                                            $diffs = [];
                                            foreach ($new as $key => $val) {
                                                if (in_array($key, ['created_at', 'updated_at'])) continue;
                                                $oldVal = $old[$key] ?? null;
                                                if ($oldVal !== $val) {
                                                    $diffs[$key] = [
                                                        'old' => is_array($oldVal) ? json_encode($oldVal) : $oldVal,
                                                        'new' => is_array($val) ? json_encode($val) : $val
                                                    ];
                                                }
                                            }
                                        @endphp
                                        
                                        @if(count($diffs) > 0)
                                            <ul class="list-unstyled mb-0">
                                                @foreach($diffs as $field => $change)
                                                    <li>
                                                        <strong>{{ ucwords(str_replace('_', ' ', $field)) }}:</strong>
                                                        <span class="text-danger"><del>{{ $change['old'] ?? 'N/A' }}</del></span>
                                                        <i class="fa-solid fa-long-arrow-right mx-1 text-muted"></i>
                                                        <span class="text-success"><strong>{{ $change['new'] ?? 'N/A' }}</strong></span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-muted">No detectable value changes (or metadata update).</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
