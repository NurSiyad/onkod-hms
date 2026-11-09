<?php
// Let's test the JS logic using PHP or Node
$text = "1. 9 Vita — 20, TID — Three Times Daily, Oral after meals\n2. 9 Vita — 10, BD — Twice Daily, Oral after meals";

// Let's replicate the exact JS regex in PHP:
$lines = explode("\n", $text);
$items = [];
foreach ($lines as $line) {
    $line = trim($line);
    if (!$line) continue;
    $cleanLine = preg_replace('/^\d+[\s\.\)\-—]*/u', '', $line);
    $parts = preg_split('/[—\-\,]/u', $cleanLine);
    $name = trim($parts[0]);
    $dosage = trim(implode(' ', array_slice($parts, 1)));
    
    $quantity = 1;
    $daysMatch = preg_match('/(\d+)\s*days?/i', $dosage, $dm) ? $dm : null;
    $timesMatch = (preg_match('/(\d+)\s*x\s*daily/i', $dosage, $tm) || preg_match('/(\d+)\s*times?/i', $dosage, $tm)) ? $tm : null;
    
    if ($daysMatch && $timesMatch) {
        $quantity = (int)$daysMatch[1] * (int)$timesMatch[1];
    } elseif ($daysMatch) {
        $quantity = (int)$daysMatch[1];
    }
    $items[] = ['name' => $name, 'dosage' => $dosage, 'quantity' => $quantity];
}

echo json_encode($items, JSON_PRETTY_PRINT);
