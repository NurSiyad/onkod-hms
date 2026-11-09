<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Medicine;

echo "=== HMS PHASE 2 ITEM 2 IMPLEMENTATION VERIFICATION ===" . PHP_EOL . PHP_EOL;

$allPassed = true;

function assertEqual($expected, $actual, $testName) {
    global $allPassed;
    if ($expected === $actual) {
        echo "[PASS] $testName: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . PHP_EOL;
    } else {
        echo "[FAIL] $testName: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . PHP_EOL;
        $allPassed = false;
    }
}

// 1. PHP/JS Mirror Logic: parseItemQuantity
function parseItemQuantity($raw) {
    if ($raw === null || $raw === '') return 1;
    $str = trim((string)$raw);
    if ($str === '') return 1;

    // Disallow negative numbers
    if (preg_match('/^\s*-/', $str)) return 1;

    // 1. Check leading number (e.g. '20', '20 tablets', '15 caps', '100 ml')
    if (preg_match('/^\s*(\d+)/', $str, $m)) {
        $val = (int)$m[1];
        return $val > 0 ? $val : 1;
    }

    // 2. Check embedded quantity prefix (e.g. 'Qty: 20', 'Qty. 15', 'x 30')
    if (preg_match('/(?:qty[:\.\s]*|x\s*)(\d+)/i', $str, $m)) {
        $val = (int)$m[1];
        return $val > 0 ? $val : 1;
    }

    // 3. Fallback to any standalone integer
    if (preg_match('/\b(\d+)\b/', $str, $m)) {
        $val = (int)$m[1];
        return $val > 0 ? $val : 1;
    }

    return 1;
}

echo "--- 1. Testing Structured Item Quantity Parser ---" . PHP_EOL;
assertEqual(20, parseItemQuantity(20), "Integer 20");
assertEqual(20, parseItemQuantity("20"), "String '20'");
assertEqual(20, parseItemQuantity(" 20 tablets "), "String ' 20 tablets '");
assertEqual(15, parseItemQuantity("15 caps"), "String '15 caps'");
assertEqual(100, parseItemQuantity("100 ml"), "String '100 ml'");
assertEqual(30, parseItemQuantity("Qty: 30"), "String 'Qty: 30'");
assertEqual(10, parseItemQuantity("x 10"), "String 'x 10'");
assertEqual(1, parseItemQuantity("0"), "String '0' defaults to 1");
assertEqual(1, parseItemQuantity("-5"), "Negative '-5' defaults to 1");
assertEqual(1, parseItemQuantity(""), "Empty string defaults to 1");
assertEqual(1, parseItemQuantity(null), "Null defaults to 1");
assertEqual(1, parseItemQuantity("take with food"), "Non-numeric string defaults to 1");

echo PHP_EOL . "--- 2. Testing Legacy Plain-Text Parser ---" . PHP_EOL;

function parsePrescriptionMedicines($text) {
    $items = [];
    if (!$text) return $items;
    $lines = explode("\n", $text);
    foreach ($lines as $line) {
        $line = trim($line);
        if (!$line) continue;
        $cleanLine = trim(preg_replace('/^\d+[\s\.\)\-—]*/u', '', $line));
        if (!$cleanLine) continue;

        $name = $cleanLine;
        $details = '';
        if (preg_match('/^(.*?)(?:\s*[—–]\s*|\s+-\s+)(.*)$/u', $cleanLine, $matches)) {
            $name = trim($matches[1]);
            $details = trim($matches[2]);
        } elseif (strpos($cleanLine, ',') !== false) {
            $parts = explode(',', $cleanLine);
            $name = trim($parts[0]);
            $details = trim(implode(', ', array_slice($parts, 1)));
        }

        $quantity = 1;

        if ($details) {
            // A. Explicit quantity with prefix (e.g. "Qty: 30", "x 20")
            if (preg_match('/(?:qty[:\.\s]*|x\s*)(\d+)/i', $details, $pm)) {
                $quantity = (int)$pm[1];
            }
            // B. Explicit medicine unit quantity (e.g. "10 tabs", "14 capsules")
            elseif (preg_match('/(\d+)\s*(?:tabs?|tablets?|caps?|capsules?|pills?|bottles?|vials?|sachets?|ampoules?|pieces?|pcs?|strips?|packs?|boxes?)\b/i', $details, $um)) {
                $quantity = (int)$um[1];
            }
            // C. Duration and frequency (e.g. "5 days, 3 times daily", "5 days, BD")
            elseif (preg_match('/(\d+)\s*days?/i', $details, $dm)) {
                $days = (int)$dm[1];
                $timesMatch = preg_match('/(\d+)\s*(?:x\s*daily|times?\s*daily|times?)/i', $details, $tm) ? (int)$tm[1] : 0;
                if ($timesMatch > 0) {
                    $quantity = $days * $timesMatch;
                } else {
                    $freq = 1;
                    if (preg_match('/\b(?:tid|tds)\b/i', $details)) $freq = 3;
                    elseif (preg_match('/\b(?:bid|bd)\b/i', $details)) $freq = 2;
                    elseif (preg_match('/\b(?:qid)\b/i', $details)) $freq = 4;
                    elseif (preg_match('/\b(?:od|qd)\b/i', $details)) $freq = 1;
                    $quantity = $days * $freq;
                }
            }
            // D. Direct leading quantity at start of details (e.g. "20, TID", "10, BD")
            elseif (preg_match('/^\s*(\d+)/', $details, $lm)) {
                $quantity = (int)$lm[1];
            }
        }

        if (!$quantity || $quantity <= 0) {
            $quantity = 1;
        }

        $items[] = ['name' => $name, 'quantity' => $quantity];
    }
    return $items;
}

