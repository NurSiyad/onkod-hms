<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Medicine;
use App\Models\Unit;

class MedicineController extends Controller
{
    public function index()
    {
        // Build two subqueries to find the latest approved invoice date per medicine —
        // one for direct invoices (via purchase_invoice_items) and one for PO invoices
        // (via purchase_order_items). We then ORDER BY whichever is greatest,
        // falling back to medicines.created_at for medicines with no invoices.

        $directSub = \Illuminate\Support\Facades\DB::table('purchase_invoices as pi')
            ->join('purchase_invoice_items as pii', 'pii.purchase_invoice_id', '=', 'pi.id')
            ->leftJoin('medicines as m_match', 'm_match.name', '=', 'pii.item_name')
            ->where('pi.status', 'approved')
            ->select(
                \Illuminate\Support\Facades\DB::raw('COALESCE(pii.medicine_id, m_match.id) as medicine_id'),
                \Illuminate\Support\Facades\DB::raw('MAX(pi.created_at) as latest_invoice_at')
            )
            ->groupBy(\Illuminate\Support\Facades\DB::raw('COALESCE(pii.medicine_id, m_match.id)'));

        $poSub = \Illuminate\Support\Facades\DB::table('purchase_invoices as pi')
            ->join('purchase_order_items as poi', 'poi.purchase_order_id', '=', 'pi.purchase_order_id')
            ->leftJoin('medicines as m_match', 'm_match.name', '=', 'poi.item_name')
            ->where('pi.status', 'approved')
            ->select(
                \Illuminate\Support\Facades\DB::raw('COALESCE(poi.medicine_id, m_match.id) as medicine_id'),
                \Illuminate\Support\Facades\DB::raw('MAX(pi.created_at) as latest_invoice_at')
            )
            ->groupBy(\Illuminate\Support\Facades\DB::raw('COALESCE(poi.medicine_id, m_match.id)'));

        $medicines = Medicine::with('unit')
            ->leftJoinSub($directSub, 'direct_inv', 'direct_inv.medicine_id', '=', 'medicines.id')
            ->leftJoinSub($poSub,     'po_inv',     'po_inv.medicine_id',     '=', 'medicines.id')
            ->select('medicines.*')
            ->orderByRaw("GREATEST(
                COALESCE(direct_inv.latest_invoice_at, '1970-01-01 00:00:00'),
                COALESCE(po_inv.latest_invoice_at,     '1970-01-01 00:00:00'),
                medicines.created_at
            ) DESC")
            ->get();

        return view('medicines.index', compact('medicines'));

    }

