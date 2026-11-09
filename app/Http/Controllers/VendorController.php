<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseInvoice;
use App\Models\VendorPayment;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $status  = $request->get('status', 'active');
        $query   = Vendor::withCount(['purchaseOrders', 'purchaseInvoices'])->latest();
        if ($status !== 'all') $query->where('status', $status);

        $vendors = $query->get();
        $stats   = [
            'total'    => Vendor::count(),
            'active'   => Vendor::where('status', 'active')->count(),
            'inactive' => Vendor::where('status', 'inactive')->count(),
            'balance'  => app(\App\Services\FinancialBalanceService::class)->getAccountsPayable(),
        ];

        return view('vendors.index', compact('vendors', 'stats', 'status'));
    }

    public function create()
    {
        return view('vendors.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'company_name'    => 'nullable|string',
            'contact_person'  => 'nullable|string',
            'phone'           => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'email'           => 'nullable|email',
            'address'         => 'nullable|string',
            'tax_number'      => 'nullable|string',
            'payment_terms'   => 'nullable|string',
            'opening_balance' => 'nullable|numeric|min:0',
            'credit_limit'    => 'nullable|numeric|min:0',
            'category'        => 'required|in:medicines,equipment,services,general',
        ]);

        $openingVal = (float) ($validated['opening_balance'] ?? 0);

        if ($openingVal > 0) {
            $openBalancesAcct = \App\Models\Account::withoutGlobalScopes()->where('code', '303000')->first();
            if (!$openBalancesAcct) {
                return back()->withInput()->with('error', 'Cannot record opening balance: Account 303000 (Open Balances) was not found in Chart of Accounts.');
            }
        }

        \DB::transaction(function() use ($validated, $openingVal) {
            $vendor = Vendor::create(array_merge($validated, [
                'vendor_code'     => Vendor::generateVendorCode(),
                'opening_balance' => $openingVal,
                'balance_due'     => $openingVal,
                'status'          => 'active',
            ]));

            if ($openingVal > 0) {
                $invNumber = 'OPB-VND-' . str_pad($vendor->id, 4, '0', STR_PAD_LEFT);
                $invoice = \App\Models\PurchaseInvoice::create([
                    'invoice_number' => $invNumber,
                    'vendor_id'      => $vendor->id,
                    'invoice_date'   => now()->format('Y-m-d'),
                    'due_date'       => now()->format('Y-m-d'),
                    'subtotal'       => $openingVal,
                    'discount'       => 0.00,
                    'tax'            => 0.00,
                    'total'          => $openingVal,
                    'paid_amount'    => 0.00,
                    'payment_status' => 'unpaid',
                    'status'         => 'approved',
                    'notes'          => 'Vendor Opening Payable Balance',
                    'created_by'     => auth()->id() ?? \App\Models\User::value('id'),
                ]);

                // Post double-entry journal to ERP accounting ledger:
                // Dr Open Balances (303000), Cr Accounts Payable (201000)
                $apAccount        = \App\Models\Account::withoutGlobalScopes()->where('code', '201000')->first();
                $openBalancesAcct = \App\Models\Account::withoutGlobalScopes()->where('code', '303000')->first();
                if (!$openBalancesAcct) {
                    throw new \RuntimeException("Chart of Accounts Error: Mandatory account 'Open Balances' (code 303000) was not found.");
                }
                $openBalancesId = $openBalancesAcct->id;

                if ($apAccount) {
                    $postingEngine = new \App\Services\FinancialPostingEngine();
                    $postingEngine->post(
                        date: now()->format('Y-m-d'),
                        description: "Vendor Opening Balance – {$vendor->name}",
                        sourceModule: 'procurement',
                        sourceId: $invoice->id,
                        referenceNumber: $invNumber,
                        lines: [
                            [
                                'account_id'  => $openBalancesId,
                                'debit'       => $openingVal,
                                'credit'      => 0.00,
                                'description' => "Vendor Opening Balance – {$vendor->name}",
                            ],
                            [
                                'account_id'  => $apAccount->id,
                                'debit'       => 0.00,
                                'credit'      => $openingVal,
                                'description' => "Vendor Opening Balance – {$vendor->name}",
                            ],
                        ],
                        createdBy: auth()->id() ?? 1
                    );
                }


            }
        });

        return redirect()->route('vendors.index')->with('success', 'Vendor created successfully.');
    }

    public function show(Vendor $vendor)
    {
        $vendor->load(['purchaseOrders', 'purchaseInvoices.vendorPayments', 'payments']);
        $totalInvoiced = $vendor->purchaseInvoices->sum('total');
        $totalPaid     = $vendor->payments->sum('amount');
        $outstanding   = $vendor->outstanding_balance;
        return view('vendors.show', compact('vendor', 'totalInvoiced', 'totalPaid', 'outstanding'));
    }

    public function edit(Vendor $vendor)
    {
        return view('vendors.edit', compact('vendor'));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'company_name'    => 'nullable|string',
            'contact_person'  => 'nullable|string',
            'phone'           => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'email'           => 'nullable|email',
            'address'         => 'nullable|string',
            'tax_number'      => 'nullable|string',
            'payment_terms'   => 'nullable|string',
            'opening_balance' => 'nullable|numeric|min:0',
            'credit_limit'    => 'nullable|numeric|min:0',
            'category'        => 'required|in:medicines,equipment,services,general',
            'status'          => 'required|in:active,inactive',
        ]);

        $vendor->update($validated);
        return redirect()->route('vendors.index')->with('success', 'Vendor updated successfully.');
    }

    /**
     * Update the Opening Balance invoice for a vendor.
     * Reverses the old journal entry and posts a new one, keeping
     * the AP and COA balances fully synchronized.
     */
    public function updateOpeningBalance(\Illuminate\Http\Request $request, Vendor $vendor)
    {
        $request->validate([
            'opening_balance' => 'required|numeric|min:0',
            'invoice_date'    => 'required|date',
            'notes'           => 'nullable|string|max:500',
        ]);

        $newAmount = (float) $request->opening_balance;
        $newDate   = $request->invoice_date;
        $newNotes  = $request->notes ?? 'Vendor Opening Payable Balance';

        // Item 23: strictly require Open Balances account (303000); do not silently fall back to Retained Earnings
        if ($newAmount > 0) {
            $openBalancesAcct = \App\Models\Account::withoutGlobalScopes()->where('code', '303000')->first();
            if (!$openBalancesAcct) {
                return back()->withInput()->with('error', 'Cannot update opening balance: Mandatory Chart of Accounts account Open Balances (code 303000) was not found.');
            }
        }

        // Locate the existing Opening Balance invoice for this vendor
        $obInvoice = \App\Models\PurchaseInvoice::where('vendor_id', $vendor->id)
            ->where('invoice_number', 'like', 'OPB-VND-%')
            ->first();

        \DB::transaction(function () use ($vendor, $obInvoice, $newAmount, $newDate, $newNotes) {
            $apAccount        = \App\Models\Account::withoutGlobalScopes()->where('code', '201000')->first();
            $openBalancesAcct = \App\Models\Account::withoutGlobalScopes()->where('code', '303000')->first();
            if ($newAmount > 0 && !$openBalancesAcct) {
                throw new \RuntimeException("Chart of Accounts Error: Mandatory account 'Open Balances' (code 303000) was not found.");
            }
            $openBalancesId = $openBalancesAcct ? $openBalancesAcct->id : null;

            if ($obInvoice) {
                // ── 1. Delete the old journal entry for this opening balance ─────
                \App\Models\ErpJournalEntry::deleteSourceEntries('procurement', $obInvoice->id);

                // ── 2. Update the existing invoice record ────────────────────────
                $obInvoice->subtotal       = $newAmount;
                $obInvoice->total          = $newAmount;
                $obInvoice->invoice_date   = $newDate;
                $obInvoice->due_date       = $newDate;
                $obInvoice->notes          = $newNotes;
                $obInvoice->payment_status = $obInvoice->recalculatePaymentStatus();
                $obInvoice->save();

                // ── 3. Re-post new journal entry (only if amount > 0) ────────────
                if ($newAmount > 0 && $apAccount && $openBalancesId) {
                    $postingEngine = new \App\Services\FinancialPostingEngine();
                    $postingEngine->post(
                        date: $newDate,
                        description: "Vendor Opening Balance – {$vendor->name}",
                        sourceModule: 'procurement',
                        sourceId: $obInvoice->id,
                        referenceNumber: $obInvoice->invoice_number,
                        lines: [
                            [
                                'account_id'  => $openBalancesId,
                                'debit'       => $newAmount,
                                'credit'      => 0.00,
                                'description' => "Vendor Opening Balance – {$vendor->name}",
                            ],
                            [
                                'account_id'  => $apAccount->id,
                                'debit'       => 0.00,
                                'credit'      => $newAmount,
                                'description' => "Vendor Opening Balance – {$vendor->name}",
                            ],
                        ],
                        createdBy: auth()->id() ?? 1
                    );
                }
            } else {
                // No OPB invoice yet — create one if amount > 0
                if ($newAmount > 0) {
                    $invNumber = 'OPB-VND-' . str_pad($vendor->id, 4, '0', STR_PAD_LEFT);
                    $invoice = \App\Models\PurchaseInvoice::create([
                        'invoice_number' => $invNumber,
                        'vendor_id'      => $vendor->id,
                        'invoice_date'   => $newDate,
                        'due_date'       => $newDate,
                        'subtotal'       => $newAmount,
                        'discount'       => 0.00,
                        'tax'            => 0.00,
                        'total'          => $newAmount,
                        'paid_amount'    => 0.00,
                        'payment_status' => 'unpaid',
                        'status'         => 'approved',
                        'notes'          => $newNotes,
                        'created_by'     => auth()->id() ?? \App\Models\User::value('id'),
                    ]);

                    if ($apAccount && $openBalancesId) {
                        $postingEngine = new \App\Services\FinancialPostingEngine();
                        $postingEngine->post(
                            date: $newDate,
                            description: "Vendor Opening Balance – {$vendor->name}",
                            sourceModule: 'procurement',
                            sourceId: $invoice->id,
                            referenceNumber: $invNumber,
                            lines: [
                                [
                                    'account_id'  => $openBalancesId,
                                    'debit'       => $newAmount,
                                    'credit'      => 0.00,
                                    'description' => "Vendor Opening Balance – {$vendor->name}",
                                ],
                                [
                                    'account_id'  => $apAccount->id,
                                    'debit'       => 0.00,
                                    'credit'      => $newAmount,
                                    'description' => "Vendor Opening Balance – {$vendor->name}",
                                ],
                            ],
                            createdBy: auth()->id() ?? 1
                        );
                    }
                }
            }



            // ── 6. Sync vendor opening_balance field ─────────────────────────────
            $vendor->opening_balance = $newAmount;
            $vendor->saveQuietly();
        });

        return redirect()->route('vendors.show', $vendor)
            ->with('success', 'Opening balance updated successfully. Accounting records synchronized.');
    }

    public function destroy(Vendor $vendor)
    {
        if ($vendor->purchaseInvoices()->exists() ||
            \App\Models\VendorPayment::where('vendor_id', $vendor->id)->exists() ||
            \App\Models\PurchaseOrder::where('vendor_id', $vendor->id)->exists() ||
            \DB::table('purchase_requisitions')->where('vendor_id', $vendor->id)->exists() ||
            \DB::table('goods_receipt_notes')->where('vendor_id', $vendor->id)->exists()) {
            return back()->with('error', 'Cannot delete vendor with existing purchase transactions or invoices.');
        }
        $vendor->delete();
        return redirect()->route('vendors.index')->with('success', 'Vendor deleted.');
    }

    public function downloadTemplate()
    {
        if (auth()->check() && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('procurement.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import vendors.');
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="vendors_bulk_import_template.csv"',
        ];

        $columns = [
            'Vendor Name', 'Company Name', 'Contact Person', 'Phone', 'Email', 'Tax Number', 'Category', 'Payment Terms', 'Credit Limit', 'Address', 'Notes'
        ];

        $callback = function() use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Apex Pharma', 'Apex Pharmaceuticals Ltd', 'David Miller', '+15551234', 'orders@apexpharma.com', 'TAX-98765', 'medicines', 'Net 30', '5000.00', 'Industrial Zone Block B', 'Primary medical supplier']);
            fputcsv($file, ['MedEquip Pro', 'Medical Equipment Co', 'Sarah Connor', '+15555678', 'info@medequip.com', 'TAX-54321', 'equipment', 'Net 60', '15000.00', '789 Tech Park', 'Ultrasound & X-Ray equipment']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        if (auth()->check() && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('procurement.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import vendors.');
        }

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
        if ($headers === false || empty($headers) || (count($headers) === 1 && trim((string)$headers[0]) === '')) {
            fclose($handle);
            return redirect()->back()->with('error', 'The uploaded file is empty.');
        }

        $headers = array_map(function($h) {
            return trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xEF\xBB\xBF]/', '', (string)$h));
        }, $headers);

        $expected = [
            'name'           => ['vendor name', 'name', 'vendor', 'supplier name', 'supplier'],
            'company_name'   => ['company name', 'company_name', 'company'],
            'contact_person' => ['contact person', 'contact_person', 'contact'],
            'phone'          => ['phone', 'phone number', 'contact phone', 'telephone', 'mobile'],
            'email'          => ['email', 'email address'],
            'tax_number'     => ['tax number', 'tax_number', 'tax id', 'tax_id', 'vat number', 'vat_number', 'pin'],
            'category'       => ['category', 'vendor category'],
            'payment_terms'  => ['payment terms', 'payment_terms', 'terms'],
            'credit_limit'   => ['credit limit', 'credit_limit', 'limit'],
            'address'        => ['address', 'physical address'],
            'notes'          => ['notes', 'remarks', 'description'],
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

        $missingHeaders = [];
        if (!isset($indexMap['name'])) $missingHeaders[] = 'Vendor Name';

        if (!empty($missingHeaders)) {
            fclose($handle);
            return redirect()->back()->with('error', 'The CSV file is missing required header(s): ' . implode(', ', $missingHeaders) . '.');
        }

        $errors = [];
        $rowCount = 1;
        $importedCount = 0;
        $seenNames = [];
        $seenTaxes = [];
        $seenEmails = [];
        $maxRows = 1000;

        // Determine starting sequence for vendor codes
        $lastVendor = Vendor::orderByDesc('id')->first();
        $nextVendorSeq = 1;
        if ($lastVendor && preg_match('/^VND-(\d+)$/', (string)$lastVendor->vendor_code, $matches)) {
            $nextVendorSeq = ((int)$matches[1]) + 1;
        }

        \Illuminate\Support\Facades\DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;
                if ($rowCount > ($maxRows + 1)) {
                    $errors[] = "File exceeds the maximum allowed limit of {$maxRows} data rows.";
                    break;
                }

                if (empty(array_filter($row, fn($val) => trim((string)$val) !== ''))) {
                    continue;
                }

                $name          = isset($indexMap['name']) && isset($row[$indexMap['name']]) ? trim($row[$indexMap['name']]) : '';
                $companyName   = isset($indexMap['company_name']) && isset($row[$indexMap['company_name']]) ? trim($row[$indexMap['company_name']]) : null;
                $contactPerson = isset($indexMap['contact_person']) && isset($row[$indexMap['contact_person']]) ? trim($row[$indexMap['contact_person']]) : null;
                $phone         = isset($indexMap['phone']) && isset($row[$indexMap['phone']]) ? trim($row[$indexMap['phone']]) : null;
                $email         = isset($indexMap['email']) && isset($row[$indexMap['email']]) ? trim($row[$indexMap['email']]) : null;
                $taxNumber     = isset($indexMap['tax_number']) && isset($row[$indexMap['tax_number']]) ? trim($row[$indexMap['tax_number']]) : null;
                $categoryRaw   = isset($indexMap['category']) && isset($row[$indexMap['category']]) ? trim($row[$indexMap['category']]) : 'general';
                $paymentTerms  = isset($indexMap['payment_terms']) && isset($row[$indexMap['payment_terms']]) ? trim($row[$indexMap['payment_terms']]) : null;
                $creditLimitRaw= isset($indexMap['credit_limit']) && isset($row[$indexMap['credit_limit']]) ? trim($row[$indexMap['credit_limit']]) : '0';
                $address       = isset($indexMap['address']) && isset($row[$indexMap['address']]) ? trim($row[$indexMap['address']]) : null;
                $notes         = isset($indexMap['notes']) && isset($row[$indexMap['notes']]) ? trim($row[$indexMap['notes']]) : null;

                if ($companyName === '') $companyName = null;
                if ($contactPerson === '') $contactPerson = null;
                if ($phone === '') $phone = null;
                if ($email === '') $email = null;
                if ($taxNumber === '') $taxNumber = null;
                if ($paymentTerms === '') $paymentTerms = null;
                if ($address === '') $address = null;
                if ($notes === '') $notes = null;

                // 1. Required name
                if ($name === '') {
                    $errors[] = "Row {$rowCount}: Vendor Name is required.";
                }

                // 2. Category validation
                $category = strtolower($categoryRaw ?: 'general');
                if (!in_array($category, ['medicines', 'equipment', 'services', 'general'])) {
                    $errors[] = "Row {$rowCount}: Invalid category '{$categoryRaw}'. Allowed categories: medicines, equipment, services, general.";
                }

                // 3. Credit limit validation
                $creditLimit = 0.00;
                if ($creditLimitRaw !== '' && $creditLimitRaw !== '0') {
                    if (!is_numeric($creditLimitRaw) || (float)$creditLimitRaw < 0) {
                        $errors[] = "Row {$rowCount}: Credit limit must be a non-negative number.";
                    } else {
                        $creditLimit = (float)$creditLimitRaw;
                    }
                }

                // 4. Phone validation
                if ($phone !== null) {
                    if (strlen($phone) > 50 || !preg_match('/^[0-9+\-\s\(\)]+$/', $phone)) {
                        $errors[] = "Row {$rowCount}: Phone number format is invalid.";
                    }
                }

                // 5. Email validation & duplicate check
                if ($email !== null) {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Row {$rowCount}: Email format is invalid.";
                    } else {
                        $lowerEmail = strtolower($email);
                        if (in_array($lowerEmail, $seenEmails)) {
                            $errors[] = "Row {$rowCount}: Duplicate email '{$email}' within the uploaded file.";
                        } else {
                            $seenEmails[] = $lowerEmail;
                        }
                        if (Vendor::where('email', $email)->exists()) {
                            $errors[] = "Row {$rowCount}: A vendor with email '{$email}' already exists in the system.";
                        }
                    }
                }

                // 6. Tax number duplicate check
                if ($taxNumber !== null) {
                    $lowerTax = strtolower($taxNumber);
                    if (in_array($lowerTax, $seenTaxes)) {
                        $errors[] = "Row {$rowCount}: Duplicate tax number '{$taxNumber}' within the uploaded file.";
                    } else {
                        $seenTaxes[] = $lowerTax;
                    }
                    if (Vendor::where('tax_number', $taxNumber)->exists()) {
                        $errors[] = "Row {$rowCount}: A vendor with tax number '{$taxNumber}' already exists in the system.";
                    }
                }

                // 7. Vendor Name duplicate check
                if ($name !== '') {
                    $lowerName = strtolower($name);
                    if (in_array($lowerName, $seenNames)) {
                        $errors[] = "Row {$rowCount}: Duplicate vendor name '{$name}' within the uploaded file.";
                    } else {
                        $seenNames[] = $lowerName;
                    }
                    if (Vendor::where('name', $name)->exists()) {
                        $errors[] = "Row {$rowCount}: A vendor named '{$name}' already exists in the system.";
                    }
                }

                // If no errors so far, generate vendor code and create master record
                if (empty($errors)) {
                    $vendorCode = 'VND-' . str_pad($nextVendorSeq++, 4, '0', STR_PAD_LEFT);
                    while (Vendor::where('vendor_code', $vendorCode)->exists()) {
                        $vendorCode = 'VND-' . str_pad($nextVendorSeq++, 4, '0', STR_PAD_LEFT);
                    }

                    // Master data creation only — opening_balance and balance_due are strictly 0.00
                    Vendor::create([
                        'vendor_code'     => $vendorCode,
                        'name'            => $name,
                        'company_name'    => $companyName,
                        'contact_person'  => $contactPerson,
                        'phone'           => $phone,
                        'email'           => $email,
                        'address'         => $address,
                        'tax_number'      => $taxNumber,
                        'payment_terms'   => $paymentTerms,
                        'opening_balance' => 0.00,
                        'balance_due'     => 0.00,
                        'credit_limit'    => $creditLimit,
                        'category'        => $category,
                        'status'          => 'active',
                        'notes'           => $notes,
                    ]);
                    $importedCount++;
                }
            }

            fclose($handle);

            if (!empty($errors)) {
                \Illuminate\Support\Facades\DB::rollBack();
                return redirect()->back()->withErrors($errors)->with('error', 'Bulk import failed due to validation errors.');
            }

            if ($importedCount === 0) {
                \Illuminate\Support\Facades\DB::rollBack();
                return redirect()->back()->with('error', 'The uploaded file contains no data rows.');
            }

            \Illuminate\Support\Facades\DB::commit();

            return redirect()->route('vendors.index')->with('success', "Bulk import completed successfully! {$importedCount} vendors imported.");

        } catch (\Throwable $e) {
            fclose($handle);
            \Illuminate\Support\Facades\DB::rollBack();
            return redirect()->back()->with('error', 'Database error during import: ' . $e->getMessage());
        }
    }
}
