<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * SidebarService
 *
 * Single source of truth for the sidebar menu hierarchy.
 * Any new module added here is automatically available in:
 *   - Role Management → Sidebar Access Control (edit & create)
 *   - User::canShowMenu()  (reads from here via static method)
 *
 * Structure:
 *   [ 'Group Label' => [ 'menu_key' => 'Menu Display Label', ... ], ... ]
 *
 * The menu_key must match the keys used in User::canShowMenu() and
 * in the sidebar blade template.
 */
class SidebarService
{
    /**
     * Returns all sidebar groups with their menu items.
     *
     * @return array<string, array<string, string>>
     */
    public static function groups(): array
    {
        return [
            'Dashboard' => [
                'dashboard' => 'Dashboard',
            ],

            'Patient Management' => [
                'patients'        => 'Patients',
                'patient_balance' => 'Patient Balance',
                'medical_reports' => 'Medical Report',
            ],

            'Appointments & Queue' => [
                'appointments' => 'Appointments',
                'today_queue'  => "Today's Queue",
            ],

            'Finance' => [
                'billing'           => 'Billing',
                'discount_requests' => 'Discount Approvals',
                'discount_limits'   => 'Discount Limits',
                'audit_logs'        => 'Finance Audit Logs',
                'accounts'          => 'Financial Accounts',
                'expenses'          => 'Expense',
            ],

            'Insurance Management' => [
                'insurance_dashboard'     => 'Insurance Dashboard',
                'insurance_cards'         => 'Patient Insurance Cards',
                'insurance_plans'         => 'Insurance Plans',
                'insurance_providers'     => 'Providers',
                'insurance_organizations' => 'Organizations',
            ],

            'Pharmacy' => [
                'medicines'        => 'Medicines',
                'units'            => 'Medicine Units',
                'pharmacy_sales'   => 'Pharmacy POS',
                'pharmacy_returns' => 'Pharmacy Returns',
                'prescriptions'    => 'Prescriptions',
            ],

            'Medical Modules' => [
                'emergency'   => 'Emergency Dept',
                'admissions'  => 'IPD Admissions',
                'nursing'     => 'Nursing Station',
                'nursing_mar' => 'Medication Sheet (MAR)',
                'wards_beds'  => 'Wards & Beds',
                'radiology'   => 'Radiology',
                'operations'  => 'Operation Theatre',
                'lab_reports' => 'Lab Reports',
                'lab_tests'   => 'Master Lab Tests',
                'referrals'   => 'Referrals',
                'blood_bank'  => 'Blood Bank',
                'ambulance'   => 'Ambulance',
            ],

            'Maternal & Child' => [
                'maternity_dashboard'  => 'Maternity Dashboard',
                'maternity_mothers'    => 'Mothers / Pregnancies',
                'maternity_anc'        => 'Antenatal Care (ANC)',
                'maternity_partograph' => 'Partograph / Labour Chart',
                'maternity_deliveries' => 'Labour & Delivery',
                'maternity_newborns'   => 'Newborn Records',
                'maternity_reports'    => 'Maternity Reports',
            ],

            'Staff Management' => [
                'staff'            => 'Staff Members',
                'designations'     => 'Designations',
                'departments'      => 'Departments',
                'employee_balance' => 'Employee Balance',
            ],

            'Human Resource Management' => [
                'hrm_dashboard'          => 'HR Dashboard',
                'attendance'             => 'Attendance',
                'attendance_devices'     => 'Attendance Devices',
                'staff_device_mappings' => 'Device Mappings',
                'attendance_import'     => 'Import Device Data',
                'leaves'                 => 'Leaves',
                'leave_types'            => 'Leave Types',
                'payroll'                => 'Payroll',
                'advances'               => 'Salary Advances',
                'shifts'                 => 'Shifts',
                'hrm_reports_attendance' => 'HR Report Attendance',
                'hrm_reports_payroll'    => 'HR Report Payroll',
                'hrm_reports_leaves'     => 'HR Report Leaves',
            ],

            'Vendors & Procurement' => [
                'procurement_dashboard' => 'Procurement Dashboard',
                'vendors_list'          => 'Vendors',
                'purchase_requisitions' => 'Requisitions',
                'purchase_orders'       => 'Purchase Orders',
                'goods_receipts'        => 'Goods Receipt Notes',
                'purchase_invoices'     => 'Purchase Invoices',
                'supplier_returns'      => 'Supplier Returns',
                'vendor_payments'       => 'Vendor Payments',
                'vendor_balance'        => 'Vendor Balance',
                'procurement_balances'  => 'Vendor Balances Report',
                'procurement_purchases' => 'Purchases Report',
            ],

            'Doctor Analytics' => [
                'doctor_analytics' => 'Performance & Revenue',
                'doctor_my_report' => 'My Performance & Financials',
            ],

            'Finance Reports' => [
                'finance_dashboard'         => 'Finance Dashboard',
                'finance_income'            => 'Income Report',
                'finance_expense'           => 'Expense Report',
                'finance_profit_loss'       => 'Profit & Loss',
                'finance_cash_flow'         => 'Cash Flow',
                'finance_daily_collection'  => 'Daily Collection',
                'finance_outstanding_bills' => 'Outstanding Bills',
                'finance_opd_revenue'       => 'OPD Revenue',
                'finance_ipd_revenue'       => 'IPD Revenue',
                'finance_pharmacy_revenue'  => 'Pharmacy Revenue',
            ],

            'ERP Finance' => [
                'erp_coa'               => 'Chart of Accounts',
                'erp_groups'            => 'Account Groups',
                'erp_periods'           => 'Fiscal Years',
                'erp_journal'           => 'Journal Entries',
                'erp_ledger'            => 'General Ledger',
                'finance_custom_report' => 'Report Builder',
            ],

            'Financial BI & Reports' => [
                'finance_bi_dashboard'  => 'BI Dashboard',
                'finance_kpi_analytics' => 'KPI Analytics',
                'finance_reports_index' => 'Financial Reports',
                'finance_budgets'       => 'Budgets',
                'finance_cost_centers'  => 'Cost Centers',
            ],

            'Fixed Assets ERP' => [
                'assets_dashboard'     => 'Asset Dashboard',
                'assets_list'          => 'Asset Register',
                'assets_categories'    => 'Asset Categories',
                'assets_transfers'     => 'Asset Transfers',
                'assets_maintenance'   => 'Asset Maintenance',
                'assets_depreciations' => 'Depreciation',
                'assets_reports'       => 'Asset Reports',
            ],

            'Inventory & Warehouse' => [
                'inv_dashboard'  => 'Inventory Dashboard',
                'inv_warehouses' => 'Warehouses',
                'inv_categories' => 'Item Categories',
                'inv_items'      => 'Item Master',
                'inv_stock'      => 'Stock Levels',
                'inv_movements'  => 'Stock Movements',
                'inv_requests'   => 'Stock Requests',
                'inv_transfers'  => 'Stock Transfers',
                'inv_reports'    => 'Inventory Reports',
            ],

            'Root Administrator' => [
                'ra_dashboard'        => 'RA Dashboard',
                'ra_user_management'  => 'User Management',
                'ra_role_management'  => 'Role Management',
                'ra_radiology'        => 'Radiology Services',
                'ra_system_settings'  => 'System Settings',
                'ra_sessions'         => 'Sessions & Security',
                'ra_audit_logs'       => 'Audit Logs',
                'ra_backups'          => 'Backup & Restore',
                'ra_hospital_settings'=> 'Hospital Settings',
                'ra_footer_settings'  => 'Footer Settings',
            ],

            'Subscription Management' => [
                'subscription_customers' => 'Customers',
                'subscription_plans'     => 'Subscription Plans',
                'subscription_payments'  => 'Payment Records',
                'my_subscription'        => 'My Subscription',
            ],

            'Administration' => [
                'user_management'   => 'User Management',
                'role_management'   => 'Role Management',
                'system_settings'   => 'System Settings',
                'system_audit_logs' => 'Audit Logs',
            ],

            'Sidebar Navigation' => [
                'sidebar_user_profile' => 'User Profile Footer',
            ],
        ];
    }

