<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Medicine;
use Illuminate\Support\Facades\DB;

echo "=== INDEPENDENT VERIFICATION AUDIT — PHASE 2 ITEM 2 ===" . PHP_EOL . PHP_EOL;

// 1. Replicate EXACT JS functions from resources/views/prescriptions/index.blade.php
function jsParseItemQuantity($raw) {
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

function jsParsePrescriptionMedicines($text) {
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
            $prefixMatch = preg_match('/(?:qty[:\.\s]*|x\s*)(\d+)/i', $details, $pm);
            $unitMatch = preg_match('/(\d+)\s*(?:tabs?|tablets?|caps?|capsules?|pills?|bottles?|vials?|sachets?|ampoules?|pieces?|pcs?|strips?|packs?|boxes?)\b/i', $details, $um);
            $daysMatch = preg_match('/(\d+)\s*days?/i', $details, $dm);

            if ($prefixMatch) {
                $quantity = (int)$pm[1];
            } elseif ($unitMatch) {
                $quantity = (int)$um[1];
            } elseif ($daysMatch) {
                $days = (int)$dm[1];
                $timesMatch = preg_match('/(\d+)\s*(?:x\s*daily|times?\s*daily|times?)/i', $details, $tm) ? (int)$tm[1] : 0;
                if ($timesMatch) {
                    $quantity = $days * $timesMatch;
                } else {
                    $freq = 1;
                    if (preg_match('/\b(?:tid|tds)\b/i', $details)) $freq = 3;
                    elseif (preg_match('/\b(?:bid|bd)\b/i', $details)) $freq = 2;
                    elseif (preg_match('/\b(?:qid)\b/i', $details)) $freq = 4;
                    elseif (preg_match('/\b(?:od|qd)\b/i', $details)) $freq = 1;
                    $quantity = $days * $freq;
                }
            } else {
                $leadMatch = preg_match('/^\s*(\d+)/', $details, $lm);
                if ($leadMatch) {
                    $quantity = (int)$lm[1];
                }
            }
        }

        if (!$quantity || $quantity <= 0) {
            $quantity = 1;
        }

        $items[] = ['name' => $name, 'quantity' => $quantity];
    }
    return $items;
}

function jsMatchMedicineOption($name, $medicinesDbList) {
    $parsedName = preg_replace('/[^a-z0-9]/', '', strtolower($name));
    if (!$parsedName) return null;
    $bestMatch = null;
    $bestScore = 0;
    foreach ($medicinesDbList as $opt) {
        $optName = preg_replace('/[^a-z0-9]/', '', strtolower($opt['name']));
        if ($optName === $parsedName) {
            $bestMatch = $opt['id'];
            $bestScore = 100;
        } elseif ($bestScore < 100) {
            if (strpos($optName, $parsedName) !== false || strpos($parsedName, $optName) !== false) {
                $score = min(strlen($optName), strlen($parsedName)) / max(strlen($optName), strlen($parsedName));
                if ($score > $bestScore) {
                    $bestMatch = $opt['id'];
                    $bestScore = $score;
                }
            }
        }
    }
    return ($bestScore >= 0.6) ? ['id' => $bestMatch, 'score' => $bestScore] : null;
}

echo "--- SECTION 5: ADVERSARIAL PARSER TESTS ---" . PHP_EOL;

$adversarialCases = [
    // Known legacy
    "1. 9 Vita — 20, TID — Three Times Daily, Oral after meals" => ["name" => "9 Vita", "expected_qty" => 20, "note" => "Known legacy direct qty"],
    "2. 9 Vita — 10, BD — Twice Daily, Oral after meals" => ["name" => "9 Vita", "expected_qty" => 10, "note" => "Known legacy direct qty"],

    // Explicit quantities
    "Amoxicillin — Qty: 30" => ["name" => "Amoxicillin", "expected_qty" => 30, "note" => "Prefix Qty: 30"],
    "Paracetamol — 10 tablets" => ["name" => "Paracetamol", "expected_qty" => 10, "note" => "Medicine unit: 10 tablets"],
    "Medicine — x 10" => ["name" => "Medicine", "expected_qty" => 10, "note" => "Prefix x 10"],
    "Medicine — 20, TID" => ["name" => "Medicine", "expected_qty" => 20, "note" => "Leading qty: 20, TID"],

    // Potentially misleading numeric info
    "Amoxicillin 500mg — 5 days, TID" => ["name" => "Amoxicillin 500mg", "expected_qty" => 15, "note" => "Strength 500mg in name; 5 days * TID(3) = 15"],
    "Medicine — take 1 tablet 3 times daily for 5 days" => ["name" => "Medicine", "expected_qty" => 15, "note" => "Complex sentence: dose 1, 3x daily, 5 days. Total = 15"],
    "Medicine — 5 days" => ["name" => "Medicine", "expected_qty" => 5, "note" => "Duration only: 5 days -> 5 * 1 = 5"],
    "Medicine — 2 times daily for 7 days" => ["name" => "Medicine", "expected_qty" => 14, "note" => "2x daily for 7 days -> 14"],
    "Medicine — 250 mg, BD" => ["name" => "Medicine", "expected_qty" => 1, "note" => "Strength 250 mg in details without total quantity or duration. Expected fallback 1"],
    "Medicine — 1 tablet every 8 hours for 5 days" => ["name" => "Medicine", "expected_qty" => 15, "note" => "every 8 hours = TID. 5 days * 3 = 15"],
    "Medicine — 2 tablets twice daily for 7 days" => ["name" => "Medicine", "expected_qty" => 28, "note" => "Dose: 2 tablets * 2x daily * 7 days = 28"],
    "Medicine — 10 ml three times daily for 5 days" => ["name" => "Medicine", "expected_qty" => 150, "note" => "Liquid: 10ml * 3 * 5 = 150ml or bottle/1"],
    "Medicine — take as needed" => ["name" => "Medicine", "expected_qty" => 1, "note" => "PRN/as needed -> fallback 1"],
    "Vitamin B12 — 10 tablets" => ["name" => "Vitamin B12", "expected_qty" => 10, "note" => "Number in medicine name (B12); qty = 10"],
];

