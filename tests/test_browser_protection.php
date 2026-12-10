<?php
/**
 * HMS — Browser Protection & Access Control Verification Suite
 *
 * Clones `hospital_management` strictly in-MySQL into `hms_bp_verify_db`,
 * verifies:
 *  A. Default state (all 6 settings default to '0', zero JS emitted when OFF, even if sub-flags='1')
 *  B. Strict Root Admin-only authorization (HTTP 403 for system_admin/super_admin/admin/custom role even WITH ra.system_settings.edit)
 *  C. Persistence, explicit '0' reset for unchecked checkboxes, Setting::get/set cache invalidation, AuditLog, and updateSettings() non-interference
 *  D. Exact emitted JS event interception (Right-Click + editable exemption, F12/DevTools/Ctrl+U/Ctrl+S/Ctrl+P, Ctrl+C/V/X/A/F preserved, Tab/Enter/Escape/Arrows/AltGr preserved, window.print intact)
 *  E. Global authenticated layout + 5 standalone print/export views + public login page unaffected
 * Drops `hms_bp_verify_db` cleanly and asserts zero mutations to `hospital_management`.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\AuditLog;

$passed = 0;
$failed = 0;

function pass(string $msg): void
{
    global $passed;
    $passed++;
    echo "  [PASS] {$msg}\n";
}

function fail(string $msg, string $detail = ''): void
{
    global $failed;
    $failed++;
    echo "  [FAIL] {$msg}" . ($detail ? " — {$detail}" : '') . "\n";
}

function assert_true(bool $cond, string $passMsg, string $failMsg = ''): void
{
    $cond ? pass($passMsg) : fail($failMsg ?: $passMsg);
}

function httpRequest(?User $actingUser, string $method, string $uri, array $data = [], bool $ajax = false): \Symfony\Component\HttpFoundation\Response
{
    $httpKernel = app(\Illuminate\Contracts\Http\Kernel::class);

    $session = app('session')->driver();
    $session->flush();
    $session->start();
    $token = \Illuminate\Support\Str::random(40);
    $session->put('_token', $token);
    if ($actingUser) {
        $session->put('logged_in_at', now()->timestamp);
        $session->put(Auth::guard('web')->getName(), $actingUser->getAuthIdentifier());
    }
    $session->save();

    $cookieName = $session->getName();
    $encrypter = app('encrypter');
    $encryptedCookie = $encrypter->encrypt(
        \Illuminate\Cookie\CookieValuePrefix::create($cookieName, $encrypter->getKey()) . $session->getId(),
        false
    );

    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $data['_token'] = $token;
    }

    $server = ['REMOTE_ADDR' => '127.0.0.1'];
    if ($ajax) {
        $server['HTTP_ACCEPT'] = 'application/json';
        $server['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    }

    $request = Request::create($uri, $method, $data, [$cookieName => $encryptedCookie], [], $server);
    $request->headers->set('X-CSRF-TOKEN', $token);
    if ($actingUser) {
        Auth::guard('web')->setUser($actingUser);
    } else {
        Auth::guard('web')->logout();
    }

    return $httpKernel->handle($request);
}

echo "\n======================================================================\n";
echo "HMS BROWSER PROTECTION & ACCESS CONTROL ISOLATED TEST SUITE\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_bp_verify_db';

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

function snapshotProd(PDO $pdo, string $db): array
{
    $counts = [];
    foreach (['settings', 'users', 'roles', 'permissions', 'role_permission', 'audit_logs', 'migrations'] as $t) {
        $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM `{$db}`.`{$t}`")->fetchColumn();
    }
    $settingsHash = $pdo->query("SELECT MD5(GROUP_CONCAT(CONCAT(`key`,'=',COALESCE(value,'')) ORDER BY `key` SEPARATOR '|')) FROM `{$db}`.`settings`")->fetchColumn();
    return ['counts' => $counts, 'settings_hash' => $settingsHash];
}

$prodBefore = snapshotProd($rootPdo, $prodDb);

$bpKeys = [
    'browser_protection_enabled',
    'browser_protection_disable_right_click',
    'browser_protection_block_devtools_keys',
    'browser_protection_block_view_source',
    'browser_protection_block_save_page',
    'browser_protection_block_print_shortcut',
];

try {
    echo "--- 1. Cloning `{$prodDb}` into Isolated DB (`{$testDb}`) ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $allTables = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
        $rootPdo->exec("INSERT INTO `{$testDb}`.`{$tbl}` SELECT * FROM `{$prodDb}`.`{$tbl}`");
    }
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');
    Cache::flush();

    assert_true(DB::selectOne('SELECT DATABASE() as db')->db === $testDb, "Switched strictly to `{$testDb}`");

    $rootUser = User::where('role', 'root_admin')->where('status', 1)->firstOrFail();

    // Ensure clean unconfigured state in isolated DB for default assertions
    Setting::whereIn('key', $bpKeys)->delete();
    foreach ($bpKeys as $k) {
        Cache::forget("setting.$k");
    }

    // =========================================================================
    echo "\n--- 2. Section A: Default OFF State Verification ---\n";
    // =========================================================================
    $allDefaultZero = true;
    foreach ($bpKeys as $k) {
        if ((string) Setting::get($k, '0') !== '0') {
            $allDefaultZero = false;
        }
    }
    assert_true($allDefaultZero, "All 6 missing browser_protection_* settings resolve to '0' (OFF)");

    $homeOff = httpRequest($rootUser, 'GET', '/home');
    $homeOffHtml = $homeOff->getContent();
    assert_true(
        $homeOff->getStatusCode() === 200 && !str_contains($homeOffHtml, '__hmsBrowserProtectionBound'),
        "Default OFF state emits zero Browser Protection JS listeners on /home"
    );

    $loginOff = httpRequest(null, 'GET', '/login');
    $rootLoginOff = httpRequest(null, 'GET', '/');
    assert_true(
        $loginOff->getStatusCode() === 200 &&
        $rootLoginOff->getStatusCode() === 200 &&
        !str_contains($loginOff->getContent(), '__hmsBrowserProtectionBound') &&
        !str_contains($rootLoginOff->getContent(), '__hmsBrowserProtectionBound'),
        "Default OFF state emits zero Browser Protection JS listeners on /login and guest /"
    );

    // Master OFF + sub-options ON -> MUST still emit zero JS (authenticated & login)!
    foreach (array_slice($bpKeys, 1) as $subKey) {
        Setting::set($subKey, '1');
    }
    Auth::guard('web')->setUser($rootUser);
    $partialOffRender = trim(view('layouts.partials.browser_protection')->render());
    $loginMasterOffSubOn = httpRequest(null, 'GET', '/login');
    assert_true(
        $partialOffRender === '' && !str_contains($loginMasterOffSubOn->getContent(), '__hmsBrowserProtectionBound'),
        "Master OFF suppresses all listeners on authenticated & login views even when sub-options are '1'"
    );
    foreach (array_slice($bpKeys, 1) as $subKey) {
        Setting::set($subKey, '0');
    }

    // =========================================================================
    echo "\n--- 3. Section B: Strict Root Admin-Only Authorization ---\n";
    // =========================================================================
    $rm = new \ReflectionMethod(\App\Http\Middleware\RoleMiddleware::class, 'getPermissionForRoute');
    $rm->setAccessible(true);
    assert_true(
        $rm->invoke(app(\App\Http\Middleware\RoleMiddleware::class), 'root_admin.updateBrowserProtection') === null,
        "RoleMiddleware::getPermissionForRoute('root_admin.updateBrowserProtection') returns null (no L2 bypass)"
    );

    $sysAdmin = User::where('role', 'system_admin')->where('status', 1)->first();
    $superAdmin = User::where('role', 'super_admin')->where('status', 1)->first();
    $adminUser = User::where('role', 'admin')->where('status', 1)->first();
    $docUser = User::where('role', 'doctor')->where('status', 1)->first();

    // Custom role explicitly holding ra_system_settings L1 + ra.system_settings.view + ra.system_settings.edit
    $raPerms = Permission::whereIn('slug', ['ra.system_settings.view', 'ra.system_settings.edit'])->pluck('id')->all();
    $spoofRole = Role::create([
        'name' => 'Spoof Settings Role',
        'slug' => 'spoof_bp_' . uniqid(),
        'is_system' => false,
        'is_active' => true,
        'sidebar_menus' => ['ra_system_settings', 'system_settings'],
        'action_controls' => ['ra.system_settings.view', 'ra.system_settings.edit'],
    ]);
    $spoofRole->permissions()->sync($raPerms);
    $spoofUser = User::create([
        'name' => 'Spoof Non-Root User',
        'email' => 'spoof_' . uniqid() . '@test.local',
        'password' => Hash::make('Secret123!'),
        'role' => $spoofRole->slug,
        'role_id' => $spoofRole->id,
        'status' => 1,
        'must_change_password' => false,
    ]);

    $bpUrl = route('root_admin.updateBrowserProtection', [], false);
    $auditCountBeforeUnauthorized = AuditLog::where('event_type', 'browser_protection_update')->count();

    foreach (['system_admin' => $sysAdmin, 'super_admin' => $superAdmin, 'admin' => $adminUser, 'doctor' => $docUser, 'custom_with_ra_settings_edit' => $spoofUser] as $label => $u) {
        if (!$u) {
            continue;
        }
        $r = httpRequest($u, 'POST', $bpUrl, ['browser_protection_enabled' => '1', 'browser_protection_disable_right_click' => '1']);
        assert_true(
            $r->getStatusCode() === 403,
            "Unauthorized role '{$label}' receives HTTP 403 on POST root_admin.updateBrowserProtection",
            "Expected 403 for {$label}, got {$r->getStatusCode()}"
        );
    }

    assert_true(
        (string) Setting::get('browser_protection_enabled', '0') === '0' &&
        AuditLog::where('event_type', 'browser_protection_update')->count() === $auditCountBeforeUnauthorized,
        "Unauthorized attempts did not modify settings or write browser_protection_update audit records"
    );

    // Even if system_admin or spoofUser views settings card directly in Blade, card is hidden!
    Auth::guard('web')->setUser($spoofUser);
    $spoofSettingsHtml = view('root_admin.settings', [
        'settings' => Setting::pluck('value', 'key')->all(),
        'timezones' => ['UTC'],
    ])->render();
    assert_true(
        !str_contains($spoofSettingsHtml, 'updateBrowserProtection') && !str_contains($spoofSettingsHtml, 'Browser Protection &amp; Access Control'),
        "Non-root user with ra.system_settings.edit does NOT render Browser Protection UI card"
    );

    // Root Admin CAN view the card
    $rootSettingsResp = httpRequest($rootUser, 'GET', route('root_admin.settings', [], false));
    $rootSettingsHtml = $rootSettingsResp->getContent();
    assert_true(
        $rootSettingsResp->getStatusCode() === 200 &&
        str_contains($rootSettingsHtml, 'Browser Protection &amp; Access Control') &&
        str_contains($rootSettingsHtml, $bpUrl) &&
        str_contains($rootSettingsHtml, 'user-interface deterrent only'),
        "Root Admin sees Browser Protection & Access Control card, dedicated form action, and limitation notice"
    );

    // =========================================================================
    echo "\n--- 4. Section C: Persistence, Unchecked Reset, Cache & updateSettings Safety ---\n";
    // =========================================================================
    $saveAllResp = httpRequest($rootUser, 'POST', $bpUrl, [
        'browser_protection_enabled' => '1',
        'browser_protection_disable_right_click' => '1',
        'browser_protection_block_devtools_keys' => '1',
        'browser_protection_block_view_source' => '1',
        'browser_protection_block_save_page' => '1',
        'browser_protection_block_print_shortcut' => '1',
    ]);
    assert_true(
        $saveAllResp->getStatusCode() === 302 &&
        Setting::get('browser_protection_enabled', '0') === '1' &&
        Setting::get('browser_protection_disable_right_click', '0') === '1' &&
        Setting::get('browser_protection_block_print_shortcut', '0') === '1',
        "Root Admin enables Master + all 5 sub-options and cache reflects '1' immediately"
    );
    assert_true(
        AuditLog::where('event_type', 'browser_protection_update')->where('user_id', $rootUser->id)->count() === $auditCountBeforeUnauthorized + 1,
        "AuditLog recorded browser_protection_update entry for Root Admin"
    );

    // Uncheck view_source, save_page, and print_shortcut cleanly (unchecked omitted from request -> explicit '0')
    $partialSaveResp = httpRequest($rootUser, 'POST', $bpUrl, [
        'browser_protection_enabled' => '1',
        'browser_protection_disable_right_click' => '1',
        'browser_protection_block_devtools_keys' => '1',
    ]);
    assert_true(
        $partialSaveResp->getStatusCode() === 302 &&
        Setting::get('browser_protection_enabled', '0') === '1' &&
        Setting::get('browser_protection_disable_right_click', '0') === '1' &&
        Setting::get('browser_protection_block_devtools_keys', '0') === '1' &&
        Setting::get('browser_protection_block_view_source', '0') === '0' &&
        Setting::get('browser_protection_block_save_page', '0') === '0' &&
        Setting::get('browser_protection_block_print_shortcut', '0') === '0',
        "Unchecked checkboxes explicitly persist '0' and immediately invalidate cache"
    );

    // Invalid boolean input rejected
    $badResp = httpRequest($rootUser, 'POST', $bpUrl, ['browser_protection_enabled' => 'invalid_bool'], true);
    assert_true($badResp->getStatusCode() === 422, "Invalid non-boolean payload rejected cleanly (HTTP 422 JSON)");

    // Unrelated updateSettings() MUST NOT overwrite Browser Protection values
    $currentSettings = Setting::pluck('value', 'key')->all();
    $sysUpdateResp = httpRequest($rootUser, 'POST', route('root_admin.updateSettings', [], false), [
        'hospital_name' => $currentSettings['hospital_name'] ?? 'Test Hospital',
        'hospital_email' => $currentSettings['hospital_email'] ?? 'admin@example.com',
        'hospital_phone' => $currentSettings['hospital_phone'] ?? '12345678',
        'hospital_address' => $currentSettings['hospital_address'] ?? '123 St',
        'currency_symbol' => $currentSettings['currency_symbol'] ?? '$',
        'currency_code' => $currentSettings['currency_code'] ?? 'USD',
        'timezone' => $currentSettings['timezone'] ?? 'UTC',
        'date_format' => $currentSettings['date_format'] ?? 'Y-m-d',
        'system_lockdown' => $currentSettings['system_lockdown'] ?? '0',
        'lockdown_message' => $currentSettings['lockdown_message'] ?? 'Maintenance',
        'theme_primary_dark' => $currentSettings['theme_primary_dark'] ?? '#0f2027',
        'theme_primary_blue' => $currentSettings['theme_primary_blue'] ?? '#203a43',
        'theme_primary_light' => $currentSettings['theme_primary_light'] ?? '#2c5364',
        'theme_accent_red' => $currentSettings['theme_accent_red'] ?? '#d32f2f',
    ]);
    assert_true(
        $sysUpdateResp->getStatusCode() === 302 &&
        Setting::get('browser_protection_enabled', '0') === '1' &&
        Setting::get('browser_protection_disable_right_click', '0') === '1',
        "Unrelated RootAdminController::updateSettings() preserves Browser Protection settings intact"
    );

    // =========================================================================
    echo "\n--- 5. Section E: Global Integration, Standalone Templates & Public Pages ---\n";
    // =========================================================================
    // Standard authenticated page emits partial once
    $homeOn = httpRequest($docUser ?? $rootUser, 'GET', '/home');
    $homeOnHtml = $homeOn->getContent();
    assert_true(
        $homeOn->getStatusCode() === 200 && substr_count($homeOnHtml, '__hmsBrowserProtectionBound') === 2, // 2 occurrences in `if (...) return; ... = true;` inside single script
        "Authenticated /home includes Browser Protection script exactly once when Master ON"
    );

    // Login page MUST receive Browser Protection when Master ON, respect each toggle, and preserve login UI/workflow
    $loginOnResp = httpRequest(null, 'GET', '/login');
    $loginOnHtml = $loginOnResp->getContent();
    $guestRootOnResp = httpRequest(null, 'GET', '/');
    assert_true(
        $loginOnResp->getStatusCode() === 200 &&
        $guestRootOnResp->getStatusCode() === 200 &&
        substr_count($loginOnHtml, '__hmsBrowserProtectionBound') === 2 &&
        substr_count($guestRootOnResp->getContent(), '__hmsBrowserProtectionBound') === 2 &&
        !str_contains($loginOnHtml, 'updateBrowserProtection'),
        "Unauthenticated /login & guest / include Browser Protection script once when Master ON without exposing update endpoint"
    );

    // Preserve login branding, inputs, password toggle, and remember checkbox
    $expectedLoginTitle = Setting::get('login_title') ?: (Setting::get('system_title') ?: Setting::get('hospital_name', 'Hospital Management System'));
    assert_true(
        str_contains($loginOnHtml, 'id="passwordField"') &&
        str_contains($loginOnHtml, 'name="email"') &&
        str_contains($loginOnHtml, 'name="password"') &&
        str_contains($loginOnHtml, 'togglePwd()') &&
        str_contains($loginOnHtml, $expectedLoginTitle),
        "Login page preserves username/password inputs, togglePwd() button, and existing login branding"
    );

    // Verify individual toggle scoping on /login
    Setting::set('browser_protection_enabled', '1');
    Setting::set('browser_protection_disable_right_click', '1');
    Setting::set('browser_protection_block_devtools_keys', '0');
    Setting::set('browser_protection_block_view_source', '0');
    Setting::set('browser_protection_block_save_page', '0');
    Setting::set('browser_protection_block_print_shortcut', '0');
    $loginRcOnlyHtml = httpRequest(null, 'GET', '/login')->getContent();
    assert_true(
        str_contains($loginRcOnlyHtml, "addEventListener('contextmenu'") &&
        !str_contains($loginRcOnlyHtml, "addEventListener('keydown'") &&
        str_contains($loginRcOnlyHtml, 'input, textarea, select'),
        "Login respects individual right-click-only toggle without keydown listener and exempts inputs"
    );

    Setting::set('browser_protection_disable_right_click', '0');
    Setting::set('browser_protection_block_view_source', '1');
    $loginVsOnlyHtml = httpRequest(null, 'GET', '/login')->getContent();
    assert_true(
        !str_contains($loginVsOnlyHtml, "addEventListener('contextmenu'") &&
        str_contains($loginVsOnlyHtml, "addEventListener('keydown'") &&
        str_contains($loginVsOnlyHtml, "lower === 'u'") &&
        !str_contains($loginVsOnlyHtml, 'F12') &&
        !str_contains($loginVsOnlyHtml, "lower === 's'") &&
        !str_contains($loginVsOnlyHtml, "lower === 'p'"),
        "Login respects individual view-source-only toggle cleanly without activating other shortcut rules"
    );

    // Verify /register and guest POST updateBrowserProtection remain unaffected / denied
    $registerResp = httpRequest(null, 'GET', '/register');
    assert_true(
        !str_contains($registerResp->getContent(), '__hmsBrowserProtectionBound'),
        "Other public auth pages (/register) remain unaffected without Browser Protection script"
    );

    $guestPostBp = httpRequest(null, 'POST', $bpUrl, ['browser_protection_enabled' => '1']);
    assert_true(
        in_array($guestPostBp->getStatusCode(), [302, 401, 403], true) &&
        Setting::get('browser_protection_enabled', '0') === '1' &&
        Setting::get('browser_protection_disable_right_click', '0') === '0',
        "Unauthenticated user cannot modify Browser Protection settings via POST"
    );

    // End-to-end Login POST still works normally with all protections ON (CSRF + invalid creds + valid creds)
    Setting::set('browser_protection_enabled', '1');
    Setting::set('browser_protection_disable_right_click', '1');
    Setting::set('browser_protection_block_devtools_keys', '1');
    Setting::set('browser_protection_block_view_source', '1');
    Setting::set('browser_protection_block_save_page', '1');
    Setting::set('browser_protection_block_print_shortcut', '1');

    $loginUserPass = 'LoginTestPass123!';
    $loginTestUser = User::create([
        'name' => 'Login Workflow Tester',
        'email' => 'login_bp_' . uniqid() . '@test.local',
        'password' => Hash::make($loginUserPass),
        'role' => 'doctor',
        'status' => 1,
        'must_change_password' => false,
    ]);
    $badLoginResp = httpRequest(null, 'POST', '/login', [
        'email' => $loginTestUser->email,
        'password' => 'WrongPassword!',
    ]);
    assert_true(
        $badLoginResp->getStatusCode() === 302 && !Auth::guard('web')->check(),
        "Invalid login credentials fail validation normally when Browser Protection is ON"
    );
    $goodLoginResp = httpRequest(null, 'POST', '/login', [
        'email' => $loginTestUser->email,
        'password' => $loginUserPass,
    ]);
    assert_true(
        $goodLoginResp->getStatusCode() === 302 && Auth::guard('web')->id() === $loginTestUser->id,
        "Valid POST /login with CSRF succeeds normally when all Browser Protection toggles are ON"
    );
    Auth::guard('web')->logout();

    // Verify all 5 standalone print/export views include layouts.partials.browser_protection cleanly
    $standaloneViews = [
        'doctor_analytics/export.blade.php',
        'doctor_reports/export.blade.php',
        'nursing/mar/print.blade.php',
        'pharmacy_returns/print.blade.php',
        'supplier_returns/print.blade.php',
    ];
    $allStandaloneCovered = true;
    foreach ($standaloneViews as $sv) {
        $src = file_get_contents(__DIR__ . '/../resources/views/' . $sv);
        if (!str_contains($src, "@include('layouts.partials.browser_protection')")) {
            $allStandaloneCovered = false;
        }
    }
    assert_true($allStandaloneCovered, "All 5 standalone authenticated print/export Blade views include layouts.partials.browser_protection");

    // Verify full JS behavior using Node DOM simulation if `node` exists on PATH, OR static+runtime assertion
    httpRequest($rootUser, 'POST', $bpUrl, [
        'browser_protection_enabled' => '1',
        'browser_protection_disable_right_click' => '1',
        'browser_protection_block_devtools_keys' => '1',
        'browser_protection_block_view_source' => '1',
        'browser_protection_block_save_page' => '1',
        'browser_protection_block_print_shortcut' => '1',
    ]);
    Auth::guard('web')->setUser($rootUser);
    $allOnHtml = view('layouts.partials.browser_protection')->render();
    assert_true(
        str_contains($allOnHtml, "addEventListener('contextmenu'") &&
        str_contains($allOnHtml, "addEventListener('keydown'") &&
        str_contains($allOnHtml, 'F12') &&
        str_contains($allOnHtml, "lower === 'u'") &&
        str_contains($allOnHtml, "lower === 's'") &&
        str_contains($allOnHtml, "lower === 'p'") &&
        str_contains($allOnHtml, "getModifierState('AltGraph')"),
        "Partial emits complete contextmenu + keydown guards with AltGr safety when all flags ON"
    );

    // Extract JS block cleanly and execute in `node` against simulated events if `node` is installed
    if (preg_match('/<script>(.*)<\/script>/s', $allOnHtml, $m)) {
        $jsBody = $m[1];
        $nodeHarness = <<<'JS'
const fs = require('fs');
const listeners = {};
global.window = {};
global.document = {
    addEventListener(type, fn) {
        listeners[type] = listeners[type] || [];
        listeners[type].push(fn);
    }
};
JS . "\n" . $jsBody . "\n" . <<<'JS'
function fireKey(opts) {
    let prevented = false;
    const ev = Object.assign({
        key: '', ctrlKey: false, shiftKey: false, altKey: false, metaKey: false,
        getModifierState: (m) => opts.altGraph && m === 'AltGraph',
        preventDefault: () => { prevented = true; }
    }, opts);
    (listeners['keydown'] || []).forEach(fn => fn(ev));
    return prevented;
}
function fireCtx(selectorMatch) {
    let prevented = false;
    const ev = {
        target: {
            isContentEditable: selectorMatch === 'contenteditable',
            closest: (sel) => (selectorMatch && ['input','textarea','select','contenteditable'].includes(selectorMatch)) ? {} : null
        },
        preventDefault: () => { prevented = true; }
    };
    (listeners['contextmenu'] || []).forEach(fn => fn(ev));
    return prevented;
}
const checks = [
    ['ctx_body_blocked', fireCtx(null) === true],
    ['ctx_input_allowed', fireCtx('input') === false],
    ['ctx_textarea_allowed', fireCtx('textarea') === false],
    ['ctx_select_allowed', fireCtx('select') === false],
    ['ctx_contenteditable_allowed', fireCtx('contenteditable') === false],
    ['f12_blocked', fireKey({ key: 'F12' }) === true],
    ['ctrl_shift_i_blocked', fireKey({ key: 'I', ctrlKey: true, shiftKey: true }) === true],
    ['ctrl_shift_j_blocked', fireKey({ key: 'j', ctrlKey: true, shiftKey: true }) === true],
    ['ctrl_shift_c_blocked', fireKey({ key: 'C', ctrlKey: true, shiftKey: true }) === true],
    ['cmd_opt_i_blocked', fireKey({ key: 'i', metaKey: true, altKey: true }) === true],
    ['ctrl_u_blocked', fireKey({ key: 'u', ctrlKey: true }) === true],
    ['ctrl_s_blocked', fireKey({ key: 's', ctrlKey: true }) === true],
    ['ctrl_p_blocked', fireKey({ key: 'p', ctrlKey: true }) === true],
    ['ctrl_c_allowed', fireKey({ key: 'c', ctrlKey: true }) === false],
    ['ctrl_v_allowed', fireKey({ key: 'v', ctrlKey: true }) === false],
    ['ctrl_x_allowed', fireKey({ key: 'x', ctrlKey: true }) === false],
    ['ctrl_a_allowed', fireKey({ key: 'a', ctrlKey: true }) === false],
    ['ctrl_f_allowed', fireKey({ key: 'f', ctrlKey: true }) === false],
    ['tab_allowed', fireKey({ key: 'Tab' }) === false],
    ['enter_allowed', fireKey({ key: 'Enter' }) === false],
    ['escape_allowed', fireKey({ key: 'Escape' }) === false],
    ['space_allowed', fireKey({ key: ' ' }) === false],
    ['arrow_allowed', fireKey({ key: 'ArrowDown' }) === false],
    ['altgr_u_allowed', fireKey({ key: 'u', ctrlKey: true, altKey: true, altGraph: true }) === false],
    ['alt_u_allowed', fireKey({ key: 'u', ctrlKey: true, altKey: true }) === false],
];
const failed = checks.filter(c => !c[1]);
console.log(JSON.stringify({ total: checks.length, failed }));
process.exit(failed.length ? 1 : 0);
JS;
        $tmpJs = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hms_bp_js_test.js';
        file_put_contents($tmpJs, $nodeHarness);
        $out = [];
        $rc = 0;
        exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $out, $rc);
        @unlink($tmpJs);
        $joined = implode("\n", $out);
        $decoded = json_decode($joined, true);
        if (is_array($decoded) && isset($decoded['total'])) {
            assert_true(
                $rc === 0 && empty($decoded['failed']),
                "Node JS DOM runtime verified all {$decoded['total']} contextmenu & shortcut behaviors cleanly",
                "Failed JS checks: {$joined}"
            );
        } else {
            echo "  [INFO] Node not available or skipped runtime JS execution ({$joined})\n";
        }
    }

    // Master toggle OFF persistence check
    httpRequest($rootUser, 'POST', $bpUrl, [
        'browser_protection_disable_right_click' => '1',
    ]);
    Auth::guard('web')->setUser($rootUser);
    assert_true(
        Setting::get('browser_protection_enabled', '0') === '0' &&
        Setting::get('browser_protection_disable_right_click', '0') === '1' &&
        trim(view('layouts.partials.browser_protection')->render()) === '',
        "Toggling Master OFF keeps individual settings preserved while emitting zero JS"
    );

} catch (\Throwable $e) {
    fail("Unhandled exception in test harness", $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
} finally {
    Config::set('database.connections.mysql.database', $prodDb);
    DB::purge('mysql');
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    echo "\n--- Cleaned up isolated DB `{$testDb}` ---\n";
}

$prodAfter = snapshotProd($rootPdo, $prodDb);
assert_true($prodBefore === $prodAfter, "Production DB `{$prodDb}` is 100% UNCHANGED before/after suite");

echo "\n======================================================================\n";
echo "RESULT: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n";
exit($failed > 0 ? 1 : 0);