    /**
     * Returns a flat array of all menu keys (used for validation).
     *
     * @return array<string>
     */
    public static function allKeys(): array
    {
        return array_keys(array_merge(...array_values(static::groups())));
    }

    /**
     * Returns the permission mappings for all menu keys.
     * Used by User::canShowMenu() to know which permission guards each menu.
     *
     * @return array<string, string|null>
     */
    public static function permissionMap(): array
    {
        return [
            'dashboard'                  => null,
            'patients'                   => 'patients.view',
            'patient_balance'            => 'patient_balance.view',
            'medical_reports'            => 'medical_reports.view',
            'appointments'               => 'appointments.view',
            'today_queue'                => 'queue.view',

            // Finance
            'billing'                    => 'billing.view',
            'discount_requests'          => 'discounts.view_requests',
            'discount_limits'            => 'discount.manage_limits',
            'expenses'                   => 'expenses.view',
            'accounts'                   => 'accounts.view',
            'audit_logs'                 => 'audit_logs.view',

            // Insurance Management
            'insurance_dashboard'        => 'insurance.view',
            'insurance_cards'            => 'insurance.cards.view',
            'insurance_plans'            => 'insurance.plans.view',
            'insurance_providers'        => 'insurance.providers.view',
            'insurance_organizations'    => 'insurance.organizations.view',

            // Pharmacy
            'medicines'                  => 'medicines.view',
            'units'                      => 'units.view',
            'pharmacy_sales'             => 'pharmacy_sales.view',
            'pharmacy_returns'           => 'pharmacy_sales.view',
            'prescriptions'              => 'prescriptions.view',

            // Medical Modules
            'emergency'                  => 'emergency.view',
            'admissions'                 => 'admissions.view',
            'nursing'                    => 'nursing.view',
            'nursing_mar'                => 'nursing_mar.view',
            'wards_beds'                 => 'wards.view',
            'radiology'                  => 'radiology.view',
            'operations'                 => 'operations.view',
            'lab_reports'                => 'lab_reports.view',
            'lab_tests'                  => 'lab_tests.view',
            'referrals'                  => 'referrals.view',
            'blood_bank'                 => 'blood_bank.view',
            'ambulance'                  => 'ambulance.view',

            // Maternal & Child
            'maternity_dashboard'        => 'maternity.view',
            'maternity_mothers'          => 'maternity.view',
            'maternity_anc'              => 'maternity.anc',
            'maternity_partograph'       => 'maternity.delivery',
            'maternity_deliveries'       => 'maternity.delivery',
            'maternity_newborns'         => 'maternity.newborn',
            'maternity_reports'          => 'maternity.reports',

            // Staff Management
            'staff'                      => 'staff.view',
            'designations'               => 'designations.view',
            'departments'                => 'departments.view',
            'employee_balance'           => 'employee_balance.view',

            // Human Resource Management
            'hrm_dashboard'              => 'hrm.view',
            'attendance'                 => 'hrm.view',
            'attendance_devices'         => 'attendance_devices.view',
            'staff_device_mappings'     => 'staff_device_mappings.view',
            'attendance_import'         => 'attendance_import.view',
            'leaves'                     => 'leaves.view',
            'leave_types'                => 'leave_types.view',
            'payroll'                    => 'payroll.view',
            'advances'               => 'advances.view',
            'shifts'                     => 'shifts.view',
            'hrm_reports_attendance'     => 'hrm.view',
            'hrm_reports_payroll'        => 'hrm.view',
            'hrm_reports_leaves'         => 'hrm.view',

            // Vendors & Procurement
            'procurement_dashboard'      => 'procurement.view',
            'vendors_list'               => 'procurement.view',
            'purchase_requisitions'      => 'procurement.view',
            'purchase_orders'            => 'procurement.view',
            'goods_receipts'             => 'procurement.view',
            'purchase_invoices'          => 'procurement.view',
            'supplier_returns'           => 'supplier_returns.view',
            'vendor_payments'            => 'procurement.view',
            'vendor_balance'             => 'vendor_balance.view',
            'procurement_balances'       => 'procurement.view',
            'procurement_purchases'      => 'procurement.view',

            // Doctor Analytics
            'doctor_analytics'           => 'doctor_analytics.view',
            'doctor_my_report'           => 'doctor_my_report.view',

            // Finance Reports
            'finance_dashboard'          => 'finance_reports.view',
            'finance_income'             => 'finance_reports.view',
            'finance_expense'            => 'finance_reports.view',
            'finance_profit_loss'        => 'finance_reports.view',
            'finance_cash_flow'          => 'finance_reports.view',
            'finance_daily_collection'   => 'finance_reports.view',
            'finance_outstanding_bills'  => 'finance_reports.view',
            'finance_opd_revenue'        => 'finance_reports.view',
            'finance_ipd_revenue'        => 'finance_reports.view',
            'finance_pharmacy_revenue'   => 'finance_reports.view',

            // ERP Finance
            'erp_coa'                    => 'erp.view',
            'erp_groups'                 => 'erp.view',
            'erp_periods'                => 'erp.view',
            'erp_journal'                => 'erp.view',
            'erp_ledger'                 => 'erp.view',
            'finance_custom_report'      => 'finance.custom_report.view',

            // Financial BI & Reports
            'finance_bi_dashboard'       => 'finance.bi.view',
            'finance_kpi_analytics'      => 'finance.kpi.view',
            'finance_reports_index'      => 'finance.reports.view',
            'finance_budgets'            => 'finance.budget.view',
            'finance_cost_centers'       => 'finance.cost_center.view',

            // Fixed Assets ERP
            'assets_dashboard'           => 'assets.view',
            'assets_list'                => 'assets.view',
            'assets_categories'          => 'assets.view',
            'assets_transfers'           => 'assets.view',
            'assets_maintenance'         => 'assets.view',
            'assets_depreciations'       => 'assets.view',
            'assets_reports'             => 'assets.reports',

            // Inventory & Warehouse
            'inv_dashboard'              => 'inventory.view',
            'inv_warehouses'             => 'inventory.manage_warehouses',
            'inv_categories'             => 'inventory.view',
            'inv_items'                  => 'inventory.view',
            'inv_stock'                  => 'inventory.view',
            'inv_movements'              => 'inventory.view',
            'inv_requests'               => 'inventory.view',
            'inv_transfers'              => 'inventory.view',
            'inv_reports'                => 'inventory.view',

            // Administration
            'user_management'            => 'user_management.view',
            'role_management'            => 'user_management.manage',
            'system_settings'            => 'settings.view',
            'system_audit_logs'          => 'audit_logs.view',

            // Subscription Management
            'subscription_customers'     => 'subscriptions.customers.view',
            'subscription_plans'         => 'subscriptions.plans.manage',
            'subscription_payments'      => 'subscriptions.payments.view',
            'my_subscription'            => 'subscriptions.my_subscription',

            // Root Administrator
            'ra_dashboard'               => 'ra.dashboard.view',
            'ra_user_management'         => 'ra.user_management.view',
            'ra_role_management'         => 'ra.role_management.view',
            'ra_radiology'               => 'ra.radiology.view',
            'ra_system_settings'         => 'ra.system_settings.view',
            'ra_sessions'                => 'ra.sessions.view',
            'ra_audit_logs'              => 'ra.audit_logs.view',
            'ra_backups'                 => 'ra.backups.view',
            'ra_hospital_settings'       => 'ra.hospital_settings.view',
            'ra_footer_settings'         => 'ra.footer_settings.view',

            // Sidebar Navigation
            'sidebar_user_profile'       => 'sidebar.user_profile',
        ];
    }

