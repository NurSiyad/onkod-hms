<?php

namespace App\Services;

use App\Models\Permission;

/**
 * PermissionHierarchyService
 *
 * LEVEL 2 — Hierarchical Role Permissions Mapping
 *
 * Single source of truth for mapping database permissions (Level 2)
 * into the exact parent Sidebar Groups (Level 1) and their individual
 * submenu items.
 *
 * Enforces strict hierarchy:
 *   Level 1: Sidebar Group
 *      ↓
 *   Level 2: Submenu Item & Permissions
 *      ↓
 *   Level 3: Action Controls
 */
class PermissionHierarchyService
{
    /**
     * Definition of the three-level hierarchy.
     * Maps each Sidebar Group to its individual submenu items, icons, and permission slug patterns.
     *
     * @return array<string, array{icon: string, items: array<string, array{icon: string, prefixes?: string[], exact?: string[]}>}>
     */
    public static function definition(): array
    {
        return [
            'Patient Management' => [
                'icon' => 'fa-hospital-user',
                'items' => [
                    'Patients' => [
                        'icon' => 'fa-user-injured',
                        'prefixes' => ['patients.'],
                        'exact' => ['view_patients'],
                    ],
                    'Patient Balance' => [
                        'icon' => 'fa-scale-balanced',
                        'prefixes' => ['patient_balance.'],
                    ],
                    'Medical Report' => [
                        'icon' => 'fa-file-medical',
                        'prefixes' => ['medical_reports.'],
                    ],
                ],
            ],

            'Appointments & Queue' => [
                'icon' => 'fa-calendar-check',
                'items' => [
                    'Appointments' => [
                        'icon' => 'fa-calendar-days',
                        'prefixes' => ['appointments.'],
                    ],
                    'Today\'s Queue' => [
                        'icon' => 'fa-users-line',
                        'prefixes' => ['queue.'],
                    ],
                ],
            ],

            'Finance' => [
                'icon' => 'fa-coins',
                'items' => [
                    'Billing' => [
                        'icon' => 'fa-file-invoice-dollar',
                        'prefixes' => ['billing.'],
                    ],
                    'Discount Approvals' => [
                        'icon' => 'fa-tags',
                        'exact' => [
                            'discounts.view_requests',
                            'discounts.create_request',
                            'discounts.approve_request',
                            'discounts.reject_request',
                            'discounts.correct_approved',
                        ],
                    ],
                    'Discount Limits' => [
                        'icon' => 'fa-sliders',
                        'exact' => ['discount.manage_limits'],
                    ],
                    'Finance Audit Logs' => [
                        'icon' => 'fa-file-shield',
                        'prefixes' => ['audit_logs.'],
                    ],
                    'Financial Accounts' => [
                        'icon' => 'fa-building-columns',
                        'prefixes' => ['accounts.'],
                    ],
                    'Expense' => [
                        'icon' => 'fa-money-bill-wave',
                        'prefixes' => ['expenses.'],
                    ],
                ],
            ],

            'Insurance Management' => [
                'icon' => 'fa-shield-halved',
                'items' => [
                    'Insurance Claims & Dashboard' => [
                        'icon' => 'fa-chart-pie',
                        'exact' => [
                            'insurance.view',
                            'insurance.claims.adjudicate',
                            'insurance.claims.resolve_dispute',
                            'insurance.claims.remittance',
                        ],
                    ],
                    'Patient Insurance Cards' => [
                        'icon' => 'fa-id-card',
                        'prefixes' => ['insurance.cards.'],
                    ],
                    'Insurance Coverage Plans' => [
                        'icon' => 'fa-file-contract',
                        'prefixes' => ['insurance.plans.'],
                    ],
                    'Insurance Providers' => [
                        'icon' => 'fa-building-shield',
                        'prefixes' => ['insurance.providers.'],
                    ],
                    'Employer Organizations' => [
                        'icon' => 'fa-building',
                        'prefixes' => ['insurance.organizations.'],
                    ],
                ],
            ],

            'Pharmacy' => [
                'icon' => 'fa-prescription-bottle-medical',
                'items' => [
                    'Medicines' => [
                        'icon' => 'fa-pills',
                        'prefixes' => ['medicines.'],
                    ],
                    'Medicine Units' => [
                        'icon' => 'fa-boxes-stacked',
                        'prefixes' => ['units.'],
                    ],
                    'Pharmacy POS' => [
                        'icon' => 'fa-cash-register',
                        'prefixes' => ['pharmacy_sales.'],
                        'exact' => ['create_pharmacy_sales'],
                    ],
                    'Prescriptions' => [
                        'icon' => 'fa-receipt',
                        'prefixes' => ['prescriptions.'],
                    ],
                ],
            ],

            'Medical Modules' => [
                'icon' => 'fa-stethoscope',
                'items' => [
                    'Emergency Dept' => [
                        'icon' => 'fa-truck-medical',
                        'prefixes' => ['emergency.'],
                    ],
                    'IPD Admissions' => [
                        'icon' => 'fa-bed-pulse',
                        'prefixes' => ['admissions.'],
                    ],
                    'Nursing Station' => [
                        'icon' => 'fa-user-nurse',
                        'prefixes' => ['nursing.'],
                    ],
                    'Medication Sheet (MAR)' => [
                        'icon' => 'fa-clipboard-check',
                        'prefixes' => ['nursing_mar.'],
                    ],
                    'Wards & Beds' => [
                        'icon' => 'fa-bed',
                        'prefixes' => ['wards.', 'beds.'],
                    ],
                    'Radiology' => [
                        'icon' => 'fa-x-ray',
                        'prefixes' => ['radiology.'],
                    ],
                    'Operation Theatre' => [
                        'icon' => 'fa-heart-pulse',
                        'prefixes' => ['operations.'],
                    ],
                    'Lab Reports' => [
                        'icon' => 'fa-vial-circle-check',
                        'prefixes' => ['lab_reports.'],
                    ],
                    'Master Lab Tests' => [
                        'icon' => 'fa-flask-vial',
                        'prefixes' => ['lab_tests.'],
                    ],
                    'Referrals' => [
                        'icon' => 'fa-share-nodes',
                        'prefixes' => ['referrals.'],
                    ],
                    'Blood Bank' => [
                        'icon' => 'fa-droplet',
                        'prefixes' => ['blood_bank.'],
                    ],
                    'Ambulance' => [
                        'icon' => 'fa-truck-medical',
                        'prefixes' => ['ambulance.'],
                    ],
                ],
            ],

            'Maternal & Child' => [
                'icon' => 'fa-baby',
                'items' => [
                    'Maternal & Child Care' => [
                        'icon' => 'fa-person-breastfeeding',
                        'prefixes' => ['maternity.'],
                    ],
                ],
            ],

            'Staff Management' => [
                'icon' => 'fa-users-gear',
                'items' => [
                    'Staff Members' => [
                        'icon' => 'fa-user-doctor',
                        'prefixes' => ['staff.'],
                    ],
                    'Designations' => [
                        'icon' => 'fa-id-badge',
                        'prefixes' => ['designations.'],
                    ],
                    'Departments' => [
                        'icon' => 'fa-sitemap',
                        'prefixes' => ['departments.'],
                    ],
                    'Employee Balance' => [
                        'icon' => 'fa-wallet',
                        'prefixes' => ['employee_balance.'],
                    ],
                ],
            ],

            'Human Resource Management' => [
                'icon' => 'fa-user-tie',
                'items' => [
                    'HR Dashboard & General' => [
                        'icon' => 'fa-gauge-high',
                        'prefixes' => ['hrm.'],
                    ],
                    'Attendance Devices' => [
                        'icon' => 'fa-fingerprint',
                        'prefixes' => ['attendance_devices.'],
                    ],
                    'Device Mappings' => [
                        'icon' => 'fa-link',
                        'prefixes' => ['staff_device_mappings.'],
                    ],
                    'Import Device Data' => [
                        'icon' => 'fa-file-import',
                        'prefixes' => ['attendance_import.'],
                    ],
                    'Leaves' => [
                        'icon' => 'fa-calendar-minus',
                        'prefixes' => ['leaves.'],
                    ],
                    'Leave Types' => [
                        'icon' => 'fa-tag',
                        'prefixes' => ['leave_types.'],
                    ],
                    'Payroll' => [
                        'icon' => 'fa-money-check-dollar',
                        'prefixes' => ['payroll.'],
                    ],
                    'Salary Advances' => [
                        'icon' => 'fa-hand-holding-dollar',
                        'prefixes' => ['advances.'],
                    ],
                    'Shifts' => [
                        'icon' => 'fa-clock',
                        'prefixes' => ['shifts.'],
                    ],
                ],
            ],

            'Vendors & Procurement' => [
                'icon' => 'fa-cart-shopping',
                'items' => [
                    'Vendors & Purchasing' => [
                        'icon' => 'fa-truck-fast',
                        'prefixes' => ['procurement.'],
                    ],
                    'Supplier Returns' => [
                        'icon' => 'fa-rotate-left',
                        'prefixes' => ['supplier_returns.'],
                    ],
                    'Vendor Balance' => [
                        'icon' => 'fa-scale-unbalanced',
                        'prefixes' => ['vendor_balance.'],
                    ],
                ],
            ],

            'Doctor Analytics' => [
                'icon' => 'fa-chart-line',
                'items' => [
                    // Child 1: /doctor-analytics — admin-facing all-doctor analytics
                    'Performance & Revenue' => [
                        'icon'  => 'fa-chart-pie',
                        'exact' => [
                            'doctor_analytics.view',
                            'doctor_analytics.export',
                            'doctor_analytics.print',
                        ],
                    ],
                    // Child 2: /doctor/my-report — private per-doctor performance report
                    'My Performance & Financials' => [
                        'icon'  => 'fa-file-invoice-dollar',
                        'exact' => [
                            'doctor_my_report.view',
                            'doctor_my_report.export',
                        ],
                    ],
                ],
            ],

            'Finance Reports' => [
                'icon' => 'fa-chart-column',
                'items' => [
                    'Finance Reports' => [
                        'icon' => 'fa-chart-area',
                        'prefixes' => ['finance_reports.'],
                    ],
                ],
            ],

            'ERP Finance' => [
                'icon' => 'fa-calculator',
                'items' => [
                    'General Ledger & Accounts' => [
                        'icon' => 'fa-book-journal-whills',
                        'prefixes' => ['erp.'],
                    ],
                    'Report Builder' => [
                        'icon' => 'fa-cubes-stacked',
                        'prefixes' => ['finance.custom_report.'],
                    ],
                ],
            ],

            'Financial BI & Reports' => [
                'icon' => 'fa-chart-pie',
                'items' => [
                    'Business Intelligence & KPI' => [
                        'icon' => 'fa-chart-simple',
                        'prefixes' => ['finance.bi.', 'finance.kpi.'],
                    ],
                    'Financial Reports' => [
                        'icon' => 'fa-file-contract',
                        'prefixes' => ['finance.reports.'],
                    ],
                    'Budgets' => [
                        'icon' => 'fa-wallet',
                        'prefixes' => ['finance.budget.'],
                    ],
                    'Cost Centers' => [
                        'icon' => 'fa-bullseye',
                        'prefixes' => ['finance.cost_center.'],
                    ],
                ],
            ],

            'Fixed Assets ERP' => [
                'icon' => 'fa-truck-ramp-box',
                'items' => [
                    'Fixed Assets Register & Maintenance' => [
                        'icon' => 'fa-dolly',
                        'prefixes' => ['assets.'],
                    ],
                ],
            ],

            'Inventory & Warehouse' => [
                'icon' => 'fa-warehouse',
                'items' => [
                    'Inventory & Warehouses' => [
                        'icon' => 'fa-boxes-stacked',
                        'prefixes' => ['inventory.'],
                    ],
                ],
            ],

            'Administration' => [
                'icon' => 'fa-gears',
                'items' => [
                    'User Management' => [
                        'icon' => 'fa-users',
                        'prefixes' => ['user_management.'],
                    ],
                    'System Settings' => [
                        'icon' => 'fa-sliders',
                        'prefixes' => ['settings.'],
                    ],
                ],
            ],

            'Root Administrator' => [
                'icon' => 'fa-shield-halved',
                'items' => [
                    'RA Dashboard' => [
                        'icon' => 'fa-gauge-high',
                        'prefixes' => ['ra.dashboard.'],
                    ],
                    'RA User Management' => [
                        'icon' => 'fa-users-gear',
                        'prefixes' => ['ra.user_management.'],
                    ],
                    'RA Role Management' => [
                        'icon' => 'fa-shield-halved',
                        'prefixes' => ['ra.role_management.'],
                    ],
                    'RA Radiology Services' => [
                        'icon' => 'fa-x-ray',
                        'prefixes' => ['ra.radiology.'],
                    ],
                    'RA System Settings' => [
                        'icon' => 'fa-gears',
                        'prefixes' => ['ra.system_settings.'],
                    ],
                    'RA Sessions & Security' => [
                        'icon' => 'fa-users-line',
                        'prefixes' => ['ra.sessions.'],
                    ],
                    'RA Audit Logs' => [
                        'icon' => 'fa-scroll',
                        'prefixes' => ['ra.audit_logs.'],
                    ],
                    'RA Backup & Restore' => [
                        'icon' => 'fa-database',
                        'prefixes' => ['ra.backups.'],
                    ],
                    'RA Hospital Settings' => [
                        'icon' => 'fa-hospital',
                        'prefixes' => ['ra.hospital_settings.'],
                    ],
                    'RA Footer Settings' => [
                        'icon' => 'fa-shoe-prints',
                        'prefixes' => ['ra.footer_settings.'],
                    ],
                ],
            ],

            'Subscription Management' => [
                'icon' => 'fa-id-card-clip',
                'items' => [
                    'Subscription Customers' => [
                        'icon'     => 'fa-building-user',
                        'prefixes' => ['subscriptions.customers.'],
                    ],
                    'Subscription Plans' => [
                        'icon'     => 'fa-layer-group',
                        'prefixes' => ['subscriptions.plans.'],
                    ],
                    'Subscription Lifecycle' => [
                        'icon'     => 'fa-rotate',
                        'prefixes' => ['subscriptions.assign', 'subscriptions.renew', 'subscriptions.suspend', 'subscriptions.edit', 'subscriptions.delete'],
                    ],
                    'Subscription Payments' => [
                        'icon'     => 'fa-receipt',
                        'prefixes' => ['subscriptions.payments.'],
                    ],
                    'My Subscription (Customer)' => [
                        'icon'  => 'fa-id-card',
                        'exact' => ['subscriptions.my_subscription'],
                    ],
                ],
            ],

            'Sidebar Navigation' => [
                'icon' => 'fa-bars',
                'items' => [
                    'User Profile Footer' => [
                        'icon'     => 'fa-circle-user',
                        'prefixes' => ['sidebar.'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Get the populated hierarchy tree with loaded Permission models and grant counts.
     *
     * @param array<int>|null $rolePermissionIds
     * @return array<string, array{icon: string, group_total: int, group_granted: int, items: array<string, array{icon: string, total: int, granted: int, permissions: \Illuminate\Support\Collection<int, Permission>}>}>
     */
    public static function getTree(?array $rolePermissionIds = null): array
    {
        $rolePermissionIds = $rolePermissionIds ?? [];
        $allPermissions = Permission::orderBy('action')->orderBy('slug')->get();
        $def = static::definition();
        $result = [];

        foreach ($def as $groupName => $groupData) {
            $groupTotal = 0;
            $groupGranted = 0;
            $itemsData = [];

            foreach ($groupData['items'] as $itemName => $itemCriteria) {
                $exact = $itemCriteria['exact'] ?? [];
                $prefixes = $itemCriteria['prefixes'] ?? [];

                $perms = $allPermissions->filter(function($p) use ($exact, $prefixes) {
                    if (in_array($p->slug, $exact)) {
                        return true;
                    }
                    foreach ($prefixes as $pfx) {
                        if (str_starts_with($p->slug, $pfx)) {
                            return true;
                        }
                    }
                    return false;
                })->values();

                $total = $perms->count();
                $granted = $perms->filter(fn($p) => in_array($p->id, $rolePermissionIds))->count();

                $groupTotal += $total;
                $groupGranted += $granted;

                $itemsData[$itemName] = [
                    'icon'        => $itemCriteria['icon'] ?? 'fa-cube',
                    'total'       => $total,
                    'granted'     => $granted,
                    'permissions' => $perms,
                ];
            }

            $result[$groupName] = [
                'icon'          => $groupData['icon'] ?? 'fa-folder',
                'group_total'   => $groupTotal,
                'group_granted' => $groupGranted,
                'items'         => $itemsData,
            ];
        }

        return $result;
    }

    /**
     * Mapping from submenu item name to its Level 1 sidebar menu key(s).
     *
     * @return array<string, array<string>>
     */
    public static function itemToSidebarMenusMap(): array
    {
        return [
            'Patients' => ['patients'],
            'Patient Balance' => ['patient_balance'],
            'Medical Report' => ['medical_reports'],
            'Appointments' => ['appointments'],
            "Today's Queue" => ['today_queue'],
            'Billing' => ['billing'],
            'Discount Approvals' => ['discount_requests'],
            'Discount Limits' => ['discount_limits'],
            'Finance Audit Logs' => ['audit_logs', 'system_audit_logs', 'ra_audit_logs'],
            'Financial Accounts' => ['accounts'],
            'Expense' => ['expenses'],
            'Insurance Claims & Dashboard' => ['insurance_dashboard'],
            'Patient Insurance Cards' => ['insurance_cards'],
            'Insurance Coverage Plans' => ['insurance_plans'],
            'Insurance Providers' => ['insurance_providers'],
            'Employer Organizations' => ['insurance_organizations'],
            'Medicines' => ['medicines', 'pharmacy'],
            'Medicine Units' => ['units', 'pharmacy'],
            'Pharmacy POS' => ['pharmacy_sales', 'pharmacy_returns', 'pharmacy'],
            'Prescriptions' => ['prescriptions', 'pharmacy'],
            'Emergency Dept' => ['emergency'],
            'IPD Admissions' => ['admissions'],
            'Nursing Station' => ['nursing'],
            'Medication Sheet (MAR)' => ['nursing_mar'],
            'Wards & Beds' => ['wards_beds'],
            'Radiology' => ['radiology', 'ra_radiology'],
            'Operation Theatre' => ['operations'],
            'Lab Reports' => ['lab_reports'],
            'Master Lab Tests' => ['lab_tests'],
            'Referrals' => ['referrals'],
            'Blood Bank' => ['blood_bank'],
            'Ambulance' => ['ambulance'],
            'Maternal & Child Care' => ['maternity_dashboard', 'maternity_mothers', 'maternity_anc', 'maternity_partograph', 'maternity_deliveries', 'maternity_newborns', 'maternity_reports'],
            'Staff Members' => ['staff'],
            'Designations' => ['designations'],
            'Departments' => ['departments'],
            'Employee Balance' => ['employee_balance'],
            'HR Dashboard & General' => ['hrm_dashboard', 'attendance', 'hrm_reports_attendance', 'hrm_reports_payroll', 'hrm_reports_leaves'],
            'Attendance Devices' => ['attendance_devices'],
            'Device Mappings' => ['staff_device_mappings'],
            'Import Device Data' => ['attendance_import'],
            'Leaves' => ['leaves'],
            'Leave Types' => ['leave_types'],
            'Payroll' => ['payroll'],
            'Salary Advances' => ['advances'],
            'Shifts' => ['shifts'],
            'Vendors & Purchasing' => ['procurement_dashboard', 'vendors_list', 'purchase_requisitions', 'purchase_orders', 'goods_receipts', 'purchase_invoices', 'vendor_payments', 'procurement_balances', 'procurement_purchases'],
            'Supplier Returns' => ['supplier_returns'],
            'Vendor Balance' => ['vendor_balance'],
            'Performance & Revenue'       => ['doctor_analytics'],
            'My Performance & Financials'  => ['doctor_my_report'],
            'Finance Reports' => ['finance_dashboard', 'finance_income', 'finance_expense', 'finance_profit_loss', 'finance_cash_flow', 'finance_daily_collection', 'finance_outstanding_bills', 'finance_opd_revenue', 'finance_ipd_revenue', 'finance_pharmacy_revenue'],
            'General Ledger & Accounts' => ['erp_coa', 'erp_groups', 'erp_periods', 'erp_journal', 'erp_ledger'],
            'Report Builder' => ['finance_custom_report'],
            'Business Intelligence & KPI' => ['finance_bi_dashboard', 'finance_kpi_analytics'],
            'Financial Reports' => ['finance_reports_index'],
            'Budgets' => ['finance_budgets'],
            'Cost Centers' => ['finance_cost_centers'],
            'Fixed Assets Register & Maintenance' => ['assets_dashboard', 'assets_list', 'assets_categories', 'assets_transfers', 'assets_maintenance', 'assets_depreciations', 'assets_reports'],
            'Inventory & Warehouses' => ['inv_dashboard', 'inv_warehouses', 'inv_categories', 'inv_items', 'inv_stock', 'inv_movements', 'inv_requests', 'inv_transfers', 'inv_reports'],
            'User Management' => ['user_management', 'ra_user_management'],
            'System Settings' => ['system_settings', 'role_management', 'ra_system_settings', 'ra_role_management'],
            'User Profile Footer' => ['sidebar_user_profile'],

            // Subscription Management
            'Subscription Customers'     => ['subscription_customers'],
            'Subscription Plans'         => ['subscription_plans'],
            'Subscription Lifecycle'     => ['subscription_customers'],
            'Subscription Payments'      => ['subscription_payments'],
            'My Subscription (Customer)' => ['my_subscription'],


            // Root Administrator
            'RA Dashboard' => ['ra_dashboard'],
            'RA User Management' => ['ra_user_management', 'user_management'],
            'RA Role Management' => ['ra_role_management', 'role_management'],
            'RA Radiology Services' => ['ra_radiology'],
            'RA System Settings' => ['ra_system_settings', 'system_settings'],
            'RA Sessions & Security' => ['ra_sessions'],
            'RA Audit Logs' => ['ra_audit_logs', 'system_audit_logs'],
            'RA Backup & Restore' => ['ra_backups'],
            'RA Hospital Settings' => ['ra_hospital_settings'],
            'RA Footer Settings' => ['ra_footer_settings'],
        ];
    }

    /**
     * Cache for resolved permission slug to sidebar menu keys.
     * @var array<string, array<string>>
     */
    protected static array $permToSidebarCache = [];

    /**
     * Permission slugs that represent cross-cutting capabilities or display controls
     * and do not require Level 1 sidebar menu access.
     *
     * @return array<string>
     */
    public static function ungatedPermissions(): array
    {
        return [
            'lab_reports.view_prices',
        ];
    }

    /**
     * Get the Level 1 sidebar menu key(s) required for a given permission slug.
     *
     * @param string $permissionSlug
     * @return array<string>
     */
    public static function getSidebarMenusForPermission(string $permissionSlug): array
    {
        if (in_array($permissionSlug, static::ungatedPermissions(), true)) {
            return [];
        }

        if (isset(static::$permToSidebarCache[$permissionSlug])) {
            return static::$permToSidebarCache[$permissionSlug];
        }

        $def = static::definition();
        $itemMap = static::itemToSidebarMenusMap();

        foreach ($def as $groupData) {
            foreach ($groupData['items'] as $itemName => $itemCriteria) {
                $exact = $itemCriteria['exact'] ?? [];
                if (in_array($permissionSlug, $exact, true)) {
                    return static::$permToSidebarCache[$permissionSlug] = ($itemMap[$itemName] ?? []);
                }
                $prefixes = $itemCriteria['prefixes'] ?? [];
                foreach ($prefixes as $pfx) {
                    if (str_starts_with($permissionSlug, $pfx)) {
                        return static::$permToSidebarCache[$permissionSlug] = ($itemMap[$itemName] ?? []);
                    }
                }
            }
        }

        return static::$permToSidebarCache[$permissionSlug] = [];
    }
}
