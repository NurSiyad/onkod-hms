@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-gears text-danger me-2"></i> System Settings
            </h2>
            <small class="text-muted">Hospital configuration, system lockdown, and safety controls</small>
        </div>
        <a href="{{ route('root_admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('root_admin.updateSettings') }}" method="POST">
        @csrf

        <div class="row g-4">

            {{-- Hospital Info --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom fw-semibold">
                        <i class="fa-solid fa-hospital text-danger me-2"></i> Hospital Information
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Hospital Name <span class="text-danger">*</span></label>
                            <input type="text" name="hospital_name" class="form-control @error('hospital_name') is-invalid @enderror"
                                   value="{{ old('hospital_name', $settings['hospital_name'] ?? '') }}" required>
                            @error('hospital_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Official Email <span class="text-danger">*</span></label>
                            <input type="email" name="hospital_email" class="form-control @error('hospital_email') is-invalid @enderror"
                                   value="{{ old('hospital_email', $settings['hospital_email'] ?? '') }}" required>
                            @error('hospital_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="hospital_phone" class="form-control @error('hospital_phone') is-invalid @enderror"
                                   value="{{ old('hospital_phone', $settings['hospital_phone'] ?? '') }}"
                                   pattern="[0-9+\-\s\(\)]+"
                                   title="Please enter a valid telephone number without letters."
                                   required>
                            @error('hospital_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Address <span class="text-danger">*</span></label>
                            <textarea name="hospital_address" class="form-control @error('hospital_address') is-invalid @enderror" rows="3" required>{{ old('hospital_address', $settings['hospital_address'] ?? '') }}</textarea>
                            @error('hospital_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Regional & Currency --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom fw-semibold">
                        <i class="fa-solid fa-globe text-primary me-2"></i> Regional & Currency Settings
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Currency Symbol <span class="text-danger">*</span></label>
                                <input type="text" name="currency_symbol" class="form-control"
                                       value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Currency Code <span class="text-danger">*</span></label>
                                <input type="text" name="currency_code" class="form-control"
                                       value="{{ old('currency_code', $settings['currency_code'] ?? 'INR') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Timezone <span class="text-danger">*</span></label>
                                <select name="timezone" class="form-select">
                                    @foreach($timezones as $tz)
                                        <option value="{{ $tz }}" {{ ($settings['timezone'] ?? 'Asia/Kolkata') == $tz ? 'selected' : '' }}>{{ $tz }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Date Format <span class="text-danger">*</span></label>
                                <select name="date_format" class="form-select">
                                    @php
                                        $dateFormats = ['d/m/Y', 'm/d/Y', 'Y-m-d', 'd-m-Y', 'D, d M Y'];
                                        $currentFormat = $settings['date_format'] ?? 'd/m/Y';
                                    @endphp
                                    @foreach($dateFormats as $fmt)
                                        <option value="{{ $fmt }}" {{ $currentFormat == $fmt ? 'selected' : '' }}>
                                            {{ $fmt }} (e.g. {{ now()->format($fmt) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- System Lockdown --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm border-danger" style="border: 2px solid #dc3545 !important;">
                    <div class="card-header bg-danger text-white fw-semibold">
                        <i class="fa-solid fa-lock me-2"></i> System Lockdown Control
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning small mb-3">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            <strong>Warning:</strong> Enabling lockdown will immediately block ALL non-root-admin users from accessing the HMS. Only you (Root Admin) will be able to log in.
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lockdown Status <span class="text-danger">*</span></label>
                            <select name="system_lockdown" class="form-select">
                                <option value="0" {{ ($settings['system_lockdown'] ?? '0') == '0' ? 'selected' : '' }}>🟢 System Open (Normal Operation)</option>
                                <option value="1" {{ ($settings['system_lockdown'] ?? '0') == '1' ? 'selected' : '' }}>🔴 Lockdown Engaged (Block All Users)</option>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Maintenance Message</label>
                            <textarea name="lockdown_message" class="form-control" rows="3"
                                      placeholder="Message shown to users when system is locked...">{{ old('lockdown_message', $settings['lockdown_message'] ?? 'The system is currently undergoing scheduled maintenance. Please try again later.') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Safety Controls --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom fw-semibold">
                        <i class="fa-solid fa-shield-halved text-warning me-2"></i> Data Safety Controls
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">Toggle these to restrict potentially destructive operations system-wide.</p>

                        @php
                            $safetyKeys = [
                                'safety_delete_records'    => 'Prevent Deletion of Critical Records',
                                'safety_edit_transactions' => 'Lock Editing of Paid Transactions',
                                'safety_reverse_payments'  => 'Block Payment Reversals',
                                'safety_cancel_admissions' => 'Restrict Admission Cancellations',
                                'safety_modify_sales'      => 'Prevent Modification of Pharmacy Sales',
                            ];
                        @endphp

                        @foreach($safetyKeys as $key => $label)
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="{{ $key }}" id="{{ $key }}" value="1"
                                   {{ ($settings[$key] ?? '0') == '1' ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $key }}">{{ $label }}</label>
                        </div>
                        @endforeach

                        <hr class="my-3">
                        <p class="text-muted small mb-2 fw-semibold"><i class="fa-solid fa-ticket me-1 text-primary"></i> Appointment Token Settings</p>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="appointment_token_enabled" id="appointment_token_enabled" value="1"
                                   {{ ($settings['appointment_token_enabled'] ?? '1') == '1' ? 'checked' : '' }}>
                            <label class="form-check-label" for="appointment_token_enabled">
                                Enable Appointment Token Numbering
                                <small class="text-muted d-block" style="font-size:0.8rem;">When ON, tokens reset to 1 for each doctor on each day. When OFF, new appointments save no token number.</small>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- System Theme & Branding Settings --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fa-solid fa-palette text-danger me-2"></i> System Theme & Branding Settings
                        </div>
                        <span class="badge bg-danger-subtle text-danger px-3 py-2 fw-semibold">Root Admin Control</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            
                            {{-- Pickers & Presets (Left) --}}
                            <div class="col-md-7">
                                <h5 class="fw-bold mb-3 small text-uppercase text-muted">Theme Color Customizer</h5>
                                
                                <div class="row g-3 mb-4">
                                    <div class="col-6 col-md-3 text-center">
                                        <label class="form-label d-block fw-semibold mb-2" style="font-size: 0.85rem;">Primary Dark</label>
                                        <input type="color" id="theme_primary_dark" name="theme_primary_dark" 
                                               class="form-control form-control-color w-100 border-2" 
                                               value="{{ old('theme_primary_dark', $settings['theme_primary_dark'] ?? '#0f2027') }}" 
                                               title="Choose Primary Dark Color">
                                        <code class="small d-block mt-1 text-muted" id="code_primary_dark">#0f2027</code>
                                    </div>
                                    <div class="col-6 col-md-3 text-center">
                                        <label class="form-label d-block fw-semibold mb-2" style="font-size: 0.85rem;">Primary Blue</label>
                                        <input type="color" id="theme_primary_blue" name="theme_primary_blue" 
                                               class="form-control form-control-color w-100 border-2" 
                                               value="{{ old('theme_primary_blue', $settings['theme_primary_blue'] ?? '#203a43') }}" 
                                               title="Choose Primary Blue Color">
                                        <code class="small d-block mt-1 text-muted" id="code_primary_blue">#203a43</code>
                                    </div>
                                    <div class="col-6 col-md-3 text-center">
                                        <label class="form-label d-block fw-semibold mb-2" style="font-size: 0.85rem;">Primary Light</label>
                                        <input type="color" id="theme_primary_light" name="theme_primary_light" 
                                               class="form-control form-control-color w-100 border-2" 
                                               value="{{ old('theme_primary_light', $settings['theme_primary_light'] ?? '#2c5364') }}" 
                                               title="Choose Primary Light Color">
                                        <code class="small d-block mt-1 text-muted" id="code_primary_light">#2c5364</code>
                                    </div>
                                    <div class="col-6 col-md-3 text-center">
                                        <label class="form-label d-block fw-semibold mb-2" style="font-size: 0.85rem;">Accent Red</label>
                                        <input type="color" id="theme_accent_red" name="theme_accent_red" 
                                               class="form-control form-control-color w-100 border-2" 
                                               value="{{ old('theme_accent_red', $settings['theme_accent_red'] ?? '#d32f2f') }}" 
                                               title="Choose Accent Red Color">
                                        <code class="small d-block mt-1 text-muted" id="code_accent_red">#d32f2f</code>
                                    </div>
                                </div>

                                <hr class="my-4 text-muted opacity-25">

                                <h5 class="fw-bold mb-3 small text-uppercase text-muted">Theme Presets</h5>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2" onclick="applyPreset('classic')">
                                        <span class="d-inline-flex gap-1">
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #0f2027; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #203a43; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #d32f2f; display: inline-block;"></span>
                                        </span>
                                        <strong>Default Classic</strong>
                                    </button>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2" onclick="applyPreset('emerald')">
                                        <span class="d-inline-flex gap-1">
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #062e24; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #0c4c3d; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #10b981; display: inline-block;"></span>
                                        </span>
                                        <strong>Emerald Healing</strong>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2" onclick="applyPreset('amethyst')">
                                        <span class="d-inline-flex gap-1">
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #210f3c; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #3a1c66; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #e0a904; display: inline-block;"></span>
                                        </span>
                                        <strong>Royal Amethyst</strong>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2" onclick="applyPreset('midnight')">
                                        <span class="d-inline-flex gap-1">
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #18181b; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #27272a; display: inline-block;"></span>
                                            <span class="rounded-circle" style="width: 14px; height: 14px; background: #e11d48; display: inline-block;"></span>
                                        </span>
                                        <strong>Midnight Charcoal</strong>
                                    </button>
                                </div>
                                <button type="button" class="btn btn-sm btn-link text-danger fw-semibold p-0 mt-2" onclick="applyPreset('classic')">
                                    <i class="fa-solid fa-rotate-left me-1"></i> Restore Default Theme
                                </button>
                            </div>

                            {{-- Live Preview (Right) --}}
                            <div class="col-md-5">
                                <h5 class="fw-bold mb-3 small text-uppercase text-muted">Live Preview</h5>
                                <div id="theme-preview-box" class="border rounded p-3 shadow-sm bg-light position-relative" style="min-height: 250px; overflow: hidden; transition: background-color 0.25s ease;">
                                    
                                    <!-- Preview Topbar -->
                                    <div id="preview-navbar" class="rounded p-2 mb-3 text-white d-flex align-items-center justify-content-between shadow-sm" 
                                         style="background: linear-gradient(to right, #0f2027, #203a43, #2c5364); font-size: 0.75rem;">
                                        <span class="fw-bold"><i class="fa-solid fa-hospital-user me-1"></i> HMS Preview</span>
                                        <span class="opacity-75"><i class="fa-solid fa-circle-user me-1"></i> Dr. Admin</span>
                                    </div>

                                    <div class="row g-2">
                                        <!-- Preview Sidebar -->
                                        <div class="col-4">
                                            <div class="rounded p-2 text-white shadow-sm" id="preview-sidebar" style="background-color: #0f2027; min-height: 150px; font-size: 0.65rem;">
                                                <div class="fw-bold mb-2 pb-1 border-bottom border-secondary text-truncate" id="preview-sidebar-title" style="font-size: 0.6rem; opacity: 0.6;">NAVIGATION</div>
                                                <div class="mb-1 p-1 rounded bg-white-50 text-truncate" id="preview-active-nav" style="border-left: 3px solid #d32f2f; background: rgba(255,255,255,0.15); font-weight: bold;">
                                                    <i class="fa-solid fa-house me-1"></i> Dashboard
                                                </div>
                                                <div class="mb-1 p-1 opacity-75 text-truncate"><i class="fa-solid fa-user-doctor me-1"></i> Doctors</div>
                                                <div class="p-1 opacity-75 text-truncate"><i class="fa-solid fa-calendar me-1"></i> Queue</div>
                                            </div>
                                        </div>
                                        <!-- Preview Content -->
                                        <div class="col-8">
                                            <div class="bg-white border rounded p-2 shadow-sm h-100 d-flex flex-column justify-content-between" style="font-size: 0.7rem; min-height: 150px;">
                                                <div>
                                                    <div class="fw-bold text-dark mb-1">Weekly Summary</div>
                                                    <div class="text-muted" style="font-size: 0.65rem;">Total admissions & sales.</div>
                                                </div>
                                                
                                                <div class="d-flex align-items-center justify-content-between pt-1">
                                                    <button type="button" id="preview-btn" class="btn text-white fw-bold px-2 py-1" style="background-color: #d32f2f; font-size: 0.6rem; border: none; border-radius: 4px; pointer-events: none;">
                                                        Report
                                                    </button>
                                                    <span id="preview-badge" class="badge text-white px-2 py-1" style="background-color: #d32f2f; font-size: 0.55rem; border-radius: 4px;">
                                                        98% Capacity
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const primaryDarkInput = document.getElementById('theme_primary_dark');
                const primaryBlueInput = document.getElementById('theme_primary_blue');
                const primaryLightInput = document.getElementById('theme_primary_light');
                const accentRedInput = document.getElementById('theme_accent_red');

                const codeDark = document.getElementById('code_primary_dark');
                const codeBlue = document.getElementById('code_primary_blue');
                const codeLight = document.getElementById('code_primary_light');
                const codeRed = document.getElementById('code_accent_red');

                const previewNavbar = document.getElementById('preview-navbar');
                const previewSidebar = document.getElementById('preview-sidebar');
                const previewActiveNav = document.getElementById('preview-active-nav');
                const previewBtn = document.getElementById('preview-btn');
                const previewBadge = document.getElementById('preview-badge');

                function updateLivePreview() {
                    const dark = primaryDarkInput.value;
                    const blue = primaryBlueInput.value;
                    const light = primaryLightInput.value;
                    const red = accentRedInput.value;

                    // Update hex display text
                    codeDark.textContent = dark.toUpperCase();
                    codeBlue.textContent = blue.toUpperCase();
                    codeLight.textContent = light.toUpperCase();
                    codeRed.textContent = red.toUpperCase();

                    // Apply style dynamically to the preview elements
                    previewNavbar.style.background = `linear-gradient(to right, ${dark}, ${blue}, ${light})`;
                    previewSidebar.style.backgroundColor = dark;
                    previewActiveNav.style.borderLeftColor = red;
                    previewBtn.style.backgroundColor = red;
                    previewBadge.style.backgroundColor = red;
                }

                // Bind input events for live preview updates
                primaryDarkInput.addEventListener('input', updateLivePreview);
                primaryBlueInput.addEventListener('input', updateLivePreview);
                primaryLightInput.addEventListener('input', updateLivePreview);
                accentRedInput.addEventListener('input', updateLivePreview);

                // Define Theme Presets
                const presets = {
                    classic: { dark: '#0f2027', blue: '#203a43', light: '#2c5364', red: '#d32f2f' },
                    emerald: { dark: '#062e24', blue: '#0c4c3d', light: '#18725a', red: '#10b981' },
                    amethyst: { dark: '#210f3c', blue: '#3a1c66', light: '#5b2f9c', red: '#e0a904' },
                    midnight: { dark: '#18181b', blue: '#27272a', light: '#3f3f46', red: '#e11d48' }
                };

                window.applyPreset = function(presetName) {
                    const colors = presets[presetName];
                    if (colors) {
                        primaryDarkInput.value = colors.dark;
                        primaryBlueInput.value = colors.blue;
                        primaryLightInput.value = colors.light;
                        accentRedInput.value = colors.red;
                        updateLivePreview();
                    }
                };

                // Initialize preview on page load
                updateLivePreview();
            });
        </script>

        {{-- Save Button --}}
        <div class="mt-4 d-flex gap-2">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.system_settings.edit'))
            <button type="submit" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-floppy-disk me-2"></i> Save All Settings
            </button>
            @endif
            <a href="{{ route('root_admin.dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>

    </form>

    @if(auth()->user()->isRootAdmin())
    {{-- ─── Browser Protection & Access Control (Root Admin Only) ───────────── --}}
    @php
        $bpMaster      = ($settings['browser_protection_enabled'] ?? '0') === '1';
        $bpRightClick  = ($settings['browser_protection_disable_right_click'] ?? '0') === '1';
        $bpDevTools    = ($settings['browser_protection_block_devtools_keys'] ?? '0') === '1';
        $bpViewSource  = ($settings['browser_protection_block_view_source'] ?? '0') === '1';
        $bpSavePage    = ($settings['browser_protection_block_save_page'] ?? '0') === '1';
        $bpPrintKey    = ($settings['browser_protection_block_print_shortcut'] ?? '0') === '1';
    @endphp
    <form action="{{ route('root_admin.updateBrowserProtection') }}" method="POST" class="mt-4">
        @csrf
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                <div>
                    <i class="fa-solid fa-user-shield text-danger me-2"></i> Browser Protection &amp; Access Control
                </div>
                <span class="badge bg-danger text-white px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-crown me-1"></i> Root Admin Only
                </span>
            </div>
            <div class="card-body">
                <div class="alert alert-info small mb-4">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Browser Protection is a user-interface deterrent only. It does not provide complete protection against Developer Tools, browser menus, extensions, network inspection, direct HTTP requests, or users disabling JavaScript. Actual HMS security continues to rely on server-side authentication, authorization, CSRF protection, validation, and database security.
                </div>

                <div class="p-3 rounded border bg-light mb-4">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch"
                               name="browser_protection_enabled" id="browser_protection_enabled" value="1"
                               {{ $bpMaster ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-dark" for="browser_protection_enabled">
                            Enable Browser Protection (Master Switch)
                            <small class="text-muted fw-normal d-block">
                                Default is OFF. When disabled, no browser-side shortcut or context-menu restrictions are active anywhere in the HMS, while saved individual preferences below are preserved.
                            </small>
                        </label>
                    </div>
                </div>

                <div id="browser-protection-options" class="row g-3 {{ $bpMaster ? '' : 'opacity-50' }}" style="{{ $bpMaster ? '' : 'pointer-events: none;' }}">
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="browser_protection_disable_right_click" id="browser_protection_disable_right_click" value="1"
                                   {{ $bpRightClick ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="browser_protection_disable_right_click">
                                Disable Right-Click Context Menu
                                <small class="text-muted fw-normal d-block">Blocks right-click on general page content while keeping text inputs, textareas, selects, and editable fields usable.</small>
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="browser_protection_block_devtools_keys" id="browser_protection_block_devtools_keys" value="1"
                                   {{ $bpDevTools ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="browser_protection_block_devtools_keys">
                                Block Developer Tools Shortcuts
                                <small class="text-muted fw-normal d-block">Blocks F12, Ctrl+Shift+I/J/C, and macOS Cmd+Option+I/J/C.</small>
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="browser_protection_block_view_source" id="browser_protection_block_view_source" value="1"
                                   {{ $bpViewSource ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="browser_protection_block_view_source">
                                Block View Source Shortcut
                                <small class="text-muted fw-normal d-block">Blocks Ctrl+U / Cmd+U.</small>
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="browser_protection_block_save_page" id="browser_protection_block_save_page" value="1"
                                   {{ $bpSavePage ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="browser_protection_block_save_page">
                                Block Save Page Shortcut
                                <small class="text-muted fw-normal d-block">Blocks Ctrl+S / Cmd+S.</small>
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="browser_protection_block_print_shortcut" id="browser_protection_block_print_shortcut" value="1"
                                   {{ $bpPrintKey ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="browser_protection_block_print_shortcut">
                                Block Print Keyboard Shortcut
                                <small class="text-muted fw-normal d-block">Blocks Ctrl+P / Cmd+P keyboard shortcut only; in-app Print buttons remain functional.</small>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <small class="text-muted">
                        <i class="fa-solid fa-keyboard me-1"></i> Standard editing &amp; search shortcuts (Ctrl+C, Ctrl+V, Ctrl+X, Ctrl+A, Ctrl+F, Tab, Enter, Escape, Arrows) are always preserved.
                    </small>
                    <button type="submit" class="btn btn-danger-custom shadow-sm">
                        <i class="fa-solid fa-shield-halved me-2"></i> Save Browser Protection Settings
                    </button>
                </div>
            </div>
        </div>
    </form>

    <script>
        (function () {
            const masterToggle = document.getElementById('browser_protection_enabled');
            const optionsContainer = document.getElementById('browser-protection-options');
            if (!masterToggle || !optionsContainer) return;

            function syncOptionsVisualState() {
                const inputs = optionsContainer.querySelectorAll('input[type="checkbox"]');
                if (masterToggle.checked) {
                    optionsContainer.classList.remove('opacity-50');
                    optionsContainer.style.pointerEvents = 'auto';
                    inputs.forEach(function (el) { el.removeAttribute('tabindex'); });
                } else {
                    optionsContainer.classList.add('opacity-50');
                    optionsContainer.style.pointerEvents = 'none';
                    inputs.forEach(function (el) { el.setAttribute('tabindex', '-1'); });
                }
            }

            masterToggle.addEventListener('change', syncOptionsVisualState);
            syncOptionsVisualState();
        })();
    </script>
    @endif

    {{-- ─── Login Page General Branding & System Settings ───────────────────── --}}
    @php
        $savedLoginBg = \App\Models\Setting::get('login_background');
        $savedLoginBgUrl = null;
        if (!empty($savedLoginBg)) {
            $cleanSavedBg = ltrim($savedLoginBg, '/');
            if (str_starts_with($cleanSavedBg, 'http://') || str_starts_with($cleanSavedBg, 'https://') || str_starts_with($cleanSavedBg, '//')) {
                $savedLoginBgUrl = $cleanSavedBg;
            } else {
                if (str_starts_with($cleanSavedBg, 'storage/')) {
                    $cleanSavedBg = substr($cleanSavedBg, 8);
                }
                $savedLoginBgUrl = asset('storage/' . $cleanSavedBg);
            }
        }

        $savedLoginLogo = \App\Models\Setting::get('login_logo');
        $savedLoginLogoUrl = $savedLoginLogo ? asset('storage/' . $savedLoginLogo) : null;

        $savedLoginFavicon = \App\Models\Setting::get('login_favicon');
        $savedLoginFaviconUrl = $savedLoginFavicon ? asset('storage/' . $savedLoginFavicon) : null;

        $savedHospitalFavicon = \App\Models\Setting::get('favicon');
        $savedHospitalFaviconUrl = $savedHospitalFavicon ? asset('storage/' . $savedHospitalFavicon) : null;

        $savedHospitalLogo = \App\Models\Setting::get('hospital_logo');
        $savedHospitalLogoUrl = $savedHospitalLogo ? asset('storage/' . $savedHospitalLogo) : null;

        $previewInitialLogoUrl = $savedLoginLogoUrl ?: $savedHospitalLogoUrl;

        $defaultHospitalName = $settings['hospital_name'] ?? 'Hospital Management System';
        $defaultSystemTitle  = $settings['system_title'] ?? $defaultHospitalName;
        $currentLoginTitle   = $settings['login_title'] ?? '';
        $currentLoginSubtitle= $settings['login_subtitle'] ?? '';
        $currentBtnColor     = $settings['login_button_color'] ?? '#d32f2f';
        $currentCopyright    = $settings['login_copyright'] ?? '';
    @endphp
    <div class="row g-4 mt-1">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fa-solid fa-paintbrush text-danger me-2"></i> Login Page Branding & System Settings
                    </div>
                    <span class="badge bg-danger-subtle text-danger px-3 py-2 fw-semibold">Root Admin Control</span>
                </div>
                <div class="card-body">
                    <form action="{{ route('root_admin.updateLoginSettings') }}" method="POST" enctype="multipart/form-data" id="loginBrandingForm">
                        @csrf
                        <div class="row g-4 align-items-start">

                            {{-- Left Column: Form Controls --}}
                            <div class="col-lg-6">
                                <p class="text-muted small mb-3">
                                    Configure general/company-level branding, logos, visual style, and text for the Login Page. 
                                    Hospital-specific logos and favicons in Hospital Settings are preserved independently.
                                </p>

                                {{-- 1. General Login Logo --}}
                                <div class="mb-3 p-3 border rounded bg-light">
                                    <label class="form-label fw-semibold mb-1 d-flex justify-content-between align-items-center">
                                        <span><i class="fa-solid fa-image text-primary me-1"></i> Login Page Branding Logo</span>
                                        <small class="text-muted">Max 2 MB</small>
                                    </label>
                                    <input type="file" name="login_logo" id="loginLogoInput"
                                           class="form-control mb-2" accept="image/jpeg,image/png,image/gif,image/svg+xml,image/webp">
                                    <small class="text-muted d-block mb-2">
                                        Shared system login logo. If empty, the system defaults to the Hospital Logo or standard icon.
                                    </small>
                                    @if($savedLoginLogoUrl)
                                        <div class="d-flex align-items-center gap-3 p-2 bg-white rounded border">
                                            <img src="{{ $savedLoginLogoUrl }}" id="currentLogoThumb" alt="Login Logo" style="height:42px; max-width:80px; object-fit:contain;">
                                            <div class="form-check m-0">
                                                <input class="form-check-input" type="checkbox" name="remove_login_logo" value="1" id="removeLogoCheck">
                                                <label class="form-check-label text-danger small fw-semibold" for="removeLogoCheck">
                                                    Remove custom login logo
                                                </label>
                                            </div>
                                        </div>
                                    @elseif($savedHospitalLogoUrl)
                                        <div class="d-flex align-items-center gap-2 p-2 bg-white rounded border text-muted small">
                                            <img src="{{ $savedHospitalLogoUrl }}" alt="Hospital Logo" style="height:32px; max-width:60px; object-fit:contain;">
                                            <span>Using Hospital Logo (from Hospital Settings) as fallback</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- 2. System / Login Page Favicon Setting --}}
                                <div class="mb-3 p-3 border rounded bg-light">
                                    <label class="form-label fw-semibold mb-1 d-flex justify-content-between align-items-center">
                                        <span><i class="fa-solid fa-globe text-primary me-1"></i> System / Login Page Favicon</span>
                                        <small class="text-muted">ICO, PNG, JPEG · Max 1 MB</small>
                                    </label>
                                    <input type="file" name="login_favicon" id="faviconInput"
                                           class="form-control mb-2" accept="image/x-icon,image/png,image/jpeg,image/svg+xml,image/webp">
                                    <small class="text-muted d-block mb-2">
                                        Icon displayed in browser tabs on the Login Page and system level. Independent from Hospital Favicon.
                                    </small>
                                    @if($savedLoginFaviconUrl)
                                        <div class="d-flex align-items-center gap-3 p-2 bg-white rounded border">
                                            <img src="{{ $savedLoginFaviconUrl }}" id="currentFaviconThumb" alt="Login Favicon" style="height:28px; width:28px; object-fit:contain;">
                                            <div class="form-check m-0">
                                                <input class="form-check-input" type="checkbox" name="remove_login_favicon" value="1" id="removeFaviconCheck">
                                                <label class="form-check-label text-danger small fw-semibold" for="removeFaviconCheck">
                                                    Remove custom system/login favicon
                                                </label>
                                            </div>
                                        </div>
                                    @elseif($savedHospitalFaviconUrl)
                                        <div class="d-flex align-items-center gap-2 p-2 bg-white rounded border text-muted small">
                                            <img src="{{ $savedHospitalFaviconUrl }}" alt="Hospital Favicon" style="height:24px; width:24px; object-fit:contain;">
                                            <span>Using Hospital Favicon (from Hospital Settings) as fallback</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- 3. Login Background Image --}}
                                <div class="mb-3 p-3 border rounded bg-light">
                                    <label class="form-label fw-semibold mb-1 d-flex justify-content-between align-items-center">
                                        <span><i class="fa-regular fa-image text-primary me-1"></i> Login Page Background Image</span>
                                        <small class="text-muted">Max 4 MB</small>
                                    </label>
                                    <input type="file" name="login_background" id="loginBgInput"
                                           class="form-control mb-2" accept="image/jpeg,image/png,image/gif,image/webp">
                                    <small class="text-muted d-block mb-2">
                                        Full-screen background wallpaper for the Login Page.
                                    </small>
                                    @if($savedLoginBgUrl)
                                        <div class="p-2 border rounded bg-white mb-1">
                                            <img src="{{ $savedLoginBgUrl }}" id="currentBgThumb"
                                                 alt="Current Login Background"
                                                 style="width:100%; height:70px; object-fit:cover; border-radius:4px;">
                                            <div class="form-check mt-2 mb-0">
                                                <input class="form-check-input" type="checkbox"
                                                       name="remove_login_background" value="1" id="removeBgCheck">
                                                <label class="form-check-label text-danger small fw-semibold" for="removeBgCheck">
                                                    Remove background image (reverts to default gradient)
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- 4. Text & Button Customization --}}
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Login Page Heading / Title</label>
                                    <input type="text" name="login_title" id="loginTitleInput" class="form-control"
                                           value="{{ old('login_title', $currentLoginTitle) }}"
                                           placeholder="e.g. {{ $defaultSystemTitle }}">
                                    <small class="text-muted">Primary heading above the login form. Leave empty for default.</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Welcome / Subtitle Text</label>
                                    <input type="text" name="login_subtitle" id="loginSubtitleInput" class="form-control"
                                           value="{{ old('login_subtitle', $currentLoginSubtitle) }}"
                                           placeholder="e.g. Sign in to access the hospital portal">
                                    <small class="text-muted">Greeting text displayed beneath the heading.</small>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-semibold">Sign In Button Color</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="color" name="login_button_color" id="loginButtonColorInput"
                                                   class="form-control form-control-color border-2"
                                                   value="{{ old('login_button_color', $currentBtnColor) }}"
                                                   title="Choose Sign In Button Color" style="width: 50px;">
                                            <code class="small text-muted fw-bold" id="loginButtonColorCode">{{ strtoupper($currentBtnColor) }}</code>
                                        </div>
                                        <small class="text-muted">Color used for the Sign In button and key link highlights.</small>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-semibold">Quick Presets</label>
                                        <div class="d-flex gap-1 flex-wrap mt-1">
                                            <button type="button" class="btn btn-sm btn-outline-secondary p-1 px-2" onclick="setBtnColor('#d32f2f')" title="Ruby Red">
                                                <span class="rounded-circle d-inline-block me-1" style="width:10px;height:10px;background:#d32f2f;"></span> Red
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary p-1 px-2" onclick="setBtnColor('#2563eb')" title="Ocean Blue">
                                                <span class="rounded-circle d-inline-block me-1" style="width:10px;height:10px;background:#2563eb;"></span> Blue
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary p-1 px-2" onclick="setBtnColor('#059669')" title="Emerald Green">
                                                <span class="rounded-circle d-inline-block me-1" style="width:10px;height:10px;background:#059669;"></span> Green
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary p-1 px-2" onclick="setBtnColor('#7c3aed')" title="Purple">
                                                <span class="rounded-circle d-inline-block me-1" style="width:10px;height:10px;background:#7c3aed;"></span> Purple
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Copyright Text</label>
                                    <input type="text" name="login_copyright" id="loginCopyrightInput" class="form-control"
                                           value="{{ old('login_copyright', $currentCopyright) }}"
                                           placeholder="e.g. © {year} {{ $defaultHospitalName }} • All Rights Reserved">
                                    <small class="text-muted">Supports <code>{year}</code> and <code>{hospital_name}</code> placeholders.</small>
                                </div>

                                <div class="d-flex gap-2">
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.system_settings.edit'))
                                    <button type="submit" class="btn btn-danger-custom shadow-sm">
                                        <i class="fa-solid fa-floppy-disk me-2"></i> Save Login Branding
                                    </button>
                                    @endif
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="resetPreviewBtn">
                                        <i class="fa-solid fa-rotate-left me-1"></i> Reset Preview
                                    </button>
                                </div>
                            </div>

                            {{-- Right Column: Live Login Page Preview --}}
                            <div class="col-lg-6">
                                <h5 class="fw-bold mb-3 small text-uppercase text-muted d-flex justify-content-between align-items-center">
                                    <span><i class="fa-solid fa-display text-primary me-1"></i> Live Login Page Preview</span>
                                    <span class="badge bg-success-subtle text-success small">Real-Time</span>
                                </h5>
                                <div id="loginBgPreviewBox"
                                     style="width:100%; min-height:480px; border-radius:14px; overflow:hidden; position:relative;
                                            background: linear-gradient(135deg,#0f2027 0%,#203a43 50%,#2c5364 100%);
                                            background-size:cover; background-position:center;
                                            box-shadow: 0 10px 35px rgba(0,0,0,0.25); transition: all 0.3s ease;
                                            @if($savedLoginBgUrl)
                                                background: linear-gradient(135deg, rgba(15,32,39,0.45) 0%, rgba(15,23,42,0.55) 100%), url('{{ $savedLoginBgUrl }}') no-repeat center center / cover;
                                            @endif
                                            display:flex; align-items:center; justify-content:center; padding: 24px;">

                                    {{-- Simulated Login Card --}}
                                    <div id="previewLoginCard" style="width:260px; background:rgba(255,255,255,0.96); border-radius:16px;
                                                padding:24px 20px; box-shadow:0 20px 40px rgba(0,0,0,0.35);
                                                border:1px solid rgba(255,255,255,0.4); backdrop-filter:blur(10px);">
                                        
                                        {{-- Logo Area --}}
                                        <div style="text-align:center; margin-bottom:12px;">
                                            <div id="previewLogoWrapper" style="width:48px; height:48px; background:rgba(211,47,47,0.08);
                                                        border:1.5px solid rgba(211,47,47,0.2); border-radius:12px;
                                                        display:inline-flex; align-items:center; justify-content:center; margin-bottom:8px; overflow:hidden;">
                                                @if($previewInitialLogoUrl)
                                                    <img src="{{ $previewInitialLogoUrl }}" id="previewLogoImg" alt="Logo" style="width:38px;height:38px;object-fit:contain;border-radius:6px;">
                                                    <i class="fa-solid fa-hospital d-none" id="previewLogoIcon" style="font-size:1.2rem; color:{{ $currentBtnColor }};"></i>
                                                @else
                                                    <img src="" id="previewLogoImg" alt="Logo" class="d-none" style="width:38px;height:38px;object-fit:contain;border-radius:6px;">
                                                    <i class="fa-solid fa-hospital text-danger" id="previewLogoIcon" style="font-size:1.2rem; color:{{ $currentBtnColor }};"></i>
                                                @endif
                                            </div>
                                            <div id="previewHeading" style="font-size:0.88rem; font-weight:700; color:#1e293b; line-height:1.2;">
                                                {{ $currentLoginTitle ?: $defaultSystemTitle }}
                                            </div>
                                            <div id="previewSubtitle" style="font-size:0.68rem; color:#64748b; margin-top:3px;">
                                                {{ $currentLoginSubtitle ?: 'Sign in to access the hospital portal' }}
                                            </div>
                                        </div>

                                        {{-- Email field --}}
                                        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px;
                                                    padding:6px 10px; font-size:0.68rem; color:#94a3b8; margin-bottom:8px;">
                                            <i class="fa-regular fa-envelope me-1"></i> admin@hospital.com
                                        </div>

                                        {{-- Password field --}}
                                        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px;
                                                    padding:6px 10px; font-size:0.68rem; color:#94a3b8; margin-bottom:12px;">
                                            <i class="fa-solid fa-lock me-1"></i> ••••••••
                                        </div>

                                        {{-- Sign In button --}}
                                        <div id="previewSignInBtn" style="background-color:{{ $currentBtnColor }}; border-radius:8px;
                                                    padding:8px; text-align:center; font-size:0.75rem; font-weight:700; color:#fff;
                                                    box-shadow: 0 4px 12px {{ $currentBtnColor }}44; transition: background-color 0.2s;">
                                            <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
                                        </div>

                                        {{-- Copyright --}}
                                        <div id="previewCopyright" class="border-top pt-2 text-center text-muted" style="font-size:0.58rem; margin-top:14px;">
                                            @php
                                                $initialCopyright = !empty($currentCopyright)
                                                    ? str_replace(['{year}', '{hospital_name}', '{hospital}'], [date('Y'), $defaultHospitalName, $defaultHospitalName], $currentCopyright)
                                                    : '© ' . date('Y') . ' ' . $defaultHospitalName . ' • All Rights Reserved';
                                            @endphp
                                            {{ $initialCopyright }}
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted small mt-2 mb-0">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                    Interactive preview updates dynamically as you type or change colors/images. Save to publish changes.
                                </p>
                            </div>

                        </div>{{-- /row --}}
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const bgInput       = document.getElementById('loginBgInput');
        const logoInput     = document.getElementById('loginLogoInput');
        const colorInput    = document.getElementById('loginButtonColorInput');
        const colorCode     = document.getElementById('loginButtonColorCode');
        const titleInput    = document.getElementById('loginTitleInput');
        const subtitleInput = document.getElementById('loginSubtitleInput');
        const copyInput     = document.getElementById('loginCopyrightInput');

        const previewBox    = document.getElementById('loginBgPreviewBox');
        const previewHeading= document.getElementById('previewHeading');
        const previewSubtitle= document.getElementById('previewSubtitle');
        const previewBtn    = document.getElementById('previewSignInBtn');
        const previewLogoImg= document.getElementById('previewLogoImg');
        const previewLogoIcon= document.getElementById('previewLogoIcon');
        const previewCopy   = document.getElementById('previewCopyright');
        const resetBtn      = document.getElementById('resetPreviewBtn');

        const defaultTitle  = "{{ addslashes($defaultSystemTitle) }}";
        const defaultSub    = "Sign in to access the hospital portal";
        const defaultHospName= "{{ addslashes($defaultHospitalName) }}";
        const currentYear   = "{{ date('Y') }}";

        @if($savedLoginBgUrl)
        const savedBgCss    = "linear-gradient(135deg, rgba(15,32,39,0.45) 0%, rgba(15,23,42,0.55) 100%), url('{{ $savedLoginBgUrl }}') no-repeat center center / cover";
        @else
        const savedBgCss    = "linear-gradient(135deg,#0f2027 0%,#203a43 50%,#2c5364 100%)";
        @endif
        const defaultBgCss  = "linear-gradient(135deg,#0f2027 0%,#203a43 50%,#2c5364 100%)";

        const initialLogoUrl= "{{ $previewInitialLogoUrl }}";

        // Live Title
        if (titleInput) {
            titleInput.addEventListener('input', function () {
                previewHeading.textContent = this.value.trim() || defaultTitle;
            });
        }

        // Live Subtitle
        if (subtitleInput) {
            subtitleInput.addEventListener('input', function () {
                previewSubtitle.textContent = this.value.trim() || defaultSub;
            });
        }

        // Live Button Color
        window.setBtnColor = function (hex) {
            if (colorInput) {
                colorInput.value = hex;
                updateButtonColor(hex);
            }
        };

        function updateButtonColor(hex) {
            if (colorCode) colorCode.textContent = hex.toUpperCase();
            if (previewBtn) {
                previewBtn.style.backgroundColor = hex;
                previewBtn.style.boxShadow = "0 4px 12px " + hex + "44";
            }
            if (previewLogoIcon) {
                previewLogoIcon.style.color = hex;
            }
        }

        if (colorInput) {
            colorInput.addEventListener('input', function () {
                updateButtonColor(this.value);
            });
        }

        // Live Copyright
        if (copyInput) {
            copyInput.addEventListener('input', function () {
                let val = this.value.trim();
                if (!val) {
                    previewCopy.textContent = "© " + currentYear + " " + defaultHospName + " • All Rights Reserved";
                } else {
                    let formatted = val.replace(/{year}/g, currentYear)
                                       .replace(/{hospital_name}/g, defaultHospName)
                                       .replace(/{hospital}/g, defaultHospName);
                    previewCopy.textContent = formatted;
                }
            });
        }

        // Live Background Upload
        if (bgInput) {
            bgInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewBox.style.background = "linear-gradient(135deg, rgba(15,32,39,0.45) 0%, rgba(15,23,42,0.55) 100%), url('" + e.target.result + "') no-repeat center center / cover";
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        // Live Logo Upload
        if (logoInput) {
            logoInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewLogoImg.src = e.target.result;
                        previewLogoImg.classList.remove('d-none');
                        previewLogoIcon.classList.add('d-none');
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        // Reset Button
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (bgInput) bgInput.value = '';
                if (logoInput) logoInput.value = '';
                previewBox.style.background = savedBgCss;
                if (initialLogoUrl) {
                    previewLogoImg.src = initialLogoUrl;
                    previewLogoImg.classList.remove('d-none');
                    previewLogoIcon.classList.add('d-none');
                } else {
                    previewLogoImg.classList.add('d-none');
                    previewLogoIcon.classList.remove('d-none');
                }
                if (titleInput) previewHeading.textContent = titleInput.value.trim() || defaultTitle;
                if (subtitleInput) previewSubtitle.textContent = subtitleInput.value.trim() || defaultSub;
                if (colorInput) updateButtonColor(colorInput.value);
            });
        }
    })();
    </script>

</div>
@endsection
