@php
    $disclaimer    = \App\Models\Setting::get('print_disclaimer');
    $customFooter  = \App\Models\Setting::get('print_footer_text');
    $sysTitle      = \App\Models\Setting::get('system_title', 'HMS');
    $printedByName = auth()->check() ? auth()->user()->name : 'Guest';
    $printedByRole = auth()->check() ? ucwords(str_replace('_', ' ', auth()->user()->role)) : '';
    $printedOn     = now()->format('F d, Y – h:i A');
    $themeAccent   = \App\Models\Setting::get('theme_accent_red', '#10b981');
@endphp
<div class="print-footer mt-4 pt-3 border-top">
    @if($disclaimer)
        <div class="footer-disclaimer">
            <strong>Disclaimer:</strong> {{ $disclaimer }}
        </div>
    @endif
    @if($customFooter)
        <div class="footer-custom">{{ $customFooter }}</div>
    @endif
    <div class="footer-meta">
        <span class="footer-system">{{ $sysTitle }}</span>
        <span class="footer-spacer">&middot;</span>
        <span class="footer-printed-by">
            <strong>Printed By:</strong> {{ $printedByName }}{{ $printedByRole ? ' (' . $printedByRole . ')' : '' }}
        </span>
        <span class="footer-spacer">&middot;</span>
        <span class="footer-printed">Printed On: {{ $printedOn }}</span>
        <span class="footer-spacer">&middot;</span>
        <span class="footer-confidential">CONFIDENTIAL &mdash; For authorised personnel only</span>
    </div>
</div>
<style>
.print-footer { text-align: center; color: #777; font-size: .75rem; }
.footer-disclaimer { margin-bottom: .35rem; font-style: italic; color: #666; font-size: .73rem; }
.footer-custom { margin-bottom: .35rem; font-size: .75rem; }
.footer-meta { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: .3rem .6rem; }
.footer-spacer { color: #aaa; }
.footer-printed-by { color: #555; }
.footer-confidential { font-weight: 600; color: {{ $themeAccent }}; }
@media print {
    .footer-confidential { color: {{ $themeAccent }} !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .print-footer { page-break-inside: avoid; }
}
</style>