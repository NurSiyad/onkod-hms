<?php

echo "=== TEST REMEDIATED LEGACY PARSER ===" . PHP_EOL . PHP_EOL;

function remediatedParsePrescriptionMedicines($text) {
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
            // 1. Explicit total quantity prefix (e.g. "Qty: 30", "total: 20", "x 10")
            // Explicit total quantity takes absolute precedence over course calculation
            $prefixMatch = preg_match('/(?:qty[:\.\s]*|total[:\.\s]*|x\s*)(\d+)/i', $details, $pm);

            // 2. Check for duration in days or weeks
            $daysMatch = preg_match('/(\d+)\s*days?/i', $details, $dm);
            $weeksMatch = preg_match('/(\d+)\s*weeks?/i', $details, $wm);
            $totalDays = $daysMatch ? (int)$dm[1] : ($weeksMatch ? (int)$wm[1] * 7 : 0);

            if ($prefixMatch) {
                $quantity = (int)$pm[1];
            } elseif ($totalDays > 0) {
                // Course calculation: Dose * Frequency * Days
                // A. Frequency
                $freq = 1;
                $timesMatch = preg_match('/(\d+)\s*(?:x\s*daily|times?\s*daily|times?\s*a\s*day)/i', $details, $tm);
                if ($timesMatch) {
                    $freq = (int)$tm[1];
                } elseif (preg_match('/\b(?:tid|tds|thrice\s*daily|three\s*times?\s*daily)\b/i', $details)) {
                    $freq = 3;
                } elseif (preg_match('/\b(?:bid|bd|twice\s*daily|two\s*times?\s*daily)\b/i', $details)) {
                    $freq = 2;
                } elseif (preg_match('/\b(?:qid|four\s*times?\s*daily)\b/i', $details)) {
                    $freq = 4;
                } elseif (preg_match('/\b(?:od|qd|daily|once\s*daily|one\s*time\s*daily)\b/i', $details)) {
                    $freq = 1;
                }

                // B. Single dose per administration (e.g. "take 2 tablets", "1 cap", "10 ml")
                $dose = 1;
                $doseMatch = preg_match('/(?:take\s+)?(\d+)\s*(?:tabs?|tablets?|caps?|capsules?|pills?|sachets?|drops?|puffs?|units?|ml)\b/i', $details, $doseM);
                if ($doseMatch) {
                    $dose = (int)$doseM[1];
                }

                $quantity = $dose * $freq * $totalDays;
            } else {
                // No duration specified.
                // 3. Explicit dispensing unit count (e.g. "20 tablets", "10 caps", "2 bottles")
                // Exclude strength units (mg, mcg, g, iu) from dispensing units!
                $dispUnitMatch = preg_match('/(\d+)\s*(?:tabs?|tablets?|caps?|capsules?|pills?|bottles?|vials?|sachets?|ampoules?|tubes?|pieces?|pcs?|strips?|packs?|boxes?)\b/i', $details, $um);

                if ($dispUnitMatch) {
                    $quantity = (int)$um[1];
                } else {
                    // 4. Direct leading number (e.g. "20, TID", "10, BD", "20")
                    // Crucial: Ensure the leading number is NOT followed by a drug strength unit (mg, mcg, ug, g, gm, iu, ui, %)
                    $leadStrengthMatch = preg_match('/^\s*(\d+)\s*(?:mg|mcg|ug|g|gm|iu|ui|%)\b/i', $details);
                    if (!$leadStrengthMatch) {
                        // Check if text is single liquid dose without duration like "10 ml, BD"
                        $leadLiquidDose = preg_match('/^\s*(\d+)\s*ml\s*,\s*(?:tid|tds|bid|bd|qid|od|qd|daily)/i', $details);
                        if (!$leadLiquidDose) {
                            $leadMatch = preg_match('/^\s*(\d+)/', $details, $lm);
                            if ($leadMatch) {
                                $quantity = (int)$lm[1];
                            }
                        }
                    }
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

$testCases = [
    // Condition 1: Strength must NOT become quantity
    "Medicine — 250 mg, BD" => ["name" => "Medicine", "expected_qty" => 1, "note" => "250 mg strength ignored, defaults safely to 1"],
    "Medicine — 1 g, OD" => ["name" => "Medicine", "expected_qty" => 1, "note" => "1 g strength ignored, defaults safely to 1"],
    "Medicine — 500 mcg, TID" => ["name" => "Medicine", "expected_qty" => 1, "note" => "500 mcg strength ignored, defaults safely to 1"],
    "Medicine — 100 IU, OD" => ["name" => "Medicine", "expected_qty" => 1, "note" => "100 IU strength ignored, defaults safely to 1"],

    // Explicit total quantities
    "Medicine — Qty: 30" => ["name" => "Medicine", "expected_qty" => 30, "note" => "Prefix Qty: 30"],
    "Medicine — 20 tablets, TID" => ["name" => "Medicine", "expected_qty" => 20, "note" => "Dispensing unit 20 tablets"],
    "Medicine — 10, BD" => ["name" => "Medicine", "expected_qty" => 10, "note" => "Direct leading qty 10, BD"],
    "1. 9 Vita — 20, TID — Three Times Daily, Oral after meals" => ["name" => "9 Vita", "expected_qty" => 20, "note" => "Known HMS legacy format (Item 1)"],
    "2. 9 Vita — 10, BD — Twice Daily, Oral after meals" => ["name" => "9 Vita", "expected_qty" => 10, "note" => "Known HMS legacy format (Item 2)"],

    // Condition 2: Dose, Frequency, Duration Course Calculations
    "Medicine — take 1 tablet 3 times daily for 5 days" => ["name" => "Medicine", "expected_qty" => 15, "note" => "1 tablet * 3 * 5 = 15"],
    "Medicine — 2 tablets twice daily for 7 days" => ["name" => "Medicine", "expected_qty" => 28, "note" => "2 tablets * 2 * 7 = 28"],
    "Medicine — 10 ml 3 times daily for 5 days" => ["name" => "Medicine", "expected_qty" => 150, "note" => "10 ml * 3 * 5 = 150"],
    "Medicine — 5 days, TID" => ["name" => "Medicine", "expected_qty" => 15, "note" => "1 * 3 * 5 = 15"],
    "Medicine — 2 times daily for 7 days" => ["name" => "Medicine", "expected_qty" => 14, "note" => "2 * 7 = 14"],
    "Medicine — 5 days" => ["name" => "Medicine", "expected_qty" => 5, "note" => "5 days * 1 = 5"],

    // Precedence: Explicit total quantity takes precedence over course
    "Medicine — Qty: 30, take 1 tablet twice daily for 5 days" => ["name" => "Medicine", "expected_qty" => 30, "note" => "Explicit Qty: 30 overrides course 10"],

    // Strength + dispensing unit combination
    "Medicine — 250 mg, 30 tablets" => ["name" => "Medicine", "expected_qty" => 30, "note" => "250 mg strength ignored, 30 tablets extracted"],
    "Amoxicillin 500mg — 5 days, TID" => ["name" => "Amoxicillin 500mg", "expected_qty" => 15, "note" => "500mg in name, 5 days * 3 = 15"],
    "Vitamin B12 — 10 tablets" => ["name" => "Vitamin B12", "expected_qty" => 10, "note" => "B12 in name, 10 tablets extracted"],

    // Liquid dose without duration
    "Medicine — 10 ml, BD" => ["name" => "Medicine", "expected_qty" => 1, "note" => "Dose without duration defaults safely to 1"],

    // Ambiguous
    "Medicine — take as needed" => ["name" => "Medicine", "expected_qty" => 1, "note" => "PRN defaults safely to 1"],
];

$allPassed = true;

foreach ($testCases as $input => $spec) {
    $res = remediatedParsePrescriptionMedicines($input);
    $item = $res[0] ?? ['name' => 'NONE', 'quantity' => 0];
    $pass = ($item['name'] === $spec['name'] && $item['quantity'] === $spec['expected_qty']);
    if (!$pass) $allPassed = false;
    $status = $pass ? "[PASS]" : "[FAIL]";
    echo "{$status} {$input}" . PHP_EOL;
    echo "       Parsed: Name='{$item['name']}', Qty={$item['quantity']} | Expected: Name='{$spec['name']}', Qty={$spec['expected_qty']} | Note: {$spec['note']}" . PHP_EOL;
}

echo PHP_EOL . "=== VERIFICATION: " . ($allPassed ? "ALL 20 TEST CASES PASSED" : "FAILURES OCCURRED") . " ===" . PHP_EOL;
