<?php
/**
 * Test: Staff ID Display & Maternity Prescriptions Tab Verification
 */

$baseDir = __DIR__ . '/../../';

// 1. Files
$staffView = file_get_contents($baseDir . 'resources/views/staff/index.blade.php');
$empBalanceView = file_get_contents($baseDir . 'resources/views/employee_balance/summary.blade.php');
$staffModel = file_get_contents($baseDir . 'app/Models/Staff.php');
$maternityController = file_get_contents($baseDir . 'app/Http/Controllers/MaternityController.php');
$maternityView = file_get_contents($baseDir . 'resources/views/maternity/mothers/show.blade.php');

$checks = [
    // --- ITEM A: Staff ID Display ---
    'Item A: Staff view displays EMP-formatted Staff ID' => str_contains($staffView, "EMP-{{ str_pad(\$member->id, 4, '0', STR_PAD_LEFT) }}"),
    'Item A: Staff view Staff ID is inside muted text' => str_contains($staffView, '<small class="text-muted">EMP-{{ str_pad($member->id, 4, \'0\', STR_PAD_LEFT) }}</small>'),
    'Item A: Staff view employee name remains on first line' => str_contains($staffView, '<h6 class="mb-0 fw-semibold">{{ $member->first_name }} {{ $member->last_name }}</h6>'),
    'Item A: Formatting exactly matches Employee Balance Summary' => str_contains($empBalanceView, "EMP-{{ str_pad(\$emp->id, 4, '0', STR_PAD_LEFT) }}"),
    'Item A: Ineffective user->username display removed' => !str_contains($staffView, '$member->user?->username'),
    'Item A: Staff model remains free of synthetic getStaffCodeAttribute' => !str_contains($staffModel, 'getStaffCodeAttribute'),

    // --- ITEM B: Maternity Prescriptions Tab ---
    'Item B: MaternityController mothersShow queries patient prescriptions' => str_contains($maternityController, "where('patient_id', \$maternity->patient_id)"),
    'Item B: MaternityController eager loads staff and items' => str_contains($maternityController, "with(['staff.user', 'items'])"),
    'Item B: MaternityController orders by prescribed_date' => str_contains($maternityController, "latest('prescribed_date')"),
    'Item B: MaternityController passes prescriptions to view' => str_contains($maternityController, "compact('maternity', 'prescriptions')"),
    'Item B: Maternity view has prescriptions tab button' => str_contains($maternityView, 'id="prescriptions-tab"') && str_contains($maternityView, 'data-bs-target="#prescriptions-pane"'),
    'Item B: Maternity view displays prescription count in tab label' => str_contains($maternityView, 'Prescriptions ({{ $prescriptions->count() }})'),
    'Item B: Maternity view has prescriptions pane' => str_contains($maternityView, 'id="prescriptions-pane"'),
    'Item B: Maternity view has correct empty state' => str_contains($maternityView, 'No prescriptions recorded for this mother.'),
    'Item B: Existing top-level Prescriptions button preserved' => str_contains($maternityView, "route('prescriptions.index', ['patient_id' => \$maternity->patient_id, 'maternity_id' => \$maternity->id])"),
    'Item B: Existing ANC Visits tab preserved' => str_contains($maternityView, 'id="anc-tab"') && str_contains($maternityView, 'id="anc-pane"'),
    'Item B: Existing Partographs tab preserved' => str_contains($maternityView, 'id="partograph-tab"') && str_contains($maternityView, 'id="partograph-pane"'),
    'Item B: Existing Deliveries tab preserved' => str_contains($maternityView, 'id="deliveries-tab"') && str_contains($maternityView, 'id="deliveries-pane"'),
    'Item B: Existing Newborns tab preserved' => str_contains($maternityView, 'id="newborns-tab"') && str_contains($maternityView, 'id="newborns-pane"'),
    'Item B: Existing Patient Details tab preserved' => str_contains($maternityView, 'id="details-tab"') && str_contains($maternityView, 'id="details-pane"'),
];

$passed = 0;
$failed = 0;

echo "=== HMS Staff ID & Maternity Prescriptions Tab Verification ===\n";
foreach ($checks as $label => $result) {
    if ($result) {
        $passed++;
        echo "  [PASS] $label\n";
    } else {
        $failed++;
        echo "  [FAIL] $label\n";
    }
}

echo "\nTotal: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