    /**
     * Canonical single-source mapping from menu keys to named routes.
     *
     * @return array<string, string>
     */
    public static function routeMap(): array
    {
        return [
            // Core Modules
            'dashboard'                  => 'home',
            'patients'                   => 'patients.index',
            'staff'                      => 'staff.index',
            'departments'                => 'departments.index',
            'appointments'               => 'appointments.index',
            'today_queue'                => 'queue.index',

            // Clinical Modules
            'emergency'                  => 'emergency.index',
            'nursing'                    => 'nursing.dashboard',
            'nursing_mar'                => 'nursing_mar.index',
            'radiology'                  => 'radiology.index',
            'operations'                 => 'operations.index',
            'referrals'                  => 'referrals.index',
            'blood_bank'                 => 'blood_bank.dashboard',
            'ambulance'                  => 'ambulance.dashboard',

            // Maternal & Child
            'maternity_dashboard'        => 'maternity.dashboard',
            'maternity_mothers'          => 'maternity.mothers.index',
            'maternity_anc'              => 'maternity.anc.index',
            'maternity_partograph'       => 'maternity.partograph.index',
            'maternity_deliveries'       => 'maternity.deliveries.index',
            'maternity_newborns'         => 'maternity.newborns.index',
            'maternity_reports'          => 'maternity.reports',

            // Finance & Pharmacy
            'billing'                    => 'bills.index',
            'discount_requests'          => 'discounts.requests.index',
            'discount_limits'            => 'discounts.limits.index',
            'expenses'                   => 'expenses.index',
            'accounts'                   => 'accounts.index',
            'audit_logs'                 => 'accounts.logs',

            // Insurance Management
            'insurance_dashboard'        => 'insurance.index',
            'insurance_cards'            => 'insurance.cards.index',
            'insurance_plans'            => 'insurance.plans.index',
            'insurance_providers'        => 'insurance.providers.index',
            'insurance_organizations'    => 'insurance.organizations.index',
            'medicines'                  => 'medicines.index',
            'units'                      => 'units.index',
            'pharmacy_sales'             => 'pharmacy_sales.index',
            'pharmacy_returns'           => 'pharmacy_returns.index',
            'prescriptions'              => 'prescriptions.index',

            // Medical Modules
            'admissions'                 => 'admissions.index',
            'wards_beds'                 => 'wards.index',
            'lab_reports'                => 'lab_reports.index',
            'lab_tests'                  => 'lab_tests.index',
            'medical_reports'            => 'reports.medical',

            // Human Resources
            'hrm_dashboard'              => 'hrm.dashboard',
            'attendance'                 => 'attendance.index',
            'attendance_devices'         => 'attendance_devices.index',
            'staff_device_mappings'     => 'staff_device_mappings.index',
            'attendance_import'         => 'attendance.import.index',
            'leaves'                     => 'leaves.index',
            'leave_types'                => 'leave_types.index',
            'payroll'                    => 'payroll.index',
            'advances'                   => 'advances.index',
            'shifts'                     => 'shifts.index',
            'designations'               => 'designations.index',
            'hrm_reports_attendance'     => 'hrm.reports.attendance',
            'hrm_reports_payroll'        => 'hrm.reports.payroll',
            'hrm_reports_leaves'         => 'hrm.reports.leave',

            // Doctor Analytics
            'doctor_analytics'           => 'doctor-analytics.index',
            'doctor_my_report'           => 'doctor.my_report',

            // Finance Reports
            'finance_dashboard'          => 'finance.dashboard',
            'finance_income'             => 'finance.income',
            'finance_expense'            => 'finance.expense',
            'finance_profit_loss'        => 'finance.profitLoss',
            'finance_cash_flow'          => 'finance.cashFlow',
            'finance_daily_collection'   => 'finance.dailyCollection',
            'finance_outstanding_bills'  => 'finance.outstandingBills',
            'finance_opd_revenue'        => 'finance.opdRevenue',
            'finance_ipd_revenue'        => 'finance.ipdRevenue',
            'finance_pharmacy_revenue'   => 'finance.pharmacyRevenue',

            // Vendors & Procurement
            'procurement_dashboard'      => 'procurement.dashboard',
            'vendors_list'               => 'vendors.index',
            'purchase_requisitions'      => 'purchase-requisitions.index',
            'purchase_orders'            => 'purchase_orders.index',
            'goods_receipts'             => 'goods-receipts.index',
            'purchase_invoices'          => 'purchase_invoices.index',
            'supplier_returns'           => 'supplier-returns.index',
            'vendor_payments'            => 'vendor_payments.index',
            'procurement_balances'       => 'vendors.reports.balances',
            'procurement_purchases'      => 'vendors.reports.purchases',

            // ERP Finance
            'erp_coa'                    => 'erp.coa.index',
            'erp_groups'                 => 'erp.groups.index',
            'erp_periods'                => 'erp.fiscal-years.index',
            'erp_journal'                => 'erp.journal-entries.index',
            'erp_ledger'                 => 'erp.ledger.index',

            // Financial BI & Reports
            'finance_bi_dashboard'       => 'finance.bi.dashboard',
            'finance_kpi_analytics'      => 'finance.bi.kpi',
            'finance_reports_index'      => 'finance.reports.index',
            'finance_budgets'            => 'finance.budgets.index',
            'finance_cost_centers'       => 'finance.cost_centers.index',
            'finance_custom_report'      => 'finance.custom_report.builder',
            'patient_balance'            => 'patient.balance.summary',
            'vendor_balance'             => 'vendor.balance.summary',
            'employee_balance'           => 'employee.balance.summary',

            // Fixed Assets
            'assets_dashboard'           => 'assets.dashboard',
            'assets_list'                => 'assets.items.index',
            'assets_categories'          => 'assets.categories.index',
            'assets_transfers'           => 'assets.transfers.index',
            'assets_maintenance'         => 'assets.maintenances.index',
            'assets_depreciations'       => 'assets.depreciations.index',
            'assets_reports'             => 'assets.reports.index',

            // Inventory & Warehouse
            'inv_dashboard'              => 'inv.dashboard',
            'inv_warehouses'             => 'inv.warehouses.index',
            'inv_categories'             => 'inv.categories.index',
            'inv_items'                  => 'inv.items.index',
            'inv_stock'                  => 'inv.stock.index',
            'inv_movements'              => 'inv.movements.index',
            'inv_requests'               => 'inv.requests.index',
            'inv_transfers'              => 'inv.transfers.index',
            'inv_reports'                => 'inv.reports.stock_ledger',

            // Administration
            'user_management'            => 'users.index',
            'role_management'            => 'root_admin.roles.index',
            'system_settings'            => 'root_admin.settings',
            'system_audit_logs'          => 'root_admin.audit_logs',

            // Subscription Management
            'subscription_customers'     => 'subscriptions.customers.index',
            'subscription_plans'         => 'subscriptions.plans.index',
            'subscription_payments'      => 'subscriptions.payments.index',
            'my_subscription'            => 'subscriptions.my',

            // Root Administrator
            'ra_dashboard'               => 'root_admin.dashboard',
            'ra_user_management'         => 'users.index',
            'ra_role_management'         => 'root_admin.roles.index',
            'ra_radiology'               => 'radiology_service_types.index',
            'ra_system_settings'         => 'root_admin.settings',
            'ra_sessions'                => 'root_admin.sessions',
            'ra_audit_logs'              => 'root_admin.audit_logs',
            'ra_backups'                 => 'root_admin.backups',
            'ra_hospital_settings'       => 'root_admin.hospital_settings',
            'ra_footer_settings'         => 'root_admin.footer',

            // Sidebar Navigation
            'sidebar_user_profile'       => 'users.index',
        ];
    }

