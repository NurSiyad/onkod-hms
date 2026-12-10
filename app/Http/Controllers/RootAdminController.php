<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Admission;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\PharmacySale;
use App\Models\LabReport;
use App\Services\SidebarService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use ZipArchive;

class RootAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:root_admin');
    }

    // ─── 1. DASHBOARD ─────────────────────────────────────────────────────────
    public function dashboard()
    {
        $authUser = auth()->user();
        $isRoot = $authUser && $authUser->isRootAdmin();
        $onlineThreshold = now()->subMinutes(15);

        // 1. User statistics base query (Exclude Root Admin for non-root users)
        $userQuery = User::query();
        if (!$isRoot) {
            $userQuery->where('role', '!=', 'root_admin');
        }

        $totalUsers = (clone $userQuery)->count();
        $onlineUsers = (clone $userQuery)->where('last_login_at', '>', $onlineThreshold)->count();
        $offlineUsers = (clone $userQuery)->where(function($q) use ($onlineThreshold) {
            $q->whereNull('last_login_at')
              ->orWhere('last_login_at', '<=', $onlineThreshold);
        })->count();

        // 2. Audit base query (Exclude Root Admin activity for non-root users while preserving null-user system events)
        $auditBaseQuery = AuditLog::query();
        if (!$isRoot) {
            $auditBaseQuery->whereDoesntHave('user', function($uq) {
                $uq->where('role', 'root_admin');
            });
        }

        $auditEvents = (clone $auditBaseQuery)->count();
        $securityAlerts = (clone $auditBaseQuery)
            ->whereIn('event_type', ['login_failed', 'unauthorized_attempt', 'system_lockdown'])
            ->count();

        $stats = [
            'total_users'     => $totalUsers,
            'online_users'    => $onlineUsers,
            'offline_users'   => $offlineUsers,
            'total_patients'  => Patient::count(),
            'admissions'      => Admission::where('status', 'admitted')->count(),
            'revenue'         => Bill::where('payment_status', 'paid')->sum('total') + PharmacySale::sum('paid_amount'),
            'expenses'        => Expense::sum('amount'),
            'pharmacy_sales'  => PharmacySale::count(),
            'lab_reports'     => LabReport::count(),
            'security_alerts' => $securityAlerts,
            'audit_events'    => $auditEvents,
        ];

        // 3. Recent system activity (Exclude Root Admin activity for non-root users)
        $recentLogsQuery = AuditLog::with('user')->latest();
        if (!$isRoot) {
            $recentLogsQuery->whereDoesntHave('user', function($uq) {
                $uq->where('role', 'root_admin');
            });
        }
        $recentLogs = $recentLogsQuery->limit(8)->get();

        // 4. Active DB sessions (Exclude Root Admin sessions for non-root users, preserving null-user sessions)
        $sessionsQuery = DB::table('sessions')
            ->leftJoin('users', 'sessions.user_id', '=', 'users.id');
        if (!$isRoot) {
            $sessionsQuery->where(function($q) {
                $q->whereNull('users.role')
                  ->orWhere('users.role', '!=', 'root_admin');
            });
        }
        $activeSessions = $sessionsQuery->count();

        return view('root_admin.dashboard', compact('stats', 'recentLogs', 'activeSessions'));
    }

    // ─── 2. SYSTEM SETTINGS ──────────────────────────────────────────────────
    public function settings()
    {
        $settings = Setting::pluck('value', 'key')->all();
        $timezones = \DateTimeZone::listIdentifiers();
        return view('root_admin.settings', compact('settings', 'timezones'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'hospital_name'              => 'required|string|max:255',
            'hospital_email'             => 'required|email|max:255',
            'hospital_phone'             => 'required|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'hospital_address'           => 'required|string',
            'currency_symbol'            => 'required|string|max:10',
            'currency_code'              => 'required|string|max:10',
            'timezone'                   => 'required|string',
            'date_format'                => 'required|string',
            'system_lockdown'            => 'required|boolean',
            'lockdown_message'           => 'nullable|string',
            'safety_delete_records'      => 'nullable|string',
            'safety_edit_transactions'   => 'nullable|string',
            'safety_reverse_payments'    => 'nullable|string',
            'safety_cancel_admissions'   => 'nullable|string',
            'safety_modify_sales'        => 'nullable|string',
            'theme_primary_dark'         => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'theme_primary_blue'         => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'theme_primary_light'        => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'theme_accent_red'           => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
        ]);

        foreach ($data as $key => $val) {
            Setting::set($key, $val ?? '');
        }

        // Boolean toggle — not in $data because checkboxes omit unchecked values
        Setting::set('appointment_token_enabled', $request->has('appointment_token_enabled') ? '1' : '0');

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'settings_update',
            'module' => 'Settings',
            'description' => 'Root Administrator updated system-wide settings.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', 'System settings updated successfully.');
    }

    /**
     * Update Browser Protection & Access Control settings (strictly Root Admin only).
     */
    public function updateBrowserProtection(Request $request)
    {
        if (!auth()->user()?->isRootAdmin()) {
            abort(403, 'Only Root Administrator may modify Browser Protection settings.');
        }

        $keys = [
            'browser_protection_enabled',
            'browser_protection_disable_right_click',
            'browser_protection_block_devtools_keys',
            'browser_protection_block_view_source',
            'browser_protection_block_save_page',
            'browser_protection_block_print_shortcut',
        ];

        $rules = [];
        foreach ($keys as $key) {
            $rules[$key] = 'nullable|boolean';
        }
        $request->validate($rules);

        $states = [];
        foreach ($keys as $key) {
            $val = $request->boolean($key) ? '1' : '0';
            Setting::set($key, $val);
            $states[$key] = $val;
        }

        $masterState = $states['browser_protection_enabled'] === '1' ? 'enabled' : 'disabled';
        $activeFlags = array_keys(array_filter(array_slice($states, 1), fn ($v) => $v === '1'));
        $summary = empty($activeFlags) ? 'none' : implode(', ', $activeFlags);

        AuditLog::create([
            'user_id'     => Auth::id(),
            'event_type'  => 'browser_protection_update',
            'module'      => 'Settings',
            'description' => "Root Administrator {$masterState} Browser Protection (active options: {$summary}).",
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', 'Browser Protection & Access Control settings updated successfully.');
    }

    public function updateLoginSettings(Request $request)
    {
        $request->validate([
            'login_logo'         => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'login_favicon'      => 'nullable|mimes:jpeg,png,jpg,gif,svg,webp,ico|max:1024',
            'favicon'            => 'nullable|mimes:jpeg,png,jpg,gif,svg,webp,ico|max:1024',
            'login_background'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'login_title'        => 'nullable|string|max:255',
            'login_subtitle'     => 'nullable|string|max:255',
            'login_button_color' => ['nullable', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'login_copyright'    => 'nullable|string|max:255',
        ]);

        // Handle General Login Logo (independent from hospital_logo)
        if ($request->has('remove_login_logo') && $request->input('remove_login_logo') == '1') {
            $oldLogo = Setting::get('login_logo');
            if ($oldLogo && file_exists(storage_path('app/public/' . $oldLogo))) {
                @unlink(storage_path('app/public/' . $oldLogo));
            }
            Setting::set('login_logo', '');
        } elseif ($request->hasFile('login_logo')) {
            $oldLogo = Setting::get('login_logo');
            if ($oldLogo && file_exists(storage_path('app/public/' . $oldLogo))) {
                @unlink(storage_path('app/public/' . $oldLogo));
            }
            $logoPath = $request->file('login_logo')->store('logos', 'public');
            Setting::set('login_logo', $logoPath);
        }

        // Handle System/Login Page Favicon (independent from hospital favicon)
        if (($request->has('remove_login_favicon') && $request->input('remove_login_favicon') == '1') ||
            ($request->has('remove_favicon') && $request->input('remove_favicon') == '1')) {
            $oldFavicon = Setting::get('login_favicon');
            if ($oldFavicon && file_exists(storage_path('app/public/' . $oldFavicon))) {
                @unlink(storage_path('app/public/' . $oldFavicon));
            }
            Setting::set('login_favicon', '');
        } elseif ($request->hasFile('login_favicon') || $request->hasFile('favicon')) {
            $file = $request->file('login_favicon') ?? $request->file('favicon');
            $oldFavicon = Setting::get('login_favicon');
            if ($oldFavicon && file_exists(storage_path('app/public/' . $oldFavicon))) {
                @unlink(storage_path('app/public/' . $oldFavicon));
            }
            $favPath = $file->store('logos', 'public');
            Setting::set('login_favicon', $favPath);
        }

        // Handle Login Background
        if ($request->has('remove_login_background') && $request->input('remove_login_background') == '1') {
            $oldBg = Setting::get('login_background');
            if ($oldBg && file_exists(storage_path('app/public/' . $oldBg))) {
                @unlink(storage_path('app/public/' . $oldBg));
            }
            Setting::set('login_background', '');
        } elseif ($request->hasFile('login_background')) {
            $oldBg = Setting::get('login_background');
            if ($oldBg && file_exists(storage_path('app/public/' . $oldBg))) {
                @unlink(storage_path('app/public/' . $oldBg));
            }
            $bgPath = $request->file('login_background')->store('backgrounds', 'public');
            Setting::set('login_background', $bgPath);
        }

        // Handle text & color settings
        $textKeys = [
            'login_title',
            'login_subtitle',
            'login_button_color',
            'login_copyright',
        ];

        foreach ($textKeys as $key) {
            if ($request->has($key)) {
                Setting::set($key, $request->input($key) ?? '');
            }
        }

        AuditLog::create([
            'user_id'     => Auth::id(),
            'event_type'  => 'settings_update',
            'module'      => 'Settings',
            'description' => 'Root Administrator updated Login Page Branding and System Settings.',
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);

        return redirect()->route('root_admin.settings')->with('success', 'Login page branding and system settings updated successfully.');
    }

    public function updateLoginBackground(Request $request)
    {
        return $this->updateLoginSettings($request);
    }

    public function hospitalSettings()
    {
        $settings = Setting::pluck('value', 'key')->all();
        return view('root_admin.hospital_settings', compact('settings'));
    }

    public function updateHospitalSettings(Request $request)
    {
        $data = $request->validate([
            'hospital_name'              => 'required|string|max:255',
            'hospital_short_name'        => 'nullable|string|max:100',
            'hospital_logo'              => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'favicon'                    => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp,ico|max:1024',
            'login_background'           => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
            'hospital_address'           => 'required|string',
            'hospital_phone'             => 'required|string|max:100|regex:/^[0-9+\-\s\(\)]+$/',
            'hospital_email'             => 'required|email|max:255',
            'hospital_website'           => 'nullable|url|max:255',
            'hospital_emergency_contact' => 'nullable|string|max:100|regex:/^[0-9+\-\s\(\)]+$/',
            'system_title'               => 'nullable|string|max:255',
            'browser_tab_title'          => 'nullable|string|max:255',
            'login_page_title'           => 'nullable|string|max:255',
            'dashboard_header_text'      => 'nullable|string|max:500',
            'print_header_text'          => 'nullable|string|max:500',
            'print_footer_text'          => 'nullable|string|max:500',
            'print_paper_size'           => 'nullable|string|in:A4,A5,A6,Letter,Legal',
            'print_orientation'          => 'nullable|string|in:portrait,landscape',
            'apt_print_rotation'         => 'nullable|string|in:0,90,180,270',
        ]);

        // Handle File Uploads
        if ($request->hasFile('hospital_logo')) {
            $oldLogo = Setting::get('hospital_logo');
            if ($oldLogo && file_exists(storage_path('app/public/' . $oldLogo))) {
                @unlink(storage_path('app/public/' . $oldLogo));
            }
            $logoPath = $request->file('hospital_logo')->store('logos', 'public');
            Setting::set('hospital_logo', $logoPath);
        }

        if ($request->hasFile('favicon')) {
            $oldFavicon = Setting::get('favicon');
            if ($oldFavicon && file_exists(storage_path('app/public/' . $oldFavicon))) {
                @unlink(storage_path('app/public/' . $oldFavicon));
            }
            $faviconPath = $request->file('favicon')->store('logos', 'public');
            Setting::set('favicon', $faviconPath);
        }

        $keysToSave = [
            'hospital_name',
            'hospital_short_name',
            'hospital_address',
            'hospital_phone',
            'hospital_email',
            'hospital_website',
            'hospital_emergency_contact',
            'system_title',
            'browser_tab_title',
            'login_page_title',
            'dashboard_header_text',
            'print_header_text',
            'print_footer_text',
            'print_disclaimer',
            'print_paper_size',
            'print_orientation',
            'apt_print_rotation',
        ];

        foreach ($keysToSave as $key) {
            Setting::set($key, $request->get($key) ?? '');
        }

        $checkboxKeys = [
            'print_show_logo',
            'print_show_name',
            'print_show_address',
            'print_show_contact',
        ];

        foreach ($checkboxKeys as $key) {
            Setting::set($key, $request->has($key) ? '1' : '0');
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'hospital_settings_update',
            'module' => 'Settings',
            'description' => 'Root Administrator updated Hospital Information and Branding settings.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', 'Hospital settings and print rules updated successfully.');
    }

    // ─── 3. DYNAMIC ROLE MANAGEMENT ──────────────────────────────────────────
    public function rolesIndex()
    {
        $authUser = auth()->user();
        $query = Role::withCount('users');

        // Enforce hierarchy visibility:
        // Root Admin sees all roles.
        // Non-root users see roles at or below their level, but NEVER root_admin.
        if (!$authUser->isRootAdmin()) {
            $visibleSlugs = Role::visibleRoleSlugsFor($authUser);
            $query->whereIn('slug', $visibleSlugs);
        }

        $roles = $query->orderByRaw("CASE WHEN slug='root_admin' THEN 1 WHEN slug='system_admin' THEN 2 WHEN slug='super_admin' THEN 3 WHEN slug='admin' THEN 4 ELSE 5 END")
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->get();
        return view('root_admin.roles.index', compact('roles'));
    }

    public function rolesCreate()
    {
        $sidebarGroups = SidebarService::groups();
        $permissionTree = \App\Services\PermissionHierarchyService::getTree();
        $actionTree = \App\Services\ActionControlService::getTree();
        $actionGroups = \App\Services\ActionControlService::groups();

        // Eligible system-role templates for cloning (Item 27)
        // Must be active system roles; Root Admin is strictly excluded
        $eligibleTemplates = Role::where('is_system', true)
            ->where('slug', '!=', 'root_admin')
            ->where('is_active', true)
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $templateData = [];
        foreach ($eligibleTemplates as $tpl) {
            $templateData[$tpl->slug] = [
                'name'            => $tpl->name,
                'slug'            => $tpl->slug,
                'description'     => $tpl->description,
                'sidebar_menus'   => $tpl->sidebar_menus ?? [],
                'action_controls' => $tpl->action_controls ?? [],
                'permissions'     => $tpl->permissions->pluck('id')->map(fn($id) => (int)$id)->values()->all(),
            ];
        }

        return view('root_admin.roles.create', compact('sidebarGroups', 'permissionTree', 'actionGroups', 'actionTree', 'eligibleTemplates', 'templateData'));
    }

    public function rolesStore(Request $request)
    {
        $authUser = auth()->user();

        $request->validate([
            'name'             => 'required|string|max:255',
            'slug'             => 'required|string|max:255|unique:roles,slug',
            'description'      => 'nullable|string',
            'is_system'        => 'nullable|boolean',
            'system_role_slug' => [
                'nullable',
                'string',
                Rule::exists('roles', 'slug')->where(function ($q) {
                    $q->where('is_system', true)
                      ->where('slug', '!=', 'root_admin')
                      ->where('is_active', true);
                }),
            ],
            'permissions'      => 'nullable|array',
            'permissions.*'    => 'exists:permissions,id',
            'sidebar_menus'    => 'nullable|array',
            'sidebar_menus.*'  => 'string|in:' . implode(',', SidebarService::allKeys()),
            'action_controls'  => 'nullable|array',
            'action_controls.*'=> 'string|in:' . implode(',', \App\Services\ActionControlService::allKeys()),
        ]);

        $targetSlug = strtolower(str_replace(' ', '_', $request->slug));

        // Self-link and root_admin rejection guards
        if ($request->filled('system_role_slug')) {
            if ($request->system_role_slug === 'root_admin' || $request->system_role_slug === $targetSlug) {
                return back()->withInput()->withErrors(['system_role_slug' => 'The selected system template is not eligible.']);
            }
        }

        // Hierarchy check: non-root users cannot create a role positioned at or above their level
        if (!$authUser->isRootAdmin()) {
            if ($targetSlug === 'root_admin' || !Role::isBelow($targetSlug, $authUser->role)) {
                abort(403, 'You do not have permission to create this role.');
            }
        }

        // Filter to only valid SidebarService keys (defensive guard)
        $validMenus = array_intersect(
            $request->sidebar_menus ?? [],
            SidebarService::allKeys()
        );

        // Filter to only valid ActionControlService keys
        $validActions = array_values(array_intersect(
            $request->action_controls ?? [],
            \App\Services\ActionControlService::allKeys()
        ));
        if ($request->boolean('patient_tabs_configured')) {
            $validActions[] = 'patients.tabs_configured';
        }
        if ($request->boolean('erp_coa_configured')) {
            $validActions[] = 'erp_coa.configured';
        }
        $validActions = array_values(array_unique($validActions));

        $role = DB::transaction(function () use ($request, $targetSlug, $validMenus, $validActions, $authUser) {
            $newRole = Role::create([
                'name'             => $request->name,
                'slug'             => $targetSlug,
                'description'      => $request->description,
                'sidebar_menus'    => array_values($validMenus),
                'action_controls'  => array_values($validActions),
                'is_active'        => true,
                'is_system'        => $authUser->isRootAdmin() ? (bool) $request->input('is_system', false) : false,
                'system_role_slug' => $request->filled('system_role_slug') ? $request->system_role_slug : null,
            ]);

            if ($request->has('permissions')) {
                $newRole->permissions()->sync($request->permissions);
            }

            AuditLog::create([
                'user_id'     => Auth::id(),
                'event_type'  => 'role_create',
                'module'      => 'Role Management',
                'description' => "Created custom system role: {$newRole->name} ({$newRole->slug})" . ($newRole->system_role_slug ? " linked to template: {$newRole->system_role_slug}" : "") . ".",
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);

            return $newRole;
        });

        return redirect()->route('root_admin.roles.index')->with('success', 'Custom System Role created successfully.');
    }

    public function rolesEdit(Role $role)
    {
        $authUser = auth()->user();

        if ($role->slug === 'root_admin') {
            abort(403, 'Root Administrator role configuration cannot be modified.');
        }

        // Hierarchy check: non-root administrators can only manage roles strictly below their level
        if (!$authUser->canManageRole($role)) {
            abort(403, 'You do not have permission to manage this role.');
        }

        $rolePermissions = $role->permissions()->pluck('permissions.id')->toArray();
        $sidebarGroups = SidebarService::groups();
        $permissionTree = \App\Services\PermissionHierarchyService::getTree($rolePermissions);
        $actionTree = \App\Services\ActionControlService::getTree($role->action_controls);
        $actionGroups = \App\Services\ActionControlService::groups();

        return view('root_admin.roles.edit', compact('role', 'sidebarGroups', 'permissionTree', 'rolePermissions', 'actionGroups', 'actionTree'));
    }

    public function rolesUpdate(Request $request, Role $role)
    {
        $authUser = auth()->user();

        if ($role->slug === 'root_admin') {
            abort(403, 'Root Administrator role configuration cannot be modified.');
        }

        // Hierarchy check: non-root administrators can only manage roles strictly below their level
        if (!$authUser->canManageRole($role)) {
            abort(403, 'You do not have permission to manage this role.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
            'sidebar_menus' => 'nullable|array',
            'sidebar_menus.*' => 'string|in:' . implode(',', SidebarService::allKeys()),
            'action_controls' => 'nullable|array',
            'action_controls.*' => 'string|in:' . implode(',', \App\Services\ActionControlService::allKeys()),
        ]);

        // Filter to only valid SidebarService keys (defensive guard)
        $validMenus = array_values(array_intersect(
            $request->sidebar_menus ?? [],
            SidebarService::allKeys()
        ));

        // Filter to only valid ActionControlService keys (defensive guard)
        $validActions = array_values(array_intersect(
            $request->action_controls ?? [],
            \App\Services\ActionControlService::allKeys()
        ));
        if ($request->boolean('patient_tabs_configured')) {
            $validActions[] = 'patients.tabs_configured';
        }
        if ($request->boolean('erp_coa_configured')) {
            $validActions[] = 'erp_coa.configured';
        }
        $validActions = array_values(array_unique($validActions));

        $role->update([
            'name' => $request->name,
            'description' => $request->description,
            'sidebar_menus' => $validMenus,
            'action_controls' => $validActions,
            'is_active' => (bool) $request->is_active,
        ]);

        if ($request->has('permissions')) {
            $role->permissions()->sync($request->permissions);
        } else {
            $role->permissions()->detach();
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'role_update',
            'module' => 'Role Management',
            'description' => "Updated role: {$role->name}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $action = $request->input('action', 'save');

        if ($action === 'save_back') {
            return redirect()->route('root_admin.roles.index')->with('success', 'Role updated successfully.');
        }

        $activeTab = $request->input('active_tab', 'perms');
        return redirect()->route('root_admin.roles.edit', ['role' => $role, 'tab' => $activeTab])->with('success', 'Role updated successfully.');
    }

    public function rolesDestroy(Role $role)
    {
        $authUser = auth()->user();

        // Hierarchy check: non-root administrators can only manage roles strictly below their level
        if (!$authUser->canManageRole($role)) {
            abort(403, 'You do not have permission to delete this role.');
        }

        if ($role->is_system || $role->slug === 'root_admin') {
            return redirect()->back()->with('error', 'System protected roles cannot be deleted.');
        }

        $roleName = $role->name;
        $assignedUsersCount = DB::transaction(function () use ($role) {
            // Guard: check if any users are currently assigned to this role
            $userCount = User::where('role', $role->slug)->count();
            if ($userCount > 0) {
                return $userCount;
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'role_delete',
                'module' => 'Role Management',
                'description' => "Deleted custom system role: {$role->name} ({$role->slug}).",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $role->delete();
            return 0;
        });

        if ($assignedUsersCount > 0) {
            return redirect()->back()->with('error', "Cannot delete role '{$roleName}' because {$assignedUsersCount} user(s) are currently assigned to it. Please reassign these users before deleting.");
        }

        return redirect()->route('root_admin.roles.index')->with('success', 'Role deleted successfully.');
    }

    // ─── 4. USER-LEVEL PERMISSIONS (OVERRIDES) ──────────────────────────────
    public function userPermissions(User $user)
    {
        if (!auth()->user()->isRootAdmin()) {
            abort(403, 'Only the Root Administrator can manage user permission overrides.');
        }

        if ($user->isRootAdmin()) {
            abort(403, 'Root Administrator permissions overrides are prohibited.');
        }

        $permissions = Permission::all()->groupBy('module');
        
        // Load existing overrides
        $overrides = DB::table('user_permissions')
                       ->where('user_id', $user->id)
                       ->pluck('type', 'permission_id')
                       ->toArray();

        return view('root_admin.users.permissions', compact('user', 'permissions', 'overrides'));
    }

    public function updateUserPermissions(Request $request, User $user)
    {
        if (!auth()->user()->isRootAdmin()) {
            abort(403, 'Only the Root Administrator can manage user permission overrides.');
        }

        if ($user->isRootAdmin()) {
            abort(403, 'Root Administrator permissions overrides are prohibited.');
        }

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:grant,deny,inherit',
        ]);

        DB::transaction(function() use ($request, $user) {
            // Clear current overrides
            DB::table('user_permissions')->where('user_id', $user->id)->delete();

            // Insert new overrides
            if ($request->has('permissions')) {
                $inserts = [];
                foreach ($request->permissions as $pId => $type) {
                    if ($type === 'inherit') continue;
                    $inserts[] = [
                        'user_id' => $user->id,
                        'permission_id' => $pId,
                        'type' => $type,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if (!empty($inserts)) {
                    DB::table('user_permissions')->insert($inserts);
                }
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'permission_override',
            'module' => 'User Management',
            'description' => "Configured user-level permission overrides for: {$user->name}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('users.index')->with('success', 'User override permissions saved successfully.');
    }

    // ─── 5. AUDIT LOGS ───────────────────────────────────────────────────────
    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('user');

        // Strictly isolate Root Admin audit logs: non-root users must never see root_admin logs
        if (!auth()->user()->isRootAdmin()) {
            $query->whereDoesntHave('user', function($uq) {
                $uq->where('role', 'root_admin');
            });
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->event_type);
        }
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $logs = $query->latest()->paginate(25);
        $eventTypes = AuditLog::select('event_type')->distinct()->pluck('event_type')->all();
        $modules = AuditLog::select('module')->distinct()->pluck('module')->all();

        return view('root_admin.audit_logs', compact('logs', 'eventTypes', 'modules'));
    }

    // ─── 6. SECURITY CONTROLS (SESSIONS, PASSWORD, STATUS) ───────────────────
    public function sessionsIndex()
    {
        $sessionsQuery = DB::table('sessions')
                      ->leftJoin('users', 'sessions.user_id', '=', 'users.id')
                      ->select('sessions.*', 'users.name as user_name', 'users.email as user_email', 'users.role as user_role');

        // Strictly isolate Root Admin sessions: non-root users must never see root_admin sessions
        if (!auth()->user()->isRootAdmin()) {
            $sessionsQuery->where(function($q) {
                $q->whereNull('users.role')
                  ->orWhere('users.role', '!=', 'root_admin');
            });
        }

        $sessions = $sessionsQuery->orderBy('sessions.last_activity', 'desc')->get();

        return view('root_admin.sessions', compact('sessions'));
    }

    public function forceLogout(User $user)
    {
        if ($user->isRootAdmin()) {
            return redirect()->back()->with('error', 'The Root Administrator cannot be forced out.');
        }

        if (!auth()->user()->canEditUser($user)) {
            abort(403, 'You do not have permission to manage this user.');
        }

        $user->update(['force_logout_at' => now()]);

        // Also purge any database sessions if matching user_id
        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'security_force_logout',
            'module' => 'Security',
            'description' => "Terminated all active sessions and forced logout for: {$user->name}.",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->back()->with('success', "Forced logout initiated for {$user->name}. All active sessions terminated.");
    }

    public function destroySession($sessionId)
    {
        $session = DB::table('sessions')->where('id', $sessionId)->first();
        if ($session && $session->user_id) {
            $user = User::find($session->user_id);
            if ($user && $user->isRootAdmin()) {
                return redirect()->back()->with('error', 'Root Administrator session cannot be terminated.');
            }
            if ($user && !auth()->user()->canEditUser($user)) {
                abort(403, 'You do not have permission to terminate this session.');
            }
        }

        DB::table('sessions')->where('id', $sessionId)->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'security_session_destroy',
            'module' => 'Security',
            'description' => "Terminated active session ID: $sessionId.",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->back()->with('success', 'Active session terminated.');
    }

    public function disableUser(User $user)
    {
        if ($user->isRootAdmin()) {
            return redirect()->back()->with('error', 'Root Administrator account cannot be disabled.');
        }

        if (!auth()->user()->canEditUser($user)) {
            abort(403, 'You do not have permission to manage this user.');
        }

        $user->update(['status' => 0]);
        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'security_disable_user',
            'module' => 'Security',
            'description' => "Disabled user account: {$user->name}.",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->back()->with('success', "Account for {$user->name} has been deactivated.");
    }

    public function enableUser(User $user)
    {
        if ($user->isRootAdmin()) {
            return redirect()->back()->with('error', 'Root Administrator account cannot be modified.');
        }

        if (!auth()->user()->canEditUser($user)) {
            abort(403, 'You do not have permission to manage this user.');
        }

        $user->update(['status' => 1]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'security_enable_user',
            'module' => 'Security',
            'description' => "Activated user account: {$user->name}.",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->back()->with('success', "Account for {$user->name} has been activated.");
    }

    public function resetPassword(Request $request, User $user)
    {
        if ($user->isRootAdmin() && !Auth::user()->isRootAdmin()) {
            abort(403, 'Unauthorized.');
        }

        if (!Auth::user()->canEditUser($user)) {
            abort(403, 'You do not have permission to manage this user.');
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password' => Hash::make($request->password),
            'must_change_password' => true,
            'force_logout_at' => now(), // Force logout to re-authenticate with new password
        ]);

        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'security_password_reset',
            'module' => 'Security',
            'description' => "Reset login password for: {$user->name}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', "Password for {$user->name} reset successfully.");
    }

    // ─── 7. BACKUP & RESTORE ─────────────────────────────────────────────────
    public function backupsIndex()
    {
        $backupDir = storage_path('app/backups');
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $backups = [];
        foreach (glob("$backupDir/*.zip") as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size'     => round(filesize($file) / 1024 / 1024, 2) . ' MB',
                'date'     => date('Y-m-d H:i:s', filemtime($file)),
            ];
        }

        // Sort backups newest first
        usort($backups, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        // Archive summary counts (bypass global scope using raw DB queries)
        $archivableTables = [
            'appointments', 'bills', 'expenses', 'pharmacy_sales',
            'lab_reports', 'radiology_requests', 'admissions',
            'vital_signs', 'erp_journal_entries',
        ];
        $archiveCounts = [];
        foreach ($archivableTables as $table) {
            $archiveCounts[$table] = DB::table($table)->where('is_archived', true)->count();
        }

        $isProduction = config('app.env') === 'production' || app()->environment('production');

        return view('root_admin.backups', compact('backups', 'archiveCounts', 'isProduction'));
    }

    public function triggerBackup(Request $request)
    {
        $backupDir = storage_path('app/backups');
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $dbConnection = config('database.default');
        $filename = 'backup_' . date('Y_m_d_His') . '.zip';
        $zipPath = "$backupDir/$filename";

        if (!extension_loaded('zip')) {
            return redirect()->back()->with('error',
                'The PHP zip extension is not enabled. Please enable extension=zip in php.ini and restart Apache.'
            );
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) === TRUE) {
            // Backup Database File if SQLite
            if ($dbConnection === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                if (file_exists($dbPath)) {
                    $zip->addFile($dbPath, 'database.sqlite');
                }
            } else {
                // For other database engines, generate a JSON schema dump of key tables as fallback
                $dump = [];
                $tables = DB::select("SHOW TABLES");
                $key = "Tables_in_" . config('database.connections.mysql.database');
                foreach ($tables as $t) {
                    $tName = $t->$key;
                    $dump[$tName] = DB::table($tName)->get()->toArray();
                }
                $zip->addFromString('mysql_dump.json', json_encode($dump));
            }

            // Include system settings in zip
            $settingsDump = Setting::all()->toArray();
            $zip->addFromString('settings.json', json_encode($settingsDump));

            $zip->close();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'backup_create',
                'module' => 'Backup & Restore',
                'description' => "Generated manual system backup archive: $filename.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return redirect()->back()->with('success', "System backup $filename generated successfully.");
        }

        return redirect()->back()->with('error', 'Failed to generate backup zip file.');
    }

    public function downloadBackup($filename)
    {
        // Prevent path traversal: strip directory components and enforce .zip extension
        $filename = basename($filename);
        if (!preg_match('/^[\w\-\.]+\.zip$/i', $filename)) {
            abort(404);
        }
        $filePath = storage_path("app/backups/$filename");
        if (file_exists($filePath)) {
            return response()->download($filePath);
        }
        return redirect()->back()->with('error', 'Backup file not found.');
    }

    public function destroyBackup($filename)
    {
        // Prevent path traversal: strip directory components and enforce .zip extension
        $filename = basename($filename);
        if (!preg_match('/^[\w\-\.]+\.zip$/i', $filename)) {
            abort(404);
        }
        $filePath = storage_path("app/backups/$filename");
        if (file_exists($filePath)) {
            unlink($filePath);

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'backup_delete',
                'module' => 'Backup & Restore',
                'description' => "Deleted backup archive file: $filename.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->back()->with('success', 'Backup archive deleted.');
        }
        return redirect()->back()->with('error', 'Backup file not found.');
    }

    public function restoreBackup(Request $request)
    {
        $request->validate([
            'filename' => 'required|string',
        ]);

        // Prevent path traversal: strip directory components and enforce .zip extension
        $filename = basename($request->filename);
        if (!preg_match('/^[\w\-\.]+\.zip$/i', $filename)) {
            return redirect()->back()->with('error', 'Invalid backup filename.');
        }
        $filePath = storage_path("app/backups/$filename");

        if (!file_exists($filePath)) {
            return redirect()->back()->with('error', 'Backup file not found.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) === TRUE) {
            $dbConnection = config('database.default');

            // SQLite Restore
            if ($dbConnection === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                
                // Extract to temp folder
                $tempPath = storage_path('app/temp_restore');
                if (!file_exists($tempPath)) {
                    mkdir($tempPath, 0755, true);
                }
                
                $zip->extractTo($tempPath);
                $zip->close();

                $extractedDb = "$tempPath/database.sqlite";
                if (file_exists($extractedDb)) {
                    // Copy extracted db to actual database path
                    copy($extractedDb, $dbPath);
                    unlink($extractedDb);
                    rmdir($tempPath);

                    // Clear Settings cache to load restored values
                    Cache::flush();

                    AuditLog::create([
                        'user_id' => Auth::id(),
                        'event_type' => 'backup_restore',
                        'module' => 'Backup & Restore',
                        'description' => "Restored SQLite database from backup archive: $filename.",
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);

                    return redirect()->back()->with('success', 'Database successfully restored from backup.');
                }
            } else {
                // Non-sqlite database restore
                $tempPath = storage_path('app/temp_restore');
                $zip->extractTo($tempPath);
                $zip->close();

                $extractedDump = "$tempPath/mysql_dump.json";
                if (file_exists($extractedDump)) {
                    $dumpData = json_decode(file_get_contents($extractedDump), true);
                    
                    // Disable foreign key checks, truncate tables, and insert records
                    Schema::disableForeignKeyConstraints();
                    foreach ($dumpData as $table => $rows) {
                        DB::table($table)->truncate();
                        foreach ($rows as $row) {
                            DB::table($table)->insert((array) $row);
                        }
                    }
                    Schema::enableForeignKeyConstraints();
                    unlink($extractedDump);
                    rmdir($tempPath);

                    Cache::flush();

                    AuditLog::create([
                        'user_id' => Auth::id(),
                        'event_type' => 'backup_restore',
                        'module' => 'Backup & Restore',
                        'description' => "Restored MySQL/MariaDB database tables from JSON dump archive: $filename.",
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);

                    return redirect()->back()->with('success', 'Database tables successfully restored from JSON dump.');
                }
            }
        }

        return redirect()->back()->with('error', 'Failed to read backup file.');
    }

    // ─── 9. FOOTER SETTINGS & USER AVATARS ────────────────────────────────────
    public function footerSettings()
    {
        $settings = Setting::pluck('value', 'key')->all();
        $footerLinks = [];
        if (isset($settings['footer_links']) && !empty($settings['footer_links'])) {
            $footerLinks = json_decode($settings['footer_links'], true) ?: [];
        }
        return view('root_admin.footer_settings', compact('settings', 'footerLinks'));
    }

    public function updateFooterSettings(Request $request)
    {
        $request->validate([
            'footer_dev_name'     => 'nullable|string|max:255',
            'footer_company_name' => 'nullable|string|max:255',
            'footer_dev_address'  => 'nullable|string|max:500',
            'footer_dev_phone'    => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'footer_dev_email'    => 'nullable|email|max:255',
            'footer_dev_website'  => 'nullable|url|max:255',
            'footer_copyright'    => 'nullable|string|max:255',
            'footer_notes'        => 'nullable|string|max:1000',
            'link_labels'         => 'nullable|array',
            'link_urls'           => 'nullable|array',
            'link_icons'          => 'nullable|array',
        ]);

        $keys = [
            'footer_dev_name',
            'footer_company_name',
            'footer_dev_address',
            'footer_dev_phone',
            'footer_dev_email',
            'footer_dev_website',
            'footer_copyright',
            'footer_notes',
            'footer_show_hospital_info',
        ];

        foreach ($keys as $key) {
            Setting::set($key, $request->input($key) ?? '');
        }

        $links = [];
        $labels = $request->input('link_labels', []);
        $urls = $request->input('link_urls', []);
        $icons = $request->input('link_icons', []);

        if (is_array($labels)) {
            foreach ($labels as $index => $label) {
                if (!empty($label) && !empty($urls[$index])) {
                    $links[] = [
                        'label' => $label,
                        'url' => $urls[$index],
                        'icon' => $icons[$index] ?? 'fa-link',
                    ];
                }
            }
        }

        Setting::set('footer_links', json_encode($links));

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'footer_settings_update',
            'module' => 'Settings',
            'description' => 'Root Administrator updated system footer settings.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('root_admin.footer')->with('success', 'Footer settings updated successfully.');
    }

    public function updateUserAvatar(Request $request, User $user)
    {
        if (!auth()->user()->canEditUser($user)) {
            abort(403, 'You do not have permission to edit this user.');
        }

        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete('avatars/' . $user->avatar);
            }

            $file = $request->file('avatar');
            $filename = time() . '_' . $user->id . '.' . $file->getClientOriginalExtension();
            $file->storeAs('avatars', $filename, 'public');

            $user->avatar = $filename;
            $user->save();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'user_avatar_update',
                'module' => 'User Management',
                'description' => "Root Administrator updated avatar for user: {$user->name} (ID: {$user->id}).",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User avatar updated successfully.',
                    'avatar_url' => $user->avatar_url
                ]);
            }

            return redirect()->back()->with('success', 'User avatar updated successfully.');
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'No file uploaded.'], 400);
        }

        return redirect()->back()->with('error', 'No file uploaded.');
    }

    public function removeUserAvatar(Request $request, User $user)
    {
        if (!auth()->user()->canEditUser($user)) {
            abort(403, 'You do not have permission to edit this user.');
        }

        if ($user->avatar) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete('avatars/' . $user->avatar);
            $user->avatar = null;
            $user->save();
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'user_avatar_remove',
            'module' => 'User Management',
            'description' => "Root Administrator removed avatar for user: {$user->name} (ID: {$user->id}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'User avatar removed successfully.',
                'avatar_url' => $user->avatar_url
            ]);
        }

        return redirect()->back()->with('success', 'User avatar removed successfully.');
    }

    public function archiveRecords(Request $request)
    {
        $request->validate([
            'retention_period' => 'required|string|in:1_year,2_years,5_years,custom',
            'from_date'        => 'required_if:retention_period,custom|nullable|date',
            'to_date'          => 'required_if:retention_period,custom|nullable|date',
            'record_type'      => 'required|string'
        ]);

        $period = $request->retention_period;
        $type = $request->record_type;

        if ($period === 'custom') {
            $from = $request->from_date;
            $to = $request->to_date;
        } else {
            $from = null;
            $years = match($period) {
                '1_year' => 1,
                '2_years' => 2,
                '5_years' => 5,
            };
            $to = now()->subYears($years)->format('Y-m-d H:i:s');
        }

        $tables = [
            'appointments'      => 'created_at',
            'bills'             => 'created_at',
            'expenses'          => 'created_at',
            'pharmacy_sales'    => 'created_at',
            'lab_reports'       => 'created_at',
            'radiology_requests'=> 'created_at',
            'admissions'        => 'created_at',
            'vital_signs'       => 'created_at',
            'erp_journal_entries'=> 'created_at'
        ];

        if ($type !== 'all' && !array_key_exists($type, $tables)) {
            return redirect()->back()->with('error', 'Invalid record type specified.');
        }

        $targetTables = ($type === 'all') ? array_keys($tables) : [$type];
        $totalArchived = 0;

        DB::beginTransaction();
        try {
            foreach ($targetTables as $tbl) {
                $dateCol = $tables[$tbl];
                $query = DB::table($tbl)->where('is_archived', false);

                if ($from) {
                    $query->where($dateCol, '>=', $from);
                }
                if ($to) {
                    $query->where($dateCol, '<=', $to);
                }

                $count = $query->update([
                    'is_archived' => 1,
                    'archived_at' => now()
                ]);

                $totalArchived += $count;
            }

            DB::commit();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'archive_create',
                'module' => 'System Maintenance',
                'description' => "Archived old records from table(s): " . implode(', ', $targetTables) . ". Total records archived: {$totalArchived}. Retention period: {$period}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return redirect()->back()->with('success', "Archiving process completed successfully. Archived {$totalArchived} records.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error running archiving process: ' . $e->getMessage());
        }
    }

    public function restoreRecords(Request $request)
    {
        $request->validate([
            'record_type' => 'required|string',
            'record_id'   => 'nullable|integer',
        ]);

        $type = $request->record_type;
        $id = $request->record_id;

        $validTypes = [
            'appointments', 'bills', 'expenses', 'pharmacy_sales',
            'lab_reports', 'radiology_requests', 'admissions', 'vital_signs',
            'erp_journal_entries'
        ];

        if (!in_array($type, $validTypes)) {
            return redirect()->back()->with('error', 'Invalid record type specified.');
        }

        DB::beginTransaction();
        try {
            $query = DB::table($type)->where('is_archived', true);
            if ($id) {
                $query->where('id', $id);
            }

            $restoredCount = $query->update([
                'is_archived' => 0,
                'archived_at' => null
            ]);

            DB::commit();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'archive_restore',
                'module' => 'System Maintenance',
                'description' => "Restored archived records from table: {$type}. Restored count: {$restoredCount}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return redirect()->back()->with('success', "Successfully restored {$restoredCount} archived records back to the active database.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error restoring archived records: ' . $e->getMessage());
        }
    }

    public function searchArchive(Request $request)
    {
        $type = $request->get('type', 'appointments');
        $queryStr = $request->get('query');

        $validTypes = [
            'appointments', 'bills', 'expenses', 'pharmacy_sales',
            'lab_reports', 'radiology_requests', 'admissions', 'vital_signs',
            'erp_journal_entries'
        ];

        if (!in_array($type, $validTypes)) {
            return response()->json(['error' => 'Invalid record type.'], 400);
        }

        $query = DB::table($type)->where('is_archived', true);

        if ($queryStr) {
            if ($type === 'appointments') {
                $query->where('notes', 'like', "%{$queryStr}%")
                      ->orWhere('status', 'like', "%{$queryStr}%");
            } elseif ($type === 'bills') {
                $query->where('bill_number', 'like', "%{$queryStr}%")
                      ->orWhere('notes', 'like', "%{$queryStr}%");
            } elseif ($type === 'expenses') {
                $query->where('title', 'like', "%{$queryStr}%")
                      ->orWhere('description', 'like', "%{$queryStr}%");
            } elseif ($type === 'pharmacy_sales') {
                $query->where('invoice_number', 'like', "%{$queryStr}%");
            } elseif ($type === 'lab_reports') {
                $query->where('result_summary', 'like', "%{$queryStr}%");
            } elseif ($type === 'radiology_requests') {
                $query->where('request_number', 'like', "%{$queryStr}%")
                      ->orWhere('clinical_notes', 'like', "%{$queryStr}%");
            } elseif ($type === 'admissions') {
                $query->where('admission_number', 'like', "%{$queryStr}%")
                      ->orWhere('diagnosis', 'like', "%{$queryStr}%");
            } elseif ($type === 'vital_signs') {
                $query->where('notes', 'like', "%{$queryStr}%");
            } elseif ($type === 'erp_journal_entries') {
                $query->where('entry_number', 'like', "%{$queryStr}%")
                      ->orWhere('description', 'like', "%{$queryStr}%");
            }
        }

        $results = $query->limit(50)->get();

        return response()->json([
            'type'    => $type,
            'results' => $results
        ]);
    }

    public function resetTransactions(Request $request)
    {
        if (auth()->user()->role !== 'root_admin') {
            abort(403, 'Unauthorized action.');
        }

        if (config('app.env') === 'production' || app()->environment('production')) {
            return redirect()->back()->with('error', 'Reset Transactions is disabled in Production Mode for data safety.');
        }

        $request->validate([
            'confirm_text'       => 'required|string',
            'confirm_checkbox'   => 'required|accepted',
            'password_confirm'   => 'required|string',
            'reset_counters'     => 'nullable',
            'clear_audit_logs'   => 'nullable',
            'keep_financial'     => 'nullable',
        ]);

        // Verify RESET keyword
        if (strtoupper(trim($request->confirm_text)) !== 'RESET') {
            return redirect()->back()->with('error', 'Confirmation text must be exactly "RESET". Action aborted.');
        }

        // Verify root admin password
        if (!\Illuminate\Support\Facades\Hash::check($request->password_confirm, auth()->user()->password)) {
            return redirect()->back()->with('error', 'Incorrect password. Action aborted.');
        }

        $resetCounters   = $request->has('reset_counters');
        $clearAuditLogs  = $request->has('clear_audit_logs');
        $keepFinancial   = $request->has('keep_financial');

        // ── Core transactional tables (always cleared) ──────────────────────
        // Ordered leaf-first to respect FK constraints even when disabled,
        // so rollback remains consistent.
        $coreTables = [
            // Clinical
            'vital_signs',
            'nursing_notes',
            'admission_notes',
            'lab_report_component_results',  // child of lab_reports — must come first (#1)
            'lab_report_test',
            'lab_reports',
            'radiology_requests',
            'medication_administrations',
            'medication_schedules',
            'prescription_items',            // child of prescriptions (#1)
            'prescriptions',
            'operations',
            'referrals',
            'emergency_cases',
            'maternity_partograph_observations',
            'maternity_partographs',
            'maternity_newborns',
            'maternity_deliveries',
            'maternity_anc_visits',
            'maternities',
            'admissions',
            'appointments',

            // Pharmacy & Billing
            'pharmacy_sale_items',
            'pharmacy_return_items',         // child of pharmacy_returns (#1)
            'pharmacy_returns',              // child of pharmacy_sales (#1)

            // Discount Control — transaction records only (discount_role_limits is config, preserved)
            // discount_requests references bills.id and pharmacy_sales.id → must precede both
            'discount_requests',

            // Insurance Management — transaction records
            // (insurance_providers, insurance_organizations, insurance_plans are master config, preserved)
            // patient_insurances (cards) is deleted in the Patients section below before patients.id
            // insurance_claim_remittances references insurance_claims.id → must come first
            'insurance_claim_remittances',
            // insurance_claims references bills.id and pharmacy_sales.id → must precede both
            'insurance_claims',

            'pharmacy_sales',
            'bills',
            'expenses',

            // Blood Bank (all users' blood transactions — blood_donors is the master donor register, excluded)
            'blood_donations',
            'blood_issues',
            'blood_requests',
            'blood_transfers',

            // Ambulance
            'ambulance_fuel_logs',
            'ambulance_maintenances',
            'ambulance_requests',
            'ambulance_trips',

            // Fixed Assets (transactions only — not the asset register)
            'fixed_asset_depreciations',
            'fixed_asset_transfers',
            'fixed_asset_maintenances',
            'fixed_asset_disposals',
            'fixed_asset_assignments',

            // Procurement / Inventory
            'inv_stock_movements',
            'inv_stock_request_items',
            'inv_stock_requests',
            'inv_stock_transfer_items',
            'inv_stock_transfers',
            'inv_warehouse_stock',
            'goods_receipt_items',
            'goods_receipt_notes',
            'purchase_order_items',
            'purchase_orders',
            'purchase_requisition_items',
            'purchase_requisitions',
            'purchase_invoice_items',
            'purchase_invoices',
            'vendor_payments',

            // Supplier Returns (must come before vendor_payments / purchase_invoices FK chain)
            'supplier_return_assets',
            'supplier_return_items',
            'supplier_returns',

            // Finance — journal and legacy transaction records for ALL users
            'erp_journal_lines',
            'erp_journal_entries',
            'account_transactions',
            'transaction_logs',

            // HR / Payroll — all employees across all departments
            'payroll_payments',
            'biometric_punch_logs',          // child of attendance_devices (#1)
            'attendance_import_batches',     // child of attendances (#1)
            'attendances',
            'leave_requests',
            'salary_advances',
            'payrolls',

            // Patients (transactional master — all users' patients and reusable ID pool)
            // patient_insurances (cards) must be deleted before patients (FK: patient_insurances.patient_id -> patients.id)
            'patient_insurances',
            'reusable_patient_ids',
            'patients',

            // Notifications / Jobs
            'jobs',
            'job_batches',
            'failed_jobs',

            // Cache
            'cache',
            'cache_locks',

            // Sessions — log out all non-current users after reset
            'sessions',
        ];

        // ── Optional: Audit Logs ─────────────────────────────────────────────
        if ($clearAuditLogs) {
            $coreTables[] = 'audit_logs';
        }

        // ── Optional: Financial Budgets (cleared unless keepFinancial) ───────
        if (!$keepFinancial) {
            $coreTables = array_merge($coreTables, [
                'fin_budget_lines',
                'fin_budgets',
            ]);
        }

        // ── Count records before deletion for the log ────────────────────────
        $countsBefore = [];
        $totalBefore  = 0;
        foreach ($coreTables as $tbl) {
            if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                $n = DB::table($tbl)->count();
                if ($n > 0) {
                    $countsBefore[$tbl] = $n;
                    $totalBefore       += $n;
                }
            }
        }

        DB::beginTransaction();
        try {
            // ── Requirement 3 (Phase 8): Shared Mutual Exclusion with Creation Requests ──
            // Acquire exclusive row lock on radiology_sequences (id=1) at the start of the reset transaction.
            // Any in-flight radiology creation holding this lock must commit its INSERT before reset proceeds.
            // Any new radiology creation arriving while reset is running will block until reset commits.
            if (\Illuminate\Support\Facades\Schema::hasTable('radiology_sequences')) {
                DB::table('radiology_sequences')->where('id', 1)->lockForUpdate()->first();
            }

            foreach ($coreTables as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    if ($table === 'sessions') {
                        // Exclude current session so root admin doesn't get logged out immediately
                        DB::table('sessions')->where('id', '!=', session()->getId())->delete();
                    } else {
                        DB::table($table)->delete();
                    }
                }
            }

            // Reset the radiology sequence counter to 0 inside the transaction while holding the exclusive lock
            if (\Illuminate\Support\Facades\Schema::hasTable('radiology_sequences')) {
                DB::table('radiology_sequences')->where('id', 1)->update([
                    'current_number' => 0,
                    'updated_at'     => now(),
                ]);
            }

            // ── Item 1 Fix: Zero stock/balance counters on preserved master records ──
            // Masters (inv_items, medicines, fixed_assets, vendors, beds, wards, ambulances)
            // are NOT truncated — their catalog definitions are preserved.
            // inv_items: stock is tracked via inv_warehouse_stock (cleared above). inv_items has no quantity column.
            // fixed_assets: accumulated_depreciation and book_value are computed Eloquent accessors from
            //   fixed_asset_depreciations (cleared above). No stored columns to zero.
            // medicines.stock: this is the master pharmacy catalog stock — must NOT be zeroed by reset.
            // vendors.balance_due: preserve opening_balance after clearing payable transactions.
            if (\Illuminate\Support\Facades\Schema::hasTable('vendors')) {
                // Restore balance_due to the opening_balance baseline (preserves vendor opening credit)
                DB::statement('UPDATE vendors SET balance_due = opening_balance, updated_at = NOW()');
            }

            // ── Issue 2 Fix: Reset Chart of Accounts & Financial Account balances ────────
            // After clearing journal entries, account_transactions, and opening balance records,
            // reset opening_balance to 0.00 and invoke the existing recalculateAllBalances()
            // engine so that every account rebuilds its balance from the remaining ledger data.
            DB::table('accounts')->update([
                'opening_balance' => 0.00,
                'updated_at'      => now(),
            ]);

            \App\Models\Account::recalculateAllBalances();

            // ── Issue 2 Fix: Reset Blood Inventory stock quantities ───────────
            // Clearing blood_donations and blood_issues removes the transaction
            // history, but the blood_inventories summary table still holds stale
            // cumulative counts. Zero out all stock quantities so the blood bank
            // dashboard and inventory reports reflect a clean slate.
            if (\Illuminate\Support\Facades\Schema::hasTable('blood_inventories')) {
                DB::table('blood_inventories')->update([
                    'quantity'        => 0,
                    'available_units' => 0,
                    'reserved_units'  => 0,
                    'issued_units'    => 0,
                    'expired_units'   => 0,
                    'updated_at'      => now(),
                ]);
            }

            if (\Illuminate\Support\Facades\DB::transactionLevel() > 0 && \Illuminate\Support\Facades\DB::connection()->getPdo()->inTransaction()) {
                \Illuminate\Support\Facades\DB::commit();
            } else {
                if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
                    try {
                        \Illuminate\Support\Facades\DB::connection()->rollBack(0);
                    } catch (\Throwable $t) {
                        // ignore
                    }
                }
            }

            // ── Requirement 7: Restart Patient Database Primary Key After Authorized Patient Reset ──
            // Reset AUTO_INCREMENT outside transaction to avoid implicit DDL commits breaking the transaction wrapper.
            $patientCounterResetFailed = false;
            if (\Illuminate\Support\Facades\Schema::hasTable('patients')) {
                try {
                    \Illuminate\Support\Facades\DB::statement('ALTER TABLE patients AUTO_INCREMENT = 1');
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Failed to reset patients AUTO_INCREMENT counter during transaction reset: ' . $e->getMessage());
                    $patientCounterResetFailed = true;
                }
            }

            // ── Requirement 3: Restart Radiology Sequence After Authorized Transaction Reset ──
            // Phase 6 Implementation: Coordinates with dedicated `radiology_sequences` table.
            // 1. Resets the dedicated atomic counter table (radiology_sequences.current_number = 0)
            //    so that the next generated request number is RAD-00001.
            // 2. Resets AUTO_INCREMENT on radiology_requests outside the transaction (DDL safety).
            // Both resets are strictly guarded by $remRad === 0 to ensure transaction records have actually been cleared.
            $radiologyCounterResetFailed = false;
            if (\Illuminate\Support\Facades\Schema::hasTable('radiology_requests')) {
                // Re-verify inside a fresh read to guard against partial-clear race conditions
                $remRad = \Illuminate\Support\Facades\DB::table('radiology_requests')->count();
                if ($remRad === 0) {
                    try {
                        // Reset the dedicated atomic sequence table if present
                        if (\Illuminate\Support\Facades\Schema::hasTable('radiology_sequences')) {
                            \Illuminate\Support\Facades\DB::table('radiology_sequences')->where('id', 1)->update([
                                'current_number' => 0,
                                'updated_at'     => now(),
                            ]);
                            \Illuminate\Support\Facades\Log::info('Radiology dedicated sequence counter reset to 0.');
                        }

                        // Reset MySQL AUTO_INCREMENT outside transaction (DDL-safe)
                        \Illuminate\Support\Facades\DB::statement('ALTER TABLE radiology_requests AUTO_INCREMENT = 1');
                        \Illuminate\Support\Facades\Log::info('Radiology request AUTO_INCREMENT counter reset to 1 after authorized transaction reset.');
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Failed to reset radiology sequence counters during transaction reset: ' . $e->getMessage());
                        $radiologyCounterResetFailed = true;
                    }
                } else {
                    \Illuminate\Support\Facades\Log::warning("Radiology sequence reset skipped: {$remRad} records still present in radiology_requests. Clear the table first.");
                    $radiologyCounterResetFailed = true;
                }
            }

            if ($resetCounters) {
                $additionalCounterTables = ['bills', 'appointments', 'prescriptions', 'lab_reports', 'pharmacy_sales'];
                foreach ($additionalCounterTables as $cTbl) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($cTbl)) {
                        try {
                            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `{$cTbl}` AUTO_INCREMENT = 1");
                        } catch (\Throwable $e) {
                            // ignore
                        }
                    }
                }
            }

            // Clear all application cache, views, route and config caches so reports and dashboards immediately reflect zero state
            try {
                \Illuminate\Support\Facades\Cache::flush();
                \Illuminate\Support\Facades\Artisan::call('cache:clear');
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                \Illuminate\Support\Facades\Artisan::call('config:clear');
                \Illuminate\Support\Facades\Artisan::call('route:clear');
            } catch (\Throwable $e) {
                // Ignore console errors if any
            }

            // ── Maintenance log ──────────────────────────────────────────────
            $options = [];
            if ($resetCounters)  $options[] = 'Reset Auto-Increment Counters';
            if ($clearAuditLogs) $options[] = 'Cleared Audit Logs';
            if ($keepFinancial)  $options[] = 'Preserved Financial Setup (Budgets)';

            $detailLines = array_map(
                fn($tbl, $cnt) => "$tbl: $cnt records",
                array_keys($countsBefore),
                array_values($countsBefore)
            );

            $description  = "Root Administrator performed RESET TRANSACTIONS. ";
            $description .= "Total records removed: {$totalBefore}. ";
            $description .= "Options: " . (empty($options) ? 'None' : implode(', ', $options)) . ". ";
            $description .= "Details — " . implode(' | ', $detailLines);

            AuditLog::create([
                'user_id'    => Auth::id(),
                'event_type' => 'system_reset_transactions',
                'module'     => 'System Maintenance',
                'description'=> $description,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $msg = "Reset complete. {$totalBefore} records removed across " . count($countsBefore) . " tables. Master data, users, settings, and " . ($keepFinancial ? 'financial setup ' : '') . "preserved.";
            if ($patientCounterResetFailed || $radiologyCounterResetFailed) {
                $failedItems = [];
                if ($patientCounterResetFailed) $failedItems[] = 'patient ID counter';
                if ($radiologyCounterResetFailed) $failedItems[] = 'radiology request sequence';
                return redirect()->back()->with('warning', $msg . ' Partial Success: Transaction data was deleted successfully, but the ' . implode(' and ', $failedItems) . ' could not be reset.');
            }
            return redirect()->back()->with('success', $msg);

        } catch (\Exception $e) {
            if (\Illuminate\Support\Facades\DB::transactionLevel() > 0 && \Illuminate\Support\Facades\DB::connection()->getPdo()->inTransaction()) {
                \Illuminate\Support\Facades\DB::rollBack();
            } else {
                if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
                    try {
                        \Illuminate\Support\Facades\DB::connection()->rollBack(0);
                    } catch (\Throwable $ex) {
                        // ignore
                    }
                }
            }
            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
            return redirect()->back()->with('error', 'Error resetting transactions: ' . $e->getMessage());
        }
    }

    /**
     * Rebuild and synchronize all financial data without deleting any transactions.
     */
    public function rebuildFinancial(Request $request)
    {
        if (auth()->user()->role !== 'root_admin') {
            abort(403, 'Unauthorized action.');
        }

        try {
            $observer = new \App\Observers\AccountingObserver();

            // 1. Sync Bills
            $bills = \App\Models\Bill::all();
            $billsPosted = 0;
            foreach ($bills as $bill) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'billing')
                    ->where('source_id', $bill->id)
                    ->excludingLegacyWriteOffs()
                    ->exists();
                if (!$exists) {
                    $observer->billCreated($bill);
                    $billsPosted++;
                }
            }

            // 2. Sync Pharmacy Sales
            $sales = \App\Models\PharmacySale::all();
            $salesPosted = 0;
            foreach ($sales as $sale) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'pharmacy')
                    ->where('source_id', $sale->id)
                    ->exists();
                if (!$exists) {
                    $observer->pharmacySaleCreated($sale);
                    $salesPosted++;
                }
            }

            // 3. Sync Expenses
            $expenses = \App\Models\Expense::all();
            $expensesPosted = 0;
            foreach ($expenses as $expense) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'expense')
                    ->where('source_id', $expense->id)
                    ->exists();
                if (!$exists) {
                    $observer->expenseCreated($expense);
                    $expensesPosted++;
                }
            }

            // 4. Sync Payrolls
            $payrolls = \App\Models\Payroll::where('status', 'paid')->get();
            $payrollsPosted = 0;
            foreach ($payrolls as $payroll) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'payroll')
                    ->where('source_id', $payroll->id)
                    ->exists();
                if (!$exists) {
                    $observer->payrollUpdated($payroll);
                    $payrollsPosted++;
                }
            }

            // 5. Sync Salary Advances
            $advances = \App\Models\SalaryAdvance::where('status', 'approved')->get();
            $advancesPosted = 0;
            foreach ($advances as $advance) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'salary_advance')
                    ->where('source_id', $advance->id)
                    ->exists();
                if (!$exists) {
                    $observer->salaryAdvanceUpdated($advance);
                    $advancesPosted++;
                }
            }

            // 6. Sync Fixed Assets
            $assets = \App\Models\FixedAsset::all();
            $assetsPosted = 0;
            foreach ($assets as $asset) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'fixed_assets_purchase')
                    ->where('source_id', $asset->id)
                    ->exists();
                if (!$exists) {
                    $observer->fixedAssetCreated($asset);
                    $assetsPosted++;
                }
            }

            // 7. Sync Stock Movements
            $movements = \App\Models\InvStockMovement::all();
            $movementsPosted = 0;
            foreach ($movements as $movement) {
                $exists = \App\Models\ErpJournalEntry::where('source_module', 'inventory_adjustment')
                    ->where('source_id', $movement->id)
                    ->exists();
                if (!$exists) {
                    $observer->stockMovementCreated($movement);
                    $movementsPosted++;
                }
            }

            // 8. Recalculate balances for all accounts
            $accounts = \App\Models\Account::withoutGlobalScope('payment_methods_only')->get();
            foreach ($accounts as $account) {
                $account->balance = $account->recalculateBalance();
                $account->save();
            }

            // 9. Clear all caches
            try {
                \Illuminate\Support\Facades\Cache::flush();
                \Illuminate\Support\Facades\Artisan::call('cache:clear');
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                \Illuminate\Support\Facades\Artisan::call('config:clear');
                \Illuminate\Support\Facades\Artisan::call('route:clear');
            } catch (\Throwable $e) {
                // Ignore console errors
            }

            // 10. Log in Audit log
            AuditLog::create([
                'user_id'    => Auth::id(),
                'event_type' => 'system_rebuild_financials',
                'module'     => 'System Maintenance',
                'description'=> "Root Administrator performed Rebuild & Sync of Financial Data. Recalculated balances for all " . count($accounts) . " accounts.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $msg = "Financial data rebuild completed successfully. Re-synchronized: {$billsPosted} bills, {$salesPosted} pharmacy sales, {$expensesPosted} expenses, {$payrollsPosted} payrolls, {$advancesPosted} salary advances, {$assetsPosted} fixed assets, and {$movementsPosted} stock movements. Recalculated balances for all " . count($accounts) . " accounts.";
            return redirect()->back()->with('success', $msg);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error rebuilding financial data: ' . $e->getMessage());
        }
    }
}
