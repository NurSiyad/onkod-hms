<?php
/**
 * Test: Item 2 Prescriptions DataTables Export Buttons Verification
 */

$viewPath = __DIR__ . '/../../resources/views/prescriptions/index.blade.php';
$content = file_get_contents($viewPath);

$checks = [
    'Copy export button configured'        => str_contains($content, "extend: 'copy'"),
    'Excel export button configured'       => str_contains($content, "extend: 'excel'"),
    'CSV export button configured'         => str_contains($content, "extend: 'csv'"),
    'PDF export button configured'         => str_contains($content, "extend: 'pdf'"),
    'Print export button configured'       => str_contains($content, "extend: 'print'"),
    'DOM layout includes "B" button container' => str_contains($content, '<"col-md-4 text-md-center text-start mb-2 mb-md-0"B>'),
    'Responsive option enabled'            => str_contains($content, 'responsive: true'),
    'Page length configured to 25'         => str_contains($content, 'pageLength: 25'),
    'Length menu includes standard steps'  => str_contains($content, 'lengthMenu: [[10, 25, 50, 100, -1]'),
    'Order uses data-order attribute'      => str_contains($content, "orderAttr !== undefined") && str_contains($content, "order: orderVal"),
    'DataTable destroyed before DOM update'=> str_contains($content, '$(this).DataTable().destroy(true);'),
    'Active search protection preserved'   => str_contains($content, 'activeSearch = true') && str_contains($content, 'if (activeSearch) { return; }'),
    'Modal display protection preserved'   => str_contains($content, "if ($('.modal.show').length > 0) { return; }"),
    'Active tab preservation intact'       => str_contains($content, "$('#' + activeTabId).tab('show')"),
    'Polling interval is 15,000ms'         => str_contains($content, '}, 15000);'),
];

$passed = 0;
$failed = 0;

echo "=== Prescriptions DataTables Re-initialization Verification ===\n";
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
