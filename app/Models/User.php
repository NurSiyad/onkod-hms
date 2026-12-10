<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\SidebarService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'default_landing_page',
        'phone',
        'address',
        'status',
        'theme',
        'avatar',
        'last_login_at',
        'last_activity_at',
        'last_logout_at',
        'force_logout_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'last_activity_at'  => 'datetime',
            'last_logout_at'    => 'datetime',
            'force_logout_at'   => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /**
     * Get the user presence status.
     * Returns: 'online', 'idle', 'session_expired', 'offline'
     */
    public function presenceStatus(): string
    {
        // 1. Explicit logout check
        if ($this->last_logout_at && $this->last_activity_at && $this->last_logout_at->gt($this->last_activity_at)) {
            return 'offline';
        }

        // 2. Check active Laravel session in database
        $hasActiveSession = \Illuminate\Support\Facades\DB::table('sessions')
            ->where('user_id', $this->id)
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime', 120))->timestamp)
            ->exists();

        if (!$hasActiveSession) {
            return $this->last_activity_at ? 'session_expired' : 'offline';
        }

        // 3. Session is active, determine online/idle based on last activity time
        if (!$this->last_activity_at) {
            return 'offline';
        }

        $minutes = $this->last_activity_at->diffInMinutes(now());

        if ($minutes < 5) {
            return 'online';
        } else {
            return 'idle';
        }
    }

    /**
     * Check if user is online (active within last 5 minutes).
     */
    public function isOnline(): bool
    {
        return $this->presenceStatus() === 'online';
    }

    public function isRootAdmin()
    {
        return $this->role === 'root_admin';
    }

    public function isSystemAdmin()
    {
        return $this->role === 'root_admin' || $this->role === 'system_admin';
    }

    public function isSuperAdmin()
    {
        return $this->role === 'root_admin' || $this->role === 'system_admin' || $this->role === 'super_admin';
    }

    public function isAdmin()
    {
        return $this->role === 'root_admin' || $this->role === 'system_admin' || $this->role === 'super_admin' || $this->role === 'admin';
    }

    /**
     * Check if a target user is visible to this user in User Management.
     * Root Admin sees all users.
     * Non-root users see their own account (self-visibility) and users strictly below their level.
     * Root Admin and other users at or above their level are hidden.
     */
    public function canSeeUser(User $targetUser): bool
    {
        if ($this->isRootAdmin()) {
            return true;
        }

        if ($targetUser->isRootAdmin()) {
            return false;
        }

        // Self-visibility: user can always see their own account
        if ($targetUser->id === $this->id) {
            return true;
        }

        // Can only see users strictly below in the hierarchy
        return Role::isBelow($targetUser->role, $this->role);
    }

    /**
     * Check if this user can edit a target user.
     * Root Admin can edit all users.
     * Non-root users can edit their own account or users strictly below their level.
     */
    public function canEditUser(User $targetUser): bool
    {
        if ($this->isRootAdmin()) {
            return true;
        }

        if ($targetUser->isRootAdmin()) {
            return false;
        }

        if ($targetUser->id === $this->id) {
            return true;
        }

        return Role::isBelow($targetUser->role, $this->role);
    }

    /**
     * Check if this user can delete a target user.
     * Cannot delete self, and cannot delete Root Admin.
     * Root Admin can delete other users.
     * Non-root users can only delete users strictly below their level.
     */
    public function canDeleteUser(User $targetUser): bool
    {
        if ($targetUser->id === $this->id) {
            return false;
        }

        if ($targetUser->isRootAdmin()) {
            return false;
        }

        if ($this->isRootAdmin()) {
            return true;
        }

        return Role::isBelow($targetUser->role, $this->role);
    }

    /**
     * Check if this user is allowed to assign a specific role to a user.
     * Root Admin can assign all roles.
     * Non-root users can only assign roles strictly below their level.
     */
    public function canAssignRole(string $roleSlug): bool
    {
        if ($this->isRootAdmin()) {
            return true;
        }

        if ($roleSlug === 'root_admin') {
            return false;
        }

        return Role::isBelow($roleSlug, $this->role);
    }

    /**
     * Check if a role is visible to this user in Role Management.
     * Root Admin sees all roles.
     * Non-root users see their own role level and lower, but NEVER root_admin.
     */
    public function canSeeRole(Role|string $role): bool
    {
        $slug = $role instanceof Role ? $role->slug : $role;

        if ($this->isRootAdmin()) {
            return true;
        }

        if ($slug === 'root_admin') {
            return false;
        }

        return Role::isAtOrBelow($slug, $this->role);
    }

    /**
     * Check if this user can manage (edit/delete) a role in Role Management.
     * Root Admin role configuration is permanently protected from edit/delete.
     * Root Admin can manage all other roles.
     * Non-root users can only manage roles strictly below their level.
     */
    public function canManageRole(Role|string $role): bool
    {
        $slug = $role instanceof Role ? $role->slug : $role;

        if ($slug === 'root_admin') {
            return false;
        }

        if ($this->isRootAdmin()) {
            return true;
        }

        return Role::isBelow($slug, $this->role);
    }


    public function roleModel()
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    /**
     * Resolve the base system role for clinical workflows and classification.
     * Returns the linked system_role_slug if this is a custom role based on a system template,
     * or the user's role slug itself when no parent link exists.
     */
    public function baseRole(): string
    {
        $systemRoles = [
            'root_admin', 'system_admin', 'super_admin', 'admin',
            'doctor', 'nurse', 'receptionist', 'pharmacist',
            'lab_technician', 'accountant', 'radiology_technician', 'hr'
        ];
        if (in_array($this->role, $systemRoles, true)) {
            return $this->role;
        }

        return $this->roleModel?->system_role_slug ?? $this->role;
    }

    public function isDoctor()
    {
        return $this->role === 'doctor' || $this->baseRole() === 'doctor';
    }

    public function isNurse()
    {
        return $this->role === 'nurse' || $this->baseRole() === 'nurse';
    }

    public function isReceptionist()
    {
        return $this->role === 'receptionist' || $this->baseRole() === 'receptionist';
    }

    public function isAccountant()
    {
        return $this->role === 'accountant' || $this->baseRole() === 'accountant';
    }

    public function isPharmacist()
    {
        return $this->role === 'pharmacist' || $this->baseRole() === 'pharmacist';
    }

    public function isLabTechnician()
    {
        return $this->role === 'lab_technician' || $this->baseRole() === 'lab_technician';
    }

    public function isRadiologyTechnician(): bool
    {
        return $this->role === 'radiology_technician' || $this->baseRole() === 'radiology_technician';
    }

    public function staff()
    {
        return $this->hasOne(Staff::class);
    }

    /**
     * User-level permissions overrides.
     */
    public function userPermissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permissions', 'user_id', 'permission_id')
                    ->withPivot('type')
                    ->withTimestamps();
    }

    /**
     * Customer organisations this user is linked to for "My Subscription" self-service.
     */
    public function subCustomers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(SubCustomer::class, 'sub_customer_users', 'user_id', 'customer_id')->withTimestamps();
    }

    /**
     * Dynamically check if the user has a permission.
     *
     * Enforces strict Level 1 → Level 2 → Level 3 hierarchy:
     *   If Level 1 (sidebar access) is OFF for the role, Level 2 cannot grant access.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        // Root Admin bypasses all checks
        if ($this->isRootAdmin()) {
            return true;
        }

        // 1. Check User-Level Overrides (highest priority, bypass hierarchy enforcement)
        $override = $this->userPermissions()->where('slug', $permissionSlug)->first();
        if ($override) {
            return $override->pivot->type === 'grant';
        }

        // 2. Enforce Level 1 Gating — role must have at least one required sidebar menu enabled
        $requiredMenus = \App\Services\PermissionHierarchyService::getSidebarMenusForPermission($permissionSlug);
        if (!empty($requiredMenus)) {
            $role = Role::where('slug', $this->role)->where('is_active', true)->first();
            if (!$role) {
                return false;
            }
            $roleSidebarMenus = $role->sidebar_menus ?? [];
            $hasL1Access = false;
            foreach ($requiredMenus as $menuKey) {
                if (in_array($menuKey, $roleSidebarMenus, true)) {
                    $hasL1Access = true;
                    break;
                }
            }
            if (!$hasL1Access) {
                // Level 1 is OFF for this module — Level 2 cannot grant access
                return false;
            }
        }

        // 3. Check Role Permissions (Level 2)
        $role = $role ?? Role::where('slug', $this->role)->where('is_active', true)->first();
        if ($role) {
            // If the role has the permission assigned
            if ($role->permissions()->where('slug', $permissionSlug)->exists()) {
                return true;
            }

            // Check singular/plural aliases (e.g. patient.view <-> patients.view)
            $aliasSlug = null;
            if (str_starts_with($permissionSlug, 'patient.')) {
                $aliasSlug = 'patients.' . substr($permissionSlug, 8);
            } elseif (str_starts_with($permissionSlug, 'patients.')) {
                $aliasSlug = 'patient.' . substr($permissionSlug, 9);
            }
            if ($aliasSlug && $role->permissions()->where('slug', $aliasSlug)->exists()) {
                return true;
            }

            // Check canonical Root Administrator module aliases
            $raAliases = [
                'user_management.view'      => ['ra.user_management.view'],
                'user_management.create'    => ['ra.user_management.create'],
                'user_management.edit'      => ['ra.user_management.edit'],
                'user_management.delete'    => ['ra.user_management.delete'],
                'user_management.manage'    => ['ra.user_management.edit', 'ra.role_management.view', 'ra.role_management.edit'],
                'ra.user_management.view'   => ['user_management.view'],
                'ra.user_management.create' => ['user_management.create'],
                'ra.user_management.edit'   => ['user_management.edit'],
                'ra.user_management.delete' => ['user_management.delete'],
                'ra.role_management.view'   => ['user_management.manage', 'settings.manage'],
                'ra.role_management.create' => ['settings.manage'],
                'ra.role_management.edit'   => ['settings.manage'],
                'ra.role_management.delete' => ['settings.manage'],
                'ra.system_settings.view'   => ['settings.view'],
                'ra.system_settings.edit'   => ['settings.manage'],
                'settings.view'             => ['ra.system_settings.view'],
                'settings.manage'           => ['ra.system_settings.edit', 'ra.role_management.edit'],
                'audit_logs.view'           => ['ra.audit_logs.view'],
                'ra.audit_logs.view'        => ['audit_logs.view'],
                'radiology.view'            => ['ra.radiology.view'],
                'radiology.manage'          => ['ra.radiology.edit', 'ra.radiology.create', 'ra.radiology.delete'],
                'ra.radiology.view'         => ['radiology.view'],
            ];
            if (isset($raAliases[$permissionSlug])) {
                foreach ($raAliases[$permissionSlug] as $alias) {
                    if ($role->permissions()->where('slug', $alias)->exists()) {
                        return true;
                    }
                }
            }

            // Check for wildcard match (e.g. 'patients.*' or 'patient.*')
            $parts = explode('.', $permissionSlug);
            if (count($parts) === 2) {
                $wildcard = $parts[0] . '.*';
                if ($role->permissions()->where('slug', $wildcard)->exists()) {
                    return true;
                }
                if ($parts[0] === 'patient' && $role->permissions()->where('slug', 'patients.*')->exists()) {
                    return true;
                }
                if ($parts[0] === 'patients' && $role->permissions()->where('slug', 'patient.*')->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Determine whether the user is authorized to view laboratory test prices.
     *
     * Rule:
     * - Root Admin retains unrestricted bypass.
     * - Every other role (Doctor, Receptionist, Nurse, Lab Tech, Cashier, etc.) is evaluated
     *   against the dedicated 'lab_reports.view_prices' permission.
     */
    public function canViewLabPrices(): bool
    {
        if ($this->isRootAdmin()) {
            return true;
        }

        return $this->hasPermission('lab_reports.view_prices');
    }

    /**
     * Determine if a sidebar menu should be visible to this user.
     */
    public function canShowMenu(string $menuKey): bool
    {
        // Root Admin always sees all menus
        if ($this->isRootAdmin()) {
            return true;
        }

        if ($menuKey === 'my_subscription') {
            if (\App\Models\SubCustomer::where('user_id', $this->id)->exists()
                || \Illuminate\Support\Facades\DB::table('sub_customer_users')->where('user_id', $this->id)->exists()) {
                return true;
            }
        }


        // Check if the menu is checked in the role's sidebar settings
        $role = Role::where('slug', $this->role)->where('is_active', true)->first();
        if (!$role) {
            return false;
        }

        // Map menu keys to their required permission checks.
        // Sourced from SidebarService — the single source of truth.
        $mappings = SidebarService::permissionMap();

        $sidebarMenus = $role->sidebar_menus ?? [];
        if (!in_array($menuKey, $sidebarMenus)) {
            // Check if there is a user-level GRANT override that takes precedence
            $requiredPermission = $mappings[$menuKey] ?? null;
            $hasOverride = false;
            
            if ($requiredPermission) {
                $hasOverride = $this->userPermissions()->where('slug', $requiredPermission)->where('user_permissions.type', 'grant')->exists();
            }
            
            if (!$hasOverride) {
                return false;
            }
        }

        $requiredPermission = $mappings[$menuKey] ?? null;
        if ($requiredPermission) {
            return $this->hasPermission($requiredPermission);
        }

        return true;
    }

    /**
     * Determine if an individual UI action/icon/shortcut should be visible to this user (Level 3).
     * Level 3 is an additional restriction layer, not a permission-granting layer.
     * It checks Level 2 permission AND Level 3 action control.
     */
    public function canShowAction(string $actionKey): bool
    {
        // Root Admin always sees all UI actions
        if ($this->isRootAdmin()) {
            return true;
        }

        // 1. Check Level 2: Does the user have the underlying Level 2 permission?
        // Fail closed for unregistered/unknown action keys so neither NULL action_controls
        // nor missing map entries can expose protected UI actions.
        $requiredPermission = \App\Services\ActionControlService::getRequiredPermission($actionKey);
        if (!$requiredPermission || !in_array($actionKey, \App\Services\ActionControlService::allKeys(), true)) {
            return false;
        }
        if (!$this->hasPermission($requiredPermission)) {
            return false;
        }

        // 2. Check Level 3: Is this UI action allowed in the user's role action_controls?
        $role = Role::where('slug', $this->role)->where('is_active', true)->first();
        if (!$role) {
            return false;
        }

        // If action_controls is null (unconfigured / default), all actions are visible by default if Level 2 passed
        if ($role->action_controls === null) {
            return true;
        }

        $actionControls = $role->action_controls ?? [];
        if (in_array($actionKey, $actionControls, true)) {
            return true;
        }

        // Preserve existing role access for newly added Patient Profile Tabs & ERP COA actions
        // when the role's action_controls array predates those controls.
        if (in_array($actionKey, \App\Services\ActionControlService::patientTabKeys(), true)
            && \App\Services\ActionControlService::isLegacyPatientTabsDefault($actionControls)) {
            return true;
        }
        if (in_array($actionKey, \App\Services\ActionControlService::erpCoaKeys(), true)
            && \App\Services\ActionControlService::isLegacyErpCoaDefault($actionControls)) {
            return true;
        }

        // Action key aliases (e.g. users.edit <-> ra.user_management.edit)
        $actionAliases = [
            'users.view'              => ['ra.user_management.view'],
            'users.create'            => ['ra.user_management.create'],
            'users.edit'              => ['ra.user_management.edit'],
            'users.delete'            => ['ra.user_management.delete'],
            'users.permissions'       => ['ra.user_management.edit'],
            'system_roles.manage'     => ['ra.role_management.edit', 'ra.role_management.create', 'ra.role_management.delete'],
            'radiology.service_types' => ['ra.radiology.edit', 'ra.radiology.create', 'ra.radiology.delete'],
            'system_backups.trigger'  => ['ra.backups.trigger'],
            'system_backups.restore'  => ['ra.backups.restore'],
            'audit_logs.view'         => ['ra.audit_logs.view'],
            'ra.user_management.view'   => ['users.view'],
            'ra.user_management.create' => ['users.create'],
            'ra.user_management.edit'   => ['users.edit', 'users.permissions'],
            'ra.user_management.delete' => ['users.delete'],
            'ra.role_management.create' => ['system_roles.manage'],
            'ra.role_management.edit'   => ['system_roles.manage'],
            'ra.role_management.delete' => ['system_roles.manage'],
            'ra.radiology.create'       => ['radiology.service_types'],
            'ra.radiology.edit'         => ['radiology.service_types'],
            'ra.radiology.delete'       => ['radiology.service_types'],
            'ra.backups.trigger'        => ['system_backups.trigger'],
            'ra.backups.restore'        => ['system_backups.restore'],
            'ra.audit_logs.view'        => ['audit_logs.view'],
        ];

        if (isset($actionAliases[$actionKey])) {
            foreach ($actionAliases[$actionKey] as $alias) {
                if (in_array($alias, $actionControls, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Determine if at least one action from a list of action keys is visible/allowed for this user (Level 3).
     * Used to dynamically show/hide the parent Actions / Quick Actions table column.
     *
     * @param array<string>|string ...$actionKeys
     * @return bool
     */
    public function canShowAnyAction(...$actionKeys): bool
    {
        // Root Admin always sees all UI actions
        if ($this->isRootAdmin()) {
            return true;
        }

        // Flatten if an array was passed as the first argument
        $keys = (count($actionKeys) === 1 && is_array($actionKeys[0])) ? $actionKeys[0] : $actionKeys;

        foreach ($keys as $key) {
            if ($this->canShowAction($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the user's avatar URL or a self-contained SVG fallback.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            $path = ltrim($this->avatar, '/');
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
                return $path;
            }

            if (str_starts_with($path, 'avatars/')) {
                $subPath = substr($path, 8);
            } else {
                $subPath = $path;
            }

            return asset('storage/avatars/' . $subPath);
        }

        // Offline-compatible SVG initials avatar generator
        $initials = '';
        $words = explode(' ', $this->name);
        foreach ($words as $w) {
            if (mb_strlen($w) > 0) {
                $initials .= mb_substr($w, 0, 1);
            }
            if (strlen($initials) >= 2) break;
        }
        $initials = strtoupper($initials);

        $colors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#34495e', '#16a085', '#27ae60', '#2980b9', '#8e44ad', '#2c3e50', '#f1c40f', '#e67e22', '#e74c3c', '#95a5a6', '#f39c12', '#d35400', '#c0392b', '#7f8c8d'];
        $colorIndex = abs(crc32($this->name ?: 'user')) % count($colors);
        $bgColor = $colors[$colorIndex];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">' .
               '<rect width="100" height="100" fill="' . $bgColor . '"/>' .
               '<text x="50%" y="55%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial, sans-serif" font-size="40" font-weight="bold">' . $initials . '</text>' .
               '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Get the user's job title from staff profile or formatted role.
     */
    public function getJobTitleAttribute(): string
    {
        if ($this->staff && $this->staff->designation) {
            return $this->staff->designation;
        }
        return ucfirst(str_replace('_', ' ', $this->role));
    }

    /**
     * Check if this user has recorded clinical, financial, operational, or audit history
     * across all active inbound foreign key relationships in the HMS schema.
     */
    public function hasHistoricalActivity(): bool
    {
        $uid = $this->id;

        // Core Audit & Financial
        if (\App\Models\AuditLog::where('user_id', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('expenses')->where('added_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('account_transactions')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('transaction_logs')->where('edited_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('erp_journal_entries')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('payroll_payments')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('payrolls')->where('processed_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('vendor_payments')->where('created_by', $uid)->exists()) return true;

        // Pharmacy & Clinical
        if (\Illuminate\Support\Facades\DB::table('pharmacy_sales')->where('sold_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('pharmacy_returns')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('lab_reports')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('vital_signs')->where('recorded_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('nursing_notes')->where('nurse_id', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('radiology_requests')->where('technician_id', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('medication_administrations')->where('administered_by', $uid)->exists()) return true;

        // Procurement & Inventory
        if (\Illuminate\Support\Facades\DB::table('purchase_orders')->where('created_by', $uid)->orWhere('approved_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('purchase_invoices')->where('created_by', $uid)->orWhere('approved_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('goods_receipt_notes')->where('created_by', $uid)->orWhere('received_by', $uid)->orWhere('approved_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('purchase_requisitions')->where('created_by', $uid)->orWhere('requested_by', $uid)->orWhere('reviewed_by', $uid)->exists()) return true;

        // Inventory & Warehouses
        if (\Illuminate\Support\Facades\Schema::hasTable('inv_stock_movements') && \Illuminate\Support\Facades\DB::table('inv_stock_movements')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('inv_stock_requests') && \Illuminate\Support\Facades\DB::table('inv_stock_requests')->where('requested_by', $uid)->orWhere('approved_by', $uid)->orWhere('issued_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('inv_stock_transfers') && \Illuminate\Support\Facades\DB::table('inv_stock_transfers')->where('requested_by', $uid)->orWhere('approved_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('inv_warehouses') && \Illuminate\Support\Facades\DB::table('inv_warehouses')->where('manager_id', $uid)->exists()) return true;

        // Fixed Assets
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_assets') && \Illuminate\Support\Facades\DB::table('fixed_assets')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_assignments') && \Illuminate\Support\Facades\DB::table('fixed_asset_assignments')->where('assigned_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_transfers') && \Illuminate\Support\Facades\DB::table('fixed_asset_transfers')->where('requested_by', $uid)->orWhere('approved_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_maintenances') && \Illuminate\Support\Facades\DB::table('fixed_asset_maintenances')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_depreciations') && \Illuminate\Support\Facades\DB::table('fixed_asset_depreciations')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_disposals') && \Illuminate\Support\Facades\DB::table('fixed_asset_disposals')->where('approved_by', $uid)->exists()) return true;

        // HR & Attendance
        if (\Illuminate\Support\Facades\DB::table('attendances')->where('marked_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\DB::table('leave_requests')->where('approved_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('attendance_import_batches') && \Illuminate\Support\Facades\DB::table('attendance_import_batches')->where('imported_by', $uid)->exists()) return true;

        // Clinical Modules (Blood, Ambulance, Referrals, Maternity, Schedules)
        if (\Illuminate\Support\Facades\Schema::hasTable('blood_issues') && \Illuminate\Support\Facades\DB::table('blood_issues')->where('issued_by_id', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('ambulance_requests') && \Illuminate\Support\Facades\DB::table('ambulance_requests')->where('requested_by_id', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('referrals') && \Illuminate\Support\Facades\DB::table('referrals')->where('created_by_user_id', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('supplier_returns') && \Illuminate\Support\Facades\DB::table('supplier_returns')->where('created_by', $uid)->orWhere('completed_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('maternities') && \Illuminate\Support\Facades\DB::table('maternities')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_anc_visits') && \Illuminate\Support\Facades\DB::table('maternity_anc_visits')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_deliveries') && \Illuminate\Support\Facades\DB::table('maternity_deliveries')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_newborns') && \Illuminate\Support\Facades\DB::table('maternity_newborns')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_partographs') && \Illuminate\Support\Facades\DB::table('maternity_partographs')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('medication_schedules') && \Illuminate\Support\Facades\DB::table('medication_schedules')->where('created_by', $uid)->exists()) return true;

        // Finance & Reporting
        if (\Illuminate\Support\Facades\Schema::hasTable('fin_cost_centers') && \Illuminate\Support\Facades\DB::table('fin_cost_centers')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fin_budgets') && \Illuminate\Support\Facades\DB::table('fin_budgets')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('erp_fiscal_years') && \Illuminate\Support\Facades\DB::table('erp_fiscal_years')->where('created_by', $uid)->exists()) return true;

        // Subscription Platform
        if (\Illuminate\Support\Facades\Schema::hasTable('sub_payments') && \Illuminate\Support\Facades\DB::table('sub_payments')->where('recorded_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('sub_customers') && \Illuminate\Support\Facades\DB::table('sub_customers')->where('user_id', $uid)->orWhere('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('sub_plans') && \Illuminate\Support\Facades\DB::table('sub_plans')->where('created_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('sub_subscriptions') && \Illuminate\Support\Facades\DB::table('sub_subscriptions')->where('created_by', $uid)->orWhere('renewed_by', $uid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('sub_customer_users') && \Illuminate\Support\Facades\DB::table('sub_customer_users')->where('user_id', $uid)->exists()) return true;

        return false;
    }
}