$legacyText1 = "1. 9 Vita — 20, TID — Three Times Daily, Oral after meals\n2. 9 Vita — 10, BD — Twice Daily, Oral after meals";
$parsed1 = parsePrescriptionMedicines($legacyText1);
assertEqual(2, count($parsed1), "Parsed 2 items from legacy text");
assertEqual("9 Vita", $parsed1[0]['name'], "Item 1 name");
assertEqual(20, $parsed1[0]['quantity'], "Item 1 quantity: 20");
assertEqual("9 Vita", $parsed1[1]['name'], "Item 2 name");
assertEqual(10, $parsed1[1]['quantity'], "Item 2 quantity: 10");

$legacyText2 = "1. Amoxicillin 500mg — 5 days, 3 times daily";
$parsed2 = parsePrescriptionMedicines($legacyText2);
assertEqual("Amoxicillin 500mg", $parsed2[0]['name'], "Name preserves strength without corrupting qty");
assertEqual(15, $parsed2[0]['quantity'], "5 days * 3 times = 15");

$legacyText3 = "1. Paracetamol — 5 days, BD";
$parsed3 = parsePrescriptionMedicines($legacyText3);
assertEqual(10, $parsed3[0]['quantity'], "5 days * BD(2) = 10");

$legacyText4 = "1. Vitamin C — Qty: 30, once daily";
$parsed4 = parsePrescriptionMedicines($legacyText4);
assertEqual(30, $parsed4[0]['quantity'], "Qty: 30 extracted");

$legacyText5 = "1. Omeprazole — 14 capsules, OD";
$parsed5 = parsePrescriptionMedicines($legacyText5);
assertEqual(14, $parsed5[0]['quantity'], "14 capsules extracted");

$legacyText6 = "1. Cough Syrup — take as needed";
$parsed6 = parsePrescriptionMedicines($legacyText6);
assertEqual(1, $parsed6[0]['quantity'], "Ambiguous falls back safely to 1");

echo PHP_EOL . "--- 3. Testing Database Query & Relationships ---" . PHP_EOL;

$prescriptions = Prescription::with(['patient', 'staff.user', 'items'])->latest()->get();
echo "Total prescriptions in DB: " . $prescriptions->count() . PHP_EOL;

foreach ($prescriptions as $p) {
    echo "  Rx ID: {$p->id} | Number: {$p->prescription_number} | Items count: " . $p->items->count() . PHP_EOL;
    foreach ($p->items as $it) {
        $parsedQ = parseItemQuantity($it->quantity);
        echo "    - Item ID {$it->id}: Med ID: " . var_export($it->medicine_id, true) . " | Name: {$it->medication_name} | Raw Qty: '{$it->quantity}' | Parsed Qty: {$parsedQ}" . PHP_EOL;
    }
}

// Check Rx 22 specifically
$rx22 = $prescriptions->firstWhere('id', 22);
if ($rx22 && $rx22->items->count() > 0) {
    $firstItem = $rx22->items->first();
    assertEqual(1, $firstItem->medicine_id, "Rx 22 first item medicine_id = 1");
    assertEqual(20, parseItemQuantity($firstItem->quantity), "Rx 22 first item parsed quantity = 20");
}

// Check Medicine 1 stock and active
$med1 = Medicine::find(1);
if ($med1) {
    echo "Medicine 1: {$med1->name} | Price: {$med1->price} | Stock: {$med1->stock} | Status: {$med1->status}" . PHP_EOL;
    assertEqual(1, $med1->status, "Medicine 1 is active (status 1)");
}

echo PHP_EOL . "=== VERIFICATION RESULT: " . ($allPassed ? "ALL PASSED" : "FAILED") . " ===" . PHP_EOL;
