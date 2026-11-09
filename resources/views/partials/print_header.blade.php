@php
    $printLogo         = \App\Models\Setting::get('print_show_logo', '1') == '1';
    $printName         = \App\Models\Setting::get('print_show_name', '1') == '1';
    $printAddress      = \App\Models\Setting::get('print_show_address', '1') == '1';
    $printContact      = \App\Models\Setting::get('print_show_contact', '1') == '1';
    $logo              = \App\Models\Setting::get('hospital_logo');
    $name              = \App\Models\Setting::get('hospital_name', 'Hospital Management System');
    $address           = \App\Models\Setting::get('hospital_address');
    $phone             = \App\Models\Setting::get('hospital_phone');
    $email             = \App\Models\Setting::get('hospital_email');
    $website           = \App\Models\Setting::get('hospital_website');
    $customHeader      = \App\Models\Setting::get('print_header_text');
    $reportDate        = isset($reportDate) ? $reportDate : now()->format('F d, Y  H:i');
    $themeAccent       = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $themePrimaryDark  = \App\Models\Setting::get('theme_primary_dark', '#0f2027');
    $themePrimaryLight = \App\Models\Setting::get('theme_primary_light', '#18725a');
@endphp
<div class="report-header print-header-wrapper">
    <div class="header-accent-bar"></div>
    <div class="header-body">
        <div class="header-hospital">
            <div class="header-logo-wrap">
                @if($printLogo && $logo)
                    <img src="{{ asset('storage/' . $logo) }}" alt="Hospital Logo" class="header-logo-img" style="max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block;">
                @else
                    <div class="header-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                @endif
            </div>
            <div class="header-info">
                @if($printName)
                    <h2 class="header-hospital-name">{{ $name }}</h2>
                @endif
                @if($printAddress && $address)
                    <p class="header-detail"><i class="fa-solid fa-location-dot me-1"></i>{{ $address }}</p>
                @endif
                @if($printContact)
                    <p class="header-detail">
                        @if($phone)<span><i class="fa-solid fa-phone me-1"></i>{{ $phone }}</span>@endif
                        @if($email)<span class="ms-2"><i class="fa-solid fa-envelope me-1"></i>{{ $email }}</span>@endif
                        @if($website)<span class="ms-2"><i class="fa-solid fa-globe me-1"></i>{{ $website }}</span>@endif
                    </p>
                @endif
            </div>
        </div>
        <div class="header-report-meta">
            <div class="header-report-badge">{{ $title ?? 'REPORT' }}</div>
            <div class="header-report-date"><i class="fa-regular fa-calendar me-1"></i>{{ $reportDate }}</div>
            @if(isset($subtitle))
                <div class="header-report-subtitle">{!! nl2br(e($subtitle)) !!}</div>
            @endif
        </div>
    </div>
    @if($customHeader)
        <div class="header-custom-text">{!! nl2br(e($customHeader)) !!}</div>
    @endif
    <div class="header-divider"></div>
</div>
<style>
.report-header { margin-bottom: 1.25rem; }
.header-accent-bar { height: 4px; background: linear-gradient(90deg, {{ $themeAccent }} 0%, {{ $themePrimaryLight }} 50%, {{ $themeAccent }} 100%); border-radius: 2px; margin-bottom: 0.85rem; }
.header-body { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; }
.header-hospital { display: flex; align-items: center; gap: .85rem; flex: 1; min-width: 0; }
.header-logo-wrap { flex-shrink: 0; max-height: 48px; max-width: 120px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.header-logo-img { max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; }
.header-logo-fallback { font-size: 2.4rem; color: {{ $themeAccent }}; line-height: 1; }
.header-info { flex: 1; min-width: 0; }
.header-hospital-name { font-size: 1.25rem; font-weight: 700; color: {{ $themePrimaryDark }}; margin: 0 0 .2rem 0; line-height: 1.2; }
.header-detail { font-size: .8rem; color: #374151; margin: .15rem 0 0 0; line-height: 1.35; }
.header-report-meta { text-align: right; flex-shrink: 0; max-width: 250px; }
.header-report-badge { display: inline-block; background: {{ $themeAccent }}; color: #fff; font-weight: 700; font-size: .85rem; letter-spacing: .06em; padding: .32rem .85rem; border-radius: 4px; text-transform: uppercase; margin-bottom: .35rem; }
.header-report-date { font-size: .8rem; color: #4b5563; margin-bottom: .25rem; }
.header-report-subtitle { font-size: .78rem; color: #4b5563; line-height: 1.35; }
.header-custom-text { margin-top: .5rem; padding: .4rem .75rem; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 4px; font-size: .82rem; text-align: center; color: #374151; }
.header-divider { height: 2px; background: linear-gradient(90deg, {{ $themeAccent }} 0%, #e9ecef 100%); margin-top: .75rem; border-radius: 1px; }
@media print {
    .header-accent-bar, .header-report-badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; background-color: {{ $themeAccent }} !important; }
    .header-divider { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .header-hospital-name { color: #000 !important; }
    .header-detail, .header-report-date { color: #333 !important; }
    .header-logo-img { max-height: 48px !important; max-width: 120px !important; }
}
</style>