    public function create()
    {
        $units = Unit::where('status', 1)->orderBy('name')->get();
        return view('medicines.create', compact('units'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'barcode'      => 'nullable|string|max:100|unique:inv_items,barcode',
            'category'     => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'unit_id'      => 'nullable|exists:units,id',
            'price'        => 'required|numeric|min:0',
            'cost'         => 'nullable|numeric|min:0',
            'average_cost' => 'nullable|numeric|min:0',
            'stock'               => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:1',
            'expiry_date'         => 'nullable|date|after:today',
            'batch_number'        => 'nullable|string|max:100',
        ]);

        // Duplicate prevention: name only (case-insensitive)
        $dupExists = Medicine::whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($request->name))])->exists();

        if ($dupExists) {
            return back()->withInput()->withErrors([
                'name' => 'A medicine with the same name already exists. Medicine names must be unique.'
            ]);
        }

        $unitName = null;
        if ($request->unit_id) {
            $uObj = Unit::find($request->unit_id);
            $unitName = $uObj?->name;
        }

        $cost = $request->filled('cost') ? floatval($request->cost) : null;
        $data = $request->only([
            'name', 'category', 'manufacturer', 'unit_id',
            'price', 'stock', 'low_stock_threshold',
            'expiry_date', 'batch_number'
        ]);
        $data['cost'] = $cost;
        // Server-side Average Cost: initial average cost defaults to cost price
        $data['average_cost'] = $cost ?? 0.00;

        if ($unitName) {
            $data['unit'] = $unitName;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $request) {
            $medicine = Medicine::create($data);

            if ($request->filled('barcode')) {
                $invItem = \App\Models\InvItem::where('medicine_id', $medicine->id)->first();
                if (!$invItem) {
                    $invItem = \App\Services\InventoryService::ensureInventoryItemForMedicine($medicine);
                }
                if ($invItem) {
                    $invItem->update(['barcode' => trim((string)$request->barcode)]);
                }
            }
        });

        return redirect()->route('medicines.index')->with('success', 'Medicine added to inventory successfully.');
    }

    public function edit(Medicine $medicine)
    {
        $medicine->load('invItem');
        $units = Unit::where('status', 1)->orderBy('name')->get();
        return view('medicines.edit', compact('medicine', 'units'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $invItem = \App\Models\InvItem::where('medicine_id', $medicine->id)->first();
        $invItemId = $invItem?->id;

        $request->validate([
            'name'         => 'required|string|max:255',
            'barcode'      => 'nullable|string|max:100|unique:inv_items,barcode,' . ($invItemId ?? 'NULL'),
            'category'     => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'unit_id'      => 'nullable|exists:units,id',
            'price'        => 'required|numeric|min:0',
            'cost'         => 'nullable|numeric|min:0',
            'average_cost' => 'nullable', // Handled server-side only
            'stock'               => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:1',
            'expiry_date'         => 'nullable|date',
            'batch_number'        => 'nullable|string|max:100',
        ]);

        // Duplicate prevention: name only (case-insensitive), excluding self
        $dupExists = Medicine::where('id', '!=', $medicine->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($request->name))])
            ->exists();

        if ($dupExists) {
            return back()->withInput()->withErrors([
                'name' => 'Another medicine with the same name already exists. Medicine names must be unique.'
            ]);
        }

        $unitName = null;
        if ($request->unit_id) {
            $uObj = Unit::find($request->unit_id);
            $unitName = $uObj?->name;
        }

        $cost = $request->filled('cost') ? floatval($request->cost) : null;
        $data = $request->only([
            'name', 'category', 'manufacturer', 'unit_id',
            'price', 'stock', 'low_stock_threshold',
            'expiry_date', 'status', 'batch_number'
        ]);
        $data['cost'] = $cost;

        // Server-side Average Cost Protection: Ignore arbitrary manual changes
        // Preserve calculated average cost or set to cost price if not yet computed
        $currentAvg = floatval($medicine->average_cost);
        if ($currentAvg <= 0 && $cost !== null && $cost > 0) {
            $data['average_cost'] = $cost;
        } else {
            $data['average_cost'] = $medicine->average_cost;
        }

        if ($unitName) {
            $data['unit'] = $unitName;
        }

        // Capture the old cost BEFORE the update for post-save sync comparison.
        $oldCost = floatval($medicine->cost ?? 0);

        \Illuminate\Support\Facades\DB::transaction(function () use ($medicine, $data, $cost, $oldCost, $request) {
            $medicine->update($data);

            $invItem = \App\Models\InvItem::where('medicine_id', $medicine->id)->first();
            if (!$invItem) {
                $invItem = \App\Services\InventoryService::ensureInventoryItemForMedicine($medicine);
            }
            if ($invItem) {
                $barcode = $request->filled('barcode') ? trim((string)$request->barcode) : null;
                $invItem->update(['barcode' => $barcode]);
            }

            // ── Part 3: Sync original inventory transaction when Cost Price changes ──
            // Only runs when cost actually changed; targets only the original registration
            // stock movement (reference_type=Medicine, movement_type=stock_in) and its
            // linked inventory_adjustment journal entry — no other records are touched.
            if ($cost !== null && abs($oldCost - $cost) > 0.0001) {
                $this->syncOriginalInventoryTransaction($medicine, $cost);
            }
        });

        return redirect()->route('medicines.index')->with('success', 'Medicine updated successfully.');
    }

    /**
     * Synchronize the original registration inventory transaction and its linked
     * double-entry journal when the medicine Cost Price is corrected.
     *
     * SAFETY: Only the single InvStockMovement created during medicine registration
     * (reference_type = Medicine, reference_id = $medicine->id, movement_type = stock_in)
     * is updated. No supplier payments, patient sales, purchase invoices, or any other
     * unrelated historical records are modified.
     *
     * ACCOUNTING: Updates the existing ErpJournalEntry lines in-place so that
     * Dr Inventory (104000) = Cr Revenue (401000) = new_qty × new_cost.
     * No new journal entry is created; the double-entry balance is preserved.
     */
    private function syncOriginalInventoryTransaction(\App\Models\Medicine $medicine, float $newCost): void
    {
        try {
            // Find the ONE original registration stock movement for this medicine.
            // reference_type = 'App\Models\Medicine' is set by the Medicine::saved() hook
            // via InventoryService::receiveStock(), notes = 'Stock sync from legacy medicine record'.
            // Investigation confirmed exactly 1 such stock_in row exists per medicine.
            $originalMovement = \App\Models\InvStockMovement::where('reference_type', \App\Models\Medicine::class)
                ->where('reference_id', $medicine->id)
                ->where('movement_type', 'stock_in')
                ->oldest('id')  // oldest = first = the original registration movement
                ->first();

            // Case 4: No original movement found — do nothing, do not fabricate records.
            if (!$originalMovement) {
                return;
            }

            // Recalculate the corrected total value from the movement's original quantity.
            $qty      = abs((float) $originalMovement->quantity);
            $newTotal = round($qty * $newCost, 2);
            $oldTotal = (float) $originalMovement->total_value;

            // Case 3: Cost unchanged in effective value — nothing to do.
            if (abs($newTotal - $oldTotal) < 0.001) {
                return;
            }

            // ── 1. Update the original InvStockMovement (unit_cost + total_value only).
            // No new movement is created. No quantity is altered.
            // The InvStockMovement::updated observer does NOT exist, so this is safe.
            $originalMovement->unit_cost   = $newCost;
            $originalMovement->total_value = $newTotal;
            $originalMovement->save();

            // ── 2. Find the linked inventory_adjustment journal entry for this movement.
            $journalEntry = \App\Models\ErpJournalEntry::where('source_module', 'inventory_adjustment')
                ->where('source_id', $originalMovement->id)
                ->first();

            if (!$journalEntry) {
                // Movement updated but no linked journal entry — this is valid (e.g. zero-value
                // original registration). No accounting change needed.
                return;
            }

            // ── 3. Update existing journal lines in-place (no new entries created).
            // Preserves double-entry balance: Dr Inventory = Cr Revenue = newTotal.
            $affectedAccountIds = [];
            foreach ($journalEntry->lines as $line) {
                $affectedAccountIds[] = $line->account_id;
                if ($line->debit > 0) {
                    $line->update(['debit' => $newTotal, 'credit' => 0.00]);
                } else {
                    $line->update(['debit' => 0.00, 'credit' => $newTotal]);
                }
            }

            // ── 4. Refresh stored balance for affected accounts so dashboards stay accurate.
            foreach (array_unique($affectedAccountIds) as $accId) {
                $account = \App\Models\Account::find($accId);
                if ($account) {
                    // recalculateBalance() is live-derived from journal lines, so after
                    // updating lines above the result is already correct.
                    $account->balance = $account->recalculateBalance();
                    $account->saveQuietly();
                }
            }

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning(
                "Failed to sync original inventory transaction for medicine #{$medicine->id}: " . $e->getMessage()
            );
            throw $e; // Re-throw so the outer DB::transaction() rolls back cleanly.
        }

    }

    public function destroy(Medicine $medicine)
    {
        if (\App\Models\PharmacySaleItem::where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in pharmacy sales.');
        }

        if (\App\Models\PrescriptionItem::where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in patient prescriptions.');
        }

        if (\DB::table('pharmacy_return_items')->where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in pharmacy return records.');
        }

        if (\DB::table('purchase_order_items')->where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in purchase orders.');
        }

        if (\DB::table('purchase_invoice_items')->where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in purchase invoices.');
        }

        if (\DB::table('purchase_requisition_items')->where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in purchase requisitions.');
        }

        if (\DB::table('medication_schedules')->where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in inpatient medication schedules.');
        }

        if (\DB::table('supplier_return_items')->where('medicine_id', $medicine->id)->exists()) {
            return back()->with('error', 'Cannot delete medicine because it is referenced in supplier returns.');
        }

        // Check if linked inventory item has active stock or stock movement history
        $linkedInvItem = \DB::table('inv_items')->where('medicine_id', $medicine->id)->first();
        if ($linkedInvItem) {
            $hasStock = \DB::table('inv_warehouse_stock')->where('item_id', $linkedInvItem->id)->where('quantity', '>', 0)->exists();
            $hasMovements = \DB::table('inv_stock_movements')->where('item_id', $linkedInvItem->id)->exists();
            if ($hasStock || $hasMovements) {
                return back()->with('error', 'Cannot delete medicine because its linked inventory item has active stock or movement history.');
            }
        }

        // Nullify foreign key on linked inventory item if present (safe only after confirming zero stock & zero movements)
        \DB::table('inv_items')->where('medicine_id', $medicine->id)->update(['medicine_id' => null]);

        $medicine->delete();
        return redirect()->route('medicines.index')->with('success', 'Medicine removed from inventory.');
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="medicines_bulk_import_template.csv"',
        ];

        $columns = [
            'Medicine Name', 'Category', 'Manufacturer', 'Unit', 'Price', 'Cost', 'Stock', 'Expiry Date (YYYY-MM-DD)', 'Batch Number'
        ];

        $callback = function() use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Paracetamol 500mg', 'Analgesic', 'GlaxoSmithKline', 'Tablet', '5.50', '3.00', '100', '2027-12-31', 'BCH-12345']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('import_file');
        $filePath = $file->getRealPath();

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return redirect()->back()->with('error', 'Unable to open the uploaded file.');
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            return redirect()->back()->with('error', 'The uploaded file is empty.');
        }

        $headers = array_map(function($h) {
            return trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xEF\xBB\xBF]/', '', $h));
        }, $headers);

        $expected = [
            'name' => ['medicine name', 'name', 'medicine'],
            'category' => ['category'],
            'manufacturer' => ['manufacturer'],
            'unit' => ['unit'],
            'price' => ['price', 'retail price', 'unit price'],
            'cost' => ['cost', 'purchase cost'],
            'stock' => ['stock', 'qty', 'quantity'],
            'expiry_date' => ['expiry date (yyyy-mm-dd)', 'expiry date', 'expiry'],
            'batch_number' => ['batch number', 'batch no', 'batch']
        ];

        $indexMap = [];
        foreach ($expected as $field => $synonyms) {
            foreach ($headers as $idx => $header) {
                if (in_array(strtolower($header), $synonyms)) {
                    $indexMap[$field] = $idx;
                    break;
                }
            }
        }

        if (!isset($indexMap['name'])) $indexMap['name'] = 0;
        if (!isset($indexMap['category'])) $indexMap['category'] = 1;
        if (!isset($indexMap['manufacturer'])) $indexMap['manufacturer'] = 2;
        if (!isset($indexMap['unit'])) $indexMap['unit'] = 3;
        if (!isset($indexMap['price'])) $indexMap['price'] = 4;
        if (!isset($indexMap['cost'])) $indexMap['cost'] = 5;
        if (!isset($indexMap['stock'])) $indexMap['stock'] = 6;
        if (!isset($indexMap['expiry_date'])) $indexMap['expiry_date'] = 7;
        if (!isset($indexMap['batch_number'])) $indexMap['batch_number'] = 8;

        $errors = [];
        $rowCount = 0;
        $importedCount = 0;
        $updatedCount = 0;

        \Illuminate\Support\Facades\DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;
                
                $name = isset($indexMap['name']) && isset($row[$indexMap['name']]) ? trim($row[$indexMap['name']]) : '';
                $category = isset($indexMap['category']) && isset($row[$indexMap['category']]) ? trim($row[$indexMap['category']]) : null;
                $manufacturer = isset($indexMap['manufacturer']) && isset($row[$indexMap['manufacturer']]) ? trim($row[$indexMap['manufacturer']]) : null;
                $unitName = isset($indexMap['unit']) && isset($row[$indexMap['unit']]) ? trim($row[$indexMap['unit']]) : null;
                $price = isset($indexMap['price']) && isset($row[$indexMap['price']]) ? floatval($row[$indexMap['price']]) : 0;
                $cost = isset($indexMap['cost']) && isset($row[$indexMap['cost']]) ? floatval($row[$indexMap['cost']]) : null;
                $stock = isset($indexMap['stock']) && isset($row[$indexMap['stock']]) ? intval($row[$indexMap['stock']]) : 0;
                $expiryDate = isset($indexMap['expiry_date']) && isset($row[$indexMap['expiry_date']]) ? trim($row[$indexMap['expiry_date']]) : null;
                $batchNumber = isset($indexMap['batch_number']) && isset($row[$indexMap['batch_number']]) ? trim($row[$indexMap['batch_number']]) : null;

                if (empty($name)) {
                    $errors[] = "Row {$rowCount}: Medicine Name is required.";
                    continue;
                }

                if ($price < 0) {
                    $errors[] = "Row {$rowCount}: Price must be a non-negative number.";
                    continue;
                }

                if ($stock < 0) {
                    $errors[] = "Row {$rowCount}: Stock must be a non-negative number.";
                    continue;
                }

                if ($expiryDate) {
                    $time = strtotime($expiryDate);
                    if ($time === false) {
                        $errors[] = "Row {$rowCount}: Expiry date format is invalid. Use YYYY-MM-DD.";
                        continue;
                    }
                    $expiryDate = date('Y-m-d', $time);
                } else {
                    $expiryDate = null;
                }

                $unitId = null;
                if (!empty($unitName)) {
                    $formattedUnitName = ucfirst(strtolower($unitName));
                    $unit = \App\Models\Unit::whereRaw('LOWER(name) = ?', [strtolower($unitName)])->first();
                    if (!$unit) {
                        $unit = \App\Models\Unit::create([
                            'name' => $formattedUnitName,
                            'status' => 1
                        ]);
                    }
                    $unitId = $unit->id;
                }

                $query = Medicine::where('name', $name);
                if (empty($batchNumber)) {
                    $query->whereNull('batch_number');
                } else {
                    $query->where('batch_number', $batchNumber);
                }

                if (empty($expiryDate)) {
                    $query->whereNull('expiry_date');
                } else {
                    $query->whereDate('expiry_date', $expiryDate);
                }

                $existing = $query->first();

                if ($existing) {
                    $existing->increment('stock', $stock);
                    $updateData = [];
                    if (empty($existing->category) && $category) $updateData['category'] = $category;
                    if (empty($existing->manufacturer) && $manufacturer) $updateData['manufacturer'] = $manufacturer;
                    if ($unitId && empty($existing->unit_id)) $updateData['unit_id'] = $unitId;
                    if ($price > 0) $updateData['price'] = $price;
                    if ($cost && empty($existing->cost)) $updateData['cost'] = $cost;
                    if (!empty($updateData)) {
                        $existing->update($updateData);
                    }
                    $updatedCount++;
                } else {
                    Medicine::create([
                        'name' => $name,
                        'category' => $category,
                        'manufacturer' => $manufacturer,
                        'unit_id' => $unitId,
                        'price' => $price,
                        'cost' => $cost,
                        'stock' => $stock,
                        'expiry_date' => $expiryDate,
                        'batch_number' => $batchNumber,
                        'status' => 1
                    ]);
                    $importedCount++;
                }
            }

            fclose($handle);

            if (!empty($errors)) {
                \Illuminate\Support\Facades\DB::rollBack();
                return redirect()->back()->withErrors($errors)->with('error', 'Bulk import failed due to validation errors.');
            }

            \Illuminate\Support\Facades\DB::commit();

            $msg = "Bulk import completed successfully! {$importedCount} new medicines added, {$updatedCount} existing stocks updated.";
            return redirect()->route('medicines.index')->with('success', $msg);

        } catch (\Exception $e) {
            fclose($handle);
            \Illuminate\Support\Facades\DB::rollBack();
            return redirect()->back()->with('error', 'Database error during import: ' . $e->getMessage());
        }
    }

    public function show(Medicine $medicine)
    {
        return redirect()->route('medicines.edit', $medicine);
    }
}