    /**
     * Get all available landing page options for a given user, grouped by category.
     * Only modules the user has active permission to access are included.
     *
     * @param User|null $user
     * @return array<string, array<string, string>>
     */
    public static function getAvailableLandingPagesForUser(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $result = [];
        $groups = static::groups();

        foreach ($groups as $groupLabel => $items) {
            $permittedItems = [];
            foreach ($items as $menuKey => $displayLabel) {
                if ($user->canShowMenu($menuKey)) {
                    $permittedItems[$menuKey] = $displayLabel;
                }
            }

            if (!empty($permittedItems)) {
                $result[$groupLabel] = $permittedItems;
            }
        }

        return $result;
    }

    /**
     * Get all available landing page options for a specific role.
     * Used when creating a new user or dynamically switching roles.
     *
     * @param string $roleSlug
     * @param User|null $existingUser
     * @return array<string, array<string, string>>
     */
    public static function getAvailableLandingPagesForRole(string $roleSlug, ?User $existingUser = null): array
    {
        if ($roleSlug === 'root_admin') {
            return static::groups();
        }

        if ($existingUser && $existingUser->role === $roleSlug) {
            return static::getAvailableLandingPagesForUser($existingUser);
        }

        $tempUser = new User(['role' => $roleSlug]);
        return static::getAvailableLandingPagesForUser($tempUser);
    }