foreach ($adversarialCases as $input => $spec) {
    $res = jsParsePrescriptionMedicines($input);
    $item = $res[0] ?? ['name' => 'NONE', 'quantity' => 0];
    $match = ($item['name'] === $spec['name'] && $item['quantity'] === $spec['expected_qty']);
    $status = $match ? "[PASS]" : "[INVESTIGATE]";
    echo "$status {$input}" . PHP_EOL;
    echo "       Parsed: Name='{$item['name']}', Qty={$item['quantity']} | Expected: Name='{$spec['name']}', Qty={$spec['expected_qty']} | Note: {$spec['note']}" . PHP_EOL;
}

echo PHP_EOL . "--- parseItemQuantity() Edge Cases ---" . PHP_EOL;
$itemQtyCases = [
    20 => 20,
    "20" => 20,
    " 20 tablets " => 20,
    "15 caps" => 15,
    "100 ml" => 100,
    "Qty: 30" => 30,
    "x 10" => 10,
    "0" => 1,
    "-5" => 1,
    "" => 1,
    null => 1,
    "2.5" => 2,
    "999999" => 999999,
    "take with food" => 1,
    "take 1 tablet every 8 hours" => 1, // does generic fallback pick 1?
];

foreach ($itemQtyCases as $input => $expected) {
    $res = jsParseItemQuantity($input);
    $status = ($res === $expected) ? "[PASS]" : "[DIFF]";
    echo "$status Input: " . var_export($input, true) . " -> Parsed: {$res} (Expected: {$expected})" . PHP_EOL;
}

echo PHP_EOL . "--- SECTION 6: MEDICINE MATCHING ADVERSARIAL TESTS ---" . PHP_EOL;

$dbMeds = [
    ['id' => 1, 'name' => '9 Vita', 'price' => 15.00, 'stock' => 50],
    ['id' => 2, 'name' => 'Paracetamol 500mg', 'price' => 2.00, 'stock' => 100],
    ['id' => 3, 'name' => 'Paracetamol 650mg', 'price' => 2.50, 'stock' => 80],
    ['id' => 4, 'name' => 'Paracetamol Syrup', 'price' => 5.00, 'stock' => 30],
    ['id' => 5, 'name' => 'Amoxicillin 500mg', 'price' => 10.00, 'stock' => 40],
    ['id' => 6, 'name' => 'Amoxicillin Clavulanate 625mg', 'price' => 20.00, 'stock' => 25],
    ['id' => 7, 'name' => 'Ciprofloxacin 500mg', 'price' => 12.00, 'stock' => 60],
];

$matchTests = [
    "Exact match" => "9 Vita",
    "Case variation" => "9 VITA",
    "Punctuation difference" => "9-Vita",
    "Generic search 'Paracetamol'" => "Paracetamol",
    "Different strength 'Paracetamol 500'" => "Paracetamol 500",
    "Different strength 'Paracetamol 650'" => "Paracetamol 650",
    "Similar medicine 'Amoxicillin'" => "Amoxicillin",
    "Unrelated short name 'Cipro'" => "Cipro",
    "Completely unlisted medicine 'Ibuprofen 400mg'" => "Ibuprofen 400mg",
];

foreach ($matchTests as $label => $testName) {
    $match = jsMatchMedicineOption($testName, $dbMeds);
    if ($match) {
        $matchedMed = array_values(array_filter($dbMeds, fn($m) => $m['id'] == $match['id']))[0];
        echo "[MATCH] {$label}: '{$testName}' -> ID: {$match['id']} ('{$matchedMed['name']}'), Score: " . round($match['score'], 2) . PHP_EOL;
    } else {
        echo "[NO MATCH] {$label}: '{$testName}' -> null (below threshold 0.6 or not found)" . PHP_EOL;
    }
}

echo PHP_EOL . "--- SECTION 4: DATA SERIALIZATION & RELATIONSHIP VERIFICATION ---" . PHP_EOL;

$prescriptions = Prescription::with(['patient', 'staff.user', 'items'])->latest()->get();
echo "Prescriptions eager-loaded count: " . $prescriptions->count() . PHP_EOL;

foreach ($prescriptions as $p) {
    echo "Rx #{$p->id} ({$p->prescription_number}):" . PHP_EOL;
    echo "  - Has patient: " . ($p->patient ? "YES ({$p->patient->first_name})" : "NO") . PHP_EOL;
    echo "  - Structured items: " . $p->items->count() . PHP_EOL;
    $serialized = json_encode($p->items ?? []);
    $escaped = htmlspecialchars($serialized, ENT_QUOTES, 'UTF-8');
    echo "  - JSON length: " . strlen($serialized) . " | Escaped length: " . strlen($escaped) . PHP_EOL;
    $decoded = json_decode($serialized, true);
    echo "  - Round-trip JSON valid: " . (json_last_error() === JSON_ERROR_NONE ? "YES" : "NO") . PHP_EOL;
}
