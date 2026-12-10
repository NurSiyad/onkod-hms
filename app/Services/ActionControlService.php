<?php

namespace App\Services;

/**
 * ActionControlService
 *
 * LEVEL 3 — Individual Action / Icon / Shortcut Controls
 *
 * Single source of truth for all individual UI action controls (Level 3).
 * Controls visibility of action column icons, view/edit/delete buttons,
 * print buttons, quick actions, and workflow buttons across the entire system.
 *
 * Fully independent from Level 1 (Sidebar Access Control) and
 * Level 2 (Role Permissions).
 */
class ActionControlService
{
    /**
     * Definition of Level 3 Action / Icon Controls organized hierarchically
     * to mirror Level 2 structure: Parent Group -> Submenu Item -> Action Controls.
     *
     * @return array<string, array{icon: string, items: array<string, array{icon: string, actions: array<string, string>}>}>
     */
    public static function treeDefinition(): array
    {
        return [
            // ── Patient Management ──────────────────────────────────────────
            'Patient Management' => [
                'icon' => 'fa-hospital-user',
                'items' => [
                    'Patients' => [
                        'icon' => 'fa-user-injured',
                        'actions' => [
                            'patients.view'           => 'View Patient Details Icon/Button',
                            'patients.edit'           => 'Edit Patient Icon/Button',
                            'patients.delete'         => 'Delete Patient Icon/Button',
                            'patients.quick_create'   => 'Quick Add Patient Button',
                            'patients.export'         => 'Export Patients Table (Excel / PDF)',
                            'patients.print'          => 'Print Patients Table Button',
                        ],
                    ],
                    'Patient Profile Tabs' => [
                        'icon' => 'fa-folder-tree',
                        'actions' => [
                            'patients.tab_appointments'   => 'Appointments Tab (Patient Directory)',
                            'patients.tab_admissions'     => 'Admissions Tab (Patient Directory)',
                            'patients.tab_emergency'      => 'Emergency Tab (Patient Directory)',
                            'patients.tab_bills'          => 'Bills Tab (Patient Directory)',
                            'patients.tab_prescriptions'  => 'Prescriptions Tab (Patient Directory)',
                            'patients.tab_pharmacy'       => 'Pharmacy Sales Tab (Patient Directory)',
                            'patients.tab_labs'           => 'Lab Reports Tab (Patient Directory)',
                            'patients.tab_radiology'      => 'Radiology Tab (Patient Directory)',
                            'patients.tab_operations'     => 'Operations Tab (Patient Directory)',
                            'patients.tab_referrals'      => 'Referrals Tab (Patient Directory)',
                            'patients.tab_ambulance'      => 'Ambulance Tab (Patient Directory)',
                            'patients.tab_maternity'      => 'Maternity Tab (Patient Directory)',
                            'patients.tab_blood_requests' => 'Blood Requests Tab (Patient Directory)',
                            'patients.tab_blood_issues'   => 'Blood Issues Tab (Patient Directory)',
                        ],
                    ],
                    'Medical Report' => [
                        'icon' => 'fa-file-medical',
                        'actions' => [
                            'patients.medical_report' => 'Patient Medical Report Button',
                        ],
                    ],
                ],
            ],

            // ── Appointments & Queue ────────────────────────────────────────
            'Appointments & Queue' => [
                'icon' => 'fa-calendar-check',
                'items' => [
                    'Appointments' => [
                        'icon' => 'fa-calendar-days',
                        'actions' => [
                            'appointments.view'       => 'View Appointment Details Icon/Button',
                            'appointments.edit'       => 'Edit Appointment Icon/Button',
                            'appointments.delete'     => 'Delete Appointment Icon/Button',
                            'appointments.print'      => 'Print Appointment Slip Icon/Button',
                            'appointments.quick_book' => 'Quick Appointment Button (Modal — Register Patient + Book)',
                            'appointments.book'       => 'Book Appointment Button (Standard booking form)',
                        ],
                    ],
                    'Today\'s Queue' => [
                        'icon' => 'fa-users-line',
                        'actions' => [
                            'appointments.cancel'     => 'Cancel Appointment Button (Queue/List)',
                            'appointments.complete'   => 'Complete Appointment Button (Queue)',
                            'appointments.start'      => 'Start / In-Progress Button (Queue)',
                            'queue.emergency_cases'   => 'Emergency Cases Table (Today\'s Queue)',
                        ],
                    ],
                ],
            ],

            // ── Finance ─────────────────────────────────────────────────────
            'Finance' => [
                'icon' => 'fa-coins',
                'items' => [
                    'Billing' => [
                        'icon' => 'fa-file-invoice-dollar',
                        'actions' => [
                            'billing.view'            => 'View Bill Details Icon/Button',
                            'billing.edit'            => 'Edit Bill Icon/Button',
                            'billing.delete'          => 'Delete Bill Icon/Button',
                            'billing.create'          => 'Generate New Bill Button',
                            'billing.record_payment'  => 'Collect / Record Payment Button',
                            'billing.print'           => 'Print Bill / Invoice Button',
                            'billing.download_pdf'    => 'Download Bill PDF Button',
                        ],
                    ],
                    'Discount Approvals' => [
                        'icon' => 'fa-tags',
                        'actions' => [
                            'discounts.view_requests'    => 'View Discount Requests Queue / Page',
                            'discounts.create_request'   => 'Create Standalone Discount Request Button',
                            'discounts.approve_request'  => 'Approve Discount Request Button',
                            'discounts.reject_request'   => 'Reject Discount Request Button',
                            'discounts.correct_approved' => 'Correct Approved Discount Account Button',
                        ],
                    ],
                    'Discount Limits' => [
                        'icon' => 'fa-sliders',
                        'actions' => [
                            'discount.manage_limits'     => 'Configure & Manage Discount Limits Actions',
                        ],
                    ],
                    'Financial Accounts' => [
                        'icon' => 'fa-building-columns',
                        'actions' => [
                            'accounts.view'           => 'View Account Statement Icon/Button',
                            'accounts.create'         => 'Create Financial Account Button',
                            'accounts.edit'           => 'Edit Financial Account Icon/Button',
                            'accounts.delete'         => 'Delete Financial Account Button',
                        ],
                    ],
                    'Expense' => [
                        'icon' => 'fa-money-bill-wave',
                        'actions' => [
                            'expenses.view'           => 'View Expense Details Icon/Button',
                            'expenses.create'         => 'Record Hospital Expense Button',
                            'expenses.edit'           => 'Edit Expense Icon/Button',
                            'expenses.delete'         => 'Delete Expense Icon/Button',
                            'expenses.approve'        => 'Approve Expense Button',
                        ],
                    ],
                ],
            ],

            // ── Insurance Management ────────────────────────────────────────
            'Insurance Management' => [
                'icon' => 'fa-shield-halved',
                'items' => [
                    'Insurance Claims & Dashboard' => [
                        'icon' => 'fa-chart-pie',
                        'actions' => [
                            'insurance.view'                   => 'View Insurance Dashboard & Claim Details',
                            'insurance.claims.adjudicate'      => 'Adjudicate Insurance Claim Button',
                            'insurance.claims.resolve_dispute' => 'Resolve Disputed Claim Button',
                            'insurance.claims.remittance'      => 'Record Cash Remittance Button',
                        ],
                    ],
                    'Patient Insurance Cards' => [
                        'icon' => 'fa-id-card',
                        'actions' => [
                            'insurance.cards.view'   => 'View Patient Insurance Cards',
                            'insurance.cards.create' => 'Register Patient Insurance Card Button',
                            'insurance.cards.edit'   => 'Edit Patient Insurance Card Icon/Button',
                            'insurance.cards.delete' => 'Delete Patient Insurance Card Button',
                        ],
                    ],
                    'Insurance Coverage Plans' => [
                        'icon' => 'fa-file-contract',
                        'actions' => [
                            'insurance.plans.view'   => 'View Insurance Coverage Plans',
                            'insurance.plans.create' => 'Create Insurance Coverage Plan Button',
                            'insurance.plans.edit'   => 'Edit Insurance Coverage Plan Icon/Button',
                            'insurance.plans.delete' => 'Delete Insurance Coverage Plan Button',
                        ],
                    ],
                    'Insurance Providers' => [
                        'icon' => 'fa-building-shield',
                        'actions' => [
                            'insurance.providers.view'   => 'View Insurance Providers',
                            'insurance.providers.create' => 'Create Insurance Provider Button',
                            'insurance.providers.edit'   => 'Edit Insurance Provider Icon/Button',
                            'insurance.providers.delete' => 'Delete Insurance Provider Button',
                        ],
                    ],
                    'Employer Organizations' => [
                        'icon' => 'fa-building',
                        'actions' => [
                            'insurance.organizations.view'   => 'View Employer Organizations',
                            'insurance.organizations.create' => 'Create Employer Organization Button',
                            'insurance.organizations.edit'   => 'Edit Employer Organization Icon/Button',
                            'insurance.organizations.delete' => 'Delete Employer Organization Button',
                        ],
                    ],
                ],
            ],

            // ── Pharmacy ────────────────────────────────────────────────────
            'Pharmacy' => [
                'icon' => 'fa-prescription-bottle-medical',
                'items' => [
                    'Medicines' => [
                        'icon' => 'fa-pills',
                        'actions' => [
                            'medicines.view'          => 'View Medicine Details Icon/Button',
                            'medicines.create'        => 'Add New Medicine Item Button',
                            'medicines.edit'          => 'Edit Medicine Icon/Button',
                            'medicines.delete'        => 'Delete Medicine Icon/Button',
                        ],
                    ],
                    'Medicine Units' => [
                        'icon' => 'fa-boxes-stacked',
                        'actions' => [
                            'medicines.units'         => 'Manage Measurement Units Actions',
                        ],
                    ],
                    'Pharmacy POS' => [
                        'icon' => 'fa-cash-register',
                        'actions' => [
                            'pharmacy_sales.view'            => 'View Pharmacy POS Sale Icon/Button',
                            'pharmacy_sales.create'          => 'New POS Sale / Billing Button',
                            'pharmacy_sales.edit'            => 'Edit Pharmacy POS Sale Icon/Button',
                            'pharmacy_sales.delete'          => 'Delete Pharmacy POS Sale Button',
                            'pharmacy_sales.print'           => 'Print Pharmacy Receipt Button',
                            'pharmacy_sales.return'          => 'Process Customer Return Button',
                            'pharmacy_sales.collect_payment' => 'Collect Payment for Pharmacy Sale',
                        ],
                    ],
                    'Prescriptions' => [
                        'icon' => 'fa-receipt',
                        'actions' => [
                            'prescriptions.view'      => 'View Prescription Icon/Button',
                            'prescriptions.create'    => 'Create Prescription Button',
                            'prescriptions.edit'      => 'Edit Prescription Icon/Button',
                            'prescriptions.delete'    => 'Delete Prescription Icon/Button',
                            'prescriptions.print'     => 'Print Prescription Button',
                        ],
                    ],
                ],
            ],

            // ── Medical Modules ─────────────────────────────────────────────
            'Medical Modules' => [
                'icon' => 'fa-stethoscope',
                'items' => [
                    'Emergency Dept' => [
                        'icon' => 'fa-truck-medical',
                        'actions' => [
                            'emergency.view'          => 'View Emergency Case Icon/Button',
                            'emergency.edit'          => 'Edit Emergency Case Icon/Button',
                            'emergency.delete'        => 'Delete Emergency Case Icon/Button',
                            'emergency.create'        => 'Register Emergency Case Button',
                            'emergency.discharge'     => 'Discharge / Deceased Status Options',
                            'emergency.convert_ipd'   => 'Convert to IPD Admission Button',
                            'emergency.convert_opd'   => 'Convert to OPD Appointment Button',
                        ],
                    ],
                    'IPD Admissions' => [
                        'icon' => 'fa-bed-pulse',
                        'actions' => [
                            'admissions.view'         => 'View Admission Details Icon/Button',
                            'admissions.edit'         => 'Edit Admission / Bed Transfer Icon/Button',
                            'admissions.delete'       => 'Delete Admission Icon/Button',
                            'admissions.create'       => 'New Patient Admission Button',
                            'admissions.discharge'    => 'Discharge Inpatient Button',
                            'admissions.generate_bill'=> 'Generate Admission Bill Button',
                        ],
                    ],
                    'Nursing Station' => [
                        'icon' => 'fa-user-nurse',
                        'actions' => [
                            'nursing.view'            => 'View Nursing Station & Shift Reports',
                            'nursing.vitals'          => 'Record Patient Vitals Button',
                            'nursing.notes'           => 'Add Nursing Care Note Button',
                        ],
                    ],
                    'Medication Sheet (MAR)' => [
                        'icon' => 'fa-clipboard-check',
                        'actions' => [
                            'nursing_mar.view'        => 'View Medication Administration Record',
                            'nursing_mar.schedule'    => 'Create / Manage Medication Schedule',
                            'nursing_mar.administer'  => 'Record Medication Administration (Given/Not Given/Refused/Held)',
                            'nursing_mar.history'     => 'View MAR Administration History',
                            'nursing_mar.discontinue' => 'Discontinue Medication Schedule',
                        ],
                    ],
                    'Wards & Beds' => [
                        'icon' => 'fa-bed',
                        'actions' => [
                            'wards.create'            => 'Add Ward / Room Button',
                            'wards.edit'              => 'Edit Ward / Room Icon/Button',
                            'wards.delete'            => 'Delete Ward / Room Button',
                            'beds.create'             => 'Add Hospital Bed Button',
                            'beds.edit'               => 'Edit Bed Details Icon/Button',
                            'beds.delete'             => 'Delete Bed Button',
                        ],
                    ],
                    'Radiology' => [
                        'icon' => 'fa-x-ray',
                        'actions' => [
                            'radiology.view'           => 'View Radiology Request Icon/Button',
                            'radiology.edit'           => 'Edit / Upload Results Icon/Button',
                            'radiology.delete'         => 'Delete Radiology Request Icon/Button',
                            'radiology.create'         => 'New Radiology Request Button',
                            'radiology.complete'       => 'Mark Radiology Complete Button',
                            'radiology.print'          => 'Print Radiology Report Button',
                            'radiology.payment_status' => 'View Radiology Payment Status Column/Badge',
                            'radiology.service_types'  => 'Manage Radiology Service Types Actions',
                        ],
                    ],
                    'Operation Theatre' => [
                        'icon' => 'fa-heart-pulse',
                        'actions' => [
                            'operations.view'         => 'View Operation Details Icon/Button',
                            'operations.edit'         => 'Edit Operation Schedule Icon/Button',
                            'operations.delete'       => 'Delete Operation Icon/Button',
                            'operations.create'       => 'Schedule Operation Button',
                            'operations.complete'     => 'Mark Surgery Completed Option/Button',
                            'operations.cancel'       => 'Mark Surgery Cancelled Option/Button',
                        ],
                    ],
                    'Lab Reports' => [
                        'icon' => 'fa-vial-circle-check',
                        'actions' => [
                            'lab_reports.view'           => 'View Lab Report Icon/Button',
                            'lab_reports.create'         => 'New Lab Request / Sample Button',
                            'lab_reports.edit'           => 'Edit / Fill Lab Results Icon/Button',
                            'lab_reports.delete'         => 'Delete Lab Report Icon/Button',
                            'lab_reports.print'          => 'Print Lab Report Button',
                            'lab_reports.download_pdf'   => 'Download Lab Report PDF Button',
                            'lab_reports.payment_status' => 'View Lab Payment Status Column/Badge',
                        ],
                    ],
                    'Master Lab Tests' => [
                        'icon' => 'fa-flask-vial',
                        'actions' => [
                            'lab_tests.create'           => 'Add Master Lab Test Button',
                            'lab_tests.edit'             => 'Edit Master Lab Test Icon/Button',
                            'lab_tests.delete'           => 'Delete Master Lab Test Button',
                        ],
                    ],
                    'Referrals' => [
                        'icon' => 'fa-share-nodes',
                        'actions' => [
                            'referrals.view'          => 'View Referral Details Icon/Button',
                            'referrals.edit'          => 'Edit Referral Record Icon/Button',
                            'referrals.delete'        => 'Delete Referral Record Button',
                            'referrals.create'        => 'Create New Referral Button',
                            'referrals.accept'        => 'Accept Patient Referral Button',
                            'referrals.complete'      => 'Complete Patient Referral Button',
                            'referrals.cancel'        => 'Cancel Patient Referral Button',
                        ],
                    ],
                    'Blood Bank' => [
                        'icon' => 'fa-droplet',
                        'actions' => [
                            'blood_bank.view'         => 'View Blood Request Icon/Button',
                            'blood_bank.approve'      => 'Approve Blood Request Button',
                            'blood_bank.reject'       => 'Reject Blood Request Button',
                            'blood_bank.dispense'     => 'Issue / Dispense Blood Bags Button',
                            'blood_bank.delete'       => 'Delete Blood Request Button',
                            'blood_bank.transfer'     => 'Transfer Blood Stock Button',
                            'blood_donors.create'     => 'Register Blood Donor Button',
                            'blood_donors.edit'       => 'Edit Donor Icon/Button',
                            'blood_donors.delete'     => 'Delete Donor Icon/Button',
                            'blood_donations.create'  => 'Record Blood Donation Button',
                            'blood_donations.edit'    => 'Edit Donation Icon/Button',
                            'blood_donations.delete'  => 'Delete Donation Icon/Button',
                        ],
                    ],
                    'Ambulance' => [
                        'icon' => 'fa-truck-medical',
                        'actions' => [
                            'ambulance.view'              => 'View Fleet & Dispatch Details',
                            'ambulance.create'            => 'Add Ambulance Vehicle Button',
                            'ambulance.edit'              => 'Edit Ambulance Details Button',
                            'ambulance.delete'            => 'Delete Ambulance Vehicle Button',
                            'ambulance_drivers.create'    => 'Add Ambulance Driver Button',
                            'ambulance_drivers.edit'      => 'Edit Ambulance Driver Button',
                            'ambulance_drivers.delete'    => 'Delete Ambulance Driver Button',
                            'ambulance_requests.create'   => 'Create Trip Request Button',
                            'ambulance_requests.dispatch' => 'Dispatch Ambulance Trip Button',
                            'ambulance_requests.complete' => 'Complete Ambulance Trip Button',
                            'ambulance_requests.cancel'   => 'Cancel Ambulance Trip Button',
                        ],
                    ],
                ],
            ],

            // ── Maternal & Child ────────────────────────────────────────────
            'Maternal & Child' => [
                'icon' => 'fa-baby',
                'items' => [
                    'Maternal & Child Care' => [
                        'icon' => 'fa-person-breastfeeding',
                        'actions' => [
                            'maternity.view'               => 'View Maternity Records Icon/Button',
                            'maternity.create'             => 'Create Maternity / Pregnancy Profile Button',
                            'maternity.edit'               => 'Edit Maternity Record Button',
                            'maternity.delete'             => 'Delete Maternity Record Button',
                            'maternity.anc'                => 'Antenatal Care (ANC) Actions',
                            'maternity.delivery'           => 'Labour & Delivery Actions',
                            'maternity.newborn'            => 'Newborn Records Actions',
                            'maternity.partograph.view'    => 'View Partograph Chart Button',
                            'maternity.partograph.create'  => 'Create Partograph Button',
                            'maternity.partograph.edit'    => 'Edit Partograph Button',
                            'maternity.partograph.delete'  => 'Delete Partograph Button',
                        ],
                    ],
                ],
            ],

            // ── Staff Management ────────────────────────────────────────────
            'Staff Management' => [
                'icon' => 'fa-users-gear',
                'items' => [
                    'Staff Members' => [
                        'icon' => 'fa-user-doctor',
                        'actions' => [
                            'doctors.view'            => 'View Doctor Profile Icon/Button',
                            'doctors.edit'            => 'Edit Doctor Profile Icon/Button',
                            'doctors.delete'          => 'Delete Doctor Record Button',
                            'doctors.create'          => 'Add New Doctor Button',
                            'staff.view'              => 'View Staff Profile Icon/Button',
                            'staff.edit'              => 'Edit Staff Profile Icon/Button',
                            'staff.delete'            => 'Delete Staff Member Button',
                            'staff.create'            => 'Add New Staff Member Button',
                        ],
                    ],
                    'Departments' => [
                        'icon' => 'fa-sitemap',
                        'actions' => [
                            'departments.view'        => 'View Department Details Icon/Button',
                            'departments.edit'        => 'Edit Department Icon/Button',
                            'departments.delete'      => 'Delete Department Button',
                            'departments.create'      => 'Add New Department Button',
                        ],
                    ],
                    'Designations' => [
                        'icon' => 'fa-id-badge',
                        'actions' => [
                            'designations.manage'     => 'Manage Staff Designations Actions',
                        ],
                    ],
                ],
            ],

            // ── Human Resource Management ───────────────────────────────────
            'Human Resource Management' => [
                'icon' => 'fa-user-tie',
                'items' => [
                    'HR Dashboard & General' => [
                        'icon' => 'fa-gauge-high',
                        'actions' => [
                            'attendance.mark'         => 'Mark Daily / Bulk Attendance Button',
                        ],
                    ],
                    'Attendance Devices' => [
                        'icon' => 'fa-fingerprint',
                        'actions' => [
                            'attendance_devices.view'   => 'View Attendance Devices Table',
                            'attendance_devices.create' => 'Add Attendance Device Button',
                            'attendance_devices.edit'   => 'Edit / Toggle Status Device Icon/Button',
                            'attendance_devices.delete' => 'Delete Attendance Device Button',
                        ],
                    ],
                    'Device Mappings' => [
                        'icon' => 'fa-link',
                        'actions' => [
                            'staff_device_mappings.view'   => 'View Device Mappings Table',
                            'staff_device_mappings.create' => 'Add Device Mapping Button',
                            'staff_device_mappings.edit'   => 'Edit / Toggle Status Mapping Icon/Button',
                            'staff_device_mappings.delete' => 'Delete Device Mapping Button',
                        ],
                    ],
                    'Import Device Data' => [
                        'icon' => 'fa-file-import',
                        'actions' => [
                            'attendance_import.view'   => 'View Attendance Import Form & Recent Batches',
                            'attendance_import.create' => 'Upload & Preview & Commit Attendance Import Button',
                        ],
                    ],
                    'Leaves' => [
                        'icon' => 'fa-calendar-minus',
                        'actions' => [
                            'leaves.create'           => 'Submit Leave Request Button',
                            'leaves.approve'          => 'Approve / Reject Leave Buttons',
                        ],
                    ],
                    'Leave Types' => [
                        'icon' => 'fa-tag',
                        'actions' => [
                            'leave_types.manage'      => 'Manage Leave Types Actions',
                        ],
                    ],
                    'Payroll' => [
                        'icon' => 'fa-money-check-dollar',
                        'actions' => [
                            'payroll.generate'        => 'Generate Monthly Payroll Button',
                            'payroll.pay'             => 'Record Payroll Payment Button',
                            'payroll.edit'            => 'Edit Payroll Slip Icon/Button',
                            'payroll.delete'          => 'Delete Payroll Record Button',
                        ],
                    ],
                    'Salary Advances' => [
                        'icon' => 'fa-hand-holding-dollar',
                        'actions' => [
                            'advances.create'         => 'Request Salary Advance Button',
                            'advances.approve'        => 'Approve / Reject Advance Buttons',
                        ],
                    ],
                    'Shifts' => [
                        'icon' => 'fa-clock',
                        'actions' => [
                            'shifts.manage'           => 'Manage Shifts & Staff Assignments',
                        ],
                    ],
                ],
            ],

            // ── Vendors & Procurement ───────────────────────────────────────
            'Vendors & Procurement' => [
                'icon' => 'fa-cart-shopping',
                'items' => [
                    'Vendors & Purchasing' => [
                        'icon' => 'fa-truck-fast',
                        'actions' => [
                            'vendors.view'                   => 'View Vendor Profile Icon/Button',
                            'vendors.create'                 => 'Add Supplier / Vendor Button',
                            'vendors.edit'                   => 'Edit Vendor Profile Icon/Button',
                            'vendors.delete'                 => 'Delete Vendor Record Button',
                        ],
                    ],
                    'Purchase Requisitions' => [
                        'icon' => 'fa-file-circle-check',
                        'actions' => [
                            'purchase_requisitions.create'   => 'Create Purchase Requisition Button',
                            'purchase_requisitions.edit'     => 'Edit Purchase Requisition Icon/Button',
                            'purchase_requisitions.delete'   => 'Delete Purchase Requisition Button',
                            'purchase_requisitions.approve'  => 'Approve / Reject Requisition Buttons',
                        ],
                    ],
                    'Purchase Orders' => [
                        'icon' => 'fa-file-invoice',
                        'actions' => [
                            'purchase_orders.view'           => 'View Purchase Order / Invoice Details Icon',
                            'purchase_orders.create'         => 'Generate Purchase Order Button',
                            'purchase_orders.edit'           => 'Edit Purchase Order Icon/Button',
                            'purchase_orders.delete'         => 'Delete Purchase Order Button',
                            'purchase_orders.print'          => 'Print Purchase Order Button',
                        ],
                    ],
                    'Goods Receipt Notes' => [
                        'icon' => 'fa-truck-ramp-box',
                        'actions' => [
                            'goods_receipts.create'          => 'Record Goods Received Note (GRN) Button',
                        ],
                    ],
                    'Purchase Invoices' => [
                        'icon' => 'fa-receipt',
                        'actions' => [
                            'purchase_invoices.create'       => 'Record Vendor Invoice Button',
                        ],
                    ],
                    'Supplier Returns' => [
                        'icon' => 'fa-rotate-left',
                        'actions' => [
                            'supplier_returns.view'          => 'View Supplier Return Details Icon/Button',
                            'supplier_returns.create'        => 'Record Return to Supplier Button',
                            'supplier_returns.edit'          => 'Edit Draft Supplier Return Icon/Button',
                            'supplier_returns.complete'      => 'Complete / Process Supplier Return Button',
                            'supplier_returns.delete'        => 'Delete Draft Supplier Return Button',
                            'supplier_returns.print'         => 'Print Supplier Return Voucher Button',
                        ],
                    ],
                    'Vendor Payments' => [
                        'icon' => 'fa-credit-card',
                        'actions' => [
                            'vendor_payments.create'         => 'Record Vendor AP Payment Button',
                            'vendor_payments.edit'           => 'Edit Vendor AP Payment Icon/Button',
                            'vendor_payments.delete'         => 'Delete / Reverse Vendor AP Payment Button',
                        ],
                    ],
                ],
            ],

            // ── ERP Finance ─────────────────────────────────────────────────
            'ERP Finance' => [
                'icon' => 'fa-calculator',
                'items' => [
                    'General Ledger & Accounts' => [
                        'icon' => 'fa-book-journal-whills',
                        'actions' => [
                            'erp_coa.view'               => 'View COA Account Details Icon/Button',
                            'erp_coa.create'             => 'Add Account Button (Chart of Accounts)',
                            'erp_coa.edit'               => 'Edit Account Icon/Button (Chart of Accounts)',
                            'erp_coa.delete'             => 'Delete Account Icon/Button (Chart of Accounts)',
                            'erp_coa.view_inactive'      => 'View Inactive Accounts Button & List',
                            'erp_coa.reactivate'         => 'Reactivate Inactive Account Button',
                            'systematic_journals.view'   => 'View Systematic Journal Entry Icon/Button',
                            'systematic_journals.edit'   => 'Edit Systematic Journal Entry Button',
                            'systematic_journals.delete' => 'Delete Systematic Journal Entry Button',
                        ],
                    ],
                ],
            ],

            // ── Fixed Assets ERP ────────────────────────────────────────────
            'Fixed Assets ERP' => [
                'icon' => 'fa-truck-ramp-box',
                'items' => [
                    'Fixed Assets Register & Maintenance' => [
                        'icon' => 'fa-dolly',
                        'actions' => [
                            'assets.view'             => 'View Asset Register Item Icon/Button',
                            'assets.create'           => 'Add New Fixed Asset Button',
                            'assets.edit'             => 'Edit Fixed Asset Icon/Button',
                            'assets.delete'           => 'Delete Fixed Asset Button',
                            'assets.assign'           => 'Assign / Return Asset Button',
                            'assets.categories'       => 'Manage Categories & Types Actions',
                            'assets.maintenances'     => 'Schedule / Complete Maintenance Actions',
                        ],
                    ],
                ],
            ],

            // ── Inventory & Warehouse ───────────────────────────────────────
            'Inventory & Warehouse' => [
                'icon' => 'fa-warehouse',
                'items' => [
                    'Inventory & Warehouses' => [
                        'icon' => 'fa-boxes-stacked',
                        'actions' => [
                            'inventory_items.view'           => 'View Inventory Item Icon/Button',
                            'inventory_items.create'         => 'Add New Inventory Item Button',
                            'inventory_items.edit'           => 'Edit Inventory Item Icon/Button',
                            'inventory_items.delete'         => 'Delete Inventory Item Button',
                            'inventory_categories.manage'    => 'Edit / Delete Inventory Categories Buttons',
                            'inventory_stock.adjust'         => 'Adjust Stock / Opening Balance Button',
                            'inventory_requests.create'      => 'Create Stock Requisition Button',
                            'inventory_requests.approve'     => 'Approve / Issue Stock Request Buttons',
                            'inventory_transfers.create'     => 'Create Stock Transfer Button',
                            'inventory_transfers.complete'   => 'Complete / Cancel Stock Transfer Buttons',
                        ],
                    ],
                ],
            ],

            // ── Administration ──────────────────────────────────────────────
            'Administration' => [
                'icon' => 'fa-gears',
                'items' => [
                    'User Management' => [
                        'icon' => 'fa-users',
                        'actions' => [
                            'users.view'              => 'View User Account Details Icon/Button',
                            'users.create'            => 'Create User Account Button',
                            'users.edit'              => 'Edit User Account Icon/Button',
                            'users.delete'            => 'Delete User Account Button',
                            'users.permissions'       => 'Manage User Permissions Overrides Button',
                        ],
                    ],
                    'System Settings' => [
                        'icon' => 'fa-sliders',
                        'actions' => [
                            'system_roles.manage'     => 'Role Management & Permissions Actions',
                            'system_backups.trigger'  => 'Trigger Database Backup Button',
                            'system_backups.restore'  => 'Restore / Download Backup Button',
                        ],
                    ],
                    'Audit Logs' => [
                        'icon' => 'fa-file-shield',
                        'actions' => [
                            'audit_logs.view'         => 'View System Audit Logs Details Button',
                        ],
                    ],
                ],
            ],

            // ── Subscription Management ─────────────────────────────────────
            'Subscription Management' => [
                'icon' => 'fa-id-card-clip',
                'items' => [
                    'Subscription Customers' => [
                        'icon' => 'fa-building-user',
                        'actions' => [
                            'subscriptions.customers.create' => 'Add New Customer Organization Button',
                            'subscriptions.customers.edit'   => 'Edit Customer Organization Button',
                            'subscriptions.customers.delete' => 'Delete Customer Organization Button',
                        ],
                    ],
                    'Subscription Plans' => [
                        'icon' => 'fa-layer-group',
                        'actions' => [
                            'subscriptions.plans.create' => 'Create Subscription Plan Button',
                            'subscriptions.plans.edit'   => 'Edit Subscription Plan Button',
                            'subscriptions.plans.toggle' => 'Activate / Deactivate Plan Button',
                            'subscriptions.plans.delete' => 'Delete Subscription Plan Button',
                        ],
                    ],
                    'Subscription Lifecycle' => [
                        'icon' => 'fa-rotate',
                        'actions' => [
                            'subscriptions.assign'  => 'Assign Subscription Plan Button',
                            'subscriptions.renew'   => 'Renew Customer Subscription Button',
                            'subscriptions.suspend' => 'Suspend / Reactivate Subscription Button',
                        ],
                    ],
                    'Subscription Payments' => [
                        'icon' => 'fa-receipt',
                        'actions' => [
                            'subscriptions.payments.create' => 'Record Manual Payment Button',
                            'subscriptions.payments.print'  => 'Print Payment Receipt Button',
                        ],
                    ],
                ],
            ],

            // ── Root Administrator ───────────────────────────────────────────
            'Root Administrator' => [
                'icon' => 'fa-shield-halved',
                'items' => [
                    'RA Dashboard' => [
                        'icon' => 'fa-gauge-high',
                        'actions' => [
                            'ra.dashboard.view'             => 'View RA Dashboard',
                        ],
                    ],
                    'RA User Management' => [
                        'icon' => 'fa-users-gear',
                        'actions' => [
                            'ra.user_management.view'       => 'View RA User Management Section',
                            'ra.user_management.create'     => 'Create User via RA Panel',
                            'ra.user_management.edit'       => 'Edit User via RA Panel',
                            'ra.user_management.delete'     => 'Delete User via RA Panel',
                        ],
                    ],
                    'RA Role Management' => [
                        'icon' => 'fa-shield-halved',
                        'actions' => [
                            'ra.role_management.view'       => 'View Role Management Section',
                            'ra.role_management.create'     => 'Create Role via RA Panel',
                            'ra.role_management.edit'       => 'Edit Role via RA Panel',
                            'ra.role_management.delete'     => 'Delete Role via RA Panel',
                        ],
                    ],
                    'RA Radiology Services' => [
                        'icon' => 'fa-x-ray',
                        'actions' => [
                            'ra.radiology.view'             => 'View Radiology Service Types',
                            'ra.radiology.create'           => 'Add Radiology Service Type',
                            'ra.radiology.edit'             => 'Edit Radiology Service Type',
                            'ra.radiology.delete'           => 'Delete Radiology Service Type',
                        ],
                    ],
                    'RA System Settings' => [
                        'icon' => 'fa-gears',
                        'actions' => [
                            'ra.system_settings.view'       => 'View System Settings',
                            'ra.system_settings.edit'       => 'Update System Settings',
                        ],
                    ],
                    'RA Sessions & Security' => [
                        'icon' => 'fa-users-line',
                        'actions' => [
                            'ra.sessions.view'              => 'View Sessions & Security Panel',
                            'ra.sessions.manage'            => 'Force Logout / Kill Sessions',
                        ],
                    ],
                    'RA Audit Logs' => [
                        'icon' => 'fa-scroll',
                        'actions' => [
                            'ra.audit_logs.view'            => 'View RA Audit Logs',
                        ],
                    ],
                    'RA Backup & Restore' => [
                        'icon' => 'fa-database',
                        'actions' => [
                            'ra.backups.view'               => 'View Backup & Restore Panel',
                            'ra.backups.trigger'            => 'Trigger Database Backup',
                            'ra.backups.restore'            => 'Restore / Download Backup',
                        ],
                    ],
                    'RA Hospital Settings' => [
                        'icon' => 'fa-hospital',
                        'actions' => [
                            'ra.hospital_settings.view'     => 'View Hospital Settings',
                            'ra.hospital_settings.edit'     => 'Update Hospital Settings',
                        ],
                    ],
                    'RA Footer Settings' => [
                        'icon' => 'fa-shoe-prints',
                        'actions' => [
                            'ra.footer_settings.view'       => 'View Footer Settings',
                            'ra.footer_settings.edit'       => 'Update Footer Settings',
                        ],
                    ],
                ],
            ],

            // ── Doctor Analytics ─────────────────────────────────────────────────────────
            'Doctor Analytics' => [
                'icon' => 'fa-chart-line',
                'items' => [
                    'Performance & Revenue' => [
                        'icon'    => 'fa-chart-pie',
                        'actions' => [
                            'doctor_analytics.show_detail' => 'View Individual Doctor Detail (Row / Arrow Button)',
                            'doctor_analytics.export_pdf'  => 'Export PDF Report Button',
                            'doctor_analytics.print'       => 'Print Page Button',
                        ],
                    ],
                    'My Performance & Financials' => [
                        'icon'    => 'fa-file-invoice-dollar',
                        'actions' => [
                            'doctor_my_report.export' => 'Export / Print View Button',
                            'doctor_my_report.print'  => 'Print Page Button',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Get the populated hierarchy tree with checked counts.
     *
     * @param array<string>|null $roleActions
     * @return array<string, array{icon: string, group_total: int, group_checked: int, items: array<string, array{icon: string, total: int, checked: int, actions: array<string, string>}>}>
     */
    public static function getTree(?array $roleActions = null): array
    {
        $isDefaultAll = ($roleActions === null);
        $roleActions = $roleActions ?? [];
        $legacyPatientTabsDefault = !$isDefaultAll && self::isLegacyPatientTabsDefault($roleActions);
        $legacyErpCoaDefault      = !$isDefaultAll && self::isLegacyErpCoaDefault($roleActions);
        $def = static::treeDefinition();
        $result = [];

        foreach ($def as $groupName => $groupData) {
            $groupTotal = 0;
            $groupChecked = 0;
            $itemsData = [];

            foreach ($groupData['items'] as $itemName => $itemData) {
                $actions = $itemData['actions'] ?? [];
                $total = count($actions);
                $checked = 0;

                foreach (array_keys($actions) as $actKey) {
                    $defaultGranted = ($legacyPatientTabsDefault && in_array($actKey, self::patientTabKeys(), true))
                        || ($legacyErpCoaDefault && in_array($actKey, self::erpCoaKeys(), true));
                    if ($isDefaultAll || $defaultGranted || in_array($actKey, $roleActions, true)) {
                        $checked++;
                    }
                }

                $groupTotal += $total;
                $groupChecked += $checked;

                $itemsData[$itemName] = [
                    'icon'    => $itemData['icon'] ?? 'fa-cube',
                    'total'   => $total,
                    'checked' => $checked,
                    'actions' => $actions,
                ];
            }

            $result[$groupName] = [
                'icon'          => $groupData['icon'] ?? 'fa-folder',
                'group_total'   => $groupTotal,
                'group_checked' => $groupChecked,
                'items'         => $itemsData,
            ];
        }

        return $result;
    }

    /**
     * Grouped action controls for Role Management UI (flat key format for backward compatibility).
     *
     * @return array<string, array<string, string>>
     */
    public static function groups(): array
    {
        $groups = [];
        foreach (static::treeDefinition() as $groupName => $groupData) {
            foreach ($groupData['items'] as $itemName => $itemData) {
                $groups["{$groupName}: {$itemName}"] = $itemData['actions'];
            }
        }
        return $groups;
    }

    /**
     * Map each Level 3 action key to its corresponding Level 2 permission requirement.
     * Level 3 will NEVER grant visibility if the user does not possess the Level 2 permission.
     *
     * @return array<string, string>
     */
    public static function permissionMap(): array
    {
        return [
            // Patients
            'patients.view'               => 'patients.view',
            'patients.edit'               => 'patients.edit',
            'patients.delete'             => 'patients.delete',
            'patients.quick_create'       => 'patients.create',
            'patients.medical_report'     => 'medical_reports.view',
            'patients.export'             => 'patients.export',
            'patients.print'              => 'patients.print',
            'patients.tab_appointments'   => 'patients.view',
            'patients.tab_admissions'     => 'patients.view',
            'patients.tab_emergency'      => 'patients.view',
            'patients.tab_bills'          => 'patients.view',
            'patients.tab_prescriptions'  => 'patients.view',
            'patients.tab_pharmacy'       => 'patients.view',
            'patients.tab_labs'           => 'patients.view',
            'patients.tab_radiology'      => 'patients.view',
            'patients.tab_operations'     => 'patients.view',
            'patients.tab_referrals'      => 'patients.view',
            'patients.tab_ambulance'      => 'patients.view',
            'patients.tab_maternity'      => 'patients.view',
            'patients.tab_blood_requests' => 'patients.view',
            'patients.tab_blood_issues'   => 'patients.view',

            // Appointments & Queue
            'appointments.view'       => 'appointments.view',
            'appointments.edit'       => 'appointments.edit',
            'appointments.delete'     => 'appointments.delete',
            'appointments.print'      => 'appointments.view',
            'appointments.cancel'     => 'appointments.cancel',
            'appointments.complete'   => 'appointments.complete',
            'appointments.start'      => 'appointments.edit',
            'appointments.quick_book' => 'appointments.create',
            'appointments.book'       => 'appointments.create',
            'queue.emergency_cases'   => 'emergency.view',

            // Doctors & Staff
            'doctors.view'            => 'staff.view',
            'doctors.edit'            => 'staff.edit',
            'doctors.delete'          => 'staff.delete',
            'doctors.create'          => 'staff.create',
            'staff.view'              => 'staff.view',
            'staff.edit'              => 'staff.edit',
            'staff.delete'            => 'staff.delete',
            'staff.create'            => 'staff.create',

            // Departments
            'departments.view'        => 'departments.view',
            'departments.edit'        => 'departments.edit',
            'departments.delete'      => 'departments.delete',
            'departments.create'      => 'departments.create',

            // Billing
            'billing.view'            => 'billing.view',
            'billing.edit'            => 'billing.edit',
            'billing.delete'          => 'billing.delete',
            'billing.create'          => 'billing.create',
            'billing.record_payment'  => 'billing.record_payment',
            'billing.print'           => 'billing.print',
            'billing.download_pdf'    => 'billing.print',

            // Discount Control
            'discounts.view_requests'    => 'discounts.view_requests',
            'discounts.create_request'   => 'discounts.create_request',
            'discounts.approve_request'  => 'discounts.approve_request',
            'discounts.reject_request'   => 'discounts.reject_request',
            'discounts.correct_approved' => 'discounts.correct_approved',
            'discount.manage_limits'     => 'discount.manage_limits',

            // IPD Admissions, Wards & Beds
            'admissions.view'         => 'admissions.view',
            'admissions.edit'         => 'admissions.edit',
            'admissions.delete'       => 'admissions.delete',
            'admissions.create'       => 'admissions.create',
            'admissions.discharge'    => 'admissions.discharge',
            'admissions.generate_bill'=> 'billing.create',
            'wards.create'            => 'wards.create',
            'wards.edit'              => 'wards.edit',
            'wards.delete'            => 'wards.delete',
            'beds.create'             => 'beds.create',
            'beds.edit'               => 'beds.edit',
            'beds.delete'             => 'beds.delete',

            // Emergency
            'emergency.view'          => 'emergency.view',
            'emergency.edit'          => 'emergency.edit',
            'emergency.delete'        => 'emergency.delete',
            'emergency.create'        => 'emergency.create',
            'emergency.discharge'     => 'emergency.discharge',
            'emergency.convert_ipd'   => 'admissions.create',
            'emergency.convert_opd'   => 'appointments.create',

            // Operations
            'operations.view'         => 'operations.view',
            'operations.edit'         => 'operations.edit',
            'operations.delete'       => 'operations.delete',
            'operations.create'       => 'operations.create',
            'operations.complete'     => 'operations.complete',
            'operations.cancel'       => 'operations.cancel',

            // Nursing
            'nursing.view'            => 'nursing.view',
            'nursing.vitals'          => 'nursing.view',
            'nursing.notes'           => 'nursing.view',

            // Nursing MAR
            'nursing_mar.view'        => 'nursing_mar.view',
            'nursing_mar.schedule'    => 'nursing_mar.schedule',
            'nursing_mar.administer'  => 'nursing_mar.administer',
            'nursing_mar.history'     => 'nursing_mar.history',
            'nursing_mar.discontinue' => 'nursing_mar.discontinue',

            // Radiology
            'radiology.view'           => 'radiology.view',
            'radiology.edit'           => 'radiology.edit',
            'radiology.delete'         => 'radiology.delete',
            'radiology.create'         => 'radiology.create',
            'radiology.complete'       => 'radiology.approve',
            'radiology.print'          => 'radiology.print',
            'radiology.payment_status' => 'radiology.payment_status',
            'radiology.service_types'  => 'radiology.manage',

            // Referrals
            'referrals.view'          => 'referrals.view',
            'referrals.edit'          => 'referrals.edit',
            'referrals.delete'        => 'referrals.delete',
            'referrals.create'        => 'referrals.create',
            'referrals.accept'        => 'referrals.edit',
            'referrals.complete'      => 'referrals.approve',
            'referrals.cancel'        => 'referrals.delete',

            // Blood Bank
            'blood_bank.view'         => 'blood_bank.view',
            'blood_bank.approve'      => 'blood_bank.approve',
            'blood_bank.reject'       => 'blood_bank.approve',
            'blood_bank.dispense'     => 'blood_bank.dispense',
            'blood_bank.delete'       => 'blood_bank.delete',
            'blood_bank.transfer'     => 'blood_bank.create',
            'blood_donors.create'     => 'blood_bank.create',
            'blood_donors.edit'       => 'blood_bank.edit',
            'blood_donors.delete'     => 'blood_bank.delete',
            'blood_donations.create'  => 'blood_bank.create',
            'blood_donations.edit'    => 'blood_bank.edit',
            'blood_donations.delete'  => 'blood_bank.delete',

            // Ambulance
            'ambulance.view'             => 'ambulance.view',
            'ambulance.create'           => 'ambulance.create',
            'ambulance.edit'             => 'ambulance.edit',
            'ambulance.delete'           => 'ambulance.delete',
            'ambulance_drivers.create'   => 'ambulance.create',
            'ambulance_drivers.edit'     => 'ambulance.edit',
            'ambulance_drivers.delete'   => 'ambulance.delete',
            'ambulance_requests.create'   => 'ambulance.create',
            'ambulance_requests.dispatch' => 'ambulance.edit',
            'ambulance_requests.complete' => 'ambulance.approve',
            'ambulance_requests.cancel'   => 'ambulance.delete',

            // Pharmacy & Prescriptions
            'prescriptions.view'      => 'prescriptions.view',
            'prescriptions.create'    => 'prescriptions.create',
            'prescriptions.edit'      => 'prescriptions.edit',
            'prescriptions.delete'    => 'prescriptions.delete',
            'prescriptions.print'     => 'prescriptions.print',
            'pharmacy_sales.view'            => 'pharmacy_sales.view',
            'pharmacy_sales.create'          => 'pharmacy_sales.create',
            'pharmacy_sales.edit'            => 'pharmacy_sales.edit',
            'pharmacy_sales.delete'          => 'pharmacy_sales.delete',
            'pharmacy_sales.print'           => 'pharmacy_sales.print',
            'pharmacy_sales.return'          => 'pharmacy_sales.return',
            'pharmacy_sales.collect_payment' => 'pharmacy_sales.collect_payment',
            'medicines.view'          => 'medicines.view',
            'medicines.create'        => 'medicines.create',
            'medicines.edit'          => 'medicines.edit',
            'medicines.delete'        => 'medicines.delete',
            'medicines.units'         => 'units.view',

            // Laboratories
            'lab_reports.view'           => 'lab_reports.view',
            'lab_reports.create'         => 'lab_reports.create',
            'lab_reports.edit'           => 'lab_reports.edit',
            'lab_reports.delete'         => 'lab_reports.delete',
            'lab_reports.print'          => 'lab_reports.print',
            'lab_reports.download_pdf'   => 'lab_reports.print',
            'lab_reports.payment_status' => 'lab_reports.payment_status',
            'lab_tests.create'           => 'lab_tests.create',
            'lab_tests.edit'             => 'lab_tests.edit',
            'lab_tests.delete'           => 'lab_tests.delete',

            // HRM & Payroll
            'attendance.mark'         => 'hrm.create',
            'attendance_devices.view'   => 'attendance_devices.view',
            'attendance_devices.create' => 'attendance_devices.create',
            'attendance_devices.edit'   => 'attendance_devices.edit',
            'attendance_devices.delete' => 'attendance_devices.delete',
            'staff_device_mappings.view'   => 'staff_device_mappings.view',
            'staff_device_mappings.create' => 'staff_device_mappings.create',
            'staff_device_mappings.edit'   => 'staff_device_mappings.edit',
            'staff_device_mappings.delete' => 'staff_device_mappings.delete',
            'attendance_import.view'   => 'attendance_import.view',
            'attendance_import.create' => 'attendance_import.create',
            'leaves.create'           => 'leaves.create',
            'leaves.approve'          => 'leaves.approve',
            'leave_types.manage'      => 'leave_types.view',
            'payroll.generate'        => 'payroll.create',
            'payroll.pay'             => 'payroll.approve',
            'payroll.edit'            => 'payroll.edit',
            'payroll.delete'          => 'payroll.delete',
            'advances.create'         => 'advances.create',
            'advances.approve'        => 'advances.approve',
            'shifts.manage'           => 'shifts.view',
            'designations.manage'     => 'designations.view',

            // Accounts & Expenses
            'accounts.view'           => 'accounts.view',
            'accounts.create'         => 'accounts.create',
            'accounts.edit'           => 'accounts.edit',
            'accounts.delete'         => 'accounts.delete',
            'expenses.view'           => 'expenses.view',
            'expenses.create'         => 'expenses.create',
            'expenses.edit'           => 'expenses.edit',
            'expenses.delete'         => 'expenses.delete',
            'expenses.approve'        => 'expenses.approve',

            // Systematic Journal Entries & ERP Chart of Accounts
            'erp_coa.view'               => 'erp.view',
            'erp_coa.create'             => 'erp.create',
            'erp_coa.edit'               => 'erp.edit',
            'erp_coa.delete'             => 'erp.delete',
            'erp_coa.view_inactive'      => 'erp.view',
            'erp_coa.reactivate'         => 'erp.edit',
            'systematic_journals.view'   => 'erp.view',
            'systematic_journals.edit'   => 'erp.edit',
            'systematic_journals.delete' => 'erp.delete',

            // Vendors & Procurement
            'vendors.view'                   => 'procurement.view',
            'vendors.create'                 => 'procurement.create',
            'vendors.edit'                   => 'procurement.edit',
            'vendors.delete'                 => 'procurement.delete',
            'purchase_requisitions.create'   => 'procurement.create',
            'purchase_requisitions.edit'     => 'procurement.edit',
            'purchase_requisitions.delete'   => 'procurement.delete',
            'purchase_requisitions.approve'  => 'procurement.approve',
            'purchase_orders.view'           => 'procurement.view',
            'purchase_orders.create'         => 'procurement.create',
            'purchase_orders.edit'           => 'procurement.edit',
            'purchase_orders.delete'         => 'procurement.delete',
            'purchase_orders.print'          => 'procurement.print',
            'goods_receipts.create'          => 'procurement.create',
            'purchase_invoices.create'       => 'procurement.create',
            'supplier_returns.view'          => 'procurement.view',
            'supplier_returns.create'        => 'procurement.create',
            'supplier_returns.edit'          => 'procurement.edit',
            'supplier_returns.complete'      => 'procurement.approve',
            'supplier_returns.delete'        => 'procurement.delete',
            'supplier_returns.print'         => 'procurement.print',
            'vendor_payments.create'         => 'procurement.create',
            'vendor_payments.edit'           => 'procurement.edit',
            'vendor_payments.delete'         => 'procurement.delete',

            // Maternal & Child
            'maternity.view'               => 'maternity.view',
            'maternity.create'             => 'maternity.create',
            'maternity.edit'               => 'maternity.edit',
            'maternity.delete'             => 'maternity.delete',
            'maternity.anc'                => 'maternity.anc',
            'maternity.delivery'           => 'maternity.delivery',
            'maternity.newborn'            => 'maternity.newborn',
            'maternity.partograph.view'    => 'maternity.view',
            'maternity.partograph.create'  => 'maternity.create',
            'maternity.partograph.edit'    => 'maternity.edit',
            'maternity.partograph.delete'  => 'maternity.delete',

            // Fixed Assets
            'assets.view'             => 'assets.view',
            'assets.create'           => 'assets.create',
            'assets.edit'             => 'assets.edit',
            'assets.delete'           => 'assets.delete',
            'assets.assign'           => 'assets.assign',
            'assets.categories'       => 'assets.view',
            'assets.maintenances'     => 'assets.edit',

            // Insurance Management
            'insurance.view'                   => 'insurance.view',
            'insurance.claims.adjudicate'      => 'insurance.claims.adjudicate',
            'insurance.claims.resolve_dispute' => 'insurance.claims.resolve_dispute',
            'insurance.claims.remittance'      => 'insurance.claims.remittance',
            'insurance.cards.view'             => 'insurance.cards.view',
            'insurance.cards.create'           => 'insurance.cards.create',
            'insurance.cards.edit'             => 'insurance.cards.edit',
            'insurance.cards.delete'           => 'insurance.cards.delete',
            'insurance.plans.view'             => 'insurance.plans.view',
            'insurance.plans.create'           => 'insurance.plans.create',
            'insurance.plans.edit'             => 'insurance.plans.edit',
            'insurance.plans.delete'           => 'insurance.plans.delete',
            'insurance.providers.view'         => 'insurance.providers.view',
            'insurance.providers.create'       => 'insurance.providers.create',
            'insurance.providers.edit'         => 'insurance.providers.edit',
            'insurance.providers.delete'       => 'insurance.providers.delete',
            'insurance.organizations.view'     => 'insurance.organizations.view',
            'insurance.organizations.create'   => 'insurance.organizations.create',
            'insurance.organizations.edit'     => 'insurance.organizations.edit',
            'insurance.organizations.delete'   => 'insurance.organizations.delete',

            // Inventory & Warehouse Stock
            'inventory_items.view'           => 'erp.view',
            'inventory_items.create'         => 'erp.create',
            'inventory_items.edit'           => 'erp.edit',
            'inventory_items.delete'         => 'erp.delete',
            'inventory_categories.manage'    => 'inventory.edit',
            'inventory_stock.adjust'         => 'erp.create',
            'inventory_requests.create'      => 'erp.create',
            'inventory_requests.approve'     => 'erp.approve',
            'inventory_transfers.create'     => 'erp.create',
            'inventory_transfers.complete'   => 'erp.approve',

            // Users & Administration
            'users.view'              => 'user_management.view',
            'users.create'            => 'user_management.create',
            'users.edit'              => 'user_management.edit',
            'users.delete'            => 'user_management.delete',
            'users.permissions'       => 'user_management.manage',
            'system_roles.manage'     => 'settings.manage',
            'system_backups.trigger'  => 'settings.manage',
            'system_backups.restore'  => 'settings.manage',
            'audit_logs.view'         => 'audit_logs.view',

            // Root Administrator
            'ra.dashboard.view'             => 'ra.dashboard.view',
            'ra.user_management.view'       => 'ra.user_management.view',
            'ra.user_management.create'     => 'ra.user_management.create',
            'ra.user_management.edit'       => 'ra.user_management.edit',
            'ra.user_management.delete'     => 'ra.user_management.delete',
            'ra.role_management.view'       => 'ra.role_management.view',
            'ra.role_management.create'     => 'ra.role_management.create',
            'ra.role_management.edit'       => 'ra.role_management.edit',
            'ra.role_management.delete'     => 'ra.role_management.delete',
            'ra.radiology.view'             => 'ra.radiology.view',
            'ra.radiology.create'           => 'ra.radiology.create',
            'ra.radiology.edit'             => 'ra.radiology.edit',
            'ra.radiology.delete'           => 'ra.radiology.delete',
            'ra.system_settings.view'       => 'ra.system_settings.view',
            'ra.system_settings.edit'       => 'ra.system_settings.edit',
            'ra.sessions.view'              => 'ra.sessions.view',
            'ra.sessions.manage'            => 'ra.sessions.manage',
            'ra.audit_logs.view'            => 'ra.audit_logs.view',
            'ra.backups.view'               => 'ra.backups.view',
            'ra.backups.trigger'            => 'ra.backups.trigger',
            'ra.backups.restore'            => 'ra.backups.restore',
            'ra.hospital_settings.view'     => 'ra.hospital_settings.view',
            'ra.hospital_settings.edit'     => 'ra.hospital_settings.edit',
            'ra.footer_settings.view'       => 'ra.footer_settings.view',
            'ra.footer_settings.edit'       => 'ra.footer_settings.edit',

            // Doctor Analytics — Performance & Revenue
            'doctor_analytics.show_detail' => 'doctor_analytics.view',
            'doctor_analytics.export_pdf'  => 'doctor_analytics.export',
            'doctor_analytics.print'       => 'doctor_analytics.view',

            // Doctor Analytics — My Performance & Financials
            'doctor_my_report.export' => 'doctor_my_report.export',
            'doctor_my_report.print'  => 'doctor_my_report.view',

            // Subscription Management
            'subscriptions.customers.create' => 'subscriptions.customers.create',
            'subscriptions.customers.edit'   => 'subscriptions.customers.edit',
            'subscriptions.customers.delete' => 'subscriptions.customers.delete',
            'subscriptions.plans.create'     => 'subscriptions.plans.manage',
            'subscriptions.plans.edit'       => 'subscriptions.plans.manage',
            'subscriptions.plans.toggle'     => 'subscriptions.plans.manage',
            'subscriptions.plans.delete'     => 'subscriptions.plans.manage',
            'subscriptions.assign'           => 'subscriptions.assign',
            'subscriptions.renew'            => 'subscriptions.renew',
            'subscriptions.suspend'          => 'subscriptions.suspend',
            'subscriptions.payments.create'  => 'subscriptions.payments.create',
            'subscriptions.payments.print'   => 'subscriptions.payments.view',
        ];
    }

    /**
     * Get all registered action control keys.
     *
     * @return string[]
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::groups() as $actions) {
            $keys = array_merge($keys, array_keys($actions));
        }
        return array_values(array_unique($keys));
    }

    /**
     * Get the required Level 2 permission slug for an action key.
     *
     * @param string $actionKey
     * @return string|null
     */
    public static function getRequiredPermission(string $actionKey): ?string
    {
        $map = self::permissionMap();
        return $map[$actionKey] ?? null;
    }

    /**
     * All 14 Patient Directory profile tab action-control keys.
     *
     * @return string[]
     */
    public static function patientTabKeys(): array
    {
        return [
            'patients.tab_appointments',
            'patients.tab_admissions',
            'patients.tab_emergency',
            'patients.tab_bills',
            'patients.tab_prescriptions',
            'patients.tab_pharmacy',
            'patients.tab_labs',
            'patients.tab_radiology',
            'patients.tab_operations',
            'patients.tab_referrals',
            'patients.tab_ambulance',
            'patients.tab_maternity',
            'patients.tab_blood_requests',
            'patients.tab_blood_issues',
        ];
    }

    /**
     * All Chart of Accounts action-control keys.
     *
     * @return string[]
     */
    public static function erpCoaKeys(): array
    {
        return [
            'erp_coa.view',
            'erp_coa.create',
            'erp_coa.edit',
            'erp_coa.delete',
            'erp_coa.view_inactive',
            'erp_coa.reactivate',
        ];
    }

    /**
     * True when a role's saved action_controls array predates Patient Profile Tabs configuration.
     */
    public static function isLegacyPatientTabsDefault(array $actionControls): bool
    {
        return empty(array_intersect($actionControls, self::patientTabKeys()))
            && !in_array('patients.tabs_configured', $actionControls, true);
    }

    /**
     * True when a role's saved action_controls array predates ERP COA action-control configuration.
     */
    public static function isLegacyErpCoaDefault(array $actionControls): bool
    {
        return empty(array_intersect($actionControls, self::erpCoaKeys()))
            && !in_array('erp_coa.configured', $actionControls, true);
    }
}