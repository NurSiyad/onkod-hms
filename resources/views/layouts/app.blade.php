<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $browserTabTitle  = \App\Models\Setting::get('browser_tab_title');
        $systemTitle      = \App\Models\Setting::get('system_title');
        $hospitalName     = \App\Models\Setting::get('hospital_name', config('app.name', 'HMS'));
        $faviconPath      = \App\Models\Setting::get('favicon');
        $hospitalLogo     = \App\Models\Setting::get('hospital_logo');
        // Normalise paper size value from settings: A4 (default), A5, Letter, Legal
        $printPaperSize   = \App\Models\Setting::get('print_paper_size', 'A4');
        $validSizes       = ['A4', 'A5', 'A6', 'Letter', 'Legal'];
        if (!in_array($printPaperSize, $validSizes)) {
            $printPaperSize = 'A4';
        }
        // Determine portrait dimensions for font-size scaling on smaller paper
        $isSmallPaper  = in_array($printPaperSize, ['A5', 'A6']);
        $printFontSize = $isSmallPaper ? '11px' : '12.5px';

        $logoBase64 = '';
        if ($hospitalLogo && file_exists(storage_path('app/public/' . $hospitalLogo))) {
            $logoData = @file_get_contents(storage_path('app/public/' . $hospitalLogo));
            if ($logoData) {
                $logoBase64 = 'data:image/' . pathinfo($hospitalLogo, PATHINFO_EXTENSION) . ';base64,' . base64_encode($logoData);
            }
        }
        $devText = \App\Models\Setting::get('footer_dev_name');
    @endphp

    <title>{{ $browserTabTitle ?: ($hospitalName . ' — HMS') }}</title>

    <!-- Favicon -->
    @if($faviconPath)
        <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . $faviconPath) }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif

    <!-- Instant Theme Apply (prevents flash of wrong theme) -->
    <script>
        (function() {
            var savedTheme = localStorage.getItem('hms_theme') || '{{ auth()->check() ? auth()->user()->theme : "light" }}';
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>

    <!-- Fonts -->
    <link href="{{ asset('assets/fonts/nunito.css') }}" rel="stylesheet">

    <!-- Styles -->
    <link href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.min.css') }}">
    
    <!-- DataTables & SweetAlert2 -->
    <link rel="stylesheet" href="{{ asset('assets/datatables/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables/css/responsive.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables/css/buttons.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/sweetalert2.min.css') }}">
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/select2-bootstrap-5-theme.min.css') }}">
    <style>
        :root {
            --primary-dark: {{ \App\Models\Setting::get('theme_primary_dark', '#0f2027') }};
            --primary-blue: {{ \App\Models\Setting::get('theme_primary_blue', '#203a43') }};
            --primary-light: {{ \App\Models\Setting::get('theme_primary_light', '#2c5364') }};
            --accent-red: {{ \App\Models\Setting::get('theme_accent_red', '#d32f2f') }};
            --text-white: #ffffff;
            --bg-light: #f4f6f9;
            /* Mobile navbar height — Bootstrap navbar-expand-md default = 56px.
               Used to offset the mobile sidebar so it starts below the navbar. */
            --navbar-height: 56px;
            /* Dark Mode variables */
            --dm-bg: #111827;
            --dm-surface: #1f2937;
            --dm-surface2: #2d3748;
            --dm-border: #374151;
            --dm-text: #f9fafb;
            --dm-text-muted: #9ca3af;
            --dm-sidebar: #1a2332;
        }
        body {
            background-color: var(--bg-light);
            font-family: 'Nunito', sans-serif;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        /* ========================================
           DRILL-DOWN TABLE ROW INTERACTIONS
        ======================================== */
        tr.clickable-row {
            transition: background-color 0.12s ease-in-out, box-shadow 0.12s ease-in-out;
        }
        tr.clickable-row:hover {
            background-color: rgba(211, 47, 47, 0.055) !important;
            box-shadow: inset 3px 0 0 var(--accent-red, #d32f2f);
        }
        tr.clickable-row td a {
            transition: color 0.15s ease;
        }
        tr.clickable-row:hover td a {
            color: var(--accent-red, #d32f2f) !important;
        }

        /* ========================================
           DARK MODE STYLES
        ======================================== */
        [data-theme="dark"] body {
            background-color: var(--dm-bg) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .bg-white,
        [data-theme="dark"] .card {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .card-header,
        [data-theme="dark"] .card-footer {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] #sidebarMenu {
            background-color: var(--dm-sidebar) !important;
        }
        [data-theme="dark"] .nav-link.text-dark {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] .nav-link.text-dark:hover,
        [data-theme="dark"] .nav-link.active.text-danger.fw-bold {
            color: #f87171 !important;
        }
        [data-theme="dark"] h1, [data-theme="dark"] h2,
        [data-theme="dark"] h3, [data-theme="dark"] h4,
        [data-theme="dark"] h5, [data-theme="dark"] h6 {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .text-dark,
        [data-theme="dark"] .text-black,
        [data-theme="dark"] .text-body,
        [data-theme="dark"] label,
        [data-theme="dark"] .form-label,
        [data-theme="dark"] strong {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .text-muted,
        [data-theme="dark"] .text-secondary,
        [data-theme="dark"] .text-black-50 {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] .fw-semibold {
            color: var(--dm-text);
        }
        
        /* Bootstrap Status Badges overrides */
        [data-theme="dark"] .badge.bg-success,
        [data-theme="dark"] .bg-success:not(.progress-bar) {
            background-color: #065f46 !important;
            color: #34d399 !important;
        }
        [data-theme="dark"] .badge.bg-danger,
        [data-theme="dark"] .bg-danger {
            background-color: #7f1d1d !important;
            color: #f87171 !important;
        }
        [data-theme="dark"] .badge.bg-warning,
        [data-theme="dark"] .bg-warning {
            background-color: #78350f !important;
            color: #fbbf24 !important;
        }
        [data-theme="dark"] .badge.bg-info,
        [data-theme="dark"] .bg-info {
            background-color: #0c4a6e !important;
            color: #38bdf8 !important;
        }
        [data-theme="dark"] .badge.bg-primary,
        [data-theme="dark"] .bg-primary {
            background-color: #1e3a8a !important;
            color: #60a5fa !important;
        }
        [data-theme="dark"] .badge.bg-secondary,
        [data-theme="dark"] .bg-secondary {
            background-color: #374151 !important;
            color: #d1d5db !important;
        }
        
        /* Subtle/Light Status badging custom mappings */
        [data-theme="dark"] .bg-success-subtle,
        [data-theme="dark"] .alert-success {
            background-color: rgba(52, 211, 153, 0.08) !important;
            color: #34d399 !important;
            border-color: rgba(52, 211, 153, 0.2) !important;
        }
        [data-theme="dark"] .bg-danger-subtle,
        [data-theme="dark"] .alert-danger {
            background-color: rgba(248, 113, 113, 0.08) !important;
            color: #f87171 !important;
            border-color: rgba(248, 113, 113, 0.2) !important;
        }
        [data-theme="dark"] .bg-warning-subtle,
        [data-theme="dark"] .alert-warning {
            background-color: rgba(251, 191, 36, 0.08) !important;
            color: #fbbf24 !important;
            border-color: rgba(251, 191, 36, 0.2) !important;
        }
        [data-theme="dark"] .bg-info-subtle,
        [data-theme="dark"] .alert-info {
            background-color: rgba(96, 165, 250, 0.08) !important;
            color: #60a5fa !important;
            border-color: rgba(96, 165, 250, 0.2) !important;
        }
        
        /* Tables & Hover States */
        [data-theme="dark"] .table,
        [data-theme="dark"] .table td,
        [data-theme="dark"] .table th,
        [data-theme="dark"] .table tr,
        [data-theme="dark"] .table tbody,
        [data-theme="dark"] .table thead,
        [data-theme="dark"] .table tfoot {
            color: var(--dm-text) !important;
            border-color: var(--dm-border) !important;
            background-color: transparent !important;
        }
        [data-theme="dark"] .table thead th,
        [data-theme="dark"] .table-light,
        [data-theme="dark"] .table-light th,
        [data-theme="dark"] .table-light td { 
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .table-dark {
            background-color: #111827 !important;
        }
        [data-theme="dark"] .table-hover tbody tr:hover,
        [data-theme="dark"] .table-hover tbody tr:hover td {
            background-color: rgba(255, 255, 255, 0.05) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .table-striped tbody tr:nth-of-type(odd) {
            --bs-table-accent-bg: rgba(255, 255, 255, 0.02) !important;
            color: var(--dm-text) !important;
        }
        /* Force ALL content inside table cells to use dark mode text color */
        /* This fixes hardcoded black text on email, phone, and other fields */
        [data-theme="dark"] .table td *,
        [data-theme="dark"] .table td span,
        [data-theme="dark"] .table td small,
        [data-theme="dark"] .table td p,
        [data-theme="dark"] .table td div:not(.dropdown-menu):not(.btn-group) {
            color: var(--dm-text) !important;
        }
        /* Keep badges their original colors in tables */
        [data-theme="dark"] .table td .badge {
            color: inherit !important;
        }
        /* Keep action buttons their colors */
        [data-theme="dark"] .table td .btn {
            color: inherit !important;
        }
        /* Links inside tables: styled as soft blue for readability */
        [data-theme="dark"] .table a:not(.btn) {
            color: #60a5fa !important;
        }
        [data-theme="dark"] .table a:not(.btn):hover {
            color: #93c5fd !important;
            text-decoration: underline !important;
        }
        /* Text-muted inside tables */
        [data-theme="dark"] .table .text-muted,
        [data-theme="dark"] .table td .text-muted {
            color: var(--dm-text-muted) !important;
        }
        /* Ensure text-dark class inside tables is overridden */
        [data-theme="dark"] .table .text-dark,
        [data-theme="dark"] .table td .text-dark {
            color: var(--dm-text) !important;
        }
        /* DataTables wrapper text */
        [data-theme="dark"] .dataTables_wrapper,
        [data-theme="dark"] .dataTables_info,
        [data-theme="dark"] .dataTables_length,
        [data-theme="dark"] .dataTables_filter label {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .dataTables_filter input,
        [data-theme="dark"] .dataTables_length select {
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .dataTables_paginate .paginate_button:not(.disabled):not(.current) {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .dataTables_paginate .paginate_button.current {
            background: var(--accent-red) !important;
            border-color: var(--accent-red) !important;
            color: #fff !important;
        }
        [data-theme="dark"] .dataTables_paginate .paginate_button:hover:not(.disabled):not(.current) {
            background: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }

        /* Forms & Inputs */
        [data-theme="dark"] .form-control,
        [data-theme="dark"] .form-select,
        [data-theme="dark"] .input-group-text,
        [data-theme="dark"] textarea {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .form-control::placeholder {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] .form-control:focus,
        [data-theme="dark"] .form-select:focus {
            background-color: var(--dm-surface2) !important;
            border-color: var(--accent-red) !important;
            color: var(--dm-text) !important;
            box-shadow: 0 0 0 0.25rem rgba(211, 47, 47, 0.2) !important;
        }
        [data-theme="dark"] .form-control:disabled,
        [data-theme="dark"] .form-control[readonly],
        [data-theme="dark"] .form-select:disabled {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text-muted) !important;
            opacity: 0.7;
        }
        [data-theme="dark"] select option {
            background-color: var(--dm-surface) !important;
            color: var(--dm-text) !important;
        }

        /* Checkboxes & Radios */
        [data-theme="dark"] .form-check-input {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .form-check-input:checked {
            background-color: var(--accent-red) !important;
            border-color: var(--accent-red) !important;
        }
        [data-theme="dark"] .form-check-input:focus {
            border-color: var(--accent-red) !important;
            box-shadow: 0 0 0 0.25rem rgba(211, 47, 47, 0.2) !important;
        }

        /* WebKit Date/Time Picker Icons */
        [data-theme="dark"] input[type="date"]::-webkit-calendar-picker-indicator,
        [data-theme="dark"] input[type="time"]::-webkit-calendar-picker-indicator,
        [data-theme="dark"] input[type="datetime-local"]::-webkit-calendar-picker-indicator {
            filter: invert(1) !important;
        }

        /* File Upload */
        [data-theme="dark"] input[type="file"]::file-selector-button {
            background-color: var(--dm-surface2) !important;
            border: 1px solid var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] input[type="file"]::file-selector-button:hover {
            background-color: var(--dm-surface) !important;
        }

        /* Modals & Popups */
        [data-theme="dark"] .modal-content {
            background-color: var(--dm-surface) !important;
            color: var(--dm-text) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .modal-header,
        [data-theme="dark"] .modal-footer {
            border-color: var(--dm-border) !important;
            background-color: var(--dm-surface2) !important;
        }
        [data-theme="dark"] .modal-header .btn-close {
            filter: invert(1) !important;
        }

        /* Dropdowns */
        [data-theme="dark"] .dropdown-menu {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .dropdown-item {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .dropdown-item:hover {
            background-color: var(--dm-surface2) !important;
        }
        [data-theme="dark"] .dropdown-divider {
            border-color: var(--dm-border) !important;
        }

        /* Alerts & Badges */
        [data-theme="dark"] .alert-light,
        [data-theme="dark"] .bg-light {
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .alert {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .alert-success { border-left: 4px solid #198754 !important; }
        [data-theme="dark"] .alert-danger { border-left: 4px solid #dc3545 !important; }
        [data-theme="dark"] .alert-warning { border-left: 4px solid #ffc107 !important; }
        [data-theme="dark"] .alert-info { border-left: 4px solid #0dcaf0 !important; }

        [data-theme="dark"] .border {
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .border-bottom,
        [data-theme="dark"] .border-top,
        [data-theme="dark"] .border-start,
        [data-theme="dark"] .border-end {
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .sidebar-heading {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] #app > nav {
            background: linear-gradient(to right, #0a1628, #111f36, #1a2d47) !important;
        }

        /* DataTables Styling */
        [data-theme="dark"] .dataTables_wrapper,
        [data-theme="dark"] .dataTables_info,
        [data-theme="dark"] .dataTables_length,
        [data-theme="dark"] .dataTables_filter,
        [data-theme="dark"] .dataTables_paginate {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] .dataTables_filter label {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .dataTables_filter input,
        [data-theme="dark"] .dataTables_length select {
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .dataTables_wrapper .dt-buttons .btn {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .dataTables_wrapper .dt-buttons .btn:hover {
            background-color: var(--dm-surface) !important;
        }
        [data-theme="dark"] .page-link {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .page-link:hover {
            background-color: var(--dm-surface) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .page-item.active .page-link {
            background-color: var(--accent-red) !important;
            border-color: var(--accent-red) !important;
            color: #fff !important;
        }
        [data-theme="dark"] .page-item.disabled .page-link {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] table.dataTable thead .sorting::before,
        [data-theme="dark"] table.dataTable thead .sorting::after,
        [data-theme="dark"] table.dataTable thead .sorting_asc::before,
        [data-theme="dark"] table.dataTable thead .sorting_asc::after,
        [data-theme="dark"] table.dataTable thead .sorting_desc::before,
        [data-theme="dark"] table.dataTable thead .sorting_desc::after {
            color: var(--dm-text-muted) !important;
            opacity: 0.6 !important;
        }
        [data-theme="dark"] .badge.bg-light {
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
        }

        /* Select2 Dropdowns */
        [data-theme="dark"] .select2-container--bootstrap-5 .select2-selection {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .select2-dropdown {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .select2-container--bootstrap-5 .select2-search__field {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .select2-results__option {
            background-color: var(--dm-surface) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .select2-results__option--highlighted {
            background-color: var(--accent-red) !important;
            color: #fff !important;
        }
        [data-theme="dark"] .select2-results__option[aria-selected="true"] {
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
        }

        /* SweetAlert2 Toast/Popup Support */
        [data-theme="dark"] .swal2-popup {
            background-color: var(--dm-surface) !important;
            color: var(--dm-text) !important;
            border: 1px solid var(--dm-border) !important;
        }
        [data-theme="dark"] .swal2-title,
        [data-theme="dark"] .swal2-popup .swal2-title,
        [data-theme="dark"] .swal2-html-container,
        [data-theme="dark"] .swal2-popup .swal2-html-container,
        [data-theme="dark"] .swal2-content {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .swal2-actions .swal2-confirm {
            background-color: var(--accent-red) !important;
        }
        [data-theme="dark"] .swal2-success-circular-line-left,
        [data-theme="dark"] .swal2-success-circular-line-right,
        [data-theme="dark"] .swal2-success-fix {
            background-color: var(--dm-surface) !important;
        }

        /* Tabs & List Groups */
        [data-theme="dark"] .nav-tabs {
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .nav-tabs .nav-link {
            color: var(--dm-text-muted) !important;
            border-color: transparent !important;
        }
        [data-theme="dark"] .nav-tabs .nav-link:hover {
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .nav-tabs .nav-link.active {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) var(--dm-border) transparent !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .list-group-item {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .list-group-item.active {
            background-color: var(--accent-red) !important;
            border-color: var(--accent-red) !important;
            color: #fff !important;
        }

        /* Accordions */
        [data-theme="dark"] .accordion-item {
            background-color: var(--dm-surface) !important;
            border-color: var(--dm-border) !important;
        }
        [data-theme="dark"] .accordion-button {
            background-color: var(--dm-surface2) !important;
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] .accordion-button:not(.collapsed) {
            background-color: var(--dm-surface) !important;
            color: var(--accent-red) !important;
        }
        [data-theme="dark"] .accordion-button::after {
            filter: invert(1) !important;
        }
        /* Theme toggle button */
        .btn-theme-toggle {
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            border-radius: 20px;
            padding: 4px 14px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-theme-toggle:hover {
            background: rgba(255,255,255,0.22);
            color: #fff;
        }
        /* Global Footer Styles */
        .hms-footer {
            background: linear-gradient(to right, var(--primary-dark), var(--primary-blue));
            color: rgba(255,255,255,0.6);
            font-size: 0.8rem;
            padding: 18px 24px;
            margin-top: auto;         /* flex push – always sits at bottom of the content column */
            margin-bottom: 20px;      /* subtle bottom margin so it doesn't touch the window edge */
            border-radius: 8px;       /* clean, modern rounded panel look */
            text-align: center;
        }
        [data-theme="dark"] .hms-footer {
            background: linear-gradient(to right, #080f1a, #0f1e2e) !important;
        }
        .hms-footer a {
            color: rgba(255,255,255,0.5);
            text-decoration: none;
        }
        .hms-footer a:hover { color: #fff; }
        .navbar-custom {
            background: linear-gradient(to right, var(--primary-dark), var(--primary-blue), var(--primary-light)) !important;
        }
        .navbar-custom .navbar-brand, .navbar-custom .nav-link {
            color: var(--text-white) !important;
        }
        .btn-danger-custom {
            background-color: var(--accent-red);
            border-color: var(--accent-red);
            color: white;
        }
        .btn-danger-custom:hover {
            background-color: #b71c1c;
            color: white;
        }

        /* ========================================
           SIDEBAR SCROLLING & LAYOUT
        ======================================== */
        /* Full viewport layout: navbar fixed at top, sidebar+content fill rest */
        body {
            overflow: hidden; /* prevent body scroll - handled per-panel */
        }
        #app {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        #app > nav.navbar {
            flex-shrink: 0; /* navbar never shrinks */
            z-index: 1040;
        }
        #app > main.py-4 {
            flex: 1;
            overflow: hidden; /* prevent outer main from scrolling */
            padding: 0 !important;
        }
        #app > main.py-4 > .container-fluid {
            height: 100%;
        }
        #app > main.py-4 > .container-fluid > .row {
            height: 100%;
            flex-wrap: nowrap;
        }
        /* Sidebar: full height, flex column layout with anchored bottom profile */
        #sidebarMenu {
            height: 100%;
            max-height: 100%;
            display: flex !important;
            flex-direction: column !important;
            flex-shrink: 0;
            min-height: 0;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        #sidebarMenu .sidebar-content-scroll {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            height: 0 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            display: flex !important;
            flex-direction: column !important;
            scrollbar-width: thin;
            scrollbar-color: rgba(211,47,47,0.35) transparent;
            -webkit-overflow-scrolling: touch;
        }
        #sidebarMenu .sidebar-content-scroll::-webkit-scrollbar {
            width: 5px;
        }
        #sidebarMenu .sidebar-content-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        #sidebarMenu .sidebar-content-scroll::-webkit-scrollbar-thumb {
            background-color: rgba(211,47,47,0.35);
            border-radius: 4px;
        }
        #sidebarMenu .sidebar-content-scroll::-webkit-scrollbar-thumb:hover {
            background-color: rgba(211,47,47,0.7);
        }
        [data-theme="dark"] #sidebarMenu .sidebar-content-scroll::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.25);
        }
        #sidebarMenu .sidebar-profile-footer {
            flex-shrink: 0 !important;
            margin-top: auto;
            background: transparent !important;
            box-shadow: none !important;
            position: relative;
            z-index: 5;
        }
        /* Main content: fills remaining width, independent scroll.
           flex-direction:column + min-height:100% lets margin-top:auto
           on .hms-footer push it to the bottom of every page. */
        main.col-md-9,
        main.col-lg-10 {
            height: 100%;
            min-height: 100%;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
        }
        /* Remove the position-sticky from inner div (sidebar scrolls natively now) */
        #sidebarMenu .position-sticky {
            position: static !important;
        }

        /* ========================================
           SMART COLLAPSIBLE SIDEBAR GROUPS & HIERARCHY
        ======================================== */
        .sidebar-group {
            margin-bottom: 2px;
        }
        /*
         * .sidebar-group-header typography intentionally matches .nav-link
         * (Bootstrap default: font-size 1rem, font-weight 400, line-height 1.5)
         * so that collapsible group titles look identical to standalone sidebar
         * items such as Dashboard.
         */
        .sidebar-group-header {
            cursor: pointer;
            user-select: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            /* Match .nav-link padding exactly */
            padding: 0.5rem 1rem;
            margin-top: 0;
            margin-bottom: 0;
            /* Match .nav-link font properties exactly */
            font-size: 1rem;
            font-weight: 400;
            line-height: 1.5;
            color: #212529;
            text-transform: none;
            letter-spacing: normal;
            border-radius: 0;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        /* Remove any span-level overrides so text inherits from parent */
        .sidebar-group-header span.d-flex,
        .sidebar-group-header span.group-title {
            font-size: inherit;
            font-weight: inherit;
            letter-spacing: inherit;
            line-height: inherit;
        }
        .sidebar-group-header:hover {
            color: var(--accent-red, #10b981) !important;
            background-color: rgba(16, 185, 129, 0.06);
        }
        .sidebar-group-header:focus-visible {
            outline: 2px solid var(--accent-red, #10b981);
            outline-offset: -2px;
        }
        /*
         * Collapsible group header icons use the exact same green sidebar icon color
         * as normal standalone sidebar icons (var(--accent-red) = #10b981)
         */
        #sidebarMenu .sidebar-group-header i:not(.sidebar-chevron),
        #sidebarMenu .sidebar-group-header i.text-danger {
            color: var(--accent-red, #10b981) !important;
            transition: color 0.2s ease;
        }
        #sidebarMenu .sidebar-group-header:hover i:not(.sidebar-chevron) {
            color: var(--accent-red, #10b981) !important;
        }
        .sidebar-group-header .sidebar-chevron {
            font-size: 0.6rem;
            transition: transform 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            transform: rotate(0deg);
            opacity: 0.55;
            flex-shrink: 0;
            color: rgba(255, 255, 255, 0.6);
        }
        .sidebar-group-header[aria-expanded="true"] .sidebar-chevron,
        .sidebar-group-header:not(.collapsed) .sidebar-chevron {
            transform: rotate(90deg);
            opacity: 0.85;
        }
        .sidebar-group-collapse {
            transition: height 0.22s ease;
        }
        /*
         * Strengthened Vertical Hierarchy Line — appears on the left side of the
         * expanded submenu list, clearly grouping child items under their parent header.
         * Styled in clean, professional green matching the sidebar icon color (2.5px width).
         */
        .sidebar-group-collapse > ul.nav {
            border-left: 2.5px solid rgba(16, 185, 129, 0.45);
            margin-left: 1.5rem;
            padding-left: 0.5rem;
            margin-top: 2px;
            margin-bottom: 4px;
        }
        .sidebar-group-collapse > ul.nav > .nav-item > .nav-link {
            padding-top: 0.3rem;
            padding-bottom: 0.3rem;
            font-size: 0.875rem;
        }

        /* Dark Mode: group headers, header icons, and strengthened hierarchy line */
        [data-theme="dark"] .sidebar-group-header {
            color: var(--dm-text, #e2e8f0) !important;
        }
        [data-theme="dark"] .sidebar-group-header:hover {
            color: #34d399 !important;
            background-color: rgba(16, 185, 129, 0.12);
        }
        [data-theme="dark"] #sidebarMenu .sidebar-group-header i:not(.sidebar-chevron) {
            color: var(--accent-red, #10b981) !important;
        }
        [data-theme="dark"] .sidebar-group-collapse > ul.nav {
            border-left-color: rgba(52, 211, 153, 0.5);
        }

        /* ========================================
           MOBILE SIDEBAR HAMBURGER & OVERLAY
        ======================================== */
        .sidebar-toggle-btn {
            display: none;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
            margin-right: 8px;
        }
        .sidebar-toggle-btn:hover {
            background: rgba(255,255,255,0.22);
        }
        /* Sidebar overlay backdrop (mobile) */
        #sidebarOverlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1029;
            backdrop-filter: blur(2px);
        }
        #sidebarOverlay.show {
            display: block;
        }

        /* Mobile: sidebar slides in from left */
        @media (max-width: 767.98px) {
            body { overflow: hidden; }

            .sidebar-toggle-btn { display: inline-flex; align-items: center; gap: 6px; }

            #app > main.py-4 > .container-fluid > .row {
                flex-wrap: wrap;
                height: 100%;
            }

            /* Hide sidebar by default on mobile - slide it in */
            #sidebarMenu {
                position: fixed;
                top: var(--navbar-height);          /* start BELOW the navbar, not under it */
                left: 0;
                width: 270px !important;
                max-width: 85vw;
                height: calc(100vh - var(--navbar-height)) !important; /* fill remaining viewport */
                z-index: 1030;
                transform: translateX(-100%);
                box-shadow: 4px 0 24px rgba(0,0,0,0.25);
                display: flex !important;  /* flex layout with bottom-anchored profile */
                flex-direction: column !important;
                overflow: hidden !important;
            }
            #sidebarMenu.sidebar-open {
                transform: translateX(0);
            }

            /* Main content takes full width on mobile */
            main.col-md-9 {
                width: 100% !important;
                max-width: 100% !important;
                flex: 0 0 100%;
                margin-left: 0 !important;
                padding-left: 12px !important;
                padding-right: 12px !important;
            }
        }

        /* Tablet (768px - 991px): narrower sidebar */
        @media (min-width: 768px) and (max-width: 991.98px) {
            #sidebarMenu {
                width: 220px;
                min-width: 220px;
            }
            main.col-md-9 {
                flex: 1;
                max-width: calc(100% - 220px);
            }
        }

        /* Dark mode sidebar scrollbar */
        [data-theme="dark"] #sidebarMenu::-webkit-scrollbar-thumb {
            background-color: rgba(251,191,36,0.2);
        }
        
        /* Premium DataTables Styling overrides */
        .dataTables_filter {
            display: inline-block;
        }
        .dataTables_filter label {
            font-weight: 600;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .dataTables_filter input {
            border: 1px solid #ced4da;
            border-radius: 6px !important;
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 400;
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
            outline: none;
            width: 240px;
        }
        .dataTables_filter input:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 0.25rem rgba(44, 83, 100, 0.15);
        }
        .dataTables_length select {
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 0.375rem 1.75rem 0.375rem 0.75rem;
            font-size: 0.875rem;
            outline: none;
        }
        .dataTables_length select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 0.25rem rgba(44, 83, 100, 0.15);
        }
        .dataTables_wrapper .dt-buttons .btn {
            border-radius: 6px !important;
            font-weight: 600;
            font-size: 0.825rem;
            padding: 0.375rem 0.75rem;
        }
        span.highlight {
            background-color: #fff3cd !important;
            border-bottom: 2px solid #ffc107;
            padding: 0 2px;
            color: #664d03 !important;
            border-radius: 2px;
        }

        /* Brand sidebar styles */
        #sidebarMenu {
            background: linear-gradient(180deg, var(--primary-dark) 0%, var(--primary-blue) 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
        }
        #sidebarMenu .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: all 0.2s ease-in-out;
            padding: 8px 16px;
        }
        #sidebarMenu .nav-link:hover {
            color: #ffffff !important;
            background-color: rgba(255, 255, 255, 0.08);
            border-radius: 6px;
        }
        #sidebarMenu .nav-link.active,
        #sidebarMenu .nav-link.text-danger.fw-bold {
            color: #ffffff !important;
            background-color: rgba(255, 255, 255, 0.12) !important;
            border-left: 3px solid var(--accent-red) !important;
            border-radius: 0 6px 6px 0;
            font-weight: 700 !important;
        }
        #sidebarMenu .sidebar-heading {
            color: rgba(255, 255, 255, 0.45) !important;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 700;
        }
        #sidebarMenu .nav-link i {
            color: rgba(255, 255, 255, 0.6) !important;
            transition: color 0.2s;
        }
        #sidebarMenu .nav-link:hover i,
        #sidebarMenu .nav-link.active i {
            color: #ffffff !important;
        }
        #sidebarMenu .nav-link i.text-danger {
            color: var(--accent-red) !important;
        }
        #sidebarMenu .border-top {
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        #sidebarMenu .fw-semibold.small.text-dark {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        #sidebarMenu .text-dark {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Dark mode sidebar overrides */
        [data-theme="dark"] #sidebarMenu {
            background: var(--dm-sidebar) !important;
            border-right: 1px solid var(--dm-border);
        }
        [data-theme="dark"] #sidebarMenu .nav-link {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] #sidebarMenu .nav-link:hover {
            color: var(--dm-text) !important;
            background-color: rgba(255, 255, 255, 0.05) !important;
        }
        [data-theme="dark"] #sidebarMenu .nav-link.active {
            color: var(--dm-text) !important;
            background-color: rgba(255, 255, 255, 0.08) !important;
            border-left: 3px solid var(--accent-red) !important;
        }
        [data-theme="dark"] #sidebarMenu .sidebar-heading {
            color: var(--dm-text-muted) !important;
            opacity: 0.6;
        }
        [data-theme="dark"] #sidebarMenu .nav-link i {
            color: var(--dm-text-muted) !important;
        }
        [data-theme="dark"] #sidebarMenu .fw-semibold.small.text-dark {
            color: var(--dm-text) !important;
        }
        [data-theme="dark"] #sidebarMenu .text-dark {
            color: var(--dm-text-muted) !important;
        }

        /* Action buttons contrast fix in tables for Dark Mode */
        [data-theme="dark"] .table td .btn,
        [data-theme="dark"] .table td .btn-light {
            background-color: var(--dm-surface2) !important;
            border-color: var(--dm-border) !important;
            color: var(--dm-text) !important;
            box-shadow: none !important;
        }
        [data-theme="dark"] .table td .btn-light:hover,
        [data-theme="dark"] .table td .btn:hover {
            background-color: rgba(255, 255, 255, 0.08) !important;
            border-color: var(--dm-border) !important;
            color: #ffffff !important;
        }
        [data-theme="dark"] .table td .btn-outline-danger,
        [data-theme="dark"] .table td .btn-outline-danger i {
            color: #f87171 !important;
            border-color: #f87171 !important;
        }
        [data-theme="dark"] .table td .btn-outline-danger:hover,
        [data-theme="dark"] .table td .btn-outline-danger:hover i {
            color: #ffffff !important;
            background-color: #7f1d1d !important;
            border-color: #f87171 !important;
        }
        
        /* Force color overrides inside tables cells for text helper classes */
        [data-theme="dark"] .table td .btn.text-success,
        [data-theme="dark"] .table td .btn.text-success i,
        [data-theme="dark"] .table td .dropdown-menu .text-success,
        [data-theme="dark"] .table td .dropdown-menu .text-success i {
            color: #34d399 !important;
        }
        [data-theme="dark"] .table td .btn.text-danger,
        [data-theme="dark"] .table td .btn.text-danger i,
        [data-theme="dark"] .table td .dropdown-menu .text-danger,
        [data-theme="dark"] .table td .dropdown-menu .text-danger i {
            color: #f87171 !important;
        }
        [data-theme="dark"] .table td .btn.text-primary,
        [data-theme="dark"] .table td .btn.text-primary i,
        [data-theme="dark"] .table td .dropdown-menu .text-primary,
        [data-theme="dark"] .table td .dropdown-menu .text-primary i {
            color: #60a5fa !important;
        }
        [data-theme="dark"] .table td .btn.text-warning,
        [data-theme="dark"] .table td .btn.text-warning i,
        [data-theme="dark"] .table td .dropdown-menu .text-warning,
        [data-theme="dark"] .table td .dropdown-menu .text-warning i {
            color: #fbbf24 !important;
        }
        [data-theme="dark"] .table td .btn.text-info,
        [data-theme="dark"] .table td .btn.text-info i,
        [data-theme="dark"] .table td .dropdown-menu .text-info,
        [data-theme="dark"] .table td .dropdown-menu .text-info i {
            color: #38bdf8 !important;
        }

        /* ========================================
           TABLES & ACTIONS STANDARDIZATION
           ======================================== */
        /* Standardize table cell density and row height */
        .table th,
        .table td {
            padding: 0.5rem 0.75rem !important; /* Keep rows compact */
            vertical-align: middle !important;
            line-height: 1.3 !important;
        }

        /* Prevent wrapping on key fields to reduce height/wrap issue */
        .table td span.badge,
        .table td .badge,
        .table td time,
        .table td .date,
        .table td .status-badge-cell,
        .table td .payment-status-cell {
            white-space: nowrap !important;
        }

        /* Ensure actions column displays horizontally/side-by-side with even spacing */
        .table td:last-child,
        .table th:last-child {
            white-space: nowrap !important;
        }

        /* Layout all forms, divs, and buttons within actions td side-by-side */
        .table td:last-child div,
        .table td:last-child form,
        .table td:last-child .btn-group,
        .table td:last-child .d-inline-flex {
            display: inline-flex !important;
            align-items: center !important;
            vertical-align: middle !important;
            gap: 0.35rem !important;
            flex-wrap: nowrap !important;
            margin: 0 !important;
        }

        /* Standardize equal spacing and alignment of buttons/links in action cell */
        .table td:last-child form button,
        .table td:last-child form a,
        .table td:last-child a.btn,
        .table td:last-child button.btn,
        .table td:last-child .btn-group .btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.825rem !important;
            line-height: 1.2 !important;
            height: auto !important;
            height: auto !important;
        }

        /* ========================================
           GROUP 8 — RESPONSIVE / MOBILE UI FIXES
           All rules in this block are scoped to
           breakpoints so desktop is unaffected.
        ======================================== */

        /* 1. Page-header rows (d-flex justify-content-between)
              On mobile, allow the heading + action button to wrap */
        @media (max-width: 575.98px) {
            .d-flex.justify-content-between.align-items-center.mb-4,
            .d-flex.justify-content-between.align-items-center.mb-3 {
                flex-wrap: wrap !important;
                gap: 0.5rem !important;
            }
            /* Let page headings shrink gracefully */
            h2.fw-bold.text-dark,
            h2.fw-bold { font-size: 1.25rem !important; }
        }

        /* 2. Card-header action rows — search input-groups must shrink on mobile
              This overrides the common style="width:260px" pattern inline */
        .card-header .input-group,
        .card-body .input-group {
            min-width: 0 !important;
        }
        @media (max-width: 767.98px) {
            .card-header .input-group {
                max-width: 100% !important;
                width: 100% !important;
                flex: 1 1 auto !important;
            }
            .card-header .d-flex.align-items-center.gap-2 {
                flex-wrap: wrap !important;
                width: 100% !important;
            }
        }

        /* 3. DataTables filter input — prevent the fixed 240px from overflowing
              on narrow screens (the rule in the DT block sets width:240px) */
        @media (max-width: 575.98px) {
            .dataTables_filter input {
                width: 100% !important;
                max-width: 200px !important;
            }
            .dataTables_filter label {
                flex-wrap: wrap !important;
            }
            /* DataTables top row (length / buttons / filter) stack vertically */
            .dataTables_wrapper .row .col-md-4 {
                margin-bottom: 0.5rem;
            }
        }

        /* 4. Modals — prevent xl/lg modals from overflowing on mobile */
        @media (max-width: 575.98px) {
            .modal-dialog.modal-xl,
            .modal-dialog.modal-lg,
            .modal-dialog.modal-md {
                max-width: calc(100vw - 1rem) !important;
                margin: 0.5rem auto !important;
            }
            .modal-body {
                max-height: 75vh;
                overflow-y: auto;
            }
        }
        @media (min-width: 576px) and (max-width: 767.98px) {
            .modal-dialog.modal-xl {
                max-width: calc(100vw - 2rem) !important;
            }
        }

        /* 5. Chart.js canvases — must never exceed their container width */
        canvas {
            max-width: 100% !important;
        }

        /* 6. Select2 — prevent dropdowns from exceeding viewport on mobile */
        @media (max-width: 575.98px) {
            .select2-container {
                max-width: 100% !important;
                width: 100% !important;
            }
            .select2-dropdown {
                max-width: calc(100vw - 2rem) !important;
            }
        }

        /* 7. Images — ensure uploaded/profile images never break layout */
        img:not([style*="width"]):not(.sidebar-logo) {
            max-width: 100%;
            height: auto;
        }

        /* 8. Container-fluid main content: reduce horizontal padding on
              very small screens so content uses the full available width */
        @media (max-width: 575.98px) {
            .container-fluid.py-4 {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }
            main.col-md-9.ms-sm-auto {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }
        }

        /* 9. Row filter forms (row g-3 align-items-end) — on mobile,
              filter selects/inputs should always be full-width in their col */
        @media (max-width: 575.98px) {
            .row.g-3 .col-md-2,
            .row.g-3 .col-md-3,
            .row.g-3 .col-md-4,
            .row.g-3 .col-md-5,
            .row.g-3 .col-md-6 {
                /* Bootstrap already handles col-md-* stacking on mobile.
                   Ensure submit buttons in d-grid remain accessible */
            }
            .col-md-2.d-grid .btn,
            .col-md-3.d-grid .btn {
                width: 100% !important;
            }
        }

        /* 10. Tab navs — allow horizontal scrolling on mobile so tabs
               don't wrap and break the layout */
        @media (max-width: 767.98px) {
            .nav-tabs {
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
            }
            .nav-tabs::-webkit-scrollbar { display: none; }
            .nav-tabs .nav-item { flex-shrink: 0; }
        }

        /* 11. Alert / Badge wrapping in narrow cells — already handled by
               the existing white-space:nowrap global rule. On xs screens,
               allow content cells (NOT action columns) to wrap text.
               Action columns (td:last-child) keep nowrap for usability. */
        @media (max-width: 575.98px) {
            .table td:not(:last-child) {
                white-space: normal !important;
            }
            /* But keep badges inline even when cell wraps */
            .table td:not(:last-child) .badge {
                white-space: nowrap !important;
            }
        }

        /* 12. Wide payroll / attendance tables — give them explicit
               horizontal scroll instead of blowing out the page */
        @media (max-width: 991.98px) {
            .payroll-table-wrapper,
            .attendance-table-wrapper {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        /* 13. Navbar brand — truncate long hospital names on small screens */
        @media (max-width: 575.98px) {
            .navbar-brand {
                max-width: 55vw;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }

        /* 14. Footer responsive */
        @media (max-width: 575.98px) {
            .hms-footer {
                padding: 12px 10px !important;
                font-size: 0.72rem !important;
            }
        }

        /* 15. Partograph chart containers — responsive width */
        .partograph-chart-container {
            position: relative;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .partograph-chart-container canvas {
            min-width: 480px; /* keep WHO chart readable; scrolls on mobile */
        }

        /* 16. Print rules — ensure table-responsive doesn't clip print output */
        @media print {
            .table-responsive {
                overflow: visible !important;
            }
        }

        /* ========================================
           END GROUP 8 RESPONSIVE FIXES
        ======================================== */
    </style>
</head>
<body>
    <div id="app">
        <nav class="navbar navbar-expand-md navbar-custom shadow-sm">
            <div class="container">
                <!-- Sidebar hamburger toggle (mobile only) -->
                @auth
                <button class="sidebar-toggle-btn" id="sidebarToggleBtn" type="button" aria-label="Toggle Sidebar" title="Toggle Menu">
                    <i class="fa-solid fa-bars"></i>
                    <span class="d-none d-sm-inline" style="font-size:0.85rem;">Menu</span>
                </button>
                @endauth
                <a class="navbar-brand" href="{{ url('/') }}">
                    @if(!empty($hospitalLogo))
                        <img src="{{ asset('storage/' . $hospitalLogo) }}" alt="Logo" style="height:28px;width:auto;object-fit:contain;margin-right:8px;vertical-align:middle;">
                    @else
                        <i class="fa-solid fa-hospital me-2"></i>
                    @endif
                    {{ $systemTitle ?: $hospitalName }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">

                    </ul>

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item me-2 d-flex align-items-center">
                                <button id="themeToggleBtn" class="btn-theme-toggle" title="Toggle Dark/Light Mode">
                                    <i id="themeIcon" class="fa-solid {{ auth()->user()->theme === 'dark' ? 'fa-sun' : 'fa-moon' }} me-1"></i>
                                    <span id="themeLabel">{{ auth()->user()->theme === 'dark' ? 'Light' : 'Dark' }}</span>
                                </button>
                            </li>
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    <img src="{{ Auth::user()->avatar_url }}" alt="Avatar" class="rounded-circle border border-light shadow-sm flex-shrink-0" style="width: 28px; height: 28px; min-width: 28px; min-height: 28px; aspect-ratio: 1 / 1; object-fit: cover;">
                                    <span>{{ Auth::user()->name }}</span>
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                        <i class="fa-solid fa-user me-2 text-muted"></i> {{ __('My Profile') }}
                                    </a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('my_subscription'))
                                    <a class="dropdown-item" href="{{ route('subscriptions.my') }}">
                                        <i class="fa-solid fa-id-card me-2 text-muted"></i> {{ __('My Subscription') }}
                                    </a>
                                    @endif
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Sidebar Off-Canvas Overlay (mobile) -->
        <div id="sidebarOverlay"></div>

        <main class="py-4">
            @auth
            <div class="container-fluid h-100">
                <div class="row h-100">
                    <!-- Sidebar (independent scroll with bottom-anchored profile) -->
                    <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-flex sidebar shadow-sm" aria-label="Main Navigation">
                        <div class="sidebar-content-scroll flex-grow-1 pt-3 pb-3">
                            <ul class="nav flex-column mb-1">
                                @if(auth()->user()->canShowMenu('dashboard'))
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->is('home') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('home') }}">
                                        <i class="fa-solid fa-gauge-high me-2 text-danger"></i> Dashboard
                                    </a>
                                </li>
                                @endif
                            </ul>

                            {{-- ═══════════════════ PATIENT MANAGEMENT (NEW) ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('patients') || auth()->user()->canShowMenu('patient_balance') || auth()->user()->canShowMenu('medical_reports'))
                            @php
                                $isPatientMgmtActive = request()->is('patients*', 'finance/reports/patient-balance*', 'reports/medical*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-patient-management"
                                    aria-expanded="{{ $isPatientMgmtActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-patient-management"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-hospital-user me-2 text-danger"></i> Patient Management
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isPatientMgmtActive ? 'show' : '' }}" id="sidebar-group-patient-management" data-group-id="patient-management">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('patients'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('patients*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('patients.index') }}">
                                                <i class="fa-solid fa-users me-2 text-danger"></i> Patients
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('patient_balance'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/patient-balance*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('patient.balance.summary') }}">
                                                <i class="fa-solid fa-users-rectangle me-2 text-danger"></i> Patient Balance
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('medical_reports'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('reports/medical*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('reports.medical') }}">
                                                <i class="fa-solid fa-file-medical me-2 text-danger"></i> Medical Report
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- ═══════════════════ APPOINTMENTS & QUEUE ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('appointments') || auth()->user()->canShowMenu('today_queue'))
                            @php
                                $isAppointmentsQueueActive = request()->is('appointments*', 'queue*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-appointments-queue"
                                    aria-expanded="{{ $isAppointmentsQueueActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-appointments-queue"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-calendar-check me-2 text-danger"></i> Appointments &amp; Queue
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isAppointmentsQueueActive ? 'show' : '' }}" id="sidebar-group-appointments-queue" data-group-id="appointments-queue">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('appointments'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('appointments*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('appointments.index') }}">
                                                <i class="fa-regular fa-calendar-check me-2 text-danger"></i> Appointments
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('today_queue'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('queue*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('queue.index') }}">
                                                <i class="fa-solid fa-users-viewfinder me-2 text-danger"></i> Today's Queue
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- ═══════════════════ FINANCE (NEW) ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('billing') || auth()->user()->canShowMenu('discount_requests') || auth()->user()->canShowMenu('discount_limits') || auth()->user()->canShowMenu('audit_logs') || auth()->user()->canShowMenu('accounts') || auth()->user()->canShowMenu('expenses'))
                            @php
                                $isFinanceGroupActive = request()->is('bills*', 'financial-logs*', 'accounts*', 'expenses*', 'discounts*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-finance"
                                    aria-expanded="{{ $isFinanceGroupActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-finance"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-wallet me-2 text-danger"></i> Finance
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isFinanceGroupActive ? 'show' : '' }}" id="sidebar-group-finance" data-group-id="finance">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('billing'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('bills*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('bills.index') }}">
                                                <i class="fa-solid fa-file-invoice-dollar me-2 text-danger"></i> Billing
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('discount_requests'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('discounts/requests*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('discounts.requests.index') }}">
                                                <i class="fa-solid fa-tags me-2 text-danger"></i> Discount Approvals
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('discount_limits'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('discounts/limits*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('discounts.limits.index') }}">
                                                <i class="fa-solid fa-sliders me-2 text-danger"></i> Discount Limits
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('audit_logs'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('financial-logs*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('accounts.logs') }}">
                                                <i class="fa-solid fa-clock-rotate-left me-2 text-danger"></i> Finance Audit Logs
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('accounts'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('accounts*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('accounts.index') }}">
                                                <i class="fa-solid fa-building-columns me-2 text-danger"></i> Financial Accounts
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('expenses'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('expenses*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('expenses.index') }}">
                                                <i class="fa-solid fa-receipt me-2 text-danger"></i> Expense
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- ═══════════════════ INSURANCE MANAGEMENT ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('insurance_dashboard') || auth()->user()->canShowMenu('insurance_cards') || auth()->user()->canShowMenu('insurance_plans') || auth()->user()->canShowMenu('insurance_providers') || auth()->user()->canShowMenu('insurance_organizations'))
                            @php
                                $isInsuranceGroupActive = request()->is('insurance*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-insurance"
                                    aria-expanded="{{ $isInsuranceGroupActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-insurance"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-shield-halved me-2 text-danger"></i> Insurance Management
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isInsuranceGroupActive ? 'show' : '' }}" id="sidebar-group-insurance" data-group-id="insurance">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('insurance_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('insurance') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('insurance.index') }}">
                                                <i class="fa-solid fa-chart-pie me-2 text-danger"></i> Insurance Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('insurance_cards'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('insurance/cards*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('insurance.cards.index') }}">
                                                <i class="fa-solid fa-id-card me-2 text-danger"></i> Patient Insurance Cards
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('insurance_plans'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('insurance/plans*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('insurance.plans.index') }}">
                                                <i class="fa-solid fa-file-contract me-2 text-danger"></i> Insurance Plans
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('insurance_providers'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('insurance/providers*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('insurance.providers.index') }}">
                                                <i class="fa-solid fa-building-shield me-2 text-danger"></i> Providers
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('insurance_organizations'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('insurance/organizations*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('insurance.organizations.index') }}">
                                                <i class="fa-solid fa-sitemap me-2 text-danger"></i> Organizations
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- ═══════════════════ PHARMACY ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('medicines') || auth()->user()->canShowMenu('units') || auth()->user()->canShowMenu('pharmacy_sales') || auth()->user()->canShowMenu('pharmacy_returns') || auth()->user()->canShowMenu('prescriptions'))
                            @php
                                $isPharmacyActive = request()->is('medicines*', 'units*', 'pharmacy_sales*', 'pharmacy-returns*', 'prescriptions*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-pharmacy"
                                    aria-expanded="{{ $isPharmacyActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-pharmacy"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-pills me-2 text-danger"></i> Pharmacy
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isPharmacyActive ? 'show' : '' }}" id="sidebar-group-pharmacy" data-group-id="pharmacy">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('medicines'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('medicines*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('medicines.index') }}">
                                                <i class="fa-solid fa-pills me-2 text-danger"></i> Medicines
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('units'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('units*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('units.index') }}">
                                                <i class="fa-solid fa-box me-2 text-danger"></i> Medicine Units
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('pharmacy_sales'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('pharmacy_sales*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('pharmacy_sales.index') }}">
                                                <i class="fa-solid fa-cash-register me-2 text-danger"></i> Pharmacy POS
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('pharmacy_returns'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('pharmacy-returns*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('pharmacy_returns.index') }}">
                                                <i class="fa-solid fa-rotate-left me-2 text-danger"></i> Pharmacy Returns
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('prescriptions'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('prescriptions*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('prescriptions.index') }}">
                                                <i class="fa-solid fa-prescription me-2 text-danger"></i> Prescriptions
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('admissions') || auth()->user()->canShowMenu('wards_beds') || auth()->user()->canShowMenu('lab_reports') || auth()->user()->canShowMenu('lab_tests') || auth()->user()->canShowMenu('emergency') || auth()->user()->canShowMenu('nursing') || auth()->user()->canShowMenu('nursing_mar') || auth()->user()->canShowMenu('radiology') || auth()->user()->canShowMenu('ra_radiology') || auth()->user()->canShowMenu('operations') || auth()->user()->canShowMenu('referrals') || auth()->user()->canShowMenu('blood_bank') || auth()->user()->canShowMenu('ambulance'))
                            @php
                                $isMedicalModulesActive = request()->is('emergency*', 'admissions*', 'nursing*', 'wards*', 'radiology*', 'root-admin/radiology-service-types*', 'operations*', 'lab_reports*', 'lab_tests*', 'referrals*', 'blood-bank*', 'ambulance*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-medical-modules"
                                    aria-expanded="{{ $isMedicalModulesActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-medical-modules"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-hospital me-2 text-danger"></i> Medical Modules
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isMedicalModulesActive ? 'show' : '' }}" id="sidebar-group-medical-modules" data-group-id="medical-modules">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('emergency'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('emergency*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('emergency.index') }}">
                                                <i class="fa-solid fa-truck-medical me-2 text-danger"></i> Emergency Dept
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('admissions'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('admissions*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('admissions.index') }}">
                                                <i class="fa-solid fa-hospital-user me-2 text-danger"></i> IPD Admissions
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('nursing'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ (request()->is('nursing*') && !request()->is('nursing/mar*')) ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('nursing.dashboard') }}">
                                                <i class="fa-solid fa-user-nurse me-2 text-danger"></i> Nursing Station
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('nursing_mar'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('nursing/mar*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('nursing_mar.index') }}">
                                                <i class="fa-solid fa-clipboard-list me-2 text-danger"></i> Medication Sheet (MAR)
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('wards_beds'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('wards*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('wards.index') }}">
                                                <i class="fa-solid fa-bed me-2 text-danger"></i> Wards & Beds
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('radiology'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('radiology*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('radiology.index') }}">
                                                <i class="fa-solid fa-x-ray me-2 text-danger"></i> Radiology
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_radiology'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/radiology-service-types*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('radiology_service_types.index') }}">
                                                <i class="fa-solid fa-gear me-2 text-danger"></i> Radiology Services
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('operations'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('operations*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('operations.index') }}">
                                                <i class="fa-solid fa-procedures me-2 text-danger"></i> Operation Theatre
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('lab_reports'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('lab_reports*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('lab_reports.index') }}">
                                                <i class="fa-solid fa-flask me-2 text-danger"></i> Lab Reports
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('lab_tests'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('lab_tests*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('lab_tests.index') }}">
                                                <i class="fa-solid fa-vials me-2 text-danger"></i> Master Lab Tests
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('referrals'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('referrals*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('referrals.index') }}">
                                                <i class="fa-solid fa-share-from-square me-2 text-danger"></i> Referrals
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('blood_bank'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('blood-bank*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('blood_bank.dashboard') }}">
                                                <i class="fa-solid fa-droplet me-2 text-danger"></i> Blood Bank
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('ambulance'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('ambulance*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('ambulance.dashboard') }}">
                                                <i class="fa-solid fa-truck-medical me-2 text-danger"></i> Ambulance
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- ═══════════════════ MATERNAL & CHILD MODULE ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('maternity_dashboard') || auth()->user()->canShowMenu('maternity_mothers') || auth()->user()->canShowMenu('maternity_anc') || auth()->user()->canShowMenu('maternity_partograph') || auth()->user()->canShowMenu('maternity_deliveries') || auth()->user()->canShowMenu('maternity_newborns') || auth()->user()->canShowMenu('maternity_reports'))
                            @php
                                $isMaternalChildActive = request()->is('maternity*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-maternal-child"
                                    aria-expanded="{{ $isMaternalChildActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-maternal-child"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-person-pregnant me-2 text-danger"></i> Maternal &amp; Child
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isMaternalChildActive ? 'show' : '' }}" id="sidebar-group-maternal-child" data-group-id="maternal-child">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('maternity_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/dashboard*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.dashboard') }}">
                                                <i class="fa-solid fa-person-breastfeeding me-2 text-danger"></i> Maternity Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('maternity_mothers'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/mothers*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.mothers.index') }}">
                                                <i class="fa-solid fa-person-pregnant me-2 text-danger"></i> Mothers / Pregnancies
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('maternity_anc'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/anc*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.anc.index') }}">
                                                <i class="fa-solid fa-stethoscope me-2 text-danger"></i> Antenatal Care (ANC)
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('maternity_partograph') || auth()->user()->canShowMenu('maternity_deliveries'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/partograph*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.partograph.index') }}">
                                                <i class="fa-solid fa-chart-line me-2 text-danger"></i> Partograph / Labour Chart
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('maternity_deliveries'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/deliveries*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.deliveries.index') }}">
                                                <i class="fa-solid fa-baby-carriage me-2 text-danger"></i> Labour &amp; Delivery
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('maternity_newborns'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/newborns*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.newborns.index') }}">
                                                <i class="fa-solid fa-baby me-2 text-danger"></i> Newborn Records
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('maternity_reports'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('maternity/reports*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('maternity.reports') }}">
                                                <i class="fa-solid fa-file-waveform me-2 text-danger"></i> Maternity Reports
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- ═══════════════════ STAFF MANAGEMENT (NEW) ═══════════════════ --}}
                            @if(auth()->user()->canShowMenu('staff') || auth()->user()->canShowMenu('designations') || auth()->user()->canShowMenu('departments') || auth()->user()->canShowMenu('employee_balance'))
                            @php
                                $isStaffMgmtActive = request()->is('staff*', 'designations*', 'departments*', 'finance/reports/employee-balance*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-staff-management"
                                    aria-expanded="{{ $isStaffMgmtActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-staff-management"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-user-tie me-2 text-danger"></i> Staff Management
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isStaffMgmtActive ? 'show' : '' }}" id="sidebar-group-staff-management" data-group-id="staff-management">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('staff'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('staff*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('staff.index') }}">
                                                <i class="fa-solid fa-user-doctor me-2 text-danger"></i> Staff Members
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('designations'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('designations*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('designations.index') }}">
                                                <i class="fa-solid fa-id-badge me-2 text-danger"></i> Designations
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('departments'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('departments*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('departments.index') }}">
                                                <i class="fa-solid fa-building me-2 text-danger"></i> Departments
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('employee_balance'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/employee-balance*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('employee.balance.summary') }}">
                                                <i class="fa-solid fa-user-tie me-2 text-danger"></i> Employee Balance
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('hrm_dashboard') || auth()->user()->canShowMenu('attendance') || auth()->user()->canShowMenu('leaves') || auth()->user()->canShowMenu('leave_types') || auth()->user()->canShowMenu('payroll') || auth()->user()->canShowMenu('advances') || auth()->user()->canShowMenu('shifts') || auth()->user()->canShowMenu('hrm_reports_attendance') || auth()->user()->canShowMenu('hrm_reports_payroll') || auth()->user()->canShowMenu('hrm_reports_leaves'))
                            @php
                                $isHrmActive = request()->is('hrm*', 'attendance*', 'leaves*', 'leave_types*', 'payroll*', 'advances*', 'shifts*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-hrm"
                                    aria-expanded="{{ $isHrmActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-hrm"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-users me-2 text-danger"></i> Human Resource Management
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isHrmActive ? 'show' : '' }}" id="sidebar-group-hrm" data-group-id="hrm">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('hrm_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('hrm/dashboard') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('hrm.dashboard') }}">
                                                <i class="fa-solid fa-chart-line me-2 text-danger"></i> HR Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('attendance'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('attendance*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('attendance.index') }}">
                                                <i class="fa-solid fa-clipboard-user me-2 text-danger"></i> Attendance
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('attendance_devices'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('attendance_devices*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('attendance_devices.index') }}">
                                                <i class="fa-solid fa-fingerprint me-2 text-danger"></i> Attendance Devices
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('staff_device_mappings'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('staff_device_mappings*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('staff_device_mappings.index') }}">
                                                <i class="fa-solid fa-link me-2 text-danger"></i> Device Mappings
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('attendance_import'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('attendance/import*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('attendance.import.index') }}">
                                                <i class="fa-solid fa-file-import me-2 text-danger"></i> Import Device Data
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('leaves'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('leaves*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('leaves.index') }}">
                                                <i class="fa-solid fa-calendar-minus me-2 text-danger"></i> Leaves
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('leave_types'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('leave_types*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('leave_types.index') }}">
                                                <i class="fa-solid fa-tags me-2 text-danger"></i> Leave Types
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('payroll'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('payroll*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('payroll.index') }}">
                                                <i class="fa-solid fa-money-check-dollar me-2 text-danger"></i> Payroll
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('advances'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('advances*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('advances.index') }}">
                                                <i class="fa-solid fa-hand-holding-dollar me-2 text-danger"></i> Salary Advances
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('shifts'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('shifts*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('shifts.index') }}">
                                                <i class="fa-solid fa-business-time me-2 text-danger"></i> Shifts
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('hrm_reports_attendance') || auth()->user()->canShowMenu('hrm_reports_payroll') || auth()->user()->canShowMenu('hrm_reports_leaves'))
                                        <li class="nav-item dropdown">
                                            <a class="nav-link text-dark dropdown-toggle" href="#" data-bs-toggle="collapse" data-bs-target="#hrReportsMenu">
                                                <i class="fa-solid fa-file-invoice me-2 text-danger"></i> HR Reports
                                            </a>
                                            <div class="collapse {{ request()->is('hrm/reports*') ? 'show' : '' }} ps-3" id="hrReportsMenu">
                                                <ul class="nav flex-column border-start ms-2 ps-2">
                                                    @if(auth()->user()->canShowMenu('hrm_reports_attendance'))
                                                    <li class="nav-item">
                                                        <a class="nav-link {{ request()->is('hrm/reports/attendance') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('hrm.reports.attendance') }}">Attendance</a>
                                                    </li>
                                                    @endif
                                                    @if(auth()->user()->canShowMenu('hrm_reports_payroll'))
                                                    <li class="nav-item">
                                                        <a class="nav-link {{ request()->is('hrm/reports/payroll') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('hrm.reports.payroll') }}">Payroll</a>
                                                    </li>
                                                    @endif
                                                    @if(auth()->user()->canShowMenu('hrm_reports_leaves'))
                                                    <li class="nav-item">
                                                        <a class="nav-link {{ request()->is('hrm/reports/leave') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('hrm.reports.leave') }}">Leaves</a>
                                                    </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('vendors_list') || auth()->user()->canShowMenu('purchase_orders') || auth()->user()->canShowMenu('purchase_invoices') || auth()->user()->canShowMenu('supplier_returns') || auth()->user()->canShowMenu('vendor_payments') || auth()->user()->canShowMenu('vendor_balance') || auth()->user()->canShowMenu('procurement_balances') || auth()->user()->canShowMenu('procurement_purchases') || auth()->user()->canShowMenu('procurement_dashboard') || auth()->user()->canShowMenu('purchase_requisitions') || auth()->user()->canShowMenu('goods_receipts'))
                            @php
                                $isVendorsProcurementActive = request()->is('procurement*', 'vendors*', 'purchase-requisitions*', 'purchase_orders*', 'goods-receipts*', 'purchase_invoices*', 'supplier-returns*', 'vendor_payments*', 'finance/reports/vendor-balance*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-vendors-procurement"
                                    aria-expanded="{{ $isVendorsProcurementActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-vendors-procurement"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-truck me-2 text-danger"></i> Vendors &amp; Procurement
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isVendorsProcurementActive ? 'show' : '' }}" id="sidebar-group-vendors-procurement" data-group-id="vendors-procurement">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('procurement_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('procurement/dashboard*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('procurement.dashboard') }}">
                                                <i class="fa-solid fa-chart-line me-2 text-danger"></i> Procurement Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('vendors_list'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('vendors*') && !request()->is('vendors/reports*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('vendors.index') }}">
                                                <i class="fa-solid fa-truck-field me-2 text-danger"></i> Vendors
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('purchase_requisitions'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('purchase-requisitions*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('purchase-requisitions.index') }}">
                                                <i class="fa-solid fa-file-circle-question me-2 text-danger"></i> Requisitions
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('purchase_orders'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('purchase_orders*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('purchase_orders.index') }}">
                                                <i class="fa-solid fa-file-signature me-2 text-danger"></i> Purchase Orders
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('goods_receipts'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('goods-receipts*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('goods-receipts.index') }}">
                                                <i class="fa-solid fa-boxes-packing me-2 text-danger"></i> Goods Receipt Notes
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('purchase_invoices'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('purchase_invoices*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('purchase_invoices.index') }}">
                                                <i class="fa-solid fa-file-invoice me-2 text-danger"></i> Purchase Invoices
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('supplier_returns'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('supplier-returns*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('supplier-returns.index') }}">
                                                <i class="fa-solid fa-rotate-left me-2 text-danger"></i> Supplier Returns
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('vendor_payments'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('vendor_payments*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('vendor_payments.index') }}">
                                                <i class="fa-solid fa-credit-card me-2 text-danger"></i> Vendor Payments
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('vendor_balance'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/vendor-balance*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('vendor.balance.summary') }}">
                                                <i class="fa-solid fa-truck-field me-2 text-danger"></i> Vendor Balance
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('procurement_balances') || auth()->user()->canShowMenu('procurement_purchases'))
                                        <li class="nav-item">
                                            <a class="nav-link text-dark" href="#" data-bs-toggle="collapse" data-bs-target="#vendorReportsMenu" aria-expanded="{{ request()->is('vendors/reports*') ? 'true' : 'false' }}">
                                                <i class="fa-solid fa-file-contract me-2 text-danger"></i> Procurement Reports
                                                <i class="fa-solid fa-chevron-down ms-auto small"></i>
                                            </a>
                                            <div class="collapse {{ request()->is('vendors/reports*') ? 'show' : '' }} ps-3" id="vendorReportsMenu">
                                                <ul class="nav flex-column border-start ms-2 ps-2">
                                                    @if(auth()->user()->canShowMenu('procurement_balances'))
                                                    <li class="nav-item">
                                                        <a class="nav-link {{ request()->is('vendors/reports/balances') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('vendors.reports.balances') }}">Vendor Balances</a>
                                                    </li>
                                                    @endif
                                                    @if(auth()->user()->canShowMenu('procurement_purchases'))
                                                    <li class="nav-item">
                                                        <a class="nav-link {{ request()->is('vendors/reports/purchases') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('vendors.reports.purchases') }}">Purchases Report</a>
                                                    </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            {{-- DOCTOR ANALYTICS --}}
                            @if(auth()->user()->canShowMenu('doctor_analytics') || auth()->user()->canShowMenu('doctor_my_report'))
                            @php
                                $isDoctorAnalyticsActive = request()->is('doctor-analytics*', 'doctor/my-report*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-doctor-analytics"
                                    aria-expanded="{{ $isDoctorAnalyticsActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-doctor-analytics"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-user-doctor me-2 text-danger"></i> Doctor Analytics
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isDoctorAnalyticsActive ? 'show' : '' }}" id="sidebar-group-doctor-analytics" data-group-id="doctor-analytics">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('doctor_analytics'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('doctor-analytics*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('doctor-analytics.index') }}">
                                                <i class="fa-solid fa-user-doctor me-2 text-danger"></i> Performance &amp; Revenue
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('doctor_my_report'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('doctor/my-report*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('doctor.my_report') }}">
                                                <i class="fa-solid fa-file-invoice-dollar me-2 text-danger"></i> My Performance &amp; Financials
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('finance_dashboard') || auth()->user()->canShowMenu('finance_income') || auth()->user()->canShowMenu('finance_expense') || auth()->user()->canShowMenu('finance_profit_loss') || auth()->user()->canShowMenu('finance_cash_flow') || auth()->user()->canShowMenu('finance_daily_collection') || auth()->user()->canShowMenu('finance_outstanding_bills') || auth()->user()->canShowMenu('finance_opd_revenue') || auth()->user()->canShowMenu('finance_ipd_revenue') || auth()->user()->canShowMenu('finance_pharmacy_revenue'))
                            @php
                                $isFinanceReportsActive = request()->is('finance/dashboard*', 'finance/reports/income*', 'finance/reports/expense*', 'finance/reports/profit-loss*', 'finance/reports/cash-flow*', 'finance/reports/daily-collection*', 'finance/reports/outstanding-bills*', 'finance/reports/opd-revenue*', 'finance/reports/ipd-revenue*', 'finance/reports/pharmacy-revenue*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-finance-reports"
                                    aria-expanded="{{ $isFinanceReportsActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-finance-reports"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-file-invoice-dollar me-2 text-danger"></i> Finance Reports
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isFinanceReportsActive ? 'show' : '' }}" id="sidebar-group-finance-reports" data-group-id="finance-reports">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('finance_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/dashboard') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.dashboard') }}">
                                                <i class="fa-solid fa-chart-pie me-2 text-danger"></i> Finance Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_income'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/income') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.income') }}">
                                                <i class="fa-solid fa-wallet me-2 text-danger"></i> Income Report
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_expense'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/expense') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.expense') }}">
                                                <i class="fa-solid fa-receipt me-2 text-danger"></i> Expense Report
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_profit_loss'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/profit-loss') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.profitLoss') }}">
                                                <i class="fa-solid fa-scale-balanced me-2 text-danger"></i> Profit & Loss
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_cash_flow'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/cash-flow') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.cashFlow') }}">
                                                <i class="fa-solid fa-money-bill-transfer me-2 text-danger"></i> Cash Flow
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_daily_collection'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/daily-collection') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.dailyCollection') }}">
                                                <i class="fa-solid fa-calendar-day me-2 text-danger"></i> Daily Collection
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_outstanding_bills'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/outstanding-bills') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.outstandingBills') }}">
                                                <i class="fa-solid fa-file-invoice-dollar me-2 text-danger"></i> Outstanding Bills
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_opd_revenue'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/opd-revenue') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.opdRevenue') }}">
                                                <i class="fa-solid fa-stethoscope me-2 text-danger"></i> OPD Revenue
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_ipd_revenue'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/ipd-revenue') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.ipdRevenue') }}">
                                                <i class="fa-solid fa-bed-pulse me-2 text-danger"></i> IPD Revenue
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_pharmacy_revenue'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports/pharmacy-revenue') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.pharmacyRevenue') }}">
                                                <i class="fa-solid fa-prescription-bottle-medical me-2 text-danger"></i> Pharmacy Revenue
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('erp_coa') || auth()->user()->canShowMenu('erp_groups') || auth()->user()->canShowMenu('erp_periods') || auth()->user()->canShowMenu('erp_journal') || auth()->user()->canShowMenu('erp_ledger') || auth()->user()->canShowMenu('finance_custom_report'))
                            @php
                                $isErpFinanceActive = request()->is('erp*', 'finance/custom-report*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-erp-finance"
                                    aria-expanded="{{ $isErpFinanceActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-erp-finance"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-building-columns me-2 text-danger"></i> ERP Finance
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isErpFinanceActive ? 'show' : '' }}" id="sidebar-group-erp-finance" data-group-id="erp-finance">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('erp_coa'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('erp/coa*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('erp.coa.index') }}">
                                                <i class="fa-solid fa-sitemap me-2 text-danger"></i> Chart of Accounts
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('erp_groups'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('erp/groups*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('erp.groups.index') }}">
                                                <i class="fa-solid fa-folder-tree me-2 text-danger"></i> Account Groups
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('erp_periods'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('erp/fiscal-years*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('erp.fiscal-years.index') }}">
                                                <i class="fa-solid fa-calendar-days me-2 text-danger"></i> Fiscal Years
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('erp_journal'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('erp/journal-entries*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('erp.journal-entries.index') }}">
                                                <i class="fa-solid fa-book me-2 text-danger"></i> Journal Entries
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('erp_ledger'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('erp/ledger*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('erp.ledger.index') }}">
                                                <i class="fa-solid fa-receipt me-2 text-danger"></i> General Ledger
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_custom_report'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/custom-report*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.custom_report.builder') }}">
                                                <i class="fa-solid fa-sliders me-2 text-danger"></i> Report Builder
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('finance_bi_dashboard') || auth()->user()->canShowMenu('finance_kpi_analytics') || auth()->user()->canShowMenu('finance_reports_index') || auth()->user()->canShowMenu('finance_budgets') || auth()->user()->canShowMenu('finance_cost_centers'))
                            @php
                                $isFinancialBiReportsActive = request()->is('finance/bi*', 'finance/budgets*', 'finance/cost-centers*') || (request()->is('finance/reports*') && !request()->is('finance/reports/income*', 'finance/reports/expense*', 'finance/reports/profit-loss*', 'finance/reports/cash-flow*', 'finance/reports/daily-collection*', 'finance/reports/outstanding-bills*', 'finance/reports/opd-revenue*', 'finance/reports/ipd-revenue*', 'finance/reports/pharmacy-revenue*', 'finance/reports/patient-balance*', 'finance/reports/vendor-balance*', 'finance/reports/employee-balance*'));
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-financial-bi-reports"
                                    aria-expanded="{{ $isFinancialBiReportsActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-financial-bi-reports"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-chart-pie me-2 text-danger"></i> Financial BI &amp; Reports
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isFinancialBiReportsActive ? 'show' : '' }}" id="sidebar-group-financial-bi-reports" data-group-id="financial-bi-reports">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('finance_bi_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/bi/dashboard*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.bi.dashboard') }}">
                                                <i class="fa-solid fa-chart-line me-2 text-danger"></i> BI Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_kpi_analytics'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/bi/kpi*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.bi.kpi') }}">
                                                <i class="fa-solid fa-gauge-high me-2 text-danger"></i> KPI Analytics
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_reports_index'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/reports*') && !request()->is('finance/reports/*') && !request()->is('finance/reports/trial-balance') && !request()->is('finance/reports/balance-sheet') && !request()->is('finance/reports/statement-profit-loss') && !request()->is('finance/reports/general-ledger') && !request()->is('finance/reports/journal') && !request()->is('finance/reports/statement-cash-flow') && !request()->is('finance/reports/account-ledger') && !request()->is('finance/reports/summary') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.reports.index') }}">
                                                <i class="fa-solid fa-folder-open me-2 text-danger"></i> Financial Reports
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_budgets'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/budgets*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.budgets.index') }}">
                                                <i class="fa-solid fa-calculator me-2 text-danger"></i> Budgets
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('finance_cost_centers'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('finance/cost-centers*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('finance.cost_centers.index') }}">
                                                <i class="fa-solid fa-landmark me-2 text-danger"></i> Cost Centers
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('assets_dashboard') || auth()->user()->canShowMenu('assets_list') || auth()->user()->canShowMenu('assets_categories') || auth()->user()->canShowMenu('assets_transfers') || auth()->user()->canShowMenu('assets_maintenance') || auth()->user()->canShowMenu('assets_depreciations') || auth()->user()->canShowMenu('assets_reports'))
                            @php
                                $isFixedAssetsActive = request()->is('assets*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-fixed-assets"
                                    aria-expanded="{{ $isFixedAssetsActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-fixed-assets"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-building me-2 text-danger"></i> Fixed Assets ERP
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isFixedAssetsActive ? 'show' : '' }}" id="sidebar-group-fixed-assets" data-group-id="fixed-assets">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('assets_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/dashboard*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.dashboard') }}">
                                                <i class="fa-solid fa-chart-pie me-2 text-danger"></i> Asset Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('assets_list'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/items*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.items.index') }}">
                                                <i class="fa-solid fa-cubes me-2 text-danger"></i> Asset Register
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('assets_categories'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/categories*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.categories.index') }}">
                                                <i class="fa-solid fa-folder me-2 text-danger"></i> Asset Categories
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('assets_transfers'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/transfers*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.transfers.index') }}">
                                                <i class="fa-solid fa-truck-arrow-right me-2 text-danger"></i> Asset Transfers
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('assets_maintenance'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/maintenances*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.maintenances.index') }}">
                                                <i class="fa-solid fa-screwdriver-wrench me-2 text-danger"></i> Asset Maintenance
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('assets_depreciations'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/depreciations*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.depreciations.index') }}">
                                                <i class="fa-solid fa-calculator me-2 text-danger"></i> Depreciation
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('assets_reports'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('assets/reports*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('assets.reports.index') }}">
                                                <i class="fa-solid fa-file-lines me-2 text-danger"></i> Asset Reports
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('inv_dashboard') || auth()->user()->canShowMenu('inv_warehouses') || auth()->user()->canShowMenu('inv_categories') || auth()->user()->canShowMenu('inv_items') || auth()->user()->canShowMenu('inv_stock') || auth()->user()->canShowMenu('inv_movements') || auth()->user()->canShowMenu('inv_requests') || auth()->user()->canShowMenu('inv_transfers') || auth()->user()->canShowMenu('inv_reports'))
                            @php
                                $isInventoryActive = request()->is('inventory*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-inventory-warehouse"
                                    aria-expanded="{{ $isInventoryActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-inventory-warehouse"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-boxes-stacked me-2 text-danger"></i> Inventory &amp; Warehouse
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isInventoryActive ? 'show' : '' }}" id="sidebar-group-inventory-warehouse" data-group-id="inventory-warehouse">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('inv_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/dashboard*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.dashboard') }}">
                                                <i class="fa-solid fa-boxes-stacked me-2 text-danger"></i> Inventory Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_warehouses'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/warehouses*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.warehouses.index') }}">
                                                <i class="fa-solid fa-warehouse me-2 text-danger"></i> Warehouses
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_categories'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/categories*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.categories.index') }}">
                                                <i class="fa-solid fa-tags me-2 text-danger"></i> Item Categories
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_items'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/items*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.items.index') }}">
                                                <i class="fa-solid fa-box-open me-2 text-danger"></i> Item Master
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_stock'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/stock*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.stock.index') }}">
                                                <i class="fa-solid fa-layer-group me-2 text-danger"></i> Stock Levels
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_movements'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/movements*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.movements.index') }}">
                                                <i class="fa-solid fa-arrows-left-right me-2 text-danger"></i> Stock Movements
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_requests'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/requests*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.requests.index') }}">
                                                <i class="fa-solid fa-clipboard-list me-2 text-danger"></i> Stock Requests
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_transfers'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/transfers*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.transfers.index') }}">
                                                <i class="fa-solid fa-truck-ramp-box me-2 text-danger"></i> Stock Transfers
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('inv_reports'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('inventory/reports*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('inv.reports.stock_ledger') }}">
                                                <i class="fa-solid fa-chart-column me-2 text-danger"></i> Inventory Reports
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('user_management') || auth()->user()->canShowMenu('role_management') || auth()->user()->canShowMenu('system_settings') || auth()->user()->canShowMenu('system_audit_logs'))
                            @php
                                $isAdministrationActive = request()->is('users*', 'root-admin/roles*', 'root-admin/settings*', 'root-admin/audit-logs*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-administration"
                                    aria-expanded="{{ $isAdministrationActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-administration"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-gear me-2 text-danger"></i> Administration
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isAdministrationActive ? 'show' : '' }}" id="sidebar-group-administration" data-group-id="administration">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->canShowMenu('user_management'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('users*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('users.index') }}">
                                                <i class="fa-solid fa-users-gear me-2 text-danger"></i> User Management
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('role_management'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/roles*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('root_admin.roles.index') }}">
                                                <i class="fa-solid fa-shield-halved me-2 text-danger"></i> Role Management
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('system_settings'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/settings*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('root_admin.settings') }}">
                                                <i class="fa-solid fa-gears me-2 text-danger"></i> System Settings
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->canShowMenu('system_audit_logs'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/audit-logs*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('root_admin.audit_logs') }}">
                                                <i class="fa-solid fa-scroll me-2 text-danger"></i> Audit Logs
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_dashboard') || auth()->user()->canShowMenu('ra_user_management') || auth()->user()->canShowMenu('ra_role_management') || auth()->user()->canShowMenu('ra_system_settings') || auth()->user()->canShowMenu('ra_sessions') || auth()->user()->canShowMenu('ra_audit_logs') || auth()->user()->canShowMenu('ra_backups') || auth()->user()->canShowMenu('ra_hospital_settings') || auth()->user()->canShowMenu('ra_footer_settings'))
                            @php
                                $isRootAdminActive = request()->is('root-admin*') || ((auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_user_management')) && request()->is('users*'));
                                $raColor = auth()->user()->isRootAdmin() ? '#c9a227' : '#94a3b8';
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-root-admin"
                                    aria-expanded="{{ $isRootAdminActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-root-admin"
                                    role="button"
                                    tabindex="0"
                                    style="color: {{ $raColor }};">
                                    <span class="d-flex align-items-center" style="color: {{ $raColor }};">
                                        <i class="fa-solid fa-shield-halved me-2 text-danger"></i> Root Administrator
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isRootAdminActive ? 'show' : '' }}" id="sidebar-group-root-admin" data-group-id="root-admin">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_dashboard'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/dashboard') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.dashboard') }}" style="{{ request()->is('root-admin/dashboard') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-gauge-high me-2" style="color:{{ $raColor }};"></i> RA Dashboard
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_user_management'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('users*') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('users.index') }}" style="{{ request()->is('users*') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-users-gear me-2" style="color:{{ $raColor }};"></i> User Management
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_role_management'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/roles*') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.roles.index') }}" style="{{ request()->is('root-admin/roles*') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-shield-halved me-2" style="color:{{ $raColor }};"></i> Role Management
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_system_settings'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/settings') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.settings') }}" style="{{ request()->is('root-admin/settings') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-gears me-2" style="color:{{ $raColor }};"></i> System Settings
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_sessions'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/sessions') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.sessions') }}" style="{{ request()->is('root-admin/sessions') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-users-line me-2" style="color:{{ $raColor }};"></i> Sessions & Security
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_audit_logs'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/audit-logs') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.audit_logs') }}" style="{{ request()->is('root-admin/audit-logs') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-scroll me-2" style="color:{{ $raColor }};"></i> Audit Logs
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_backups'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/backups') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.backups') }}" style="{{ request()->is('root-admin/backups') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-database me-2" style="color:{{ $raColor }};"></i> Backup & Restore
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_hospital_settings'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/hospital-settings') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.hospital_settings') }}" style="{{ request()->is('root-admin/hospital-settings') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-hospital me-2" style="color:{{ $raColor }};"></i> Hospital Settings
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_footer_settings'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('root-admin/footer') ? 'active fw-bold' : 'text-dark' }}" href="{{ route('root_admin.footer') }}" style="{{ request()->is('root-admin/footer') ? 'color:'.$raColor.';' : '' }}">
                                                <i class="fa-solid fa-shoe-prints me-2" style="color:{{ $raColor }};"></i> Footer Settings
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            @endif

                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('subscription_customers') || auth()->user()->canShowMenu('subscription_plans') || auth()->user()->canShowMenu('subscription_payments') || auth()->user()->canShowMenu('my_subscription'))
                            @php
                                $isSubActive = request()->is('subscriptions*') || request()->is('my-subscription*');
                            @endphp
                            <div class="sidebar-group">
                                <div class="sidebar-group-header d-flex justify-content-between align-items-center px-3 text-dark"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sidebar-group-subscriptions"
                                    aria-expanded="{{ $isSubActive ? 'true' : 'false' }}"
                                    aria-controls="sidebar-group-subscriptions"
                                    role="button"
                                    tabindex="0">
                                    <span class="d-flex align-items-center">
                                        <i class="fa-solid fa-id-card-clip me-2 text-danger"></i> Subscription Management
                                    </span>
                                    <i class="fa-solid fa-chevron-right sidebar-chevron"></i>
                                </div>
                                <div class="collapse sidebar-group-collapse {{ $isSubActive ? 'show' : '' }}" id="sidebar-group-subscriptions" data-group-id="subscriptions">
                                    <ul class="nav flex-column mb-2">
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('subscription_customers'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('subscriptions/customers*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('subscriptions.customers.index') }}">
                                                <i class="fa-solid fa-building-user me-2 text-danger"></i> Customers
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('subscription_plans'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('subscriptions/plans*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('subscriptions.plans.index') }}">
                                                <i class="fa-solid fa-layer-group me-2 text-danger"></i> Subscription Plans
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('subscription_payments'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('subscriptions/payments*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('subscriptions.payments.index') }}">
                                                <i class="fa-solid fa-receipt me-2 text-danger"></i> Payment Records
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('my_subscription'))
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->is('my-subscription*') ? 'active text-danger fw-bold' : 'text-dark' }}" href="{{ route('subscriptions.my') }}">
                                                <i class="fa-solid fa-id-card me-2 text-danger"></i> My Subscription
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @endif

                            @if(auth()->user()->canShowMenu('sidebar_user_profile'))
                            {{-- User Profile — inside scroll flow: anchors to bottom when content is short,
                                 naturally follows content when sidebar overflows (no overlay) --}}
                            <div class="sidebar-profile-footer flex-shrink-0 mt-auto border-top py-3 px-3">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ Auth::user()->avatar_url }}" alt="Avatar" class="rounded-circle border border-light shadow-sm flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px; min-height: 36px; aspect-ratio: 1 / 1; object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold small text-dark" style="font-size:0.82rem;">{{ Str::limit(Auth::user()->name, 18) }}</div>
                                        @if(Auth::user()->isRootAdmin())
                                            <span class="badge border" style="font-size:0.65rem; background:#1a1200; color:#c9a227; border-color:#c9a227 !important;">
                                                <i class="fa-solid fa-crown me-1"></i>ROOT ADMIN
                                            </span>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle" style="font-size:0.65rem;">{{ str_replace('_',' ', strtoupper(Auth::user()->role)) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>{{-- /.sidebar-content-scroll --}}
                    </nav>

                    <!-- Main Content -->
                    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                        @yield('content')
                        <!-- Global System Footer -->
                        @include('partials.global_footer')
                    </main>
                </div>
            </div>
            @else
                <div class="d-flex flex-column min-vh-100 w-100">
                    <div class="flex-grow-1">
                        @yield('content')
                    </div>
                    <!-- Global System Footer for Guest/Auth-less Views -->
                    <div class="px-md-4">
                        @include('partials.global_footer')
                    </div>
                </div>
            @endauth
        </main>
    </div>
    <!-- Scripts -->
    <script src="{{ asset('assets/vendor/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    
    <!-- DataTables & SweetAlert2 JS -->
    <script src="{{ asset('assets/datatables/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/responsive.bootstrap5.min.js') }}"></script>
    <!-- DataTables Buttons (Export) -->
    <script src="{{ asset('assets/vendor/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/buttons.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/html2pdf.bundle.min.js') }}"></script>

    <script>
        // Global PDF download helper
        window.downloadPDF = function(elementId, filename, isLandscape = false) {
            const element = document.getElementById(elementId);
            if (!element) {
                console.error('Element not found for PDF export:', elementId);
                return;
            }
            
            // Temporarily strip theme attribute to prevent dark mode styled canvas captures
            const htmlEl = document.documentElement;
            const currentTheme = htmlEl.getAttribute('data-theme');
            if (currentTheme) {
                htmlEl.removeAttribute('data-theme');
            }
            
            element.classList.add('pdf-mode');
            
            const opt = {
                margin:       [10, 10, 10, 10], // top, left, bottom, right in mm
                filename:     filename || 'Document.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: isLandscape ? 'landscape' : 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save().then(() => {
                element.classList.remove('pdf-mode');
                if (currentTheme) {
                    htmlEl.setAttribute('data-theme', currentTheme);
                }
            }).catch(err => {
                console.error('PDF generation error:', err);
                element.classList.remove('pdf-mode');
                if (currentTheme) {
                    htmlEl.setAttribute('data-theme', currentTheme);
                }
            });
        };

        // Suppress DataTables browser alert popups — route errors to console instead
        $.fn.dataTable.ext.errMode = 'none';
        $(document).on('error.dt', function(e, settings, techNote, message) {
            console.error('DataTables error (table: #' + (settings.sTableId || 'unknown') + '):', message);
            console.error('Reference: http://datatables.net/tn/' + techNote);
        });

        $(document).ready(function() {
            // Initialize DataTables with Export Buttons
            if($('.datatable').length) {
                $('.datatable').each(function() {
                    let $table = $(this);
                    let orderAttr = $table.attr('data-order');
                    let orderVal = undefined;
                    if (orderAttr !== undefined) {
                        try {
                            orderVal = JSON.parse(orderAttr);
                        } catch(e) {
                            orderVal = undefined;
                        }
                    }
                    let orderingVal = $table.attr('data-ordering') !== undefined ? ($table.attr('data-ordering') === 'true') : true;

                    let canExport = $table.attr('data-can-export') !== undefined ? ($table.attr('data-can-export') === 'true') : true;
                    let canPrint = $table.attr('data-can-print') !== undefined ? ($table.attr('data-can-print') === 'true') : true;

                    let dtButtons = [];
                    if (canExport) {
                        dtButtons.push({
                            extend: 'excel',
                            text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                            className: 'btn btn-sm btn-success me-1',
                            exportOptions: { columns: ':not(:last-child)' },
                            title: document.title
                        });
                        dtButtons.push({
                            extend: 'pdf',
                            text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF',
                            className: 'btn btn-sm btn-danger me-1',
                            exportOptions: { columns: ':not(:last-child)' },
                            title: document.title,
                            orientation: 'landscape',
                            pageSize: 'A4',
                            customize: function(doc) {
                                // Set page margins for print spacing
                                doc.pageMargins = [20, 55, 20, 45];
                                
                                // Custom header showing hospital info
                                doc['header'] = (function(page, pages) {
                                    let logoBase64 = @json($logoBase64);
                                    let hospitalName = @json($hospitalName);
                                    let hospitalAddress = @json(\App\Models\Setting::get("hospital_address", ""));
                                    let hospitalPhone = @json(\App\Models\Setting::get("hospital_phone", ""));
                                    let hospitalEmail = @json(\App\Models\Setting::get("hospital_email", ""));
                                    let hospitalWebsite = @json(\App\Models\Setting::get("hospital_website", ""));
                                    
                                    let contactInfo = [];
                                    if (hospitalPhone) contactInfo.push('Tel: ' + hospitalPhone);
                                    if (hospitalEmail) contactInfo.push('Email: ' + hospitalEmail);
                                    if (hospitalWebsite) contactInfo.push('Web: ' + hospitalWebsite);
                                    
                                    let headerColumns = [];
                                    
                                    if (logoBase64) {
                                        headerColumns.push({
                                            image: logoBase64,
                                            width: 45,
                                            margin: [20, 10, 10, 0]
                                        });
                                    }
                                    
                                    headerColumns.push({
                                        text: [
                                            { text: hospitalName + '\n', bold: true, fontSize: 11, color: '#0f2027' },
                                            { text: hospitalAddress ? hospitalAddress + '\n' : '', fontSize: 8, color: '#555555' },
                                            { text: contactInfo.join(' | '), fontSize: 8, color: '#555555' }
                                        ],
                                        alignment: 'left',
                                        margin: [logoBase64 ? 0 : 20, 10, 0, 0],
                                        width: '*'
                                    });
                                    
                                    let reportTitle = doc.content[0] && doc.content[0].text ? doc.content[0].text : document.title;
                                    let dtThemeColor = @json(\App\Models\Setting::get('theme_accent_red', '#10b981'));
                                    headerColumns.push({
                                        text: [
                                            { text: reportTitle.toUpperCase() + '\n', bold: true, fontSize: 10, color: dtThemeColor },
                                            { text: 'Generated: ' + new Date().toLocaleString(), fontSize: 8, color: '#555555' }
                                        ],
                                        alignment: 'right',
                                        margin: [0, 10, 20, 0],
                                        width: 'auto'
                                    });
                                    
                                    return {
                                        columns: headerColumns
                                    };
                                });
                                
                                // Custom footer showing Page X of Y and confidentiality meta
                                doc['footer'] = (function(page, pages) {
                                    let sysTitle = @json($systemTitle ?: 'HMS');
                                    let devText = @json($devText);
                                    let copyrightText = @json(\App\Models\Setting::get("footer_copyright", ""));
                                    let printedBy = @json(auth()->check() ? auth()->user()->name : 'Guest');
                                    let printedByRole = @json(auth()->check() ? ucwords(str_replace('_', ' ', auth()->user()->role)) : '');
                                    
                                    let userInfo = 'Printed By: ' + printedBy + (printedByRole ? ' (' + printedByRole + ')' : '');
                                    let footerLeftText = sysTitle + (devText ? ' | ' + devText : '') + ' | ' + userInfo + ' | Printed On: ' + new Date().toLocaleString();
                                    
                                    return {
                                        columns: [
                                            {
                                                text: footerLeftText,
                                                alignment: 'left',
                                                fontSize: 7.5,
                                                color: '#777777',
                                                margin: [20, 0, 0, 10],
                                                width: '*'
                                            },
                                            {
                                                text: 'Page 1-' + page,
                                                alignment: 'right',
                                                fontSize: 8,
                                                margin: [0, 0, 20, 10],
                                                width: 'auto'
                                            }
                                        ]
                                    };
                                });
                                
                                // Prevent rows from breaking across pages
                                if (doc.content[1] && doc.content[1].table) {
                                    doc.content[1].table.dontBreakRows = true;
                                }
                            }
                        });
                    }

                    if (canPrint) {
                        dtButtons.push({
                            extend: 'print',
                            text: '<i class="fa-solid fa-print me-1"></i> Print',
                            className: 'btn btn-sm btn-secondary',
                            exportOptions: { columns: ':not(:last-child)' },
                            title: '',
                            customize: function ( win ) {
                                // 1. Add hospital header
                                let headerHtml = {!! json_encode(view('partials.print_header', ['title' => 'REPORT'])->render()) !!};
                                let actualTitle = $('h2.fw-bold, h1, h2, h3').first().text().trim() || document.title;
                                headerHtml = headerHtml.replace('REPORT', actualTitle);
                                
                                $(win.document.body).prepend(headerHtml);
                                
                                // 2. Add print footer with "Page 1-1" layout
                                let footerHtml = {!! json_encode(view('partials.print_footer')->render()) !!};
                                let pageNumHtml = '<span class="footer-page-num">Page 1-1</span><span class="footer-spacer">&middot;</span>';
                                footerHtml = footerHtml.replace('<div class="footer-meta">', '<div class="footer-meta">' + pageNumHtml);
                                
                                $(win.document.body).append(footerHtml);
                                
                                // 3. Inject paper-size-aware @page rule + layout improvements
                                const _paperSize = @json($printPaperSize);
                                const _fontSize  = @json($printFontSize);
                                let customStyle = `
                                    <style>
                                        @page {
                                            size: auto;
                                            margin: 10mm 12mm 12mm 12mm;
                                        }
                                        img.header-logo-img, .header-logo-wrap img {
                                            max-height: 48px !important;
                                            max-width: 120px !important;
                                            width: auto !important;
                                            height: auto !important;
                                            object-fit: contain !important;
                                            display: block !important;
                                        }
                                        table { width: 100% !important; border-collapse: collapse; }
                                        table thead { display: table-header-group !important; }
                                        table tfoot { display: table-footer-group !important; }
                                        table tr {
                                            page-break-inside: avoid !important;
                                            break-inside: avoid !important;
                                        }
                                        h1, h2, h3, h4, h5, h6 {
                                            page-break-after: avoid !important;
                                            break-after: avoid !important;
                                        }
                                        .table-responsive { overflow: visible !important; }
                                        body {
                                            background-color: #fff !important;
                                            color: #000 !important;
                                            font-size: ${_fontSize};
                                            line-height: 1.5;
                                        }
                                        .table th, table th, thead th {
                                            background-color: transparent !important;
                                            background: transparent !important;
                                            color: #111827 !important;
                                            border-top: 1.5px solid #374151 !important;
                                            border-bottom: 1.5px solid #374151 !important;
                                            font-weight: 700 !important;
                                            font-size: 0.82rem !important;
                                            text-transform: uppercase !important;
                                            letter-spacing: 0.05em !important;
                                            padding: 8px 10px !important;
                                            -webkit-print-color-adjust: exact;
                                            print-color-adjust: exact;
                                        }
                                    </style>
                                `;
                                $(win.document.head).append(customStyle);
                            }
                        });
                    }

                    let dtInstance = $table.DataTable({
                        responsive: true,
                        order: orderVal,
                        ordering: orderingVal,
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                        dom: '<"row align-items-center mb-3"<"col-md-4"l><"col-md-4 text-md-center text-start mb-2 mb-md-0"B><"col-md-4 text-md-end text-start"f>><"row"<"col-12"rt>><"row mt-2"<"col-sm-5"i><"col-sm-7"p>>',
                        buttons: dtButtons,
                        language: {
                            search: "<i class='fa-solid fa-magnifying-glass text-muted me-1'></i>",
                            searchPlaceholder: "Search records...",
                            lengthMenu: 'Show _MENU_ entries'
                        }
                    });

                    // Search Highlighting Logic
                    dtInstance.on('draw', function() {
                        let body = $table.find('tbody');
                        let searchVal = dtInstance.search();
                        
                        // Remove previous highlighting
                        body.find('span.highlight').each(function() {
                            $(this).replaceWith($(this).html());
                        });

                        if (searchVal.trim() !== '') {
                            let cleanSearchVal = searchVal.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
                            let regex = new RegExp(cleanSearchVal, 'gi');
                            
                            body.find('td').each(function() {
                                let td = $(this);
                                // Skip action buttons, forms, dropdowns, and hidden elements to preserve HTML tree integrity
                                if (td.hasClass('text-end') || td.find('form').length || td.find('.dropdown').length || td.hasClass('d-none')) {
                                    return;
                                }

                                td.contents().each(function() {
                                    if (this.nodeType === 3) { // Text Node
                                        let text = this.nodeValue;
                                        if (regex.test(text)) {
                                            let highlighted = text.replace(regex, function(match) {
                                                return '<span class="highlight">' + match + '</span>';
                                            });
                                            $(this).replaceWith(highlighted);
                                        }
                                    }
                                });
                            });
                        }
                    });
                });
            }

            // Recalc responsive DataTables when switching tabs
            $(document).on('shown.bs.tab', 'button[data-bs-toggle="tab"]', function (e) {
                if (typeof $.fn.dataTable !== 'undefined') {
                    $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
                }
            });

            // Global SweetAlert for Delete Forms
            $(document).on('submit', '.delete-form', function(e) {
                e.preventDefault();
                let form = this;
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d32f2f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });

            // Global SweetAlert for Salary Advance Approvals
            $(document).on('submit', '.approve-advance-form', function(e) {
                e.preventDefault();
                let form = this;
                Swal.fire({
                    title: 'Approve Salary Advance?',
                    text: "Are you sure you want to approve this salary advance request?",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Approve!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });

            // SweetAlert Toasts for Session Messages
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });

            @if(session('success'))
                Toast.fire({
                    icon: 'success',
                    title: "{{ session('success') }}"
                });
            @endif

            @if(session('error'))
                Toast.fire({
                    icon: 'error',
                    title: "{{ session('error') }}"
                });
            @endif

            // ============================================================
            // GROUP 12: Extended Flash Handlers
            // ============================================================

            @if(session('warning'))
                Toast.fire({
                    icon: 'warning',
                    title: "{{ addslashes(session('warning')) }}"
                });
            @endif

            @if(session('csrf_expired'))
                Swal.fire({
                    icon: 'info',
                    title: 'Session Expired',
                    html: 'Your session has expired or the page was inactive for too long.<br>Please refresh the page and try again.',
                    confirmButtonText: 'Refresh Now',
                    confirmButtonColor: '#d32f2f'
                }).then(function() { window.location.reload(); });
            @endif

            @if(session('validation_errors') && is_array(session('validation_errors')))
                (function() {
                    var msgs = @json(session('validation_errors'));
                    var html = '<ul class="text-start mb-0">';
                    for (var i = 0; i < msgs.length; i++) { html += '<li>' + msgs[i] + '</li>'; }
                    html += '</ul>';
                    Swal.fire({
                        icon: 'warning',
                        title: 'Validation Error',
                        html: html,
                        confirmButtonColor: '#d32f2f'
                    });
                })();
            @endif

            {{-- Global $errors → SweetAlert popup for standard web form submissions --}}
            {{-- The existing alert-danger inline block is preserved; this adds a parallel popup --}}
            @if(isset($errors) && $errors->any())
                (function() {
                    var errs = @json($errors->all());
                    var html = '<ul class="text-start mb-0">';
                    for (var i = 0; i < errs.length; i++) { html += '<li>' + errs[i] + '</li>'; }
                    html += '</ul>';
                    Swal.fire({
                        icon: 'warning',
                        title: 'Validation Error',
                        html: html,
                        confirmButtonColor: '#d32f2f'
                    });
                })();
            @endif

            // ============================================================
            // GROUP 12: Global AJAX Error Handler Helper
            // Usage: In any AJAX error callback, call window.hmsHandleAjaxError(xhr)
            // This handles 422, 403, 404, 419 with friendly SweetAlert popups.
            // HTTP 500 is kept as a DISTINCT "System Error" — NEVER labeled "Validation Error".
            // ============================================================
            window.hmsHandleAjaxError = function(xhr) {
                if (!xhr) return;
                var status = xhr.status;
                var json   = null;
                try { json = typeof xhr.responseJSON !== 'undefined' ? xhr.responseJSON : JSON.parse(xhr.responseText); } catch(e) {}

                if (status === 422) {
                    // Validation error — friendly popup
                    var msgs = [];
                    if (json && json.messages && json.messages.length > 0) {
                        msgs = json.messages;
                    } else if (json && json.errors) {
                        // Parse Laravel field-error object format
                        var errs = json.errors;
                        for (var field in errs) {
                            if (errs.hasOwnProperty(field)) {
                                var fieldErrs = Array.isArray(errs[field]) ? errs[field] : [errs[field]];
                                for (var j = 0; j < fieldErrs.length; j++) { msgs.push(fieldErrs[j]); }
                            }
                        }
                    } else if (json && json.message) {
                        msgs = [json.message];
                    }
                    var html = msgs.length > 1
                        ? '<ul class="text-start mb-0">' + msgs.map(function(m){ return '<li>'+m+'</li>'; }).join('') + '</ul>'
                        : (msgs.length === 1 ? msgs[0] : 'Please correct the highlighted information before continuing.');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Validation Error',
                        html: html,
                        confirmButtonColor: '#d32f2f'
                    });

                } else if (status === 403) {
                    // Authorization error
                    var msg403 = (json && json.message) ? json.message : 'You do not have permission to perform this action.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Access Denied',
                        text: msg403,
                        confirmButtonColor: '#d32f2f'
                    });

                } else if (status === 404) {
                    Swal.fire({
                        icon: 'question',
                        title: 'Not Found',
                        text: 'The requested record could not be found.',
                        confirmButtonColor: '#d32f2f'
                    });

                } else if (status === 419) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Session Expired',
                        html: 'Your session has expired. Please refresh the page and try again.',
                        confirmButtonText: 'Refresh Now',
                        confirmButtonColor: '#d32f2f'
                    }).then(function() { window.location.reload(); });

                } else if (status >= 500) {
                    // Genuine server/system error — labeled as System Error, NEVER Validation Error
                    Swal.fire({
                        icon: 'error',
                        title: 'System Error',
                        html: 'An unexpected server error occurred. The technical team has been notified. Please try again later.',
                        confirmButtonColor: '#d32f2f'
                    });

                } else if (status === 0 || xhr.statusText === 'abort') {
                    // Network error or request cancelled — silent, or log to console only
                    console.warn('HMS: Request aborted or network unavailable (status ' + status + ')');
                }
            };
        });
    </script>
    <!-- Select2 JS -->
    <script src="{{ asset('assets/vendor/select2.min.js') }}"></script>
    @stack('scripts')
    <!-- ============================================================
         GLOBAL SELECT2 AUTO-INITIALIZATION
         Runs after Select2 JS + all push('scripts') stacks.
         Initializes every .select2 element that has NOT already been
         initialized by a page-level push('scripts') block.
    ============================================================ -->
    <script>
    (function() {
        function initGlobalSelect2() {
            if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
            jQuery('select.select2').each(function() {
                // Skip if already initialized by a page-level script
                if (jQuery(this).hasClass('select2-hidden-accessible')) return;
                jQuery(this).select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownParent: jQuery(this).closest('.modal').length
                        ? jQuery(this).closest('.modal')
                        : jQuery(document.body)
                });
            });
        }
        // Run after DOM is fully ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initGlobalSelect2);
        } else {
            initGlobalSelect2();
        }
        // Also expose for re-init after dynamic content (modals, AJAX)
        window.hmsInitSelect2 = initGlobalSelect2;
    })();
    </script>

    <!-- ============================================================
         THEME TOGGLE SCRIPT
    ============================================================ -->
    @auth
    <script>
    (function() {
        var btn  = document.getElementById('themeToggleBtn');
        var icon = document.getElementById('themeIcon');
        var lbl  = document.getElementById('themeLabel');
        if (!btn) return;

        function applyTheme(theme) {
            if (theme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                if (icon) { icon.className = 'fa-solid fa-sun me-1'; }
                if (lbl)  { lbl.textContent = 'Light'; }
            } else {
                document.documentElement.removeAttribute('data-theme');
                if (icon) { icon.className = 'fa-solid fa-moon me-1'; }
                if (lbl)  { lbl.textContent = 'Dark'; }
            }
            localStorage.setItem('hms_theme', theme);
        }

        btn.addEventListener('click', function() {
            var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            var next    = current === 'dark' ? 'light' : 'dark';
            applyTheme(next);

            // Persist to database via AJAX
            fetch('{{ route("theme.toggle") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ theme: next })
            }).catch(function(err) {
                console.warn('Theme save failed:', err);
            });
        });
    })();
    </script>

    <!-- ============================================================
         MOBILE SIDEBAR TOGGLE SCRIPT
    ============================================================ -->
    <script>
    (function() {
        var toggleBtn  = document.getElementById('sidebarToggleBtn');
        var sidebar    = document.getElementById('sidebarMenu');
        var overlay    = document.getElementById('sidebarOverlay');
        if (!toggleBtn || !sidebar) return;

        function openSidebar() {
            sidebar.classList.add('sidebar-open');
            overlay.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        function closeSidebar() {
            sidebar.classList.remove('sidebar-open');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
        }
        function toggleSidebar() {
            if (sidebar.classList.contains('sidebar-open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        }

        toggleBtn.addEventListener('click', toggleSidebar);

        // Close when overlay is clicked
        if (overlay) {
            overlay.addEventListener('click', closeSidebar);
        }

        // Close sidebar when a nav link is clicked (mobile navigation)
        sidebar.querySelectorAll('a.nav-link:not([data-bs-toggle])').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth < 768) {
                    closeSidebar();
                }
            });
        });

        // Close sidebar on window resize to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 768) {
                closeSidebar();
            }
        });
    })();
    </script>

    <!-- ============================================================
         COLLAPSIBLE SMART SIDEBAR NAVIGATION SCRIPT
         - Smart Active Group Auto-Expansion (Priority 1)
         - Client-side State Persistence via localStorage (Priority 2)
         - Independent Collapsible Groups (no accordion constraint)
    ============================================================ -->
    <script>
    (function() {
        var STORAGE_KEY = 'hms_sidebar_groups_state';

        function getStoredStates() {
            try {
                var raw = localStorage.getItem(STORAGE_KEY);
                return raw ? JSON.parse(raw) : {};
            } catch (e) {
                return {};
            }
        }

        function saveStoredStates(states) {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(states));
            } catch (e) {}
        }

        function initCollapsibleSidebar() {
            var collapses = document.querySelectorAll('.sidebar-group-collapse');
            if (!collapses.length) return;

            var states = getStoredStates();
            var updatedStates = Object.assign({}, states);

            collapses.forEach(function(collapseEl) {
                var groupId = collapseEl.getAttribute('data-group-id') || collapseEl.id;
                var hasActiveLink = collapseEl.querySelector('.nav-link.active') !== null;
                var headerBtn = document.querySelector('[data-bs-target="#' + collapseEl.id + '"]');

                if (hasActiveLink) {
                    // Priority 1: Current active route — ALWAYS EXPANDED
                    collapseEl.classList.add('show');
                    if (headerBtn) {
                        headerBtn.setAttribute('aria-expanded', 'true');
                        headerBtn.classList.remove('collapsed');
                    }
                    updatedStates[groupId] = 'expanded';
                } else if (states[groupId] !== undefined) {
                    // Priority 2: User saved state in localStorage
                    if (states[groupId] === 'expanded') {
                        collapseEl.classList.add('show');
                        if (headerBtn) {
                            headerBtn.setAttribute('aria-expanded', 'true');
                            headerBtn.classList.remove('collapsed');
                        }
                    } else {
                        collapseEl.classList.remove('show');
                        if (headerBtn) {
                            headerBtn.setAttribute('aria-expanded', 'false');
                            headerBtn.classList.add('collapsed');
                        }
                    }
                } else {
                    // Priority 3: Default collapsed
                    collapseEl.classList.remove('show');
                    if (headerBtn) {
                        headerBtn.setAttribute('aria-expanded', 'false');
                        headerBtn.classList.add('collapsed');
                    }
                }

                // Listen for toggle events to persist user actions
                collapseEl.addEventListener('shown.bs.collapse', function(e) {
                    if (e.target !== collapseEl) return; // Prevent inner nested collapse interference
                    var currentStates = getStoredStates();
                    currentStates[groupId] = 'expanded';
                    saveStoredStates(currentStates);
                    if (headerBtn) {
                        headerBtn.setAttribute('aria-expanded', 'true');
                        headerBtn.classList.remove('collapsed');
                    }
                });

                collapseEl.addEventListener('hidden.bs.collapse', function(e) {
                    if (e.target !== collapseEl) return; // Prevent inner nested collapse interference
                    var currentStates = getStoredStates();
                    currentStates[groupId] = 'collapsed';
                    saveStoredStates(currentStates);
                    if (headerBtn) {
                        headerBtn.setAttribute('aria-expanded', 'false');
                        headerBtn.classList.add('collapsed');
                    }
                });
            });

            // Forward mouse wheel on profile footer to scroll container for seamless scrolling
            var profileFooter = document.querySelector('.sidebar-profile-footer');
            var scrollContainer = document.querySelector('.sidebar-content-scroll');
            if (profileFooter && scrollContainer) {
                profileFooter.addEventListener('wheel', function(e) {
                    scrollContainer.scrollTop += e.deltaY;
                }, { passive: true });
            }

            saveStoredStates(updatedStates);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initCollapsibleSidebar);
        } else {
            initCollapsibleSidebar();
        }
    })();
    </script>

    <!-- ============================================================
         GROUP 9: GLOBAL TELEPHONE INPUT SANITIZER
         Strips alphabetic / disallowed characters from all phone
         inputs immediately on keypress, input, and paste events.
         Valid characters: 0-9, +, -, space, (, )
    ============================================================ -->
    <script>
    (function() {
        var phonePattern = /[^0-9+\-\s\(\)]/g;

        function sanitizePhoneInput(input) {
            var val = input.value;
            var cleaned = val.replace(phonePattern, '');
            if (cleaned !== val) {
                // Preserve cursor position after cleaning
                var pos = input.selectionStart - (val.length - cleaned.length);
                input.value = cleaned;
                try { input.setSelectionRange(pos, pos); } catch(e) {}
            }
        }

        function isPhoneInput(el) {
            if (!el || el.tagName !== 'INPUT') return false;
            if (el.type === 'tel') return true;
            var n = (el.name || '').toLowerCase();
            return n === 'phone' ||
                   n === 'emergency_contact_phone' ||
                   n === 'hospital_phone' ||
                   n === 'hospital_emergency_contact' ||
                   n === 'footer_dev_phone';
        }

        document.addEventListener('input', function(e) {
            if (isPhoneInput(e.target)) sanitizePhoneInput(e.target);
        }, true);

        document.addEventListener('paste', function(e) {
            if (isPhoneInput(e.target)) {
                setTimeout(function() { sanitizePhoneInput(e.target); }, 0);
            }
        }, true);
    })();
    </script>

    <!-- Global Report & Printable Table Standard: Clean transparent headers, clear dividers, no background shading -->
    <style>
    .report-table thead th,
    #printable-report thead th,
    #printable-invoice thead th,
    #printable-lab-report thead th,
    #printable-prescription thead th,
    #printable-appointment thead th {
        background: transparent !important;
        background-color: transparent !important;
        color: #111827 !important;
        border-top: 1.5px solid #374151 !important;
        border-bottom: 1.5px solid #374151 !important;
        border-left: none !important;
        border-right: none !important;
        font-weight: 700 !important;
        font-size: 0.82rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        padding: 8px 10px !important;
    }
    @media print {
        /* 1. Theme Color Reset (Ensure white background & dark text for print) */
        [data-theme="dark"] body,
        [data-theme="dark"] .card,
        [data-theme="dark"] .table,
        [data-theme="dark"] .table thead th,
        [data-theme="dark"] .table td,
        [data-theme="dark"] .table th,
        [data-theme="dark"] .modal-content,
        [data-theme="dark"] .form-control {
            background-color: #fff !important;
            color: #000 !important;
            border-color: #dee2e6 !important;
        }

        /* 2. Hide Non-Report UI Elements (Navigation, Sidebar, Buttons, System UI) */
        #sidebarMenu,
        #sidebarOverlay,
        .sidebar,
        #app > nav,
        .navbar,
        .navbar-custom,
        .hms-footer,
        footer.hms-footer,
        #globalSystemFooter,
        .d-print-none,
        .no-print,
        .non-printable,
        .hide-on-print,
        .pdf-only-hide,
        .print-actions,
        .report-actions,
        .action-buttons,
        .card-header-actions,
        .toolbar,
        .filter-card,
        .filter-panel,
        .filters-wrapper,
        form:not(#printable-report form):not(#printable-invoice form):not(.printable-form),
        .btn,
        button:not(.printable-btn),
        .btn-group,
        .dropdown,
        .dropdown-menu,
        .pagination,
        .page-item,
        .page-link,
        .dataTables_filter,
        .dataTables_length,
        .dataTables_paginate,
        .dataTables_info,
        .dt-buttons,
        .breadcrumb,
        .alert,
        .modal,
        .modal-backdrop,
        .offcanvas,
        .btn-close,
        th.action-column,
        td.action-column,
        .action-btns,
        .btn-action {
            display: none !important;
        }

        /* 3. Standard Page Setup & Margins — flexible paper size allows browser/printer selection */
        @page {
            size: auto;
            margin: 10mm 12mm 12mm 12mm;
        }

        body, html {
            background: #fff !important;
            color: #000 !important;
            font-size: {{ $printFontSize }} !important;
            line-height: 1.45 !important;
            width: 100% !important;
            height: auto !important;
            overflow: visible !important;
        }

        /* Global Report Logo Scaling Protection (Never oversized, maintains aspect ratio) */
        img.header-logo-img,
        .header-logo-wrap img,
        .report-header img,
        #printable-report img.header-logo-img,
        #printable-invoice img.header-logo-img,
        #printable-lab-report img.header-logo-img {
            max-height: 48px !important;
            max-width: 120px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
            display: block !important;
        }

        /* 4. Layout Container Width & Margin Reset (Removes sidebar offset so report uses 100% page width) */
        #app,
        #app > main,
        #app > main > .container-fluid,
        #app > main > .container-fluid > .row,
        main.col-md-9,
        main.col-lg-10,
        main.ms-sm-auto,
        .col-md-9,
        .col-lg-10,
        .ms-sm-auto {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            flex: 0 0 100% !important;
            float: none !important;
            box-shadow: none !important;
            border: none !important;
            background: transparent !important;
        }

        /* 5. Cards & Section Formatting */
        .card {
            box-shadow: none !important;
            border: none !important;
            background: transparent !important;
            margin-bottom: 0 !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .card-header, .card-footer {
            background: transparent !important;
            border: none !important;
        }

        .card-body {
            padding: 0 !important;
        }

        /* 6. Table Formatting — Clean transparent header, clear top/bottom borders (No shading) */
        .table-responsive {
            overflow: visible !important;
            display: block !important;
            width: 100% !important;
        }

        table {
            width: 100% !important;
            border-collapse: collapse !important;
            margin-bottom: 1rem !important;
        }

        table thead {
            display: table-header-group !important;
        }

        table tfoot {
            display: table-footer-group !important;
        }

        table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        table th, table td {
            color: #1f2937 !important;
            border-color: #e5e7eb !important;
        }

        /* Table Headers — Clean white/transparent background with clear borders (No dark/gray fills) */
        table th,
        .table th,
        thead th,
        thead.table-dark th {
            background-color: transparent !important;
            background: transparent !important;
            color: #111827 !important;
            border-top: 1.5px solid #374151 !important;
            border-bottom: 1.5px solid #374151 !important;
            border-left: none !important;
            border-right: none !important;
            font-size: 0.82rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            padding: 8px 10px !important;
            vertical-align: middle !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Numeric & Currency alignment */
        .currency-cell, .numeric-cell, td.text-end, th.text-end, td.text-right, th.text-right {
            text-align: right !important;
        }

        /* 7. Typography & Headings */
        h1, h2, h3, h4, h5, h6 {
            color: #000 !important;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }

        .report-section {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .report-section-title {
            color: var(--accent-red, #10b981) !important;
            border-bottom: 2px solid var(--accent-red, #10b981) !important;
            font-size: 0.88rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            page-break-after: avoid !important;
            break-after: avoid !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* 8. Global Report Layout & Signatures */
        .report-grid {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)) !important;
            gap: 1rem !important;
            margin-bottom: 1.25rem !important;
        }
        .report-info-grid {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 1rem !important;
            margin-bottom: 1.25rem !important;
        }
        .report-info-card {
            flex: 1 1 calc(50% - 0.5rem) !important;
            min-width: 240px !important;
            background: #fff !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 6px !important;
            padding: 0.75rem 1rem !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .report-signatures {
            display: flex !important;
            justify-content: space-between !important;
            align-items: flex-end !important;
            margin-top: 3rem !important;
            padding-top: 1rem !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .signature-line {
            border-top: 1.5px solid #374151 !important;
            width: 200px !important;
            text-align: center !important;
            padding-top: 0.35rem !important;
            font-size: 0.82rem !important;
            font-weight: 600 !important;
            color: #1f2937 !important;
        }
    }
    </style>
    <!-- ============================================================
         CLIENT-SIDE ACTIVITY HEARTBEAT & IDLE DETECTOR
         Tracks actual user interactions (clicks, keyboard, scroll, AJAX).
         - While active: pings server every 60 s (throttled) to stay Online.
         - After 5 min of inactivity: periodic pings pause → server marks Idle.
         - On ANY interaction while idle: throttle clears and ping fires
           immediately → server marks Online within seconds.
         - On tab visibility regained after idle: also pings immediately.
    ============================================================ -->
    <script>
    (function() {
        var PING_URL      = '{{ route("api.ping") }}';
        var IDLE_TIMEOUT  = 300000; // 5 min — must match presenceStatus() server threshold
        var PING_INTERVAL = 60000;  // max 1 ping per minute while active (prevent DB hammering)
        var CHECK_INTERVAL = 15000; // periodic check cadence

        var lastActivity = Date.now();
        var lastPing     = 0;

        function ping() {
            var now = Date.now();
            if (now - lastPing < PING_INTERVAL) return; // throttle
            lastPing = now;

            fetch(PING_URL, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function() {
                if (typeof window.updatePresence === 'function') {
                    window.updatePresence();
                }
            }).catch(function() {}); // silently ignore network errors
        }

        function forcePing() {
            // Bypass throttle entirely — used when returning from idle
            lastPing = 0;
            ping();
        }

        function recordActivity() {
            var now = Date.now();
            var wasIdle = (now - lastActivity >= IDLE_TIMEOUT);
            lastActivity = now;

            if (wasIdle) {
                // User was genuinely idle (> 5 min). Force an immediate ping
                // so the server registers activity without waiting up to 60 s.
                forcePing();
            } else {
                ping(); // normal throttled ping
            }
        }

        // Attach to all meaningful human DOM interaction events (clicks, keypresses, touches, scrolling)
        ['mousedown', 'keydown', 'touchstart', 'scroll', 'click'].forEach(function(evt) {
            document.addEventListener(evt, recordActivity, { passive: true });
        });

        // When user switches back to this tab after being away, ping immediately if idle
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') {
                var now = Date.now();
                var wasIdle = (now - lastActivity >= IDLE_TIMEOUT);
                lastActivity = now;
                if (wasIdle) {
                    forcePing();
                } else {
                    ping();
                }
            }
        });

        // Periodic background check — only pings when user is genuinely active
        setInterval(function() {
            var now    = Date.now();
            var isIdle = (now - lastActivity >= IDLE_TIMEOUT);
            if (!isIdle && document.visibilityState !== 'hidden') {
                ping();
            }
        }, CHECK_INTERVAL);

        // Immediate ping on page load (covers every navigation)
        ping();
    })();
    </script>
    @include('layouts.partials.browser_protection')
    @endauth
</body>
</html>
