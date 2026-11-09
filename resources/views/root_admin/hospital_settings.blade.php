@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-hospital text-danger me-2"></i> Hospital Settings
            </h2>
            <small class="text-muted">Manage hospital profile details, system branding, and document print preferences</small>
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

    <form action="{{ route('root_admin.updateHospitalSettings') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-bottom-0 pt-3">
                <!-- Navigation Tabs -->
                <ul class="nav nav-tabs card-header-tabs" id="settingsTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-semibold text-dark" id="hospital-info-tab" data-bs-toggle="tab" data-bs-target="#hospital-info" type="button" role="tab" aria-controls="hospital-info" aria-selected="true">
                            <i class="fa-solid fa-circle-info text-danger me-1"></i> Hospital Information
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold text-dark" id="system-brand-tab" data-bs-toggle="tab" data-bs-target="#system-brand" type="button" role="tab" aria-controls="system-brand" aria-selected="false">
                            <i class="fa-solid fa-sliders text-danger me-1"></i> System Branding
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold text-dark" id="print-settings-tab" data-bs-toggle="tab" data-bs-target="#print-settings" type="button" role="tab" aria-controls="print-settings" aria-selected="false">
                            <i class="fa-solid fa-print text-danger me-1"></i> Print Settings
                        </button>
                    </li>
                </ul>
            </div>
            
            <div class="card-body p-4">
                <div class="tab-content" id="settingsTabContent">
                    
                    {{-- Tab 1: Hospital Info --}}
                    <div class="tab-pane fade show active" id="hospital-info" role="tabpanel" aria-labelledby="hospital-info-tab">
                        <div class="row g-4">
                            <!-- Left Fields -->
                            <div class="col-md-8">
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold">Hospital Name <span class="text-danger">*</span></label>
                                        <input type="text" name="hospital_name" class="form-control" value="{{ old('hospital_name', $settings['hospital_name'] ?? '') }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Short Name</label>
                                        <input type="text" name="hospital_short_name" class="form-control" value="{{ old('hospital_short_name', $settings['hospital_short_name'] ?? '') }}" placeholder="e.g. MH-City">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Official Email <span class="text-danger">*</span></label>
                                        <input type="email" name="hospital_email" class="form-control" value="{{ old('hospital_email', $settings['hospital_email'] ?? '') }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Phone Numbers <span class="text-danger">*</span></label>
                                        <input type="tel" name="hospital_phone" class="form-control @error('hospital_phone') is-invalid @enderror" value="{{ old('hospital_phone', $settings['hospital_phone'] ?? '') }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters." required>
                                        @error('hospital_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Website</label>
                                        <input type="url" name="hospital_website" class="form-control" value="{{ old('hospital_website', $settings['hospital_website'] ?? '') }}" placeholder="https://example.com">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Emergency Contact</label>
                                        <input type="tel" name="hospital_emergency_contact" class="form-control @error('hospital_emergency_contact') is-invalid @enderror" value="{{ old('hospital_emergency_contact', $settings['hospital_emergency_contact'] ?? '') }}" placeholder="e.g. +1 911" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                                        @error('hospital_emergency_contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Hospital Address <span class="text-danger">*</span></label>
                                        <textarea name="hospital_address" class="form-control" rows="3" required>{{ old('hospital_address', $settings['hospital_address'] ?? '') }}</textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right Images -->
                            <div class="col-md-4 border-start ps-md-4">
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Hospital Logo</label>
                                    <input type="file" name="hospital_logo" class="form-control mb-2" accept="image/*">
                                    <small class="text-muted d-block mb-2">JPEG, PNG or WEBP formats. Recommended height: 60px.</small>
                                    @if(!empty($settings['hospital_logo']))
                                        <div class="p-2 border rounded bg-light d-inline-block">
                                            <img src="{{ asset('storage/' . $settings['hospital_logo']) }}" alt="Hospital Logo" style="height:50px; max-width:100%; object-fit:contain;">
                                        </div>
                                    @else
                                        <div class="text-muted small border p-3 text-center rounded bg-light">
                                            <i class="fa-regular fa-image fa-2x mb-1 d-block text-secondary"></i> No logo uploaded
                                        </div>
                                    @endif
                                </div>

                                <div class="mb-0">
                                    <label class="form-label fw-semibold">Favicon</label>
                                    <input type="file" name="favicon" class="form-control mb-2" accept="image/*">
                                    <small class="text-muted d-block mb-2">ICO, PNG or JPEG. Size: 16x16 or 32x32 pixels.</small>
                                    @if(!empty($settings['favicon']))
                                        <div class="p-2 border rounded bg-light d-inline-block">
                                            <img src="{{ asset('storage/' . $settings['favicon']) }}" alt="Favicon" style="height:32px; width:32px; object-fit:contain;">
                                        </div>
                                    @else
                                        <div class="text-muted small border p-3 text-center rounded bg-light">
                                            <i class="fa-regular fa-image fa-2x mb-1 d-block text-secondary"></i> No favicon uploaded
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Tab 2: System Branding --}}
                    <div class="tab-pane fade" id="system-brand" role="tabpanel" aria-labelledby="system-brand-tab">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">System Title</label>
                                    <input type="text" name="system_title" class="form-control" value="{{ old('system_title', $settings['system_title'] ?? '') }}" placeholder="e.g. Hospital ERP / System Header title">
                                    <small class="text-muted">Displayed in the header and system layouts.</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Browser Tab Title</label>
                                    <input type="text" name="browser_tab_title" class="form-control" value="{{ old('browser_tab_title', $settings['browser_tab_title'] ?? '') }}" placeholder="e.g. City Hospital — HMS">
                                    <small class="text-muted">Configures the browser tab suffix.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Login Page Title</label>
                                    <input type="text" name="login_page_title" class="form-control" value="{{ old('login_page_title', $settings['login_page_title'] ?? '') }}" placeholder="e.g. Welcome back 👋">
                                    <small class="text-muted">Greeting heading displayed on the user login form.</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Dashboard Header Text</label>
                                    <textarea name="dashboard_header_text" class="form-control" rows="3" placeholder="Custom message/announcement displayed in greeting area...">{{ old('dashboard_header_text', $settings['dashboard_header_text'] ?? '') }}</textarea>
                                    <small class="text-muted">Will override the default welcome overview header text.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Tab 3: Print Settings --}}
                    <div class="tab-pane fade" id="print-settings" role="tabpanel" aria-labelledby="print-settings-tab">
                        <div class="row g-4">
                            <!-- Left: Print Toggles & Disclaimer -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-sliders text-danger me-1"></i> Page Element Controls</h6>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="print_show_logo" id="print_show_logo" value="1" {{ ($settings['print_show_logo'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="print_show_logo">Include Hospital Logo in printable headers</label>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="print_show_name" id="print_show_name" value="1" {{ ($settings['print_show_name'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="print_show_name">Include Hospital Name in printable headers</label>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="print_show_address" id="print_show_address" value="1" {{ ($settings['print_show_address'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="print_show_address">Include Address details in printable headers</label>
                                </div>
                                
                                <div class="form-check form-switch mb-4">
                                    <input class="form-check-input" type="checkbox" role="switch" name="print_show_contact" id="print_show_contact" value="1" {{ ($settings['print_show_contact'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="print_show_contact">Include Phone, Email, and Website in printable headers</label>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold"><i class="fa-solid fa-file-lines me-1 text-danger"></i> Default Paper Size</label>
                                        <select name="print_paper_size" class="form-select">
                                            <option value="A4" {{ ($settings['print_paper_size'] ?? 'A4') == 'A4' ? 'selected' : '' }}>A4 (Standard 210 x 297 mm)</option>
                                            <option value="A5" {{ ($settings['print_paper_size'] ?? 'A4') == 'A5' ? 'selected' : '' }}>A5 (Half A4 148 x 210 mm)</option>
                                            <option value="A6" {{ ($settings['print_paper_size'] ?? 'A4') == 'A6' ? 'selected' : '' }}>A6 (Quarter A4 105 x 148 mm)</option>
                                            <option value="Letter" {{ ($settings['print_paper_size'] ?? 'A4') == 'Letter' ? 'selected' : '' }}>Letter (8.5 x 11 in)</option>
                                            <option value="Legal" {{ ($settings['print_paper_size'] ?? 'A4') == 'Legal' ? 'selected' : '' }}>Legal (8.5 x 14 in)</option>
                                        </select>
                                        <small class="text-muted">Document print layout automatically formats according to the selected paper size.</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold"><i class="fa-solid fa-arrows-rotate me-1 text-danger"></i> Default Orientation</label>
                                        <select name="print_orientation" class="form-select">
                                            <option value="portrait" {{ ($settings['print_orientation'] ?? 'portrait') == 'portrait' ? 'selected' : '' }}>Portrait</option>
                                            <option value="landscape" {{ ($settings['print_orientation'] ?? 'portrait') == 'landscape' ? 'selected' : '' }}>Landscape</option>
                                        </select>
                                        <small class="text-muted">Default orientation for printed slips and documents.</small>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold"><i class="fa-solid fa-rotate me-1 text-danger"></i> Appointment Slip Print Rotation</label>
                                        <select name="apt_print_rotation" class="form-select">
                                            <option value="0"   {{ ($settings['apt_print_rotation'] ?? '0') == '0'   ? 'selected' : '' }}>Normal (No Rotation)</option>
                                            <option value="90"  {{ ($settings['apt_print_rotation'] ?? '0') == '90'  ? 'selected' : '' }}>Rotate 90° Clockwise</option>
                                            <option value="270" {{ ($settings['apt_print_rotation'] ?? '0') == '270' ? 'selected' : '' }}>Rotate 90° Counter-Clockwise</option>
                                            <option value="180" {{ ($settings['apt_print_rotation'] ?? '0') == '180' ? 'selected' : '' }}>Rotate 180°</option>
                                        </select>
                                        <small class="text-muted">Rotates only the Appointment Slip print output. Paper size and orientation remain unchanged.</small>
                                    </div>
                                </div>

                                <div class="mb-0">
                                    <label class="form-label fw-semibold">Disclaimer Text</label>
                                    <textarea name="print_disclaimer" class="form-control" rows="4" placeholder="Standard invoice/report disclaimer printed at the bottom of sheets...">{{ old('print_disclaimer', $settings['print_disclaimer'] ?? '') }}</textarea>
                                    <small class="text-muted">Printed inside receipts, invoices, prescriptions, and lab sheets.</small>
                                </div>
                            </div>
                            
                            <!-- Right: Custom Header/Footer Blocks -->
                            <div class="col-md-6 border-start ps-md-4">
                                <h6 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-align-left text-danger me-1"></i> Custom Headers & Footers</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Custom Print Header (Text)</label>
                                    <textarea name="print_header_text" class="form-control" rows="3" placeholder="e.g. ISO 9001:2015 Certified | Cardiology Excellence Center">{{ old('print_header_text', $settings['print_header_text'] ?? '') }}</textarea>
                                    <small class="text-muted">Additional text displayed directly below the main branding header block.</small>
                                </div>

                                <div class="mb-0">
                                    <label class="form-label fw-semibold">Custom Print Footer (Text)</label>
                                    <textarea name="print_footer_text" class="form-control" rows="3" placeholder="e.g. This is a computer-generated document and does not require a physical signature.">{{ old('print_footer_text', $settings['print_footer_text'] ?? '') }}</textarea>
                                    <small class="text-muted">Custom notes printed in the footer section.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
            
            <div class="card-footer bg-white border-top-0 d-flex gap-2 pb-4 px-4">
                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.hospital_settings.edit'))
                <button type="submit" class="btn btn-danger-custom shadow-sm px-4">
                    <i class="fa-solid fa-floppy-disk me-2"></i> Save Hospital Settings
                </button>
                @endif
                <a href="{{ route('root_admin.dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>

    </form>
</div>
@endsection
