<?php
/**
 * Test: Prescriptions Initial-Load Export Buttons Consistency Verification
 */

$viewPath = __DIR__ . '/../../resources/views/prescriptions/index.blade.php';
$content = file_get_contents($viewPath);

$checks = [
    'Reusable initializer function defined' => str_contains($content, 'function initPrescriptionDataTables()'),
    'Initial page load calls reusable initializer' => (bool) preg_match('/initPrescriptionDataTables\s*\(\s*\)\s*;\s*(\/\/|\$\(document\)|setInterval)/s', $content),
    'Polling callback calls reusable initializer' => str_contains($content, 'initPrescriptionDataTables();') && substr_count($content, 'initPrescriptionDataTables();') >= 2,
    'Safe destroy(false) used on existing instances' => str_contains($content, '$table.DataTable().destroy(false);'),
    'destroy(true) preserved before DOM replacement in polling' => str_contains($content, '$(this).DataTable().destroy(true);'),
    'Copy button configured with dark styling' => str_contains($content, "extend: 'copy'") && str_contains($content, "btn btn-sm btn-dark me-1"),
    'Excel button configured with success styling' => str_contains($content, "extend: 'excel'") && str_contains($content, "btn btn-sm btn-success me-1"),
    'CSV button configured with info styling' => str_contains($content, "extend: 'csv'") && str_contains($content, "btn btn-sm btn-info text-white me-1"),
    'PDF button configured with danger styling' => str_contains($content, "extend: 'pdf'") && str_contains($content, "btn btn-sm btn-danger me-1"),
    'Print button configured with secondary styling' => str_contains($content, "extend: 'print'") && str_contains($content, "btn btn-sm btn-secondary"),
    'Print includes hospital header customization' => str_contains($content, "partials.print_header"),
    'Print includes hospital footer customization' => str_contains($content, "partials.print_footer"),
    'Tab shown event adjusts DataTables layout' => str_contains($content, "shown.bs.tab") && str_contains($content, "columns.adjust().responsive.recalc()"),
    'DOM layout includes "B" button container' => str_contains($content, '<"col-md-4 text-md-center text-start mb-2 mb-md-0"B>'),
    'Responsive option enabled' => str_contains($content, 'responsive: true'),
    'Page length configured to 25' => str_contains($content, 'pageLength: 25'),
    'Length menu includes standard steps' => str_contains($content, 'lengthMenu: [[10, 25, 50, 100, -1]'),
    'Order uses data-order attribute' => str_contains($content, "orderAttr !== undefined") && str_contains($content, "order: orderVal"),
    'Active search protection preserved' => str_contains($content, 'activeSearch = true') && str_contains($content, 'if (activeSearch) { return; }'),
    'Modal display protection preserved' => str_contains($content, "if ($('.modal.show').length > 0) { return; }"),
    'Active tab preservation intact' => str_contains($content, "$('#' + activeTabId).tab('show')"),
    'Polling interval is 15,000ms' => str_contains($content, '}, 15000);'),
    'Search highlighting preserved' => str_contains($content, 'dtInstance.on(\'draw\'') && str_contains($content, 'span.highlight'),
];

$passed = 0;
$failed = 0;

echo "=== Prescriptions Export Buttons Consistency Verification ===\n";
foreach ($checks as $label => $result) {
    if ($result) {
        $passed++;
        echo "  [PASS] $label\n";
    } else {
        $failed++;
        echo "  [FAIL] $label\n";
    }
}

echo "Total: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
