@extends('layouts.app')

@section('content')
<style>
.nav-pills .nav-link#perms-tab.active {
    background-color: #198754 !important;
    color: #ffffff !important;
}
.nav-pills .nav-link#actions-tab.active {
    background-color: #0d6efd !important;
    color: #ffffff !important;
}
.nav-pills .nav-link#perms-tab:not(.active) {
    color: #198754;
    background-color: rgba(25, 135, 84, 0.1);
}
.nav-pills .nav-link#actions-tab:not(.active) {
    color: #0d6efd;
    background-color: rgba(13, 110, 253, 0.1);
}
.accordion-button::after {
    margin-left: 0 !important;
}
</style>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-shield-plus text-danger me-2"></i> Create New Role
            </h2>
            <small class="text-muted">Define a custom role with Level 1 Sidebar, Level 2 Permissions, and Level 3 Action Controls</small>
        </div>
        <a href="{{ route('root_admin.roles.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Roles
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('root_admin.roles.store') }}" method="POST">
        @csrf
        <input type="hidden" name="active_tab" id="active_tab" value="{{ old('active_tab', request('tab', 'perms')) }}">

        <div class="row g-4">
            {{-- Left Column: Role Details + Level 1 Sidebar Access Control --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom fw-semibold">
                        <i class="fa-solid fa-tag text-danger me-2"></i> Role Details
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                <i class="fa-solid fa-clone text-primary me-1"></i> Base System Role Template
                            </label>
                            <select name="system_role_slug" id="system_role_slug" class="form-select @error('system_role_slug') is-invalid @enderror">
                                <option value="">-- None (Standalone Blank Custom Role) --</option>
                                @foreach($eligibleTemplates ?? [] as $tpl)
                                    <option value="{{ $tpl->slug }}" {{ old('system_role_slug') == $tpl->slug ? 'selected' : '' }}>
                                        {{ $tpl->name }} ({{ $tpl->slug }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1">
                                Selecting an eligible template pre-populates Level 1 Sidebar, Level 2 Permissions, and Level 3 Actions as initial defaults. You can customize any selections before saving.
                            </small>
                            @error('system_role_slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <hr class="my-3 text-muted opacity-25">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Role Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" placeholder="e.g. Ward Supervisor" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Slug <span class="text-danger">*</span></label>
                            <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror"
                                   value="{{ old('slug') }}" placeholder="e.g. ward_supervisor" required>
                            <small class="text-muted">Lowercase, numbers, underscores only. Used internally.</small>
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="3"
                                      placeholder="Brief description of this role's responsibilities...">{{ old('description') }}</textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Role Type <span class="text-danger">*</span></label>
                            <div class="d-flex gap-4 mt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_system" id="typeCustom" value="0"
                                           {{ old('is_system', '0') == '0' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="typeCustom">
                                        <span class="fw-semibold">Custom</span>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_system" id="typeSystem" value="1"
                                           {{ old('is_system', '0') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="typeSystem">
                                        <span class="fw-semibold">System</span>
                                    </label>
                                </div>
                            </div>
                            <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> System roles cannot be deleted. Custom roles can be deleted by administrators.</small>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <button type="submit" class="btn btn-danger-custom shadow-sm">
                            <i class="fa-solid fa-plus me-2"></i> Create Role
                        </button>
                        <a href="{{ route('root_admin.roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </div>

                {{-- LEVEL 1 — Sidebar Access Control --}}
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-bars text-danger me-2"></i> LEVEL 1: Sidebar Access</span>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Menu Visibility</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <button type="button" class="btn btn-xs btn-outline-success p-1 py-0 small" id="selectAllSidebar" style="font-size: 0.72rem;">Select All</button>
                            </div>
                            <div class="col-6 text-end">
                                <button type="button" class="btn btn-xs btn-outline-secondary p-1 py-0 small" id="clearAllSidebar" style="font-size: 0.72rem;">Clear All</button>
                            </div>
                        </div>
                        <div class="accordion accordion-flush border rounded" id="sidebarAccordion">
                            @foreach($sidebarGroups as $groupName => $menus)
                            @php
                                $sidebarGroupId = 'sidebar-group-' . Str::slug($groupName);
                                $groupOldChecked = count(array_intersect(array_keys($menus), (array)old('sidebar_menus', [])));
                                $groupTotal = count($menus);
                            @endphp
                            <div class="accordion-item border-0 border-bottom">
                                <h2 class="accordion-header" id="heading-{{ $sidebarGroupId }}">
                                    <button class="accordion-button collapsed py-2 px-3 small fw-bold text-danger" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#collapse-{{ $sidebarGroupId }}"
                                            aria-expanded="false" aria-controls="collapse-{{ $sidebarGroupId }}"
                                            style="background: transparent;">
                                        <i class="fa-solid fa-folder me-2"></i> {{ $groupName }}
                                        <span class="ms-auto me-2 badge bg-danger bg-opacity-10 text-danger border border-danger l1-badge"
                                              id="l1-badge-{{ $sidebarGroupId }}" style="font-size:0.65rem;">
                                            {{ $groupOldChecked }} / {{ $groupTotal }}
                                        </span>
                                    </button>
                                </h2>
                                <div id="collapse-{{ $sidebarGroupId }}" class="accordion-collapse collapse"
                                     aria-labelledby="heading-{{ $sidebarGroupId }}"
                                     data-bs-parent="#sidebarAccordion">
                                    <div class="accordion-body p-2">
                                        <div class="d-flex justify-content-end mb-2">
                                            <button type="button" class="btn btn-link text-muted p-0 small toggle-sidebar-group" data-group="{{ $sidebarGroupId }}" style="font-size:0.72rem;">
                                                toggle all
                                            </button>
                                        </div>
                                        <div class="row g-2">
                                            @foreach($menus as $key => $label)
                                            @php
                                                $isMenuChecked = is_array(old('sidebar_menus')) && in_array($key, old('sidebar_menus', []));
                                            @endphp
                                            <div class="col-6">
                                                <div class="form-check border rounded p-2 m-0 h-100 {{ $isMenuChecked ? 'bg-success bg-opacity-10 border-success' : '' }}">
                                                    <input class="form-check-input sidebar-check" type="checkbox"
                                                           name="sidebar_menus[]" value="{{ $key }}"
                                                           id="sidebar_{{ $key }}"
                                                           data-group="{{ $sidebarGroupId }}"
                                                           {{ $isMenuChecked ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-semibold" for="sidebar_{{ $key }}">
                                                         {{ $label }}
                                                    </label>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Level 2 Role Permissions & Level 3 Action Controls (Tabbed) --}}
            <div class="col-lg-8">
                <ul class="nav nav-pills mb-3 gap-2" id="roleConfigTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold px-3 shadow-sm tab-perms" id="perms-tab" data-bs-toggle="pill" data-bs-target="#perms-pane" type="button" role="tab" aria-controls="perms-pane" aria-selected="true">
                            <i class="fa-solid fa-key text-success me-2"></i> LEVEL 2: Role Permissions
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold px-3 shadow-sm tab-actions" id="actions-tab" data-bs-toggle="pill" data-bs-target="#actions-pane" type="button" role="tab" aria-controls="actions-pane" aria-selected="false">
                            <i class="fa-solid fa-icons text-primary me-2"></i> LEVEL 3: Action / Icon Controls
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="roleConfigTabsContent">
                    {{-- TAB 1: LEVEL 2 — Role Permissions --}}
                    <div class="tab-pane fade show active" id="perms-pane" role="tabpanel" aria-labelledby="perms-tab" tabindex="0">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-dark fw-bold"><i class="fa-solid fa-shield-halved text-success me-2"></i> LEVEL 2: Role Permissions</span>
                                    <small class="d-block text-muted">Hierarchically organized by Sidebar Groups and Submenu Items to control functional authorization.</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-success" id="selectAllPerms">Select All</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPerms">Clear All</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="accordion accordion-flush" id="permsAccordion">
                                    @foreach($permissionTree as $groupName => $groupData)
                                    @php
                                        $groupId = 'l2-group-' . Str::slug($groupName);
                                        $groupOldChecked = 0;
                                        foreach ($groupData['items'] as $it) {
                                            foreach ($it['permissions'] as $p) {
                                                if (is_array(old('permissions')) && in_array($p->id, old('permissions', []))) {
                                                    $groupOldChecked++;
                                                }
                                            }
                                        }
                                    @endphp
                                    <div class="accordion-item border-0 border-bottom">
                                        <h2 class="accordion-header" id="heading-{{ $groupId }}">
                                            <button class="accordion-button collapsed py-2 px-3 fw-bold text-success-emphasis" type="button"
                                                    data-bs-toggle="collapse" data-bs-target="#collapse-{{ $groupId }}"
                                                    aria-expanded="false" aria-controls="collapse-{{ $groupId }}"
                                                    style="background: transparent;">
                                                <i class="fa-solid {{ $groupData['icon'] ?? 'fa-folder' }} me-2 text-success"></i>
                                                {{ $groupName }}
                                                <span class="ms-auto me-2 badge bg-success bg-opacity-10 text-success border border-success l2-group-badge"
                                                      id="badge-{{ $groupId }}" style="font-size:0.65rem;">
                                                    {{ $groupOldChecked }} / {{ $groupData['group_total'] }}
                                                </span>
                                            </button>
                                        </h2>
                                        <div id="collapse-{{ $groupId }}" class="accordion-collapse collapse"
                                             aria-labelledby="heading-{{ $groupId }}"
                                             data-bs-parent="#permsAccordion">
                                            <div class="accordion-body p-3 bg-light bg-opacity-25">
                                                <div class="d-flex justify-content-end mb-2">
                                                    <button type="button" class="btn btn-link text-muted p-0 small toggle-l2-group" data-group="{{ $groupId }}" style="font-size:0.75rem;">
                                                        toggle entire group
                                                    </button>
                                                </div>
                                                <div class="row g-3">
                                                    @foreach($groupData['items'] as $itemName => $itemData)
                                                    @php
                                                        $itemSlug = Str::slug($groupName . '-' . $itemName);
                                                        $itemOldChecked = 0;
                                                        foreach ($itemData['permissions'] as $p) {
                                                            if (is_array(old('permissions')) && in_array($p->id, old('permissions', []))) {
                                                                $itemOldChecked++;
                                                            }
                                                        }
                                                    @endphp
                                                    <div class="col-12">
                                                        <div class="card border border-success border-opacity-25 shadow-none mb-0 bg-white">
                                                            <div class="card-header bg-success bg-opacity-10 py-2 px-3 d-flex justify-content-between align-items-center">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <i class="fa-solid {{ $itemData['icon'] ?? 'fa-cube' }} text-success"></i>
                                                                    <span class="fw-bold text-dark small">{{ $itemName }}</span>
                                                                    <span class="badge bg-white text-success border border-success border-opacity-50 l2-item-badge"
                                                                          id="badge-item-{{ $itemSlug }}" style="font-size:0.65rem;">
                                                                        {{ $itemOldChecked }} / {{ $itemData['total'] }}
                                                                    </span>
                                                                </div>
                                                                <button type="button" class="btn btn-xs btn-outline-success p-1 py-0 small toggle-l2-item" data-item="{{ $itemSlug }}" style="font-size:0.72rem;">
                                                                    toggle item
                                                                </button>
                                                            </div>
                                                            <div class="card-body p-2">
                                                                <div class="row g-2">
                                                                    @foreach($itemData['permissions'] as $perm)
                                                                    @php
                                                                        $isPermChecked = is_array(old('permissions')) && in_array($perm->id, old('permissions', []));
                                                                    @endphp
                                                                    <div class="col-sm-6 col-md-4">
                                                                        <div class="form-check border rounded p-2 m-0 h-100 {{ $isPermChecked ? 'bg-success bg-opacity-10 border-success' : '' }}">
                                                                            <input class="form-check-input perm-check" type="checkbox"
                                                                                   name="permissions[]" value="{{ $perm->id }}"
                                                                                   id="perm_{{ $perm->id }}"
                                                                                   data-group="{{ $groupId }}"
                                                                                   data-item="{{ $itemSlug }}"
                                                                                   {{ $isPermChecked ? 'checked' : '' }}>
                                                                            <label class="form-check-label" for="perm_{{ $perm->id }}">
                                                                                <span class="small fw-semibold d-block">{{ $perm->name }}</span>
                                                                                <code class="small text-muted">{{ $perm->slug }}</code>
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: LEVEL 3 — Action / Icon / Shortcut Controls --}}
                    <div class="tab-pane fade" id="actions-pane" role="tabpanel" aria-labelledby="actions-tab" tabindex="0">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-dark fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i> LEVEL 3: Individual Action / Icon Controls</span>
                                    <small class="d-block text-muted">Independently controls visibility of Action column icons, edit/view/delete icons, print buttons, and quick shortcuts in the UI.</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllActions">Select All</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllActions">Clear All</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="alert alert-light border small mb-0 rounded-0 border-start-0 border-end-0">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                    <strong>Note:</strong> Turning an Action Control <strong>OFF</strong> hides the specific icon/button in the UI without modifying or revoking the corresponding Level 2 permission. Level 3 cannot grant access if Level 2 permission is OFF.
                                </div>

                                <div class="accordion accordion-flush" id="actionsAccordion">
                                    <input type="hidden" name="patient_tabs_configured" value="1">
                                    <input type="hidden" name="erp_coa_configured" value="1">
                                    @foreach($actionTree as $groupName => $groupData)
                                    @php
                                        $groupId = 'l3-group-' . Str::slug($groupName);
                                        $groupOldChecked = 0;
                                        foreach ($groupData['items'] as $it) {
                                            foreach (array_keys($it['actions']) as $actKey) {
                                                if (is_array(old('action_controls')) ? in_array($actKey, old('action_controls', [])) : true) {
                                                    $groupOldChecked++;
                                                }
                                            }
                                        }
                                    @endphp
                                    <div class="accordion-item border-0 border-bottom">
                                        <h2 class="accordion-header" id="heading-{{ $groupId }}">
                                            <button class="accordion-button collapsed py-2 px-3 fw-bold text-primary-emphasis" type="button"
                                                    data-bs-toggle="collapse" data-bs-target="#collapse-{{ $groupId }}"
                                                    aria-expanded="false" aria-controls="collapse-{{ $groupId }}"
                                                    style="background: transparent;">
                                                <i class="fa-solid {{ $groupData['icon'] ?? 'fa-folder' }} me-2 text-primary"></i>
                                                <span class="text-primary">{{ $groupName }}</span>
                                                <span class="ms-auto me-2 badge bg-primary bg-opacity-10 text-primary border border-primary l3-group-badge"
                                                      id="badge-{{ $groupId }}" style="font-size:0.65rem;">
                                                    {{ $groupOldChecked }} / {{ $groupData['group_total'] }}
                                                </span>
                                            </button>
                                        </h2>
                                        <div id="collapse-{{ $groupId }}" class="accordion-collapse collapse"
                                             aria-labelledby="heading-{{ $groupId }}"
                                             data-bs-parent="#actionsAccordion">
                                            <div class="accordion-body p-3 bg-light bg-opacity-25">
                                                <div class="d-flex justify-content-end mb-2">
                                                    <button type="button" class="btn btn-link text-muted p-0 small toggle-l3-group" data-group="{{ $groupId }}" style="font-size:0.75rem;">
                                                        toggle entire group
                                                    </button>
                                                </div>
                                                <div class="row g-3">
                                                    @foreach($groupData['items'] as $itemName => $itemData)
                                                    @php
                                                        $itemSlug = Str::slug($groupName . '-' . $itemName);
                                                        $itemOldChecked = 0;
                                                        foreach (array_keys($itemData['actions']) as $actKey) {
                                                            if (is_array(old('action_controls')) ? in_array($actKey, old('action_controls', [])) : true) {
                                                                $itemOldChecked++;
                                                            }
                                                        }
                                                    @endphp
                                                    <div class="col-12">
                                                        <div class="card border border-primary border-opacity-25 shadow-none mb-0 bg-white">
                                                            <div class="card-header bg-primary bg-opacity-10 py-2 px-3 d-flex justify-content-between align-items-center">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <i class="fa-solid {{ $itemData['icon'] ?? 'fa-cube' }} text-primary"></i>
                                                                    <span class="fw-bold text-dark small">{{ $itemName }}</span>
                                                                    <span class="badge bg-white text-primary border border-primary border-opacity-50 l3-item-badge"
                                                                          id="badge-action-item-{{ $itemSlug }}" style="font-size:0.65rem;">
                                                                        {{ $itemOldChecked }} / {{ $itemData['total'] }}
                                                                    </span>
                                                                </div>
                                                                <button type="button" class="btn btn-xs btn-outline-primary p-1 py-0 small toggle-l3-item" data-item="{{ $itemSlug }}" style="font-size:0.72rem;">
                                                                    toggle item
                                                                </button>
                                                            </div>
                                                            <div class="card-body p-2">
                                                                <div class="row g-2">
                                                                    @foreach($itemData['actions'] as $actionKey => $actionLabel)
                                                                    @php
                                                                        $isChecked = is_array(old('action_controls'))
                                                                            ? in_array($actionKey, old('action_controls', []))
                                                                            : true;
                                                                    @endphp
                                                                    <div class="col-sm-6">
                                                                        <div class="form-check border rounded p-2 m-0 h-100 {{ $isChecked ? 'bg-primary bg-opacity-10 border-primary' : '' }}">
                                                                            <input class="form-check-input action-control-check" type="checkbox"
                                                                                   name="action_controls[]" value="{{ $actionKey }}"
                                                                                   id="action_{{ Str::slug($actionKey) }}"
                                                                                   data-group="{{ $groupId }}"
                                                                                   data-item="{{ $itemSlug }}"
                                                                                   {{ $isChecked ? 'checked' : '' }}>
                                                                            <label class="form-check-label" for="action_{{ Str::slug($actionKey) }}">
                                                                                <span class="small fw-semibold d-block text-dark">{{ $actionLabel }}</span>
                                                                                <code class="small text-muted">{{ $actionKey }}</code>
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
// --- AUTO FILL SLUG FROM NAME ---
document.getElementById('slug').addEventListener('focus', function() {
    if (!this.value) {
        let name = document.querySelector('input[name="name"]').value;
        this.value = name.toLowerCase().replace(/\s+/g, '_').replace(/[^a-z0-9_]/g, '');
    }
});
document.querySelector('input[name="name"]').addEventListener('input', function() {
    let slugField = document.getElementById('slug');
    if (!slugField.dataset.manuallyEdited) {
        slugField.value = this.value.toLowerCase().replace(/\s+/g, '_').replace(/[^a-z0-9_]/g, '');
    }
});
document.getElementById('slug').addEventListener('input', function() { this.dataset.manuallyEdited = '1'; });

// --- BADGE RECALCULATION HELPERS ---
function updateL1Badges() {
    document.querySelectorAll('#sidebarAccordion .accordion-item').forEach(item => {
        let checks = item.querySelectorAll('.sidebar-check');
        let checked = item.querySelectorAll('.sidebar-check:checked').length;
        let badge = item.querySelector('.l1-badge');
        if (badge) badge.textContent = `${checked} / ${checks.length}`;
    });
}

function updateL2Badges() {
    document.querySelectorAll('#permsAccordion .card').forEach(card => {
        let checks = card.querySelectorAll('.perm-check');
        if (checks.length > 0) {
            let checked = card.querySelectorAll('.perm-check:checked').length;
            let badge = card.querySelector('.l2-item-badge');
            if (badge) badge.textContent = `${checked} / ${checks.length}`;
        }
    });
    document.querySelectorAll('#permsAccordion > .accordion-item').forEach(item => {
        let checks = item.querySelectorAll('.perm-check');
        let checked = item.querySelectorAll('.perm-check:checked').length;
        let badge = item.querySelector('.l2-group-badge');
        if (badge) badge.textContent = `${checked} / ${checks.length}`;
    });
}

function updateL3Badges() {
    // Update individual submenu item badges
    document.querySelectorAll('#actionsAccordion .card').forEach(card => {
        let checks = card.querySelectorAll('.action-control-check');
        if (checks.length > 0) {
            let checked = card.querySelectorAll('.action-control-check:checked').length;
            let badge = card.querySelector('.l3-item-badge');
            if (badge) badge.textContent = `${checked} / ${checks.length}`;
        }
    });
    // Update parent group accordion badges
    document.querySelectorAll('#actionsAccordion > .accordion-item').forEach(item => {
        let checks = item.querySelectorAll('.action-control-check');
        let checked = item.querySelectorAll('.action-control-check:checked').length;
        let badge = item.querySelector('.l3-group-badge');
        if (badge) badge.textContent = `${checked} / ${checks.length}`;
    });
}

// --- LEVEL 1 (SIDEBAR) JS ---
document.querySelectorAll('.sidebar-check').forEach(cb => {
    cb.addEventListener('change', function() {
        this.closest('.form-check').classList.toggle('bg-success', this.checked);
        this.closest('.form-check').classList.toggle('bg-opacity-10', this.checked);
        this.closest('.form-check').classList.toggle('border-success', this.checked);
        updateL1Badges();
    });
});
document.getElementById('selectAllSidebar').addEventListener('click', function() {
    document.querySelectorAll('.sidebar-check').forEach(cb => {
        cb.checked = true;
        cb.closest('.form-check').classList.add('bg-success', 'bg-opacity-10', 'border-success');
    });
    updateL1Badges();
});
document.getElementById('clearAllSidebar').addEventListener('click', function() {
    document.querySelectorAll('.sidebar-check').forEach(cb => {
        cb.checked = false;
        cb.closest('.form-check').classList.remove('bg-success', 'bg-opacity-10', 'border-success');
    });
    updateL1Badges();
});
document.querySelectorAll('.toggle-sidebar-group').forEach(btn => {
    btn.addEventListener('click', function() {
        let groupId = this.dataset.group;
        let container = document.getElementById('collapse-' + groupId);
        if (container) {
            let checks = container.querySelectorAll('.sidebar-check');
            let someUnchecked = Array.from(checks).some(cb => !cb.checked);
            checks.forEach(cb => {
                cb.checked = someUnchecked;
                cb.closest('.form-check').classList.toggle('bg-success', someUnchecked);
                cb.closest('.form-check').classList.toggle('bg-opacity-10', someUnchecked);
                cb.closest('.form-check').classList.toggle('border-success', someUnchecked);
            });
            updateL1Badges();
        }
    });
});

// --- LEVEL 2 (PERMISSIONS) JS ---
document.querySelectorAll('.perm-check').forEach(cb => {
    cb.addEventListener('change', function() {
        this.closest('.form-check').classList.toggle('bg-success', this.checked);
        this.closest('.form-check').classList.toggle('bg-opacity-10', this.checked);
        this.closest('.form-check').classList.toggle('border-success', this.checked);
        updateL2Badges();
    });
});
document.getElementById('selectAllPerms').addEventListener('click', function() {
    document.querySelectorAll('.perm-check').forEach(cb => {
        cb.checked = true;
        cb.closest('.form-check').classList.add('bg-success', 'bg-opacity-10', 'border-success');
    });
    updateL2Badges();
});
document.getElementById('clearAllPerms').addEventListener('click', function() {
    document.querySelectorAll('.perm-check').forEach(cb => {
        cb.checked = false;
        cb.closest('.form-check').classList.remove('bg-success', 'bg-opacity-10', 'border-success');
    });
    updateL2Badges();
});
document.querySelectorAll('.toggle-l2-group').forEach(btn => {
    btn.addEventListener('click', function() {
        let groupId = this.dataset.group;
        let container = document.getElementById('collapse-' + groupId);
        if (container) {
            let checks = container.querySelectorAll('.perm-check');
            let someUnchecked = Array.from(checks).some(cb => !cb.checked);
            checks.forEach(cb => {
                cb.checked = someUnchecked;
                cb.closest('.form-check').classList.toggle('bg-success', someUnchecked);
                cb.closest('.form-check').classList.toggle('bg-opacity-10', someUnchecked);
                cb.closest('.form-check').classList.toggle('border-success', someUnchecked);
            });
            updateL2Badges();
        }
    });
});
document.querySelectorAll('.toggle-l2-item').forEach(btn => {
    btn.addEventListener('click', function() {
        let itemSlug = this.dataset.item;
        let checks = document.querySelectorAll(`.perm-check[data-item="${itemSlug}"]`);
        let someUnchecked = Array.from(checks).some(cb => !cb.checked);
        checks.forEach(cb => {
            cb.checked = someUnchecked;
            cb.closest('.form-check').classList.toggle('bg-success', someUnchecked);
            cb.closest('.form-check').classList.toggle('bg-opacity-10', someUnchecked);
            cb.closest('.form-check').classList.toggle('border-success', someUnchecked);
        });
        updateL2Badges();
    });
});

// --- LEVEL 3 (ACTION CONTROLS) JS ---
document.querySelectorAll('.action-control-check').forEach(cb => {
    cb.addEventListener('change', function() {
        this.closest('.form-check').classList.toggle('bg-primary', this.checked);
        this.closest('.form-check').classList.toggle('bg-opacity-10', this.checked);
        this.closest('.form-check').classList.toggle('border-primary', this.checked);
        updateL3Badges();
    });
});
document.getElementById('selectAllActions').addEventListener('click', function() {
    document.querySelectorAll('.action-control-check').forEach(cb => {
        cb.checked = true;
        cb.closest('.form-check').classList.add('bg-primary', 'bg-opacity-10', 'border-primary');
    });
    updateL3Badges();
});
document.getElementById('clearAllActions').addEventListener('click', function() {
    document.querySelectorAll('.action-control-check').forEach(cb => {
        cb.checked = false;
        cb.closest('.form-check').classList.remove('bg-primary', 'bg-opacity-10', 'border-primary');
    });
    updateL3Badges();
});
document.querySelectorAll('.toggle-l3-group').forEach(btn => {
    btn.addEventListener('click', function() {
        let groupId = this.dataset.group;
        let container = document.getElementById('collapse-' + groupId);
        if (container) {
            let checks = container.querySelectorAll('.action-control-check');
            let someUnchecked = Array.from(checks).some(cb => !cb.checked);
            checks.forEach(cb => {
                cb.checked = someUnchecked;
                cb.closest('.form-check').classList.toggle('bg-primary', someUnchecked);
                cb.closest('.form-check').classList.toggle('bg-opacity-10', someUnchecked);
                cb.closest('.form-check').classList.toggle('border-primary', someUnchecked);
            });
            updateL3Badges();
        }
    });
});
document.querySelectorAll('.toggle-l3-item').forEach(btn => {
    btn.addEventListener('click', function() {
        let itemSlug = this.dataset.item;
        let checks = document.querySelectorAll(`.action-control-check[data-item="${itemSlug}"]`);
        let someUnchecked = Array.from(checks).some(cb => !cb.checked);
        checks.forEach(cb => {
            cb.checked = someUnchecked;
            cb.closest('.form-check').classList.toggle('bg-primary', someUnchecked);
            cb.closest('.form-check').classList.toggle('bg-opacity-10', someUnchecked);
            cb.closest('.form-check').classList.toggle('border-primary', someUnchecked);
        });
        updateL3Badges();
    });
});

// --- TEMPLATE ROLE CLONING LOGIC (ITEM 27) ---
const templateData = @json($templateData ?? []);
const templateSelect = document.getElementById('system_role_slug');

if (templateSelect) {
    templateSelect.addEventListener('change', function() {
        const slug = this.value;
        if (!slug || !templateData[slug]) {
            return;
        }

        const tpl = templateData[slug];

        // 1. Level 1: Sidebar Menus
        const sidebarSet = new Set(tpl.sidebar_menus || []);
        document.querySelectorAll('.sidebar-check').forEach(cb => {
            const isChecked = sidebarSet.has(cb.value);
            cb.checked = isChecked;
            const parent = cb.closest('.form-check');
            if (parent) {
                parent.classList.toggle('bg-success', isChecked);
                parent.classList.toggle('bg-opacity-10', isChecked);
                parent.classList.toggle('border-success', isChecked);
            }
        });
        if (typeof updateL1Badges === 'function') updateL1Badges();

        // 2. Level 2: Permissions
        const permSet = new Set((tpl.permissions || []).map(String));
        document.querySelectorAll('.perm-check').forEach(cb => {
            const isChecked = permSet.has(String(cb.value));
            cb.checked = isChecked;
            const parent = cb.closest('.form-check');
            if (parent) {
                parent.classList.toggle('bg-success', isChecked);
                parent.classList.toggle('bg-opacity-10', isChecked);
                parent.classList.toggle('border-success', isChecked);
            }
        });
        if (typeof updateL2Badges === 'function') updateL2Badges();

        // 3. Level 3: Action Controls
        const actionSet = new Set(tpl.action_controls || []);
        document.querySelectorAll('.action-control-check').forEach(cb => {
            const isChecked = actionSet.has(cb.value);
            cb.checked = isChecked;
            const parent = cb.closest('.form-check');
            if (parent) {
                parent.classList.toggle('bg-primary', isChecked);
                parent.classList.toggle('bg-opacity-10', isChecked);
                parent.classList.toggle('border-primary', isChecked);
            }
        });
        if (typeof updateL3Badges === 'function') updateL3Badges();
    });
}
const activeTabInput = document.getElementById('active_tab');
const urlParams = new URLSearchParams(window.location.search);
const tabFromUrl = urlParams.get('tab');
const savedTab = sessionStorage.getItem('role_create_active_tab');

let initialTab = tabFromUrl || (activeTabInput ? activeTabInput.value : null) || savedTab || 'perms';

function activateTab(tabName) {
    if (tabName === 'actions' || tabName === 'actions-pane' || tabName === 'actions-tab') {
        const tabBtn = document.getElementById('actions-tab');
        if (tabBtn && typeof bootstrap !== 'undefined') {
            const tabInstance = bootstrap.Tab.getOrCreateInstance(tabBtn);
            tabInstance.show();
            if (activeTabInput) activeTabInput.value = 'actions';
            sessionStorage.setItem('role_create_active_tab', 'actions');
        }
    } else {
        const tabBtn = document.getElementById('perms-tab');
        if (tabBtn && typeof bootstrap !== 'undefined') {
            const tabInstance = bootstrap.Tab.getOrCreateInstance(tabBtn);
            tabInstance.show();
            if (activeTabInput) activeTabInput.value = 'perms';
            sessionStorage.setItem('role_create_active_tab', 'perms');
        }
    }
}

activateTab(initialTab);
document.addEventListener('DOMContentLoaded', function() {
    activateTab(initialTab);
});

document.querySelectorAll('#roleConfigTabs button[data-bs-toggle="pill"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', function(e) {
        const targetId = e.target.getAttribute('data-bs-target');
        const tabKey = (targetId === '#actions-pane') ? 'actions' : 'perms';
        if (activeTabInput) activeTabInput.value = tabKey;
        sessionStorage.setItem('role_create_active_tab', tabKey);
        
        const newUrl = new URL(window.location);
        newUrl.searchParams.set('tab', tabKey);
        window.history.replaceState({}, '', newUrl);
    });
});
</script>
@endpush
@endsection