@if(($allowGuest ?? false) || auth()->check())
@php
    $bpEnabled = (string) \App\Models\Setting::get('browser_protection_enabled', '0') === '1';
    $bpRightClick = $bpEnabled && (string) \App\Models\Setting::get('browser_protection_disable_right_click', '0') === '1';
    $bpDevTools = $bpEnabled && (string) \App\Models\Setting::get('browser_protection_block_devtools_keys', '0') === '1';
    $bpViewSource = $bpEnabled && (string) \App\Models\Setting::get('browser_protection_block_view_source', '0') === '1';
    $bpSavePage = $bpEnabled && (string) \App\Models\Setting::get('browser_protection_block_save_page', '0') === '1';
    $bpPrintShortcut = $bpEnabled && (string) \App\Models\Setting::get('browser_protection_block_print_shortcut', '0') === '1';
    $bpHasKeyRules = $bpDevTools || $bpViewSource || $bpSavePage || $bpPrintShortcut;
@endphp
@if($bpEnabled && ($bpRightClick || $bpHasKeyRules))
<script>
(function () {
    if (window.__hmsBrowserProtectionBound) {
        return;
    }
    window.__hmsBrowserProtectionBound = true;

    @if($bpRightClick)
    document.addEventListener('contextmenu', function (e) {
        var target = e.target;
        if (target && (target.isContentEditable || (typeof target.closest === 'function' && target.closest('input, textarea, select, [contenteditable="true"], [contenteditable=""]')))) {
            return;
        }
        e.preventDefault();
    });
    @endif

    @if($bpHasKeyRules)
    document.addEventListener('keydown', function (e) {
        if (!e || typeof e.key !== 'string') {
            return;
        }

        // Preserve AltGr characters on international keyboard layouts
        if (typeof e.getModifierState === 'function' && e.getModifierState('AltGraph')) {
            return;
        }

        var key = e.key;
        var lower = key.toLowerCase();

        // Always allow essential navigation, editing, and search keys
        if (
            key === 'Tab' || key === 'Enter' || key === 'Escape' || key === ' ' ||
            key === 'ArrowUp' || key === 'ArrowDown' || key === 'ArrowLeft' || key === 'ArrowRight' ||
            key === 'Home' || key === 'End' || key === 'PageUp' || key === 'PageDown'
        ) {
            return;
        }

        if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey &&
            (lower === 'c' || lower === 'v' || lower === 'x' || lower === 'a' || lower === 'f')) {
            return;
        }

        var blocked = false;

        @if($bpDevTools)
        if (
            key === 'F12' ||
            (e.ctrlKey && e.shiftKey && !e.altKey && !e.metaKey && (lower === 'i' || lower === 'j' || lower === 'c')) ||
            (e.metaKey && e.altKey && !e.ctrlKey && (lower === 'i' || lower === 'j' || lower === 'c'))
        ) {
            blocked = true;
        }
        @endif

        @if($bpViewSource)
        if (
            ((e.ctrlKey && !e.altKey && !e.shiftKey && !e.metaKey) || (e.metaKey && !e.ctrlKey && !e.shiftKey)) &&
            lower === 'u'
        ) {
            blocked = true;
        }
        @endif

        @if($bpSavePage)
        if (
            ((e.ctrlKey && !e.altKey && !e.shiftKey && !e.metaKey) || (e.metaKey && !e.ctrlKey && !e.altKey && !e.shiftKey)) &&
            lower === 's'
        ) {
            blocked = true;
        }
        @endif

        @if($bpPrintShortcut)
        if (
            ((e.ctrlKey && !e.altKey && !e.shiftKey && !e.metaKey) || (e.metaKey && !e.ctrlKey && !e.altKey && !e.shiftKey)) &&
            lower === 'p'
        ) {
            blocked = true;
        }
        @endif

        if (blocked) {
            e.preventDefault();
        }
    });
    @endif
})();
</script>
@endif
@endif
