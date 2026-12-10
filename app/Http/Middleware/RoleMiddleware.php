<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     * Usage: ->middleware('role:super_admin,admin')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // 1. Root Admin always bypasses all role/permission checks
        if ($user->isRootAdmin()) {
            return $next($request);
        }

        $routeName = $request->route() ? $request->route()->getName() : null;

        // Whitelist home, profile and basic utility routes
        $whitelisted = [
            'home',
            'beds.available', // AJAX endpoint for admission form – all authenticated staff need this
            'bills.check_consultation_fee', // AJAX endpoint for checking consultation fee status
            'password.change',
            'password.change.update',
        ];
        if (in_array($routeName, $whitelisted) || ($routeName && str_starts_with($routeName, 'profile.'))) {
            return $next($request);
        }


        // 2. Dynamic database permission check takes absolute precedence
        $permission = $this->getPermissionForRoute($routeName);
        if ($permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            } else {
                abort(403, 'You do not have permission to access this page.');
            }
        }

        // 3. Prevent non-root users from accessing unmapped root_admin.* routes
        if ($routeName && str_starts_with($routeName, 'root_admin.')) {
            abort(403, 'Access denied.');
        }

        // 4. Fallback to middleware role parameter check if no dynamic permission is mapped
        if (!empty($roles)) {
            if (in_array($user->role, $roles)) {
                return $next($request);
            } else {
                abort(403, 'You do not have permission to access this page.');
            }
        }

        return $next($request);
    }

    /**
     * Map a route name to a module permission slug.
     * This is the SINGLE SOURCE OF TRUTH for route → permission mapping.
     * Any route that does not appear here is derived via the moduleMap + actionMap logic below.
     */
    private function getPermissionForRoute(?string $routeName): ?string
    {
        if (!$routeName) return null;

        // ── Root Admin routes ────────────────────────────────────────────────
        if ($routeName === 'root_admin.dashboard') {
            return 'ra.dashboard.view';
        }
        if (str_starts_with($routeName, 'root_admin.roles.')) {
            return match ($routeName) {
                'root_admin.roles.create', 'root_admin.roles.store' => 'ra.role_management.create',
                'root_admin.roles.edit', 'root_admin.roles.update'   => 'ra.role_management.edit',
                'root_admin.roles.destroy'                          => 'ra.role_management.delete',
                default                                             => 'ra.role_management.view',
            };
        }
        if ($routeName === 'root_admin.updateBrowserProtection') {
            return null; // Genuinely Root Admin only (enforced by route role:root_admin fallback + controller)
        }
        if ($routeName === 'root_admin.settings') {
            return 'ra.system_settings.view';
        }
        if (in_array($routeName, ['root_admin.updateSettings', 'root_admin.updateLoginSettings', 'root_admin.updateLoginBackground'])) {
            return 'ra.system_settings.edit';
        }
        if ($routeName === 'root_admin.hospital_settings') {
            return 'ra.hospital_settings.view';
        }
        if (str_starts_with($routeName, 'root_admin.updateHospitalSettings')) {
            return 'ra.hospital_settings.edit';
        }
        if ($routeName === 'root_admin.footer') {
            return 'ra.footer_settings.view';
        }
        if (str_starts_with($routeName, 'root_admin.footer.update')) {
            return 'ra.footer_settings.edit';
        }
        if ($routeName === 'root_admin.audit_logs') {
            return 'ra.audit_logs.view';
        }
        if (str_starts_with($routeName, 'root_admin.sessions')) {
            return match ($routeName) {
                'root_admin.sessions' => 'ra.sessions.view',
                default               => 'ra.sessions.manage',
            };
        }
        if (str_starts_with($routeName, 'root_admin.backups')) {
            return match ($routeName) {
                'root_admin.backups', 'root_admin.backups.search_archive' => 'ra.backups.view',
                'root_admin.backups.trigger'                              => 'ra.backups.trigger',
                'root_admin.backups.reset_transactions', 'root_admin.backups.rebuild_financial' => null, // Genuinely Root Admin only
                default                                                   => 'ra.backups.restore',
            };
        }
        if (str_starts_with($routeName, 'root_admin.users.')) {
            return 'ra.user_management.edit';
        }
        if (str_starts_with($routeName, 'radiology_service_types.')) {
            return match ($routeName) {
                'radiology_service_types.store'   => 'ra.radiology.create',
                'radiology_service_types.update', 'radiology_service_types.toggle' => 'ra.radiology.edit',
                'radiology_service_types.destroy' => 'ra.radiology.delete',
                default                           => 'ra.radiology.view',
            };
        }

        // ── Finance BI / Budgets / Cost Centers / Custom Report / Reports ────
        // These use compound route name prefixes (finance.bi.*, finance.budgets.*, etc.)
        // and must be mapped BEFORE the generic module split below.
        if (str_starts_with($routeName, 'finance.bi.')) {
            $a = explode('.', $routeName)[2] ?? 'dashboard';
            return in_array($a, ['store', 'create']) ? 'finance.bi.view' : 'finance.bi.view';
        }
        if (str_starts_with($routeName, 'finance.budgets.')) {
            $a = explode('.', $routeName)[2] ?? 'index';
            $writeActions = ['store', 'create', 'update', 'edit', 'destroy', 'activate'];
            return in_array($a, $writeActions) ? 'finance.budget.create' : 'finance.budget.view';
        }
        if (str_starts_with($routeName, 'finance.cost_centers.')) {
            $a = explode('.', $routeName)[2] ?? 'index';
            $writeActions = ['store', 'create', 'update', 'edit', 'destroy'];
            return in_array($a, $writeActions) ? 'finance.cost_center.create' : 'finance.cost_center.view';
        }
        if (str_starts_with($routeName, 'finance.custom_report.')) {
            $a = explode('.', $routeName)[2] ?? 'builder';
            return $a === 'generate' ? 'finance.custom_report.create' : 'finance.custom_report.view';
        }
        if (str_starts_with($routeName, 'finance.reports.')) {
            $a = explode('.', $routeName)[2] ?? 'index';
            $writeActions = ['store', 'create', 'update', 'edit', 'destroy'];
            return in_array($a, $writeActions) ? 'finance.reports.create' : 'finance.reports.view';
        }
        if (str_starts_with($routeName, 'finance.kpi.')) {
            return 'finance.kpi.view';
        }

        // ── Financial Balance Routes ─────────────────────────────────────────
        if (str_starts_with($routeName, 'patient.balance.')) {
            return 'patient_balance.view';
        }
        if (str_starts_with($routeName, 'vendor.balance.')) {
            return 'vendor_balance.view';
        }
        if (str_starts_with($routeName, 'employee.balance.')) {
            return 'employee_balance.view';
        }

        // ── Nursing MAR Routes ──────────────────────────────────────────────
        if (str_starts_with($routeName, 'nursing_mar.')) {
            return match ($routeName) {
                'nursing_mar.index', 'nursing_mar.patient', 'nursing_mar.print' => 'nursing_mar.view',
                'nursing_mar.schedule.create', 'nursing_mar.schedule.store'     => 'nursing_mar.schedule',
                'nursing_mar.schedule.discontinue'                              => 'nursing_mar.discontinue',
                'nursing_mar.administer'                                        => 'nursing_mar.administer',
                'nursing_mar.history'                                           => 'nursing_mar.history',
                default                                                         => 'nursing_mar.view',
            };
        }

        // ── Doctor Private Report (Permission-governed: Level 1 + Level 2) ──
        if ($routeName === 'doctor.my_report.export') {
            return 'doctor_my_report.export';
        }
        if ($routeName === 'doctor.my_report') {
            return 'doctor_my_report.view';
        }

        // ── Doctor Analytics (hyphenated route prefix → underscored permission slugs) ──
        if (str_starts_with($routeName, 'doctor-analytics.')) {
            return match ($routeName) {
                'doctor-analytics.export' => 'doctor_analytics.export',
                default                   => 'doctor_analytics.view',
            };
        }

        // ── Customer Subscription Routes ────────────────────────────────────
        if ($routeName === 'subscriptions.my') {
            return null; // Handled directly in MySubscriptionController based on linked customer / permission
        }
        if (str_starts_with($routeName, 'discounts.')) {
            return match ($routeName) {
                'discounts.requests.index'   => 'discounts.view_requests',
                'discounts.requests.store'   => 'discounts.create_request',
                'discounts.requests.approve' => 'discounts.approve_request',
                'discounts.requests.reject'  => 'discounts.reject_request',
                'discounts.requests.correct' => 'discounts.correct_approved',
                'discounts.limits.index',
                'discounts.limits.save',
                'discounts.limits.update',
                'discounts.limits.destroy'   => 'discount.manage_limits',
                default                      => 'discounts.view_requests',
            };
        }
        if (str_starts_with($routeName, 'insurance.')) {
            return match ($routeName) {
                'insurance.index', 'insurance.patient.show' => 'insurance.view',
                'insurance.claims.adjudicate'               => 'insurance.claims.adjudicate',
                'insurance.claims.resolve_dispute'          => 'insurance.claims.resolve_dispute',
                'insurance.claims.remittance'               => 'insurance.claims.remittance',
                'insurance.cards.index'                     => 'insurance.cards.view',
                'insurance.cards.store'                     => 'insurance.cards.create',
                'insurance.cards.update'                    => 'insurance.cards.edit',
                'insurance.cards.destroy'                   => 'insurance.cards.delete',
                'insurance.plans.index'                     => 'insurance.plans.view',
                'insurance.plans.store'                     => 'insurance.plans.create',
                'insurance.plans.update'                    => 'insurance.plans.edit',
                'insurance.plans.destroy'                   => 'insurance.plans.delete',
                'insurance.providers.index'                 => 'insurance.providers.view',
                'insurance.providers.store'                 => 'insurance.providers.create',
                'insurance.providers.update'                => 'insurance.providers.edit',
                'insurance.providers.destroy'               => 'insurance.providers.delete',
                'insurance.organizations.index'             => 'insurance.organizations.view',
                'insurance.organizations.store'             => 'insurance.organizations.create',
                'insurance.organizations.update'            => 'insurance.organizations.edit',
                'insurance.organizations.destroy'           => 'insurance.organizations.delete',
                default                                     => 'insurance.view',
            };
        }
        if (str_starts_with($routeName, 'subscriptions.')) {
            return match ($routeName) {
                'subscriptions.plans.index', 'subscriptions.plans.create', 'subscriptions.plans.store',
                'subscriptions.plans.edit', 'subscriptions.plans.update', 'subscriptions.plans.toggle',
                'subscriptions.plans.destroy' => 'subscriptions.plans.manage',

                'subscriptions.customers.create', 'subscriptions.customers.store' => 'subscriptions.customers.create',
                'subscriptions.customers.edit', 'subscriptions.customers.update'   => 'subscriptions.customers.edit',
                'subscriptions.customers.destroy'                                 => 'subscriptions.customers.delete',
                'subscriptions.customers.index', 'subscriptions.customers.show'   => 'subscriptions.customers.view',

                'subscriptions.assign', 'subscriptions.assign.store' => 'subscriptions.assign',
                'subscriptions.renew', 'subscriptions.renew.store'   => 'subscriptions.renew',
                'subscriptions.suspend'                              => 'subscriptions.suspend',
                'subscriptions.history'                              => 'subscriptions.customers.view',
                'subscriptions.edit', 'subscriptions.update'         => 'subscriptions.edit',
                'subscriptions.destroy'                              => 'subscriptions.delete',

                'subscriptions.payments.create', 'subscriptions.payments.store' => 'subscriptions.payments.create',
                'subscriptions.payments.edit', 'subscriptions.payments.update'  => 'subscriptions.payments.edit',
                'subscriptions.payments.destroy'                                => 'subscriptions.payments.delete',
                'subscriptions.payments.index', 'subscriptions.payments.show'   => 'subscriptions.payments.view',

                default => 'subscriptions.customers.view',
            };
        }

        if (str_starts_with($routeName, 'erp.coa.')) {
            return match ($routeName) {
                'erp.coa.create', 'erp.coa.store'                      => 'erp.create',
                'erp.coa.edit', 'erp.coa.update', 'erp.coa.reactivate' => 'erp.edit',
                'erp.coa.destroy'                                      => 'erp.delete',
                default                                                => 'erp.view',
            };
        }

        if (str_starts_with($routeName, 'erp.')) {
            $erpAction = explode('.', $routeName)[2] ?? 'index';
            return match ($erpAction) {
                'create', 'store'                   => 'erp.create',
                'edit', 'update', 'toggle-period'   => 'erp.edit',
                'destroy'                           => 'erp.delete',
                default                             => 'erp.view',
            };
        }

        // ── Patient Files ───────────────────────────────────────────────────
        if (str_starts_with($routeName, 'patient_files.')) {
            return 'patients.view';
        }

        // ── Lab Test Categories (sub-resource of Master Lab Tests) ──────────
        if (str_starts_with($routeName, 'lab_test_categories.')) {
            return match ($routeName) {
                'lab_test_categories.store', 'lab_test_categories.storeAjax' => 'lab_tests.create',
                'lab_test_categories.update', 'lab_test_categories.toggle'   => 'lab_tests.edit',
                'lab_test_categories.destroy'                                => 'lab_tests.delete',
                default                                                      => 'lab_tests.view',
            };
        }

        // ── Lab Tests Components & Sections ─────────────────────────────────
        if (str_starts_with($routeName, 'lab_tests.components.') || str_starts_with($routeName, 'lab_tests.sections.')) {
            $subAction = explode('.', $routeName)[2] ?? 'index';
            return match ($subAction) {
                'store'                      => 'lab_tests.create',
                'update', 'toggle', 'reorder'=> 'lab_tests.edit',
                'destroy'                    => 'lab_tests.delete',
                default                      => 'lab_tests.view',
            };
        }

        // ── Payroll Payment Transactions ────────────────────────────────────
        if (str_starts_with($routeName, 'payroll-payments.')) {
            return match ($routeName) {
                'payroll-payments.destroy' => 'payroll.delete',
                default                    => 'payroll.edit',
            };
        }

        // ── Nested Bill Payments & Account Transactions & Pharmacy Payments ─
        if (str_starts_with($routeName, 'bills.payments.')) {
            return match ($routeName) {
                'bills.payments.destroy' => 'billing.delete',
                default                  => 'billing.edit',
            };
        }
        if (str_starts_with($routeName, 'accounts.transactions.')) {
            return match ($routeName) {
                'accounts.transactions.show'                    => 'accounts.view',
                'accounts.transactions.destroy'                 => 'accounts.delete',
                default                                         => 'accounts.edit',
            };
        }
        if (str_starts_with($routeName, 'pharmacy_sales.payment.')) {
            return match ($routeName) {
                'pharmacy_sales.payment.destroy' => 'pharmacy_sales.delete',
                default                          => 'pharmacy_sales.edit',
            };
        }

        // ── Explicit multi-segment / custom-verb action routes ──────────────
        $explicitRoutes = [
            'accounts.processDeposit'            => 'accounts.create',
            'accounts.processWithdraw'           => 'accounts.create',
            'accounts.processTransfer'           => 'accounts.edit',
            'lab_reports.storeResults'           => 'lab_reports.result',
            'lab_reports.release'                => 'lab_reports.approve',
            'lab_tests.toggle'                   => 'lab_tests.edit',
            'radiology.storeResult'              => 'radiology.result',
            'radiology.release'                  => 'radiology.approve',
            'admissions.addNote'                 => 'admissions.edit',
            'emergency.convertAdmission'         => 'emergency.edit',
            'emergency.convertAppointment'       => 'emergency.edit',
            'nursing.vitals.store'               => 'nursing.create',
            'nursing.notes.store'                => 'nursing.create',
            'referrals.accept'                   => 'referrals.edit',
            'vendors.import'                     => 'procurement.create',
            'vendors.update_opening_balance'     => 'procurement.edit',
            'purchase-requisitions.submit'       => 'procurement.edit',
            'purchase-requisitions.convert-to-po'=> 'procurement.create',
            'medicines.import'                   => 'medicines.create',
            'staff.import'                       => 'staff.create',
            'patients.import'                    => 'patients.create',
            'units.toggle'                       => 'units.edit',
            'designations.toggleStatus'          => 'designations.edit',
            'leave_types.toggle'                 => 'leave_types.edit',
            'shifts.assignStaff'                 => 'shifts.edit',
            'shifts.removeStaff'                 => 'shifts.edit',
            'attendance.markBulk'                => 'hrm.create',
            'attendance.import.index'            => 'attendance_import.view',
            'attendance.import.preview'          => 'attendance_import.create',
            'attendance.import.confirm'          => 'attendance_import.create',
            'attendance_devices.toggleStatus'    => 'attendance_devices.edit',
            'staff_device_mappings.toggleStatus' => 'staff_device_mappings.edit',
            'assets.items.assign'                => 'assets.assign',
            'assets.items.return'                => 'assets.assign',
            'assets.items.depreciate'            => 'assets.edit',
            'assets.items.dispose'               => 'assets.dispose',
            'assets.items.dispose.form'          => 'assets.dispose',
            'assets.maintenances.status'         => 'assets.maintenance',
        ];
        if (isset($explicitRoutes[$routeName])) {
            return $explicitRoutes[$routeName];
        }

        // ── Pharmacy Returns ────────────────────────────────────────────────
        if (str_starts_with($routeName, 'pharmacy_returns.')) {
            return match ($routeName) {
                'pharmacy_returns.create', 'pharmacy_returns.store', 'pharmacy_returns.items_for_sale' => 'pharmacy_sales.return',
                'pharmacy_returns.print'   => 'pharmacy_sales.print',
                'pharmacy_returns.edit', 'pharmacy_returns.update' => 'pharmacy_sales.edit',
                'pharmacy_returns.destroy' => 'pharmacy_sales.delete',
                default                    => 'pharmacy_sales.view',
            };
        }

        $parts = explode('.', $routeName);
        if (count($parts) < 2) return null;

        $module = $parts[0];
        $action = $parts[1];

        // Map actions to CRUD verbs
        $actionMap = [
            'index'            => 'view',
            'show'             => 'view',
            'create'           => 'create',
            'store'            => 'create',
            'quick_store'      => 'create',
            'storeAjax'        => 'create',
            'ajax'             => 'create',
            'edit'             => 'edit',
            'update'           => 'edit',
            'destroy'          => 'delete',
            'markPaid'         => 'approve',
            'pay'              => 'approve',
            'discharge'        => 'approve',
            'processDischarge' => 'approve',
            'dispense'         => 'approve',
            'cancel'           => 'approve',
            'updateStatus'     => 'approve',
            'approve'          => 'approve',
            'reject'           => 'approve',
            'issue'            => 'approve',
            'complete'         => 'approve',
            'collect_payment'  => 'collect_payment',
        ];

        $mappedAction = $actionMap[$action] ?? 'view';

        // Map specific route prefixes to permission module names.
        // Key: first segment of the route name.
        // Value: the permission module prefix used in the DB.
        $moduleMap = [
            // Core
            'bills'                 => 'billing',
            // Doctors -> staff
            'doctors'               => 'staff',
            // HRM (each sub-module enforces its own dedicated permissions: advances.*, leaves.*, etc.)
            'attendance'            => 'hrm',
            // Finance (generic — only reached if finance.bi.* etc. didn't match above)
            'finance'               => 'finance_reports',
            // Procurement
            'vendors'               => 'procurement',
            'purchase_orders'       => 'procurement',
            'purchase_invoices'     => 'procurement',
            'vendor_payments'       => 'procurement',
            'purchase-requisitions' => 'procurement',
            'goods-receipts'        => 'procurement',
            'procurement'           => 'procurement',
            // Supplier Returns — route prefix uses hyphens; DB slugs use underscores
            'supplier-returns'      => 'supplier_returns',
            // Administration
            'users'                 => 'user_management',
            // Medical reports
            'reports'               => 'medical_reports',
            // Ambulance sub-resources -> ambulance
            'ambulances'              => 'ambulance',
            'ambulance_drivers'       => 'ambulance',
            'ambulance_requests'      => 'ambulance',
            'ambulance_maintenances'  => 'ambulance',
            'ambulance_fuel_logs'     => 'ambulance',
            // Blood Bank sub-resources -> blood_bank
            'blood_donors'            => 'blood_bank',
            'blood_donations'         => 'blood_bank',
            'blood_requests'          => 'blood_bank',
            'blood_transfers'         => 'blood_bank',
            // ── INVENTORY & WAREHOUSE ────────────────────────────────────────
            // Route names: inv.dashboard, inv.warehouses.*, inv.items.*, etc.
            // Permission slugs: inventory.view, inventory.manage_warehouses, etc.
            'inv'                   => 'inventory',
        ];

        $mappedModule = $moduleMap[$module] ?? $module;

        // ── 3-segment routes: module.submodule.action ────────────────────────
        // For routes like inv.categories.store, inv.items.update, assets.items.store,
        // the CRUD verb is in parts[2], not parts[1].
        // parts[1] is the sub-resource name (categories, items, warehouses, etc.)
        if ($mappedModule === 'inventory' && count($parts) >= 3) {
            $subAction = $parts[2];

            // Warehouse management needs a stricter permission for write operations
            if ($parts[1] === 'warehouses') {
                if (in_array($subAction, ['store', 'update', 'destroy', 'create', 'edit'])) {
                    return 'inventory.manage_warehouses';
                }
                return 'inventory.view';
            }

            // Stock requests workflow mappings
            if ($parts[1] === 'requests') {
                if (in_array($subAction, ['approve', 'reject'])) {
                    return 'inventory.approve_requests';
                }
                if ($subAction === 'issue') {
                    return 'inventory.issue_stock';
                }
            }

            // Stock transfers workflow mappings
            if ($parts[1] === 'transfers') {
                if (in_array($subAction, ['approve', 'complete', 'cancel'])) {
                    return 'inventory.transfer';
                }
            }

            // Stock adjustments and opening stock
            if ($parts[1] === 'stock' && in_array($subAction, ['adjust', 'opening'])) {
                return 'inventory.adjust_stock';
            }

            // All other inventory sub-resources use the standard action map
            $crudVerb = $actionMap[$subAction] ?? 'view';
            return "inventory.$crudVerb";
        }

        // assets.items.*, assets.transfers.*, assets.maintenances.* etc.
        if ($mappedModule === 'assets' && count($parts) >= 3) {
            $subAction = $parts[2];
            $crudVerb = $actionMap[$subAction] ?? 'view';
            // assets.reports module maps to 'assets.reports' permission
            if ($parts[1] === 'reports') {
                return 'assets.reports';
            }
            return "assets.$crudVerb";
        }

        // ── Maternity 3-segment routes (maternity.mothers.*, maternity.anc.*, maternity.partograph.*, etc.)
        if ($mappedModule === 'maternity' && count($parts) >= 3) {
            $subAction = $parts[2];
            $crudVerb = $actionMap[$subAction] ?? 'view';
            if ($parts[1] === 'anc') return $crudVerb === 'view' ? 'maternity.anc' : "maternity.$crudVerb";
            if ($parts[1] === 'deliveries') return $crudVerb === 'view' ? 'maternity.delivery' : "maternity.$crudVerb";
            if ($parts[1] === 'partograph') return $crudVerb === 'view' ? 'maternity.delivery' : "maternity.$crudVerb";
            if ($parts[1] === 'newborns') return $crudVerb === 'view' ? 'maternity.newborn' : "maternity.$crudVerb";
            if ($parts[1] === 'reports') return 'maternity.reports';
            return "maternity.$crudVerb";
        }

        if ($mappedModule === 'radiology' && $action === 'updateStatus') {
            return 'radiology.edit';
        }

        // ── Supplier Returns ─────────────────────────────────────────────────
        // DB only has supplier_returns.view and supplier_returns.manage.
        // Map all write/management actions to .manage, reads to .view.
        if ($mappedModule === 'supplier_returns') {
            $manageActions = ['create', 'edit', 'delete', 'approve'];
            return in_array($mappedAction, $manageActions)
                ? 'supplier_returns.manage'
                : 'supplier_returns.view';
        }

        return "$mappedModule.$mappedAction";
    }
}