    /**
     * Resolve the post-login destination URL for a user according to the multi-tiered fallback matrix:
     * - Case A: Configured landing page is valid and permitted -> redirect to that page
     * - Case B: No landing page is configured (null) -> redirect to Dashboard ('home')
     * - Case C: Configured page became unauthorized BUT user can access Dashboard -> fallback to Dashboard ('home')
     * - Case D: Configured page became unauthorized AND user cannot access Dashboard -> fallback to first permitted module
     *
     * @param User|null $user
     * @return string
     */
    public static function resolveLandingPageUrl(?User $user): string
    {
        if (!$user) {
            return Route::has('home') ? route('home') : url('/');
        }

        $routes = static::routeMap();

        // Case A: User has a configured default landing page AND is permitted to view it
        $targetKey = $user->default_landing_page;
        if (!empty($targetKey) && $user->canShowMenu($targetKey)) {
            $routeName = $routes[$targetKey] ?? null;
            if ($routeName && Route::has($routeName)) {
                return route($routeName);
            }
        }

        // Case B & Case C: Default to Dashboard if user can access it
        if ($user->canShowMenu('dashboard')) {
            return Route::has('home') ? route('home') : url('/home');
        }

        // Case D: User cannot access Dashboard; find the first permitted module in menu order
        foreach (static::groups() as $groupLabel => $items) {
            foreach ($items as $menuKey => $label) {
                if ($menuKey !== 'dashboard' && $user->canShowMenu($menuKey)) {
                    $routeName = $routes[$menuKey] ?? null;
                    if ($routeName && Route::has($routeName)) {
                        return route($routeName);
                    }
                }
            }
        }

        // Ultimate fallback
        return Route::has('home') ? route('home') : url('/home');
    }
}
