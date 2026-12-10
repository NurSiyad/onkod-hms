<?php
/**
 * Standalone rollback test — Quick Appointment Full Name & Pharmacy Sale Discount Account
 * Run from hms-app root: C:\xampp\php\php.exe tests\test_fullname_pharm.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Account;
use App\Models\Patient;

$passed = 0;
$failed = 0;

function ok(string $label, bool $condition): void {
    global $passed, $failed;
    if ($condition) { echo "  [PASS] $label\n"; $passed++; }
    else             { echo "  [FAIL] $label\n"; $failed++; }
}

echo "\n=== TEST SUITE: Full Name & Pharmacy Sale Discount Account ===\n\n";

// ── SECTION 1: discountAccounts query ────────────────────────────
echo "[ 1 ] PrescriptionController discountAccounts query\n";
DB::beginTransaction();
try {
    $da = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', true)
        ->where(function ($q) { $q->where('is_active', true)->orWhereNull('is_active'); })
        ->whereIn('type', ['expense', 'revenue'])
        ->orderBy('code')->get();

    ok('discountAccounts returns >= 1 account', $da->count() >= 1);
    ok('All are is_coa_only = 1', $da->every(fn($a) => (bool)$a->is_coa_only === true));
    ok('All are expense or revenue type', $da->every(fn($a) => in_array($a->type, ['expense','revenue'])));

    $pmIds = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', false)->pluck('id');
    ok('No payment method accounts in list', $da->whereIn('id', $pmIds)->count() === 0);

    $accounts = Account::orderBy('name')->get();
    ok('$accounts (payment) is disjoint from $discountAccounts (GL)', $accounts->pluck('id')->intersect($da->pluck('id'))->isEmpty());
} finally {
    DB::rollBack();
}

// ── SECTION 2: Full Name storage & duplicate detection ─────────────
echo "\n[ 2 ] Quick Appointment — Full Name convention\n";
DB::beginTransaction();
try {
    // Store full name in first_name, last_name = null
    $p = Patient::create([
        'first_name' => 'Alice Johnson',
        'last_name'  => null,
        'gender'     => 'Female',
        'phone'      => '0700000001',
        'dob'        => '1990-01-01',
    ]);
    ok('Full name stored in first_name', $p->first_name === 'Alice Johnson');
    ok('last_name is null', $p->last_name === null || $p->last_name === '');

    // Exact match by phone
    $fn = 'Alice Johnson';
    $dup1 = Patient::where(function ($q) use ($fn) {
        $q->where('first_name', $fn)
          ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$fn]);
    })->where('phone', '0700000001')->exists();
    ok('Exact full-name + phone duplicate detected', $dup1);

    // Legacy split record (first='Alice', last='Johnson')
    Patient::create(['first_name' => 'Alice', 'last_name' => 'Johnson', 'gender' => 'Female', 'dob' => '1992-05-10']);
    $dup2 = Patient::where(function ($q) use ($fn) {
        $q->where('first_name', $fn)
          ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$fn]);
    })->where('dob', '1992-05-10')->exists();
    ok('Legacy split-name record (CONCAT) detected', $dup2);

    // Legacy combined name in first_name
    Patient::create(['first_name' => 'Bob Marley Smith', 'last_name' => '', 'gender' => 'Male', 'phone' => '0700000099']);
    $fn2 = 'Bob Marley Smith';
    $dup3 = Patient::where(function ($q) use ($fn2) {
        $q->where('first_name', $fn2)
          ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$fn2]);
    })->where('phone', '0700000099')->exists();
    ok('Legacy combined name in first_name detected', $dup3);

    // No false positive: different name does not match
    $noMatch = Patient::where(function ($q) use ($fn) {
        $q->where('first_name', $fn)
          ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$fn]);
    })->where('phone', '0700000099')->exists();
    ok('No false positive across different names', !$noMatch);

    // Trimming
    $trimmed = trim('  Alice Johnson  ');
    $dup4 = Patient::where(function ($q) use ($trimmed) {
        $q->where('first_name', $trimmed)
          ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$trimmed]);
    })->where('phone', '0700000001')->exists();
    ok('Trimmed input still matches stored record', $dup4);

} finally {
    DB::rollBack();
}

// ── SECTION 3: GL account closure validation logic ─────────────────
echo "\n[ 3 ] PharmacySaleController — GL account validation logic\n";
DB::beginTransaction();
try {
    $gl = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', true)
        ->whereIn('type', ['expense','revenue'])
        ->where(function ($q) { $q->where('is_active', true)->orWhereNull('is_active'); })
        ->first();
    ok('Valid GL account found', $gl !== null);
    if ($gl) {
        ok('GL account is_coa_only = 1', (bool)$gl->is_coa_only === true);
        ok('GL account type is expense/revenue', in_array($gl->type, ['expense','revenue']));
    }

    $pm = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', false)->first();
    ok('Payment method account has is_coa_only = 0 (fails validation)', $pm && !(bool)$pm->is_coa_only);
} finally {
    DB::rollBack();
}

// ── SUMMARY ───────────────────────────────────────────────────────
$total = $passed + $failed;
echo "\n=== RESULTS: $passed / $total passed";
if ($failed > 0) echo " — $failed FAILED";
echo " ===\n\n";
exit($failed > 0 ? 1 : 0);
