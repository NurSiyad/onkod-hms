@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-shoe-prints text-danger me-2"></i> Footer Settings
            </h2>
            <small class="text-muted">Manage system developer credentials, contact information, and useful links</small>
        </div>
        <a href="{{ route('root_admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-start border-4 border-success">
            <i class="fa-solid fa-circle-check me-2 text-success animate__animated animate__bounceIn"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('root_admin.footer.update') }}" method="POST" id="footerSettingsForm">
        @csrf

        <div class="row g-4">

            {{-- Left column: General developer info --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom fw-bold text-dark">
                        <i class="fa-solid fa-code text-danger me-2"></i> Developer & Company Info
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Developer Name</label>
                                <input type="text" name="footer_dev_name" id="footer_dev_name" class="form-control"
                                       value="{{ old('footer_dev_name', $settings['footer_dev_name'] ?? '') }}"
                                       placeholder="e.g. John Doe">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Company Name</label>
                                <input type="text" name="footer_company_name" id="footer_company_name" class="form-control"
                                       value="{{ old('footer_company_name', $settings['footer_company_name'] ?? '') }}"
                                       placeholder="e.g. Antigravity Systems Inc.">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Website URL</label>
                            <input type="url" name="footer_dev_website" id="footer_dev_website" class="form-control"
                                   value="{{ old('footer_dev_website', $settings['footer_dev_website'] ?? '') }}"
                                   placeholder="https://example.com">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <input type="tel" name="footer_dev_phone" id="footer_dev_phone" class="form-control @error('footer_dev_phone') is-invalid @enderror"
                                       value="{{ old('footer_dev_phone', $settings['footer_dev_phone'] ?? '') }}"
                                       placeholder="+1 (555) 019-9922"
                                       pattern="[0-9+\-\s\(\)]+"
                                       title="Please enter a valid telephone number without letters.">
                                @error('footer_dev_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address</label>
                                <input type="email" name="footer_dev_email" id="footer_dev_email" class="form-control"
                                       value="{{ old('footer_dev_email', $settings['footer_dev_email'] ?? '') }}"
                                       placeholder="dev@example.com">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Address / Location</label>
                            <input type="text" name="footer_dev_address" id="footer_dev_address" class="form-control"
                                   value="{{ old('footer_dev_address', $settings['footer_dev_address'] ?? '') }}"
                                   placeholder="Silicon Valley, CA, USA">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Copyright Text</label>
                            <input type="text" name="footer_copyright" id="footer_copyright" class="form-control"
                                   value="{{ old('footer_copyright', $settings['footer_copyright'] ?? '') }}"
                                   placeholder="e.g. © 2026 HMS. All rights reserved.">
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Custom Footer Notes</label>
                            <textarea name="footer_notes" id="footer_notes" class="form-control" rows="3"
                                      placeholder="A short disclaimer, system version, or greeting message...">{{ old('footer_notes', $settings['footer_notes'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right column: Links manager --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom fw-bold text-dark d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-link text-primary me-2"></i> Useful Footer Links</span>
                        <button type="button" class="btn btn-xs btn-primary" id="add-link-btn">
                            <i class="fa-solid fa-plus me-1"></i> Add Link
                        </button>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Configure useful external or internal links (e.g. support site, manuals, contact forms) displayed in the footer.</p>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="links-table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 25%;">Link Label</th>
                                        <th style="width: 45%;">URL</th>
                                        <th style="width: 20%;">Icon Class</th>
                                        <th style="width: 10%;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="links-container">
                                    @forelse($footerLinks as $index => $link)
                                        <tr class="link-row">
                                            <td>
                                                <input type="text" name="link_labels[]" class="form-control form-control-sm link-label-input" value="{{ $link['label'] ?? '' }}" placeholder="Support" required>
                                            </td>
                                            <td>
                                                <input type="url" name="link_urls[]" class="form-control form-control-sm link-url-input" value="{{ $link['url'] ?? '' }}" placeholder="https://..." required>
                                            </td>
                                            <td>
                                                <input type="text" name="link_icons[]" class="form-control form-control-sm link-icon-input" value="{{ $link['icon'] ?? 'fa-link' }}" placeholder="fa-question-circle">
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-link text-danger p-0 delete-row-btn">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="no-links-row">
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                <i class="fa-solid fa-circle-info fa-2x mb-2 text-secondary"></i>
                                                <p class="mb-0 small">No useful links configured yet.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Preview --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm border-start border-4 border-primary">
                    <div class="card-header bg-white border-bottom fw-bold text-dark">
                        <i class="fa-solid fa-eye text-primary me-2"></i> Live Footer Preview
                    </div>
                    <div class="card-body bg-light">
                        <div class="p-3 bg-dark text-white rounded shadow-sm" style="min-height: 100px;">
                            <div class="row small py-2">
                                {{-- Column 1: Developer Info --}}
                                <div class="col-md-6 mb-3 mb-md-0 border-end border-secondary">
                                    <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-code me-2 text-primary"></i>Developer & Company Information</h6>
                                    <p class="mb-1 text-white fw-semibold">
                                        Developer: <span id="preview-dev-name">{{ $settings['footer_dev_name'] ?? 'Not Configured' }}</span>
                                    </p>
                                    <p class="mb-1 text-white fw-semibold">
                                        Company: <span id="preview-company-name">{{ $settings['footer_company_name'] ?? 'Not Configured' }}</span>
                                    </p>
                                    <p class="mb-1 text-white-50" id="preview-dev-address-container">
                                        <i class="fa-solid fa-map-pin me-2 text-primary"></i>Address: <span id="preview-dev-address">{{ $settings['footer_dev_address'] ?? '' }}</span>
                                    </p>
                                    <p class="mb-1 text-white-50" id="preview-dev-contact">
                                        <span id="preview-dev-phone-container"><i class="fa-solid fa-phone me-2 text-primary"></i>Phone: <span id="preview-dev-phone">{{ $settings['footer_dev_phone'] ?? '' }}</span> | </span>
                                        <span id="preview-dev-email-container"><i class="fa-solid fa-envelope me-2 text-primary"></i>Email: <span id="preview-dev-email">{{ $settings['footer_dev_email'] ?? '' }}</span></span>
                                    </p>
                                    <p class="mb-0" id="preview-dev-website-container">
                                        <i class="fa-solid fa-globe me-2 text-primary"></i>Website: 
                                        <a href="#" id="preview-dev-website" target="_blank" class="text-info text-decoration-none hover-underline fw-bold">{{ $settings['footer_dev_website'] ?? '' }}</a>
                                    </p>
                                </div>

                                {{-- Column 2: Useful Links & Custom Notes --}}
                                <div class="col-md-6">
                                    <h6 class="text-white fw-bold mb-3"><i class="fa-solid fa-link me-2 text-warning"></i>Useful Links</h6>
                                    <div class="d-flex flex-wrap gap-2 mb-3" id="preview-links">
                                        {{-- Will be populated by JS --}}
                                    </div>
                                    <p class="mb-0 text-white-50 font-monospace" id="preview-notes" style="font-size: 11px; white-space: pre-line;">{{ $settings['footer_notes'] ?? '' }}</p>
                                </div>
                            </div>
                            <div class="border-top border-secondary mt-3 pt-3 text-center text-white-50" style="font-size: 11px;" id="preview-copyright">
                                {{ $settings['footer_copyright'] ?? '© ' . date('Y') . ' Hospital Management System.' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-3 d-flex justify-content-end gap-2">
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.footer_settings.edit'))
                        <button type="submit" class="btn btn-danger-custom px-4">
                            <i class="fa-solid fa-circle-check me-2"></i> Save Footer Settings
                        </button>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addLinkBtn = document.getElementById('add-link-btn');
    const container = document.getElementById('links-container');
    const noLinksRow = document.getElementById('no-links-row');

    // Add a new link row
    addLinkBtn.addEventListener('click', function() {
        if (noLinksRow) {
            noLinksRow.remove();
        }

        const row = document.createElement('tr');
        row.className = 'link-row animate__animated animate__fadeInUp';
        row.style.animationDuration = '0.3s';
        row.innerHTML = `
            <td>
                <input type="text" name="link_labels[]" class="form-control form-control-sm link-label-input" placeholder="Support" required>
            </td>
            <td>
                <input type="url" name="link_urls[]" class="form-control form-control-sm link-url-input" placeholder="https://..." required>
            </td>
            <td>
                <input type="text" name="link_icons[]" class="form-control form-control-sm link-icon-input" value="fa-link" placeholder="fa-question-circle">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0 delete-row-btn">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        `;
        container.appendChild(row);
        
        // Add change listeners to new inputs
        row.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', updatePreview);
        });

        // Delete button listener
        row.querySelector('.delete-row-btn').addEventListener('click', function() {
            row.remove();
            checkEmpty();
            updatePreview();
        });

        updatePreview();
    });

    // Delete existing rows
    container.addEventListener('click', function(e) {
        const deleteBtn = e.target.closest('.delete-row-btn');
        if (deleteBtn) {
            const row = deleteBtn.closest('.link-row');
            if (row) {
                row.remove();
                checkEmpty();
                updatePreview();
            }
        }
    });

    function checkEmpty() {
        if (container.querySelectorAll('.link-row').length === 0) {
            container.innerHTML = `
                <tr id="no-links-row">
                    <td colspan="4" class="text-center py-4 text-muted">
                        <i class="fa-solid fa-circle-info fa-2x mb-2 text-secondary"></i>
                        <p class="mb-0 small">No useful links configured yet.</p>
                    </td>
                </tr>
            `;
        }
    }

    // Input listeners for preview
    const inputs = [
        { id: 'footer_dev_name', targetId: 'preview-dev-name', fallback: 'Not Configured' },
        { id: 'footer_company_name', targetId: 'preview-company-name', fallback: 'Not Configured' },
        { id: 'footer_dev_phone', targetId: 'preview-dev-phone', containerId: 'preview-dev-phone-container' },
        { id: 'footer_dev_email', targetId: 'preview-dev-email', containerId: 'preview-dev-email-container' },
        { id: 'footer_dev_address', targetId: 'preview-dev-address', containerId: 'preview-dev-address-container' },
        { id: 'footer_notes', targetId: 'preview-notes' },
        { id: 'footer_copyright', targetId: 'preview-copyright', fallback: '© ' + new Date().getFullYear() + ' Hospital Management System.' }
    ];

    inputs.forEach(item => {
        const el = document.getElementById(item.id);
        if (el) {
            el.addEventListener('input', updatePreview);
        }
    });

    const webInput = document.getElementById('footer_dev_website');
    if (webInput) {
        webInput.addEventListener('input', function() {
            const val = this.value.trim();
            const previewWebsite = document.getElementById('preview-dev-website');
            const websiteContainer = document.getElementById('preview-dev-website-container');
            
            if (previewWebsite) {
                previewWebsite.href = val || '#';
                previewWebsite.textContent = val || '';
            }
            if (websiteContainer) {
                websiteContainer.style.display = val ? '' : 'none';
            }
        });
    }

    function escapeHTML(str) {
        return str.replace(/&/g, '&amp;')
                  .replace(/</g, '&lt;')
                  .replace(/>/g, '&gt;')
                  .replace(/"/g, '&quot;')
                  .replace(/'/g, '&#039;');
    }

    function makeLinksClickableJS(text) {
        if (!text) return '';
        const pattern = /(?<!@)\b(?:https?:\/\/|www\.)[a-zA-Z0-9\-\.]+\.[a-zA-Z]{2,6}(?:\/[^\s]*)?|(?<!@)\b[a-zA-Z0-9\-\.]+\.(?:com|net|org|io|co|info|solutions|xyz|me)(?:\/[^\s]*)?\b/gi;
        return text.replace(pattern, function(url) {
            let urlClean = url.replace(/[.,;:!?()]+$/, '');
            let trailing = url.substring(urlClean.length);
            let href = urlClean;
            if (!/^https?:\/\//i.test(href)) {
                href = 'http://' + href;
            }
            return '<a href="' + escapeHTML(href) + '" target="_blank" class="text-info text-decoration-underline fw-bold">' + escapeHTML(urlClean) + '</a>' + trailing;
        });
    }

    // Live preview generator
    function updatePreview() {
        inputs.forEach(item => {
            const el = document.getElementById(item.id);
            const target = document.getElementById(item.targetId);
            if (el && target) {
                const val = el.value.trim();
                const textToShow = val || item.fallback || '';
                if (item.id === 'footer_copyright' || item.id === 'footer_notes' || item.id === 'footer_dev_name' || item.id === 'footer_company_name' || item.id === 'footer_dev_address') {
                    target.innerHTML = makeLinksClickableJS(textToShow);
                } else {
                    target.textContent = textToShow;
                }
                
                // Show/hide containers if values are empty
                if (item.containerId) {
                    const containerEl = document.getElementById(item.containerId);
                    if (containerEl) {
                        containerEl.style.display = val ? '' : 'none';
                    }
                }
            }
        });

        // Render Links Preview
        const previewLinks = document.getElementById('preview-links');
        previewLinks.innerHTML = '';
        const rows = container.querySelectorAll('.link-row');
        rows.forEach(row => {
            const label = row.querySelector('.link-label-input').value.trim();
            const url = row.querySelector('.link-url-input').value.trim();
            const icon = row.querySelector('.link-icon-input').value.trim() || 'fa-link';

            if (label && url) {
                const badge = document.createElement('a');
                badge.href = url;
                badge.target = '_blank';
                badge.className = 'badge bg-secondary text-white text-decoration-none py-1.5 px-2.5';
                badge.innerHTML = `<i class="fa-solid ${icon} me-1" style="font-size: 10px;"></i> ${label}`;
                previewLinks.appendChild(badge);
            }
        });
    }

    // Attach listeners to initial rows
    document.querySelectorAll('.link-label-input, .link-url-input, .link-icon-input').forEach(input => {
        input.addEventListener('input', updatePreview);
    });

    // Run preview once on load
    updatePreview();
    
    // Explicit trigger for website preview on load
    if (webInput) {
        webInput.dispatchEvent(new Event('input'));
    }
});
</script>
@endsection
