<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Payroll;
use App\Models\PayrollPayment;
use App\Models\AccountTransaction;

echo "=== SEARCHING FOR ALL CREATION SITES & REFERENCES ===\n\n";

// Search files for PayrollPayment::create
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/app'));
foreach ($files as $file) {
    if ($file->isDir() || $file->getExtension() !== 'php') continue;
    $content = file_get_contents($file->getPathname());
    $relPath = str_replace(__DIR__ . '/', '', $file->getPathname());

    if (str_contains($content, 'PayrollPayment')) {
        echo "File references PayrollPayment: {$relPath}\n";
    }
    if (str_contains($content, 'payroll_payments')) {
        echo "File references table payroll_payments: {$relPath}\n";
    }
}

echo "\n=== ALL PAYROLL PAYMENTS RECORDS IN DATABASE ===\n";
$payments = PayrollPayment::all();
echo "Total PayrollPayment rows: " . $payments->count() . "\n";
foreach ($payments as $p) {
    echo "ID: {$p->id} | Payroll ID: {$p->payroll_id} | TRX: {$p->transaction_number} | Amount: \${$p->payment_amount} | Rem: \${$p->remaining_balance} | Date: {$p->payment_date}\n";
}

echo "\n=== ALL ACCOUNT TRANSACTIONS REFERENCING PAYROLL ===\n";
$acctTxs = AccountTransaction::where('reference_type', 'like', '%Payroll%')->get();
echo "Total AccountTransaction rows referencing Payroll: " . $acctTxs->count() . "\n";
foreach ($acctTxs as $t) {
    echo "ID: {$t->id} | RefType: {$t->reference_type} | RefID: {$t->reference_id} | Amount: \${$t->amount} | Type: {$t->type} | Desc: {$t->description}\n";
}

echo "\n=== END SEARCH ===\n";
