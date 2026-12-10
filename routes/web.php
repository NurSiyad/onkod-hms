<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect(\App\Services\SidebarService::resolveLandingPageUrl(auth()->user()));
    }
    return view('auth.login');
});

Auth::routes(['verify' => true]);

Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

    // Profile Settings
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [App\Http\Controllers\ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::post('/profile/avatar/remove', [App\Http\Controllers\ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');

    // Mandatory Password Change
    Route::get('/password/change', [App\Http\Controllers\Auth\PasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/password/change', [App\Http\Controllers\Auth\PasswordChangeController::class, 'update'])->name('password.change.update');

    // Users (Staff) Management - Admins only
    Route::middleware(['role:super_admin,admin'])->group(function () {
        Route::resource('users', App\Http\Controllers\UserController::class);
        Route::resource('departments', App\Http\Controllers\DepartmentController::class)->except(['index']);
    });
    // Public/Shared read route for departments
    Route::get('departments', [App\Http\Controllers\DepartmentController::class, 'index'])->name('departments.index');

    // Doctor Management: Admins manage, others can view
    Route::middleware(['role:super_admin,admin'])->group(function () {
        Route::get('staff/import-template', [App\Http\Controllers\StaffController::class, 'downloadTemplate'])->name('staff.import_template');
        Route::post('staff/import', [App\Http\Controllers\StaffController::class, 'import'])->name('staff.import');
        Route::resource('staff', App\Http\Controllers\StaffController::class)->except(['index', 'show']);
        Route::resource('doctors', App\Http\Controllers\DoctorController::class);
    });
    Route::get('staff', [App\Http\Controllers\StaffController::class, 'index'])->name('staff.index');
    Route::get('staff/{staff}', [App\Http\Controllers\StaffController::class, 'show'])->name('staff.show');

    // Patient Management: Staff manages, patients can view own profile (WAIT, patients no longer view themselves)
    // Removed patient role from middleware
    Route::middleware(['role:super_admin,admin,receptionist,nurse,doctor'])->group(function () {
        Route::get('patients/import-template', [App\Http\Controllers\PatientController::class, 'downloadTemplate'])->name('patients.import_template');
        Route::post('patients/import', [App\Http\Controllers\PatientController::class, 'import'])->name('patients.import');
        Route::get('patient-files/view', [App\Http\Controllers\PatientController::class, 'viewFile'])->name('patient_files.view');
        Route::get('patient-files/download', [App\Http\Controllers\PatientController::class, 'downloadFile'])->name('patient_files.download');
        Route::resource('patients', App\Http\Controllers\PatientController::class);
    });

    // Patient Medical Report (accessible to all roles that can view patients)
    Route::get('reports/medical', [App\Http\Controllers\PatientReportController::class, 'index'])->name('reports.medical');

    // Custom appointment routes (available to all authenticated users)
    Route::get('appointments/create', [App\Http\Controllers\AppointmentController::class, 'create'])->name('appointments.create');
    Route::get('appointments/next-token', [App\Http\Controllers\AppointmentController::class, 'getNextToken'])->name('appointments.next_token');
    Route::post('appointments', [App\Http\Controllers\AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('appointments', [App\Http\Controllers\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('appointments/{appointment}', [App\Http\Controllers\AppointmentController::class, 'show'])->name('appointments.show');

    // Quick Appointment: Register new patient + book appointment in one step
    Route::post('appointments/quick', [App\Http\Controllers\AppointmentController::class, 'quickStore'])->name('appointments.quick_store');

    // Appointment Management & Queue (restricted by role)
    Route::middleware(['role:super_admin,admin,receptionist,doctor'])->group(function () {
        Route::resource('appointments', App\Http\Controllers\AppointmentController::class)->except(['index', 'create', 'store', 'show']);
        Route::get('queue', [App\Http\Controllers\QueueController::class, 'index'])->name('queue.index');
        Route::get('queue/patient/{patient}/today-lab-tests', [App\Http\Controllers\QueueController::class, 'getTodayLabTests'])->name('queue.patient.lab_tests');
        Route::get('queue/patient/{patient}/today-radiology', [App\Http\Controllers\QueueController::class, 'getTodayRadiologyRequests'])->name('queue.patient.radiology');
        Route::post('queue/{appointment}/status', [App\Http\Controllers\QueueController::class, 'updateStatus'])->name('queue.updateStatus');
    });

    // Billing & Accounting: Accountants & Admin generate, others can view index/show
    // Billing: Admin, accountant, receptionist, doctor can manage bills
    Route::middleware(['role:super_admin,admin,accountant,receptionist,doctor'])->group(function () {
        Route::get('bills/check-consultation-fee', [App\Http\Controllers\BillController::class, 'checkConsultationFee'])->name('bills.check_consultation_fee');
        Route::get('bills/appointment-services', [App\Http\Controllers\BillController::class, 'getAppointmentServices'])->name('bills.appointment_services');
        Route::get('bills/patient-appointments', [App\Http\Controllers\BillController::class, 'getPatientAppointments'])->name('bills.patient_appointments');
        Route::resource('bills', App\Http\Controllers\BillController::class)->except(['index', 'show']);
        Route::post('bills/{bill}/mark-paid', [App\Http\Controllers\BillController::class, 'markPaid'])->name('bills.markPaid');
        Route::post('bills/{bill}/pay', [App\Http\Controllers\BillController::class, 'pay'])->name('bills.pay');

        // Bill Payment History Transactions (Edit / Delete)
        Route::get('bills/{bill}/payments/{transaction}/edit', [App\Http\Controllers\BillPaymentController::class, 'edit'])->name('bills.payments.edit');
        Route::put('bills/{bill}/payments/{transaction}',      [App\Http\Controllers\BillPaymentController::class, 'update'])->name('bills.payments.update');
        Route::delete('bills/{bill}/payments/{transaction}',   [App\Http\Controllers\BillPaymentController::class, 'destroy'])->name('bills.payments.destroy');
    });

    // Expenses & Accounts: Admin and accountant only
    Route::middleware(['role:super_admin,admin,accountant'])->group(function () {
        // Expenses Management
        Route::resource('expenses', App\Http\Controllers\ExpenseController::class);

        // Accounts Management
        Route::get('accounts/transfer',             [App\Http\Controllers\AccountController::class, 'showTransfer'])->name('accounts.transfer');
        Route::post('accounts/transfer',            [App\Http\Controllers\AccountController::class, 'processTransfer'])->name('accounts.processTransfer');
        Route::get('accounts/{account}/statement',  [App\Http\Controllers\AccountController::class, 'statement'])->name('accounts.statement');
        Route::get('accounts/{account}/deposit',    [App\Http\Controllers\AccountController::class, 'showDeposit'])->name('accounts.deposit');
        Route::post('accounts/{account}/deposit',   [App\Http\Controllers\AccountController::class, 'processDeposit'])->name('accounts.processDeposit');
        Route::get('accounts/{account}/withdraw',   [App\Http\Controllers\AccountController::class, 'showWithdraw'])->name('accounts.withdraw');
        Route::post('accounts/{account}/withdraw',  [App\Http\Controllers\AccountController::class, 'processWithdraw'])->name('accounts.processWithdraw');

        // Account Transaction CRUD
        Route::get('accounts/{account}/transactions/{transaction}',        [App\Http\Controllers\AccountController::class, 'showTransaction'])->name('accounts.transactions.show');
        Route::get('accounts/{account}/transactions/{transaction}/edit',   [App\Http\Controllers\AccountController::class, 'editTransaction'])->name('accounts.transactions.edit');
        Route::put('accounts/{account}/transactions/{transaction}',        [App\Http\Controllers\AccountController::class, 'updateTransaction'])->name('accounts.transactions.update');
        Route::delete('accounts/{account}/transactions/{transaction}',     [App\Http\Controllers\AccountController::class, 'destroyTransaction'])->name('accounts.transactions.destroy');

        Route::resource('accounts', App\Http\Controllers\AccountController::class);
        Route::get('financial-logs', [App\Http\Controllers\AccountController::class, 'financialLogs'])->name('accounts.logs');
    });
    Route::get('bills', [App\Http\Controllers\BillController::class, 'index'])->name('bills.index');
    Route::get('bills/{bill}', [App\Http\Controllers\BillController::class, 'show'])->name('bills.show');

    // Medicine Inventory: Pharmacist & Admin manage
    Route::middleware(['role:super_admin,admin,pharmacist'])->group(function () {
        Route::post('medicines/import', [App\Http\Controllers\MedicineController::class, 'import'])->name('medicines.import');
        Route::get('medicines/import-template', [App\Http\Controllers\MedicineController::class, 'downloadTemplate'])->name('medicines.import_template');
        Route::resource('medicines', App\Http\Controllers\MedicineController::class);
        Route::resource('units', App\Http\Controllers\UnitController::class)->except(['show', 'create', 'edit']);
        Route::patch('units/{unit}/toggle', [App\Http\Controllers\UnitController::class, 'toggle'])->name('units.toggle');
        
        // Pharmacy POS / Sales
        Route::resource('pharmacy_sales', App\Http\Controllers\PharmacySaleController::class);
        Route::post('pharmacy_sales/{pharmacy_sale}/collect-payment', [App\Http\Controllers\PharmacySaleController::class, 'collectPayment'])->name('pharmacy_sales.collect_payment');
        Route::get('pharmacy_sales/{pharmacy_sale}/payments/{transaction}/edit', [App\Http\Controllers\PharmacySaleController::class, 'editPayment'])->name('pharmacy_sales.payment.edit');
        Route::put('pharmacy_sales/{pharmacy_sale}/payments/{transaction}', [App\Http\Controllers\PharmacySaleController::class, 'updatePayment'])->name('pharmacy_sales.payment.update');
        Route::delete('pharmacy_sales/{pharmacy_sale}/payments/{transaction}', [App\Http\Controllers\PharmacySaleController::class, 'destroyPayment'])->name('pharmacy_sales.payment.destroy');

        // Pharmacy Customer Returns
        Route::get('pharmacy-returns/items-for-sale', [App\Http\Controllers\PharmacyReturnController::class, 'getItemsForSale'])->name('pharmacy_returns.items_for_sale');
        Route::get('pharmacy-returns/{pharmacyReturn}/print', [App\Http\Controllers\PharmacyReturnController::class, 'print'])->name('pharmacy_returns.print');
        Route::resource('pharmacy-returns', App\Http\Controllers\PharmacyReturnController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->names('pharmacy_returns');
    });

    // Prescriptions: Doctors, Nurses, Pharmacists write/manage
    Route::middleware(['role:super_admin,admin,doctor,nurse,pharmacist'])->group(function () {
        Route::post('prescriptions/ajax', [App\Http\Controllers\PrescriptionController::class, 'storeAjax'])->name('prescriptions.storeAjax');
        Route::resource('prescriptions', App\Http\Controllers\PrescriptionController::class)->except(['index', 'show']);
        Route::post('prescriptions/{prescription}/dispense', [App\Http\Controllers\PrescriptionController::class, 'dispense'])->name('prescriptions.dispense');
        Route::post('prescriptions/{prescription}/cancel', [App\Http\Controllers\PrescriptionController::class, 'cancel'])->name('prescriptions.cancel');
        Route::post('prescriptions/{prescription}/update-status', [App\Http\Controllers\PrescriptionController::class, 'updateStatus'])->name('prescriptions.updateStatus');
    });
    Route::get('prescriptions', [App\Http\Controllers\PrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::get('prescriptions/{prescription}', [App\Http\Controllers\PrescriptionController::class, 'show'])->name('prescriptions.show');

    // Ward Management: Nurses, Doctors, Receptionists, Admins
    Route::middleware(['role:super_admin,admin,nurse,doctor,receptionist'])->group(function () {
        Route::resource('wards', App\Http\Controllers\WardController::class);
    });

    // Laboratory Module (New): Lab techs and doctors manage/view
    Route::middleware(['role:super_admin,admin,lab_technician,doctor'])->group(function () {
        Route::post('lab_reports/ajax', [App\Http\Controllers\LabReportController::class, 'storeAjax'])->name('lab_reports.storeAjax');
        Route::get('lab_reports/{lab_report}/results', [App\Http\Controllers\LabReportController::class, 'getResults'])->name('lab_reports.getResults');
        Route::post('lab_reports/{lab_report}/results', [App\Http\Controllers\LabReportController::class, 'storeResults'])->name('lab_reports.storeResults');
        Route::resource('lab_reports', App\Http\Controllers\LabReportController::class)->except(['index', 'show']);
    });
    Route::get('lab_reports', [App\Http\Controllers\LabReportController::class, 'index'])->name('lab_reports.index');
    Route::get('lab_reports/{lab_report}', [App\Http\Controllers\LabReportController::class, 'show'])->name('lab_reports.show');
    Route::post('lab_reports/{lab_report}/release', [App\Http\Controllers\LabReportController::class, 'release'])->name('lab_reports.release')->middleware('role:super_admin,admin,receptionist');

    // Lab Tests Master & Categories
    Route::middleware(['role:super_admin,admin,lab_technician'])->group(function () {
        Route::patch('lab_tests/{labTest}/toggle', [App\Http\Controllers\LabTestController::class, 'toggle'])->name('lab_tests.toggle');
        Route::resource('lab_tests', App\Http\Controllers\LabTestController::class)->except(['show']);

        // Lab Test Categories
        Route::post('lab_test_categories/ajax', [App\Http\Controllers\LabTestCategoryController::class, 'storeAjax'])->name('lab_test_categories.storeAjax');
        Route::patch('lab_test_categories/{labTestCategory}/toggle', [App\Http\Controllers\LabTestCategoryController::class, 'toggle'])->name('lab_test_categories.toggle');
        Route::resource('lab_test_categories', App\Http\Controllers\LabTestCategoryController::class)->except(['show', 'create', 'edit']);

        // Lab Test Components & Result Parameters
        Route::get('lab_tests/{labTest}/components', [App\Http\Controllers\LabTestComponentController::class, 'index'])->name('lab_tests.components.index');
        Route::post('lab_tests/{labTest}/components', [App\Http\Controllers\LabTestComponentController::class, 'store'])->name('lab_tests.components.store');
        Route::put('lab_tests/{labTest}/components/{component}', [App\Http\Controllers\LabTestComponentController::class, 'update'])->name('lab_tests.components.update');
        Route::patch('lab_tests/{labTest}/components/{component}/toggle', [App\Http\Controllers\LabTestComponentController::class, 'toggle'])->name('lab_tests.components.toggle');
        Route::delete('lab_tests/{labTest}/components/{component}', [App\Http\Controllers\LabTestComponentController::class, 'destroy'])->name('lab_tests.components.destroy');
        Route::post('lab_tests/{labTest}/components/reorder', [App\Http\Controllers\LabTestComponentController::class, 'reorder'])->name('lab_tests.components.reorder');
        // Sub-Test Section management
        Route::post('lab_tests/{labTest}/sections', [App\Http\Controllers\LabTestComponentController::class, 'storeSection'])->name('lab_tests.sections.store');
        Route::put('lab_tests/{labTest}/sections/{section}', [App\Http\Controllers\LabTestComponentController::class, 'updateSection'])->name('lab_tests.sections.update');
        Route::delete('lab_tests/{labTest}/sections/{section}', [App\Http\Controllers\LabTestComponentController::class, 'destroySection'])->name('lab_tests.sections.destroy');
    });

    // IPD Admissions
    Route::middleware(['role:super_admin,admin,nurse,doctor,receptionist'])->group(function () {
        Route::resource('admissions', App\Http\Controllers\AdmissionController::class);
        Route::get('admissions/{admission}/discharge', [App\Http\Controllers\AdmissionController::class, 'discharge'])->name('admissions.discharge');
        Route::post('admissions/{admission}/discharge', [App\Http\Controllers\AdmissionController::class, 'processDischarge'])->name('admissions.processDischarge');
        Route::post('admissions/{admission}/notes', [App\Http\Controllers\AdmissionController::class, 'addNote'])->name('admissions.addNote');
    });

    // Beds Management (Admin/Nurse)
    Route::middleware(['role:super_admin,admin,nurse'])->group(function () {
        Route::resource('beds', App\Http\Controllers\BedController::class)->except(['index', 'show', 'create', 'edit']);
    });
    Route::get('beds/available/{ward}', [App\Http\Controllers\BedController::class, 'getAvailableBeds'])->name('beds.available'); // AJAX

    // =============================================
    // DOCTOR ANALYTICS MODULE (Read-only)
    // Permission-gated via RoleMiddleware → doctor_analytics.view / doctor_analytics.export
    // =============================================
    Route::middleware(['auth'])->group(function () {
        Route::get('doctor-analytics',              [App\Http\Controllers\DoctorAnalyticsController::class, 'index'])->name('doctor-analytics.index');
        Route::get('doctor-analytics/export',       [App\Http\Controllers\DoctorAnalyticsController::class, 'export'])->name('doctor-analytics.export');
        Route::get('doctor-analytics/api-data',     [App\Http\Controllers\DoctorAnalyticsController::class, 'apiData'])->name('doctor-analytics.api');
        Route::get('doctor-analytics/{staff}',      [App\Http\Controllers\DoctorAnalyticsController::class, 'show'])->name('doctor-analytics.show');
    });

    // =============================================
    // DOCTOR PRIVATE REPORT MODULE (Group 11)
    // =============================================
    Route::middleware(['role:doctor,super_admin,admin,root_admin'])->group(function () {
        Route::get('doctor/my-report',        [App\Http\Controllers\DoctorPrivateReportController::class, 'index'])->name('doctor.my_report');
        Route::get('doctor/my-report/export', [App\Http\Controllers\DoctorPrivateReportController::class, 'export'])->name('doctor.my_report.export');
    });

    // =============================================
    // HRM MODULE
    // =============================================
    Route::middleware(['role:super_admin,admin'])->group(function () {
        // HRM Dashboard & Reports
        Route::get('hrm/dashboard',                  [App\Http\Controllers\HrmReportController::class, 'dashboard'])->name('hrm.dashboard');
        Route::get('hrm/reports/attendance',         [App\Http\Controllers\HrmReportController::class, 'attendance'])->name('hrm.reports.attendance');
        Route::get('hrm/reports/payroll',            [App\Http\Controllers\HrmReportController::class, 'payroll'])->name('hrm.reports.payroll');
        Route::get('hrm/reports/payroll/detailed',   [App\Http\Controllers\HrmReportController::class, 'payrollDetailed'])->name('hrm.reports.payroll.detailed');
        Route::get('hrm/reports/leave',              [App\Http\Controllers\HrmReportController::class, 'leave'])->name('hrm.reports.leave');

        // Designation Management
        Route::resource('designations', App\Http\Controllers\DesignationController::class)->except(['show']);
        Route::patch('designations/{designation}/toggle-status', [App\Http\Controllers\DesignationController::class, 'toggleStatus'])->name('designations.toggleStatus');

        // Leave Types Management
        Route::resource('leave_types', App\Http\Controllers\LeaveTypeController::class)->except(['show', 'create', 'edit']);
        Route::patch('leave_types/{leave_type}/toggle', [App\Http\Controllers\LeaveTypeController::class, 'toggle'])->name('leave_types.toggle');

        // Shifts
        Route::resource('shifts', App\Http\Controllers\ShiftController::class)->except(['show']);
        Route::get('shifts/{shift}/assign',              [App\Http\Controllers\ShiftController::class, 'showAssign'])->name('shifts.assign');
        Route::post('shifts/{shift}/assign',             [App\Http\Controllers\ShiftController::class, 'assignStaff'])->name('shifts.assignStaff');
        Route::delete('shifts/{shift}/staff/{staff}',   [App\Http\Controllers\ShiftController::class, 'removeStaff'])->name('shifts.removeStaff');


        // Attendance
        Route::get('attendance',          [App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/daily',    [App\Http\Controllers\AttendanceController::class, 'daily'])->name('attendance.daily');
        Route::post('attendance/bulk',    [App\Http\Controllers\AttendanceController::class, 'markBulk'])->name('attendance.markBulk');
        Route::get('attendance/monthly',  [App\Http\Controllers\AttendanceController::class, 'monthly'])->name('attendance.monthly');

        // Attendance Import (generic file/USB adapter pipeline)
        Route::get('attendance/import',          [App\Http\Controllers\AttendanceImportController::class, 'index'])->name('attendance.import.index');
        Route::post('attendance/import/preview', [App\Http\Controllers\AttendanceImportController::class, 'preview'])->name('attendance.import.preview');
        Route::post('attendance/import/confirm', [App\Http\Controllers\AttendanceImportController::class, 'confirm'])->name('attendance.import.confirm');

        // Attendance Device Catalog (generic, not K14-specific)
        Route::resource('attendance_devices', App\Http\Controllers\AttendanceDeviceController::class)->except(['show']);
        Route::patch('attendance_devices/{attendance_device}/toggle-status', [App\Http\Controllers\AttendanceDeviceController::class, 'toggleStatus'])->name('attendance_devices.toggleStatus');

        // Staff ↔ Device Mappings
        Route::resource('staff_device_mappings', App\Http\Controllers\StaffDeviceMappingController::class)->except(['show']);
        Route::patch('staff_device_mappings/{staff_device_mapping}/toggle-status', [App\Http\Controllers\StaffDeviceMappingController::class, 'toggleStatus'])->name('staff_device_mappings.toggleStatus');

        // Leave Management
        Route::resource('leaves', App\Http\Controllers\LeaveController::class)->parameters(['leaves' => 'leave']);
        Route::post('leaves/{leave}/approve', [App\Http\Controllers\LeaveController::class, 'approve'])->name('leaves.approve');
        Route::post('leaves/{leave}/reject',  [App\Http\Controllers\LeaveController::class, 'reject'])->name('leaves.reject');

        // Payroll
        Route::get('payroll',               [App\Http\Controllers\PayrollController::class, 'index'])->name('payroll.index');
        Route::get('payroll/generate',      [App\Http\Controllers\PayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('payroll/generate',     [App\Http\Controllers\PayrollController::class, 'store'])->name('payroll.store');
        Route::get('payroll/{payroll}',     [App\Http\Controllers\PayrollController::class, 'show'])->name('payroll.show');
        Route::get('payroll/{payroll}/edit', [App\Http\Controllers\PayrollController::class, 'edit'])->name('payroll.edit');
        Route::put('payroll/{payroll}',      [App\Http\Controllers\PayrollController::class, 'update'])->name('payroll.update');
        Route::post('payroll/{payroll}/pay', [App\Http\Controllers\PayrollController::class, 'markPaid'])->name('payroll.markPaid');

        // Payroll Payment Transactions (Partial Payment History)
        Route::get('payroll-payments/{payment}/edit', [App\Http\Controllers\PayrollPaymentController::class, 'edit'])->name('payroll-payments.edit');
        Route::put('payroll-payments/{payment}',      [App\Http\Controllers\PayrollPaymentController::class, 'update'])->name('payroll-payments.update');
        Route::delete('payroll-payments/{payment}',   [App\Http\Controllers\PayrollPaymentController::class, 'destroy'])->name('payroll-payments.destroy');

        // Salary Advances
        Route::resource('advances', App\Http\Controllers\SalaryAdvanceController::class)->except(['show']);
        Route::post('advances/{advance}/approve', [App\Http\Controllers\SalaryAdvanceController::class, 'approve'])->name('advances.approve');
        Route::post('advances/{advance}/reject',  [App\Http\Controllers\SalaryAdvanceController::class, 'reject'])->name('advances.reject');
    });

    // =============================================
    // FINANCE REPORTS MODULE
    // =============================================
    Route::middleware(['role:super_admin,admin,accountant'])->group(function () {
        Route::get('finance/dashboard',                   [App\Http\Controllers\FinanceReportController::class, 'dashboard'])->name('finance.dashboard');
        Route::get('finance/reports/income',              [App\Http\Controllers\FinanceReportController::class, 'income'])->name('finance.income');
        Route::get('finance/reports/expense',             [App\Http\Controllers\FinanceReportController::class, 'expense'])->name('finance.expense');
        Route::get('finance/reports/profit-loss',         [App\Http\Controllers\FinanceReportController::class, 'profitLoss'])->name('finance.profitLoss');
        Route::get('finance/reports/cash-flow',           [App\Http\Controllers\FinanceReportController::class, 'cashFlow'])->name('finance.cashFlow');
        Route::get('finance/reports/daily-collection',    [App\Http\Controllers\FinanceReportController::class, 'dailyCollection'])->name('finance.dailyCollection');
        Route::get('finance/reports/outstanding-bills',   [App\Http\Controllers\FinanceReportController::class, 'outstandingBills'])->name('finance.outstandingBills');
        Route::get('finance/reports/opd-revenue',         [App\Http\Controllers\FinanceReportController::class, 'opdRevenue'])->name('finance.opdRevenue');
        Route::get('finance/reports/ipd-revenue',         [App\Http\Controllers\FinanceReportController::class, 'ipdRevenue'])->name('finance.ipdRevenue');
        Route::get('finance/reports/pharmacy-revenue',    [App\Http\Controllers\FinanceReportController::class, 'pharmacyRevenue'])->name('finance.pharmacyRevenue');

        // ── Patient AR Balance Reports ──────────────────────────────────────
        Route::get('finance/reports/patient-balance',             [App\Http\Controllers\PatientBalanceController::class, 'summary'])->name('patient.balance.summary');
        Route::get('finance/reports/patient-balance/{patientId}', [App\Http\Controllers\PatientBalanceController::class, 'detail'])->name('patient.balance.detail');

        // ── Vendor AP Balance Reports ───────────────────────────────────────
        Route::get('finance/reports/vendor-balance',            [App\Http\Controllers\VendorBalanceController::class, 'summary'])->name('vendor.balance.summary');
        Route::get('finance/reports/vendor-balance/{vendorId}', [App\Http\Controllers\VendorBalanceController::class, 'detail'])->name('vendor.balance.detail');

        // ── Employee Balance Reports ────────────────────────────────────────
        Route::get('finance/reports/employee-balance',           [App\Http\Controllers\EmployeeBalanceController::class, 'summary'])->name('employee.balance.summary');
        Route::get('finance/reports/employee-balance/{staffId}', [App\Http\Controllers\EmployeeBalanceController::class, 'detail'])->name('employee.balance.detail');
    });

    Route::middleware(['role:super_admin,admin,accountant'])->group(function () {
        Route::get('vendors/reports/balances',  [App\Http\Controllers\VendorReportController::class, 'balances'])->name('vendors.reports.balances');
        Route::get('vendors/reports/purchases', [App\Http\Controllers\VendorReportController::class, 'purchases'])->name('vendors.reports.purchases');

        Route::get('procurement/dashboard', [App\Http\Controllers\ProcurementDashboardController::class, 'index'])->name('procurement.dashboard');

        Route::get('vendors/import-template', [App\Http\Controllers\VendorController::class, 'downloadTemplate'])->name('vendors.import_template');
        Route::post('vendors/import', [App\Http\Controllers\VendorController::class, 'import'])->name('vendors.import');
        Route::put('vendors/{vendor}/opening-balance', [App\Http\Controllers\VendorController::class, 'updateOpeningBalance'])->name('vendors.update_opening_balance');
        Route::resource('vendors', App\Http\Controllers\VendorController::class);

        Route::resource('purchase-requisitions', App\Http\Controllers\PurchaseRequisitionController::class);
        Route::post('purchase-requisitions/{purchase_requisition}/submit', [App\Http\Controllers\PurchaseRequisitionController::class, 'submit'])->name('purchase-requisitions.submit');
        Route::post('purchase-requisitions/{purchase_requisition}/approve', [App\Http\Controllers\PurchaseRequisitionController::class, 'approve'])->name('purchase-requisitions.approve');
        Route::post('purchase-requisitions/{purchase_requisition}/reject', [App\Http\Controllers\PurchaseRequisitionController::class, 'reject'])->name('purchase-requisitions.reject');
        Route::post('purchase-requisitions/{purchase_requisition}/convert-to-po', [App\Http\Controllers\PurchaseRequisitionController::class, 'convertToPo'])->name('purchase-requisitions.convert-to-po');

        Route::resource('purchase_orders', App\Http\Controllers\PurchaseOrderController::class)->except(['edit', 'update']);
        Route::post('purchase_orders/{purchaseOrder}/status', [App\Http\Controllers\PurchaseOrderController::class, 'updateStatus'])->name('purchase_orders.updateStatus');

        Route::resource('goods-receipts', App\Http\Controllers\GoodsReceiptController::class)->except(['edit', 'update']);
        Route::post('goods-receipts/{goods_receipt}/approve', [App\Http\Controllers\GoodsReceiptController::class, 'approve'])->name('goods-receipts.approve');

        Route::resource('purchase_invoices', App\Http\Controllers\PurchaseInvoiceController::class);
        Route::post('purchase_invoices/{purchaseInvoice}/approve', [App\Http\Controllers\PurchaseInvoiceController::class, 'approve'])->name('purchase_invoices.approve');

        Route::get('supplier-returns/items-for-invoice', [App\Http\Controllers\SupplierReturnController::class, 'getItemsForInvoice'])->name('supplier-returns.items-for-invoice');
        Route::get('supplier-returns/{supplierReturn}/print', [App\Http\Controllers\SupplierReturnController::class, 'print'])->name('supplier-returns.print');
        Route::post('supplier-returns/{supplierReturn}/complete', [App\Http\Controllers\SupplierReturnController::class, 'complete'])->name('supplier-returns.complete');
        Route::resource('supplier-returns', App\Http\Controllers\SupplierReturnController::class);

        Route::resource('vendor_payments', App\Http\Controllers\VendorPaymentController::class)->except(['show']);
    });
    // =============================================
    // ROOT ADMINISTRATOR MODULE
    // =============================================
    Route::middleware(['role:root_admin'])->group(function () {
        Route::get('root-admin/dashboard', [App\Http\Controllers\RootAdminController::class, 'dashboard'])->name('root_admin.dashboard');
        
        Route::get('root-admin/settings', [App\Http\Controllers\RootAdminController::class, 'settings'])->name('root_admin.settings');
        Route::post('root-admin/settings', [App\Http\Controllers\RootAdminController::class, 'updateSettings'])->name('root_admin.updateSettings');
        Route::post('root-admin/settings/browser-protection', [App\Http\Controllers\RootAdminController::class, 'updateBrowserProtection'])->name('root_admin.updateBrowserProtection');
        Route::post('root-admin/settings/login-branding', [App\Http\Controllers\RootAdminController::class, 'updateLoginSettings'])->name('root_admin.updateLoginSettings');
        Route::post('root-admin/settings/login-background', [App\Http\Controllers\RootAdminController::class, 'updateLoginBackground'])->name('root_admin.updateLoginBackground');

        Route::get('root-admin/hospital-settings', [App\Http\Controllers\RootAdminController::class, 'hospitalSettings'])->name('root_admin.hospital_settings');
        Route::post('root-admin/hospital-settings', [App\Http\Controllers\RootAdminController::class, 'updateHospitalSettings'])->name('root_admin.updateHospitalSettings');

        // Dynamic Role Management
        Route::get('root-admin/roles', [App\Http\Controllers\RootAdminController::class, 'rolesIndex'])->name('root_admin.roles.index');
        Route::get('root-admin/roles/create', [App\Http\Controllers\RootAdminController::class, 'rolesCreate'])->name('root_admin.roles.create');
        Route::post('root-admin/roles', [App\Http\Controllers\RootAdminController::class, 'rolesStore'])->name('root_admin.roles.store');
        Route::get('root-admin/roles/{role}/edit', [App\Http\Controllers\RootAdminController::class, 'rolesEdit'])->name('root_admin.roles.edit');
        Route::put('root-admin/roles/{role}', [App\Http\Controllers\RootAdminController::class, 'rolesUpdate'])->name('root_admin.roles.update');
        Route::delete('root-admin/roles/{role}', [App\Http\Controllers\RootAdminController::class, 'rolesDestroy'])->name('root_admin.roles.destroy');

        // User-Level Permissions Override
        Route::get('root-admin/users/{user}/permissions', [App\Http\Controllers\RootAdminController::class, 'userPermissions'])->name('root_admin.users.permissions');
        Route::post('root-admin/users/{user}/permissions', [App\Http\Controllers\RootAdminController::class, 'updateUserPermissions'])->name('root_admin.users.updatePermissions');

        // Audit Logs
        Route::get('root-admin/audit-logs', [App\Http\Controllers\RootAdminController::class, 'auditLogs'])->name('root_admin.audit_logs');

        // Active Session Management & Security Controls
        Route::get('root-admin/sessions', [App\Http\Controllers\RootAdminController::class, 'sessionsIndex'])->name('root_admin.sessions');
        Route::post('root-admin/sessions/force-logout/{user}', [App\Http\Controllers\RootAdminController::class, 'forceLogout'])->name('root_admin.sessions.force_logout');
        Route::post('root-admin/sessions/disable-user/{user}', [App\Http\Controllers\RootAdminController::class, 'disableUser'])->name('root_admin.sessions.disable_user');
        Route::post('root-admin/sessions/enable-user/{user}', [App\Http\Controllers\RootAdminController::class, 'enableUser'])->name('root_admin.sessions.enable_user');
        Route::post('root-admin/sessions/reset-password/{user}', [App\Http\Controllers\RootAdminController::class, 'resetPassword'])->name('root_admin.sessions.reset_password');
        Route::delete('root-admin/sessions/destroy/{sessionId}', [App\Http\Controllers\RootAdminController::class, 'destroySession'])->name('root_admin.sessions.destroy');

        // Backup & Restore
        Route::get('root-admin/backups', [App\Http\Controllers\RootAdminController::class, 'backupsIndex'])->name('root_admin.backups');
        Route::post('root-admin/backups/trigger', [App\Http\Controllers\RootAdminController::class, 'triggerBackup'])->name('root_admin.backups.trigger');
        Route::get('root-admin/backups/download/{filename}', [App\Http\Controllers\RootAdminController::class, 'downloadBackup'])->name('root_admin.backups.download');
        Route::delete('root-admin/backups/destroy/{filename}', [App\Http\Controllers\RootAdminController::class, 'destroyBackup'])->name('root_admin.backups.destroy');
        Route::post('root-admin/backups/restore', [App\Http\Controllers\RootAdminController::class, 'restoreBackup'])->name('root_admin.backups.restore');
        Route::post('root-admin/backups/archive', [App\Http\Controllers\RootAdminController::class, 'archiveRecords'])->name('root_admin.backups.archive');
        Route::post('root-admin/backups/restore-records', [App\Http\Controllers\RootAdminController::class, 'restoreRecords'])->name('root_admin.backups.restore_records');
        Route::post('root-admin/backups/reset-transactions', [App\Http\Controllers\RootAdminController::class, 'resetTransactions'])->name('root_admin.backups.reset_transactions');
        Route::post('root-admin/backups/rebuild-financial', [App\Http\Controllers\RootAdminController::class, 'rebuildFinancial'])->name('root_admin.backups.rebuild_financial');
        Route::get('root-admin/backups/search-archive', [App\Http\Controllers\RootAdminController::class, 'searchArchive'])->name('root_admin.backups.search_archive');

        // System Footer Management
        Route::get('root-admin/footer', [App\Http\Controllers\RootAdminController::class, 'footerSettings'])->name('root_admin.footer');
        Route::post('root-admin/footer', [App\Http\Controllers\RootAdminController::class, 'updateFooterSettings'])->name('root_admin.footer.update');

        // User Avatar Admin Management
        Route::post('root-admin/users/{user}/avatar', [App\Http\Controllers\RootAdminController::class, 'updateUserAvatar'])->name('root_admin.users.avatar');
        Route::post('root-admin/users/{user}/avatar/remove', [App\Http\Controllers\RootAdminController::class, 'removeUserAvatar'])->name('root_admin.users.avatar.remove');

        // Radiology Service Types Management
        Route::get('root-admin/radiology-service-types', [App\Http\Controllers\RadiologyServiceTypeController::class, 'index'])->name('radiology_service_types.index');
        Route::post('root-admin/radiology-service-types', [App\Http\Controllers\RadiologyServiceTypeController::class, 'store'])->name('radiology_service_types.store');
        Route::put('root-admin/radiology-service-types/{type}', [App\Http\Controllers\RadiologyServiceTypeController::class, 'update'])->name('radiology_service_types.update');
        Route::post('root-admin/radiology-service-types/{type}/toggle', [App\Http\Controllers\RadiologyServiceTypeController::class, 'toggle'])->name('radiology_service_types.toggle');
        Route::delete('root-admin/radiology-service-types/{type}', [App\Http\Controllers\RadiologyServiceTypeController::class, 'destroy'])->name('radiology_service_types.destroy');
    });

    // Live update API endpoints
    Route::get('/api/users/landing-pages', [App\Http\Controllers\UserController::class, 'landingPagesJson'])->name('users.landing_pages.json');
    Route::get('/api/user-presence', [App\Http\Controllers\UserController::class, 'presenceJson'])->name('users.presence');
    Route::get('/api/dashboard/stats', [App\Http\Controllers\HomeController::class, 'statsJson'])->name('dashboard.stats');
    Route::get('/api/queue/live', [App\Http\Controllers\QueueController::class, 'liveJson'])->name('queue.live');
    Route::get('/api/appointments/live', [App\Http\Controllers\AppointmentController::class, 'liveJson'])->name('appointments.live');

    // Heartbeat endpoint — keeps last_activity_at fresh from the client side
    // Supports both GET and POST (GET bypasses CSRF checks which could fail after long inactivity)
    Route::match(['get', 'post'], '/api/ping', function () {
        $user = auth()->user();
        if ($user) {
            $user->last_activity_at = now();
            $user->save();
        }
        return response()->json(['ok' => true]);
    })->name('api.ping');


    // ─── EMERGENCY DEPARTMENT ─────────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,doctor,nurse,receptionist'])->group(function () {
        Route::get('emergency', [App\Http\Controllers\EmergencyController::class, 'index'])->name('emergency.index');
        Route::get('emergency/create', [App\Http\Controllers\EmergencyController::class, 'create'])->name('emergency.create');
        Route::post('emergency', [App\Http\Controllers\EmergencyController::class, 'store'])->name('emergency.store');
        Route::get('emergency/{emergency}', [App\Http\Controllers\EmergencyController::class, 'show'])->name('emergency.show');
        Route::get('emergency/{emergency}/edit', [App\Http\Controllers\EmergencyController::class, 'edit'])->name('emergency.edit');
        Route::put('emergency/{emergency}', [App\Http\Controllers\EmergencyController::class, 'update'])->name('emergency.update');
        Route::delete('emergency/{emergency}', [App\Http\Controllers\EmergencyController::class, 'destroy'])->name('emergency.destroy');
        Route::post('emergency/{emergency}/convert-admission', [App\Http\Controllers\EmergencyController::class, 'convertToAdmission'])->name('emergency.convertAdmission');
        Route::post('emergency/{emergency}/convert-appointment', [App\Http\Controllers\EmergencyController::class, 'convertToAppointment'])->name('emergency.convertAppointment');
    });

    // ─── NURSING STATION ──────────────────────────────────────────────────────
    Route::middleware(['role:root_admin,super_admin,admin,nurse,doctor'])->group(function () {
        Route::get('nursing/dashboard', [App\Http\Controllers\NursingController::class, 'dashboard'])->name('nursing.dashboard');
        Route::get('nursing/patient/{patient}/vitals', [App\Http\Controllers\NursingController::class, 'patientVitals'])->name('nursing.vitals');
        Route::post('nursing/vitals', [App\Http\Controllers\NursingController::class, 'storeVitals'])->name('nursing.vitals.store');
        Route::get('nursing/patient/{patient}/notes', [App\Http\Controllers\NursingController::class, 'patientNotes'])->name('nursing.notes');
        Route::post('nursing/notes', [App\Http\Controllers\NursingController::class, 'storeNote'])->name('nursing.notes.store');
        Route::get('nursing/shift-report', [App\Http\Controllers\NursingController::class, 'shiftReport'])->name('nursing.shift_report');

        // ─── NURSING MEDICATION SHEET (MAR) ──────────────────────────────────
        Route::get('nursing/mar', [App\Http\Controllers\NursingMarController::class, 'index'])->name('nursing_mar.index');
        Route::get('nursing/mar/patient/{patient}', [App\Http\Controllers\NursingMarController::class, 'patientMar'])->name('nursing_mar.patient');
        Route::get('nursing/mar/schedule/create/{prescription}', [App\Http\Controllers\NursingMarController::class, 'createSchedule'])->name('nursing_mar.schedule.create');
        Route::post('nursing/mar/schedule', [App\Http\Controllers\NursingMarController::class, 'storeSchedule'])->name('nursing_mar.schedule.store');
        Route::patch('nursing/mar/schedule/{schedule}/discontinue', [App\Http\Controllers\NursingMarController::class, 'discontinueSchedule'])->name('nursing_mar.schedule.discontinue');
        Route::post('nursing/mar/administer', [App\Http\Controllers\NursingMarController::class, 'administer'])->name('nursing_mar.administer');
        Route::get('nursing/mar/patient/{patient}/history', [App\Http\Controllers\NursingMarController::class, 'history'])->name('nursing_mar.history');
        Route::get('nursing/mar/patient/{patient}/print', [App\Http\Controllers\NursingMarController::class, 'printMar'])->name('nursing_mar.print');
    });

    // ─── RADIOLOGY DEPARTMENT ─────────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,doctor,lab_technician,receptionist'])->group(function () {
        Route::get('radiology', [App\Http\Controllers\RadiologyController::class, 'index'])->name('radiology.index');
        Route::get('radiology/create', [App\Http\Controllers\RadiologyController::class, 'create'])->name('radiology.create');
        Route::post('radiology/store-ajax', [App\Http\Controllers\RadiologyController::class, 'storeAjax'])->name('radiology.storeAjax');
        Route::post('radiology', [App\Http\Controllers\RadiologyController::class, 'store'])->name('radiology.store');
        Route::get('radiology/{radiology}', [App\Http\Controllers\RadiologyController::class, 'show'])->name('radiology.show');
        Route::get('radiology/{radiology}/edit', [App\Http\Controllers\RadiologyController::class, 'edit'])->name('radiology.edit');
        Route::put('radiology/{radiology}', [App\Http\Controllers\RadiologyController::class, 'update'])->name('radiology.update');
        Route::delete('radiology/{radiology}', [App\Http\Controllers\RadiologyController::class, 'destroy'])->name('radiology.destroy');
        Route::post('radiology/{radiology}/complete', [App\Http\Controllers\RadiologyController::class, 'complete'])->name('radiology.complete');
        Route::post('radiology/{radiology}/result', [App\Http\Controllers\RadiologyController::class, 'storeResult'])->name('radiology.storeResult');
        Route::post('radiology/{radiology}/update-status', [App\Http\Controllers\RadiologyController::class, 'updateStatus'])->name('radiology.updateStatus');
        Route::post('radiology/{radiology}/release', [App\Http\Controllers\RadiologyController::class, 'releaseToRadiology'])->name('radiology.release');
    });

    // ─── OPERATION THEATER ────────────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,doctor,nurse'])->group(function () {
        Route::get('operations', [App\Http\Controllers\OperationController::class, 'index'])->name('operations.index');
        Route::get('operations/create', [App\Http\Controllers\OperationController::class, 'create'])->name('operations.create');
        Route::post('operations', [App\Http\Controllers\OperationController::class, 'store'])->name('operations.store');
        Route::get('operations/{operation}', [App\Http\Controllers\OperationController::class, 'show'])->name('operations.show');
        Route::get('operations/{operation}/edit', [App\Http\Controllers\OperationController::class, 'edit'])->name('operations.edit');
        Route::put('operations/{operation}', [App\Http\Controllers\OperationController::class, 'update'])->name('operations.update');
        Route::delete('operations/{operation}', [App\Http\Controllers\OperationController::class, 'destroy'])->name('operations.destroy');
    });

    // ─── REFERRAL MANAGEMENT ──────────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,doctor,receptionist'])->group(function () {
        Route::get('referrals', [App\Http\Controllers\ReferralController::class, 'index'])->name('referrals.index');
        Route::get('referrals/create', [App\Http\Controllers\ReferralController::class, 'create'])->name('referrals.create');
        Route::post('referrals', [App\Http\Controllers\ReferralController::class, 'store'])->name('referrals.store');
        Route::get('referrals/{referral}', [App\Http\Controllers\ReferralController::class, 'show'])->name('referrals.show');
        Route::get('referrals/{referral}/edit', [App\Http\Controllers\ReferralController::class, 'edit'])->name('referrals.edit');
        Route::put('referrals/{referral}', [App\Http\Controllers\ReferralController::class, 'update'])->name('referrals.update');
        Route::delete('referrals/{referral}', [App\Http\Controllers\ReferralController::class, 'destroy'])->name('referrals.destroy');
        Route::post('referrals/{referral}/accept', [App\Http\Controllers\ReferralController::class, 'accept'])->name('referrals.accept');
        Route::post('referrals/{referral}/complete', [App\Http\Controllers\ReferralController::class, 'complete'])->name('referrals.complete');
        Route::post('referrals/{referral}/cancel', [App\Http\Controllers\ReferralController::class, 'cancel'])->name('referrals.cancel');
    });

    // ─── BLOOD BANK MANAGEMENT ────────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,doctor,lab_technician,nurse'])->group(function () {
        Route::get('blood-bank',                       [App\Http\Controllers\BloodBankController::class, 'dashboard'])->name('blood_bank.dashboard');
        Route::get('blood-bank/inventory',             [App\Http\Controllers\BloodBankController::class, 'inventory'])->name('blood_bank.inventory');
        Route::get('blood-bank/reports',               [App\Http\Controllers\BloodBankController::class, 'reports'])->name('blood_bank.reports');
        // Donors
        Route::get('blood-bank/donors',                [App\Http\Controllers\BloodDonorController::class, 'index'])->name('blood_donors.index');
        Route::get('blood-bank/donors/create',         [App\Http\Controllers\BloodDonorController::class, 'create'])->name('blood_donors.create');
        Route::post('blood-bank/donors',               [App\Http\Controllers\BloodDonorController::class, 'store'])->name('blood_donors.store');
        Route::get('blood-bank/donors/{donor}',        [App\Http\Controllers\BloodDonorController::class, 'show'])->name('blood_donors.show');
        Route::get('blood-bank/donors/{donor}/edit',   [App\Http\Controllers\BloodDonorController::class, 'edit'])->name('blood_donors.edit');
        Route::put('blood-bank/donors/{donor}',        [App\Http\Controllers\BloodDonorController::class, 'update'])->name('blood_donors.update');
        Route::delete('blood-bank/donors/{donor}',     [App\Http\Controllers\BloodDonorController::class, 'destroy'])->name('blood_donors.destroy');
        // Donations
        Route::get('blood-bank/donations',             [App\Http\Controllers\BloodDonationController::class, 'index'])->name('blood_donations.index');
        Route::get('blood-bank/donations/create',      [App\Http\Controllers\BloodDonationController::class, 'create'])->name('blood_donations.create');
        Route::post('blood-bank/donations',            [App\Http\Controllers\BloodDonationController::class, 'store'])->name('blood_donations.store');
        Route::get('blood-bank/donations/{donation}/edit', [App\Http\Controllers\BloodDonationController::class, 'edit'])->name('blood_donations.edit');
        Route::put('blood-bank/donations/{donation}',  [App\Http\Controllers\BloodDonationController::class, 'update'])->name('blood_donations.update');
        Route::delete('blood-bank/donations/{donation}', [App\Http\Controllers\BloodDonationController::class, 'destroy'])->name('blood_donations.destroy');
        // Requests & Issues
        Route::get('blood-bank/requests',                      [App\Http\Controllers\BloodRequestController::class, 'index'])->name('blood_requests.index');
        Route::get('blood-bank/requests/create',               [App\Http\Controllers\BloodRequestController::class, 'create'])->name('blood_requests.create');
        Route::post('blood-bank/requests',                     [App\Http\Controllers\BloodRequestController::class, 'store'])->name('blood_requests.store');
        Route::get('blood-bank/requests/{request}',            [App\Http\Controllers\BloodRequestController::class, 'show'])->name('blood_requests.show');
        Route::put('blood-bank/requests/{bloodRequest}/approve', [App\Http\Controllers\BloodRequestController::class, 'approve'])->name('blood_requests.approve');
        Route::put('blood-bank/requests/{bloodRequest}/reject',  [App\Http\Controllers\BloodRequestController::class, 'reject'])->name('blood_requests.reject');
        Route::post('blood-bank/requests/{bloodRequest}/issue',  [App\Http\Controllers\BloodRequestController::class, 'issue'])->name('blood_requests.issue');
        Route::delete('blood-bank/requests/{request}',         [App\Http\Controllers\BloodRequestController::class, 'destroy'])->name('blood_requests.destroy');
        // Transfers
        Route::get('blood-bank/transfers',             [App\Http\Controllers\BloodBankController::class, 'transfersIndex'])->name('blood_transfers.index');
        Route::post('blood-bank/transfers',            [App\Http\Controllers\BloodBankController::class, 'transferStore'])->name('blood_transfers.store');
        Route::delete('blood-bank/transfers/{transfer}', [App\Http\Controllers\BloodBankController::class, 'transferDestroy'])->name('blood_transfers.destroy');
    });

    // ─── AMBULANCE MANAGEMENT ─────────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,doctor,receptionist,nurse'])->group(function () {
        Route::get('ambulance',                         [App\Http\Controllers\AmbulanceController::class, 'dashboard'])->name('ambulance.dashboard');
        Route::get('ambulance/reports',                 [App\Http\Controllers\AmbulanceController::class, 'reports'])->name('ambulance.reports');
        // Fleet (Vehicles)
        Route::get('ambulance/vehicles',                [App\Http\Controllers\AmbulanceController::class, 'index'])->name('ambulances.index');
        Route::get('ambulance/vehicles/create',         [App\Http\Controllers\AmbulanceController::class, 'create'])->name('ambulances.create');
        Route::post('ambulance/vehicles',               [App\Http\Controllers\AmbulanceController::class, 'store'])->name('ambulances.store');
        Route::get('ambulance/vehicles/{ambulance}',    [App\Http\Controllers\AmbulanceController::class, 'show'])->name('ambulances.show');
        Route::get('ambulance/vehicles/{ambulance}/edit', [App\Http\Controllers\AmbulanceController::class, 'edit'])->name('ambulances.edit');
        Route::put('ambulance/vehicles/{ambulance}',    [App\Http\Controllers\AmbulanceController::class, 'update'])->name('ambulances.update');
        Route::delete('ambulance/vehicles/{ambulance}', [App\Http\Controllers\AmbulanceController::class, 'destroy'])->name('ambulances.destroy');
        // Drivers
        Route::get('ambulance/drivers',                 [App\Http\Controllers\AmbulanceDriverController::class, 'index'])->name('ambulance_drivers.index');
        Route::get('ambulance/drivers/create',          [App\Http\Controllers\AmbulanceDriverController::class, 'create'])->name('ambulance_drivers.create');
        Route::post('ambulance/drivers',                [App\Http\Controllers\AmbulanceDriverController::class, 'store'])->name('ambulance_drivers.store');
        Route::get('ambulance/drivers/{driver}',        [App\Http\Controllers\AmbulanceDriverController::class, 'show'])->name('ambulance_drivers.show');
        Route::get('ambulance/drivers/{driver}/edit',   [App\Http\Controllers\AmbulanceDriverController::class, 'edit'])->name('ambulance_drivers.edit');
        Route::put('ambulance/drivers/{driver}',        [App\Http\Controllers\AmbulanceDriverController::class, 'update'])->name('ambulance_drivers.update');
        Route::delete('ambulance/drivers/{driver}',     [App\Http\Controllers\AmbulanceDriverController::class, 'destroy'])->name('ambulance_drivers.destroy');
        // Requests & Trips
        Route::get('ambulance/requests',                [App\Http\Controllers\AmbulanceRequestController::class, 'index'])->name('ambulance_requests.index');
        Route::get('ambulance/requests/create',         [App\Http\Controllers\AmbulanceRequestController::class, 'create'])->name('ambulance_requests.create');
        Route::post('ambulance/requests',               [App\Http\Controllers\AmbulanceRequestController::class, 'store'])->name('ambulance_requests.store');
        Route::get('ambulance/requests/{request}',      [App\Http\Controllers\AmbulanceRequestController::class, 'show'])->name('ambulance_requests.show');
        Route::get('ambulance/requests/{request}/edit', [App\Http\Controllers\AmbulanceRequestController::class, 'edit'])->name('ambulance_requests.edit');
        Route::put('ambulance/requests/{ambRequest}',      [App\Http\Controllers\AmbulanceRequestController::class, 'update'])->name('ambulance_requests.update');
        Route::delete('ambulance/requests/{request}',   [App\Http\Controllers\AmbulanceRequestController::class, 'destroy'])->name('ambulance_requests.destroy');
        Route::post('ambulance/requests/{ambRequest}/complete', [App\Http\Controllers\AmbulanceRequestController::class, 'complete'])->name('ambulance_requests.complete');
        // Maintenance
        Route::get('ambulance/maintenance',             [App\Http\Controllers\AmbulanceController::class, 'maintenanceIndex'])->name('ambulance_maintenances.index');
        Route::post('ambulance/maintenance',            [App\Http\Controllers\AmbulanceController::class, 'maintenanceStore'])->name('ambulance_maintenances.store');
        Route::delete('ambulance/maintenance/{maintenance}', [App\Http\Controllers\AmbulanceController::class, 'maintenanceDestroy'])->name('ambulance_maintenances.destroy');
        // Fuel Logs
        Route::get('ambulance/fuel-logs',               [App\Http\Controllers\AmbulanceController::class, 'fuelLogIndex'])->name('ambulance_fuel_logs.index');
        Route::post('ambulance/fuel-logs',              [App\Http\Controllers\AmbulanceController::class, 'fuelLogStore'])->name('ambulance_fuel_logs.store');
        Route::delete('ambulance/fuel-logs/{fuelLog}',  [App\Http\Controllers\AmbulanceController::class, 'fuelLogDestroy'])->name('ambulance_fuel_logs.destroy');
    });

    // ─── ERP FINANCE FOUNDATION ───────────────────────────────────────────────
    Route::middleware(['role:super_admin,admin,accountant,root_admin'])->group(function () {
        // Chart of Accounts
        Route::get('erp/coa/inactive', [App\Http\Controllers\ErpCoaController::class, 'inactive'])->name('erp.coa.inactive');
        Route::post('erp/coa/{coa}/reactivate', [App\Http\Controllers\ErpCoaController::class, 'reactivate'])->name('erp.coa.reactivate');
        Route::resource('erp/coa', App\Http\Controllers\ErpCoaController::class)->names('erp.coa');
        
        // Account Groups
        Route::resource('erp/groups', App\Http\Controllers\ErpGroupController::class)->names('erp.groups');

        // Fiscal Years & Periods
        Route::resource('erp/fiscal-years', App\Http\Controllers\ErpFiscalYearController::class)->names('erp.fiscal-years');
        Route::post('erp/fiscal-years/{fiscalYear}/toggle-period/{period}', [App\Http\Controllers\ErpFiscalYearController::class, 'togglePeriod'])->name('erp.fiscal-years.toggle-period');

        // Journal Entries
        Route::resource('erp/journal-entries', App\Http\Controllers\ErpJournalController::class)->names('erp.journal-entries');

        // General Ledger
        Route::get('erp/ledger', [App\Http\Controllers\ErpLedgerController::class, 'index'])->name('erp.ledger.index');
    });

    // ═══════════════════════════════════════════════════════════════════════════
    // 📦 INVENTORY & WAREHOUSE MANAGEMENT
    // ═══════════════════════════════════════════════════════════════════════════
    Route::middleware(['role:super_admin,admin,accountant,pharmacist,nurse,lab_technician,doctor'])->group(function () {

        // Dashboard
        Route::get('inventory/dashboard', [App\Http\Controllers\InventoryDashboardController::class, 'index'])->name('inv.dashboard');

        // Warehouses
        Route::get('inventory/warehouses',                        [App\Http\Controllers\WarehouseController::class, 'index'])->name('inv.warehouses.index');
        Route::get('inventory/warehouses/create',                 [App\Http\Controllers\WarehouseController::class, 'create'])->name('inv.warehouses.create');
        Route::post('inventory/warehouses',                       [App\Http\Controllers\WarehouseController::class, 'store'])->name('inv.warehouses.store');
        Route::get('inventory/warehouses/{warehouse}',            [App\Http\Controllers\WarehouseController::class, 'show'])->name('inv.warehouses.show');
        Route::get('inventory/warehouses/{warehouse}/edit',       [App\Http\Controllers\WarehouseController::class, 'edit'])->name('inv.warehouses.edit');
        Route::put('inventory/warehouses/{warehouse}',            [App\Http\Controllers\WarehouseController::class, 'update'])->name('inv.warehouses.update');
        Route::delete('inventory/warehouses/{warehouse}',         [App\Http\Controllers\WarehouseController::class, 'destroy'])->name('inv.warehouses.destroy');

        // Categories
        Route::get('inventory/categories',                        [App\Http\Controllers\InvCategoryController::class, 'index'])->name('inv.categories.index');
        Route::post('inventory/categories',                       [App\Http\Controllers\InvCategoryController::class, 'store'])->name('inv.categories.store');
        Route::put('inventory/categories/{category}',             [App\Http\Controllers\InvCategoryController::class, 'update'])->name('inv.categories.update');
        Route::delete('inventory/categories/{category}',          [App\Http\Controllers\InvCategoryController::class, 'destroy'])->name('inv.categories.destroy');

        // Item Master
        Route::get('inventory/items',                             [App\Http\Controllers\InvItemController::class, 'index'])->name('inv.items.index');
        Route::get('inventory/items/create',                      [App\Http\Controllers\InvItemController::class, 'create'])->name('inv.items.create');
        Route::post('inventory/items',                            [App\Http\Controllers\InvItemController::class, 'store'])->name('inv.items.store');
        Route::get('inventory/items/{item}',                      [App\Http\Controllers\InvItemController::class, 'show'])->name('inv.items.show');
        Route::get('inventory/items/{item}/edit',                 [App\Http\Controllers\InvItemController::class, 'edit'])->name('inv.items.edit');
        Route::put('inventory/items/{item}',                      [App\Http\Controllers\InvItemController::class, 'update'])->name('inv.items.update');
        Route::delete('inventory/items/{item}',                   [App\Http\Controllers\InvItemController::class, 'destroy'])->name('inv.items.destroy');

        // Stock Levels
        Route::get('inventory/stock',                             [App\Http\Controllers\InvStockController::class, 'index'])->name('inv.stock.index');
        Route::get('inventory/stock/opening',                     [App\Http\Controllers\InvStockController::class, 'createOpeningStock'])->name('inv.stock.opening.create');
        Route::post('inventory/stock/opening',                    [App\Http\Controllers\InvStockController::class, 'storeOpeningStock'])->name('inv.stock.opening.store');
        Route::get('inventory/stock/adjust',                      [App\Http\Controllers\InvStockController::class, 'createAdjustment'])->name('inv.stock.adjust.create');
        Route::post('inventory/stock/adjust',                     [App\Http\Controllers\InvStockController::class, 'storeAdjustment'])->name('inv.stock.adjust.store');

        // Stock Movements Ledger
        Route::get('inventory/movements',                         [App\Http\Controllers\InvMovementController::class, 'index'])->name('inv.movements.index');

        // Stock Requests
        Route::get('inventory/requests',                          [App\Http\Controllers\InvStockRequestController::class, 'index'])->name('inv.requests.index');
        Route::get('inventory/requests/create',                   [App\Http\Controllers\InvStockRequestController::class, 'create'])->name('inv.requests.create');
        Route::post('inventory/requests',                         [App\Http\Controllers\InvStockRequestController::class, 'store'])->name('inv.requests.store');
        Route::get('inventory/requests/{request}',                [App\Http\Controllers\InvStockRequestController::class, 'show'])->name('inv.requests.show');
        Route::post('inventory/requests/{stockRequest}/approve',  [App\Http\Controllers\InvStockRequestController::class, 'approve'])->name('inv.requests.approve');
        Route::post('inventory/requests/{stockRequest}/reject',   [App\Http\Controllers\InvStockRequestController::class, 'reject'])->name('inv.requests.reject');
        Route::post('inventory/requests/{stockRequest}/issue',    [App\Http\Controllers\InvStockRequestController::class, 'issue'])->name('inv.requests.issue');
        Route::delete('inventory/requests/{stockRequest}',        [App\Http\Controllers\InvStockRequestController::class, 'destroy'])->name('inv.requests.destroy');

        // Stock Transfers
        Route::get('inventory/transfers',                         [App\Http\Controllers\InvStockTransferController::class, 'index'])->name('inv.transfers.index');
        Route::get('inventory/transfers/create',                  [App\Http\Controllers\InvStockTransferController::class, 'create'])->name('inv.transfers.create');
        Route::post('inventory/transfers',                        [App\Http\Controllers\InvStockTransferController::class, 'store'])->name('inv.transfers.store');
        Route::get('inventory/transfers/{transfer}',              [App\Http\Controllers\InvStockTransferController::class, 'show'])->name('inv.transfers.show');
        Route::post('inventory/transfers/{transfer}/approve',     [App\Http\Controllers\InvStockTransferController::class, 'approve'])->name('inv.transfers.approve');
        Route::post('inventory/transfers/{transfer}/complete',    [App\Http\Controllers\InvStockTransferController::class, 'complete'])->name('inv.transfers.complete');
        Route::post('inventory/transfers/{transfer}/cancel',      [App\Http\Controllers\InvStockTransferController::class, 'cancel'])->name('inv.transfers.cancel');
        Route::delete('inventory/transfers/{transfer}',           [App\Http\Controllers\InvStockTransferController::class, 'destroy'])->name('inv.transfers.destroy');

        // Reports
        Route::get('inventory/reports/stock-ledger',              [App\Http\Controllers\InvReportController::class, 'stockLedger'])->name('inv.reports.stock_ledger');
        Route::get('inventory/reports/expiry',                    [App\Http\Controllers\InvReportController::class, 'expiryAlert'])->name('inv.reports.expiry');
        Route::get('inventory/reports/low-stock',                 [App\Http\Controllers\InvReportController::class, 'lowStock'])->name('inv.reports.low_stock');
    });

    // ═══════════════════════════════════════════════════════════════════════
    // 🏗️  FIXED ASSETS & ASSET MAINTENANCE (Phase 2.4)
    // ═══════════════════════════════════════════════════════════════════════
    Route::middleware(['auth'])->group(function () {

        // Dashboard
        Route::get('assets/dashboard', [App\Http\Controllers\AssetDashboardController::class, 'index'])->name('assets.dashboard');

        // Asset Categories
        Route::get ('assets/categories',                [App\Http\Controllers\AssetCategoryController::class, 'index'])  ->name('assets.categories.index');
        Route::post('assets/categories',                [App\Http\Controllers\AssetCategoryController::class, 'store'])  ->name('assets.categories.store');
        Route::put ('assets/categories/{category}',     [App\Http\Controllers\AssetCategoryController::class, 'update']) ->name('assets.categories.update');
        Route::delete('assets/categories/{category}',   [App\Http\Controllers\AssetCategoryController::class, 'destroy'])->name('assets.categories.destroy');

        // Asset Types
        Route::post('assets/types',                     [App\Http\Controllers\AssetCategoryController::class, 'storeType'])  ->name('assets.types.store');
        Route::put ('assets/types/{type}',              [App\Http\Controllers\AssetCategoryController::class, 'updateType']) ->name('assets.types.update');
        Route::delete('assets/types/{type}',            [App\Http\Controllers\AssetCategoryController::class, 'destroyType'])->name('assets.types.destroy');

        // Asset Register (CRUD)
        Route::get ('assets/items',                     [App\Http\Controllers\AssetController::class, 'index'])   ->name('assets.items.index');
        Route::get ('assets/items/create',              [App\Http\Controllers\AssetController::class, 'create'])  ->name('assets.items.create');
        Route::post('assets/items',                     [App\Http\Controllers\AssetController::class, 'store'])   ->name('assets.items.store');
        Route::get ('assets/items/{asset}',             [App\Http\Controllers\AssetController::class, 'show'])    ->name('assets.items.show');
        Route::get ('assets/items/{asset}/edit',        [App\Http\Controllers\AssetController::class, 'edit'])    ->name('assets.items.edit');
        Route::put ('assets/items/{asset}',             [App\Http\Controllers\AssetController::class, 'update'])  ->name('assets.items.update');
        Route::delete('assets/items/{asset}',           [App\Http\Controllers\AssetController::class, 'destroy']) ->name('assets.items.destroy');

        // Assignments
        Route::get ('assets/items/{asset}/assign',      [App\Http\Controllers\AssetController::class, 'assignForm'])   ->name('assets.items.assign.form');
        Route::post('assets/items/{asset}/assign',      [App\Http\Controllers\AssetController::class, 'assign'])       ->name('assets.items.assign');
        Route::post('assets/items/{asset}/return',      [App\Http\Controllers\AssetController::class, 'returnAsset'])  ->name('assets.items.return');
        Route::get ('assets/assignments',               [App\Http\Controllers\AssetController::class, 'assignmentsIndex'])->name('assets.assignments.index');

        // Depreciation
        Route::get ('assets/depreciations',             [App\Http\Controllers\AssetController::class, 'depreciationsIndex'])->name('assets.depreciations.index');
        Route::post('assets/items/{asset}/depreciate',  [App\Http\Controllers\AssetController::class, 'postDepreciation'])->name('assets.items.depreciate');

        // Disposals
        Route::get ('assets/disposals',                 [App\Http\Controllers\AssetController::class, 'disposalsIndex'])->name('assets.disposals.index');
        Route::get ('assets/items/{asset}/dispose',     [App\Http\Controllers\AssetController::class, 'disposeForm'])  ->name('assets.items.dispose.form');
        Route::post('assets/items/{asset}/dispose',     [App\Http\Controllers\AssetController::class, 'dispose'])     ->name('assets.items.dispose');

        // Transfers
        Route::get   ('assets/transfers',               [App\Http\Controllers\AssetTransferController::class, 'index'])  ->name('assets.transfers.index');
        Route::get   ('assets/transfers/create',        [App\Http\Controllers\AssetTransferController::class, 'create']) ->name('assets.transfers.create');
        Route::post  ('assets/transfers',               [App\Http\Controllers\AssetTransferController::class, 'store'])  ->name('assets.transfers.store');
        Route::get   ('assets/transfers/{transfer}',    [App\Http\Controllers\AssetTransferController::class, 'show'])   ->name('assets.transfers.show');
        Route::post  ('assets/transfers/{transfer}/approve', [App\Http\Controllers\AssetTransferController::class, 'approve'])->name('assets.transfers.approve');
        Route::post  ('assets/transfers/{transfer}/reject',  [App\Http\Controllers\AssetTransferController::class, 'reject']) ->name('assets.transfers.reject');
        Route::delete('assets/transfers/{transfer}',    [App\Http\Controllers\AssetTransferController::class, 'destroy'])->name('assets.transfers.destroy');

        // Maintenances
        Route::get   ('assets/maintenances',             [App\Http\Controllers\AssetMaintenanceController::class, 'index'])  ->name('assets.maintenances.index');
        Route::get   ('assets/maintenances/create',      [App\Http\Controllers\AssetMaintenanceController::class, 'create']) ->name('assets.maintenances.create');
        Route::post  ('assets/maintenances',             [App\Http\Controllers\AssetMaintenanceController::class, 'store'])  ->name('assets.maintenances.store');
        Route::get   ('assets/maintenances/{maintenance}', [App\Http\Controllers\AssetMaintenanceController::class, 'show']) ->name('assets.maintenances.show');
        Route::get   ('assets/maintenances/{maintenance}/edit', [App\Http\Controllers\AssetMaintenanceController::class, 'edit'])->name('assets.maintenances.edit');
        Route::put   ('assets/maintenances/{maintenance}', [App\Http\Controllers\AssetMaintenanceController::class, 'update'])->name('assets.maintenances.update');
        Route::post  ('assets/maintenances/{maintenance}/status', [App\Http\Controllers\AssetMaintenanceController::class, 'updateStatus'])->name('assets.maintenances.status');
        Route::delete('assets/maintenances/{maintenance}', [App\Http\Controllers\AssetMaintenanceController::class, 'destroy'])->name('assets.maintenances.destroy');

        // Reports
        Route::get('assets/reports',          [App\Http\Controllers\AssetReportController::class, 'index'])->name('assets.reports.index');
        Route::get('assets/reports/{report}', [App\Http\Controllers\AssetReportController::class, 'show']) ->name('assets.reports.show');

    });

    // ═══════════════════════════════════════════════════════════
    // ERP PHASE 2.5 — Financial Reporting, Budgeting & BI
    // ═══════════════════════════════════════════════════════════

    // Financial Reports
    Route::prefix('finance/reports')->name('finance.reports.')->group(function () {
        Route::get('/',                 [App\Http\Controllers\FinReportController::class, 'index'])          ->name('index');
        Route::get('/trial-balance',    [App\Http\Controllers\FinReportController::class, 'trialBalance'])   ->name('trial_balance');
        Route::get('/balance-sheet',    [App\Http\Controllers\FinReportController::class, 'balanceSheet'])   ->name('balance_sheet');
        Route::get('/statement-profit-loss', [App\Http\Controllers\FinReportController::class, 'profitAndLoss'])->name('profit_loss');
        Route::get('/general-ledger',   [App\Http\Controllers\FinReportController::class, 'generalLedger'])  ->name('general_ledger');
        Route::get('/journal',          [App\Http\Controllers\FinReportController::class, 'journalReport'])  ->name('journal');
        Route::get('/statement-cash-flow', [App\Http\Controllers\FinReportController::class, 'cashFlow'])       ->name('cash_flow');
        Route::get('/account-ledger',   [App\Http\Controllers\FinReportController::class, 'accountLedger'])  ->name('account_ledger');
        Route::get('/summary',          [App\Http\Controllers\FinReportController::class, 'financialSummary'])->name('summary');
    });

    // Budget Management
    Route::prefix('finance/budgets')->name('finance.budgets.')->group(function () {
        Route::get('/',              [App\Http\Controllers\BudgetController::class, 'index'])   ->name('index');
        Route::get('/create',        [App\Http\Controllers\BudgetController::class, 'create'])  ->name('create');
        Route::post('/',             [App\Http\Controllers\BudgetController::class, 'store'])   ->name('store');
        Route::get('/{budget}',      [App\Http\Controllers\BudgetController::class, 'show'])    ->name('show');
        Route::get('/{budget}/edit', [App\Http\Controllers\BudgetController::class, 'edit'])    ->name('edit');
        Route::put('/{budget}',      [App\Http\Controllers\BudgetController::class, 'update'])  ->name('update');
        Route::post('/{budget}/activate', [App\Http\Controllers\BudgetController::class, 'activate'])->name('activate');
        Route::delete('/{budget}',   [App\Http\Controllers\BudgetController::class, 'destroy']) ->name('destroy');
    });

    // Cost Centers
    Route::prefix('finance/cost-centers')->name('finance.cost_centers.')->group(function () {
        Route::get('/',              [App\Http\Controllers\CostCenterController::class, 'index'])   ->name('index');
        Route::get('/create',        [App\Http\Controllers\CostCenterController::class, 'create'])  ->name('create');
        Route::post('/',             [App\Http\Controllers\CostCenterController::class, 'store'])   ->name('store');
        Route::get('/{costCenter}',  [App\Http\Controllers\CostCenterController::class, 'show'])    ->name('show');
        Route::get('/{costCenter}/edit', [App\Http\Controllers\CostCenterController::class, 'edit'])->name('edit');
        Route::put('/{costCenter}',  [App\Http\Controllers\CostCenterController::class, 'update'])  ->name('update');
        Route::delete('/{costCenter}', [App\Http\Controllers\CostCenterController::class, 'destroy'])->name('destroy');
    });

    // Business Intelligence Dashboards
    Route::prefix('finance/bi')->name('finance.bi.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\BIDashboardController::class, 'index'])    ->name('dashboard');
        Route::get('/kpi',       [App\Http\Controllers\BIDashboardController::class, 'kpi'])       ->name('kpi');
        Route::get('/analytics', [App\Http\Controllers\BIDashboardController::class, 'analytics']) ->name('analytics');
    });

    // Custom Report Builder
    Route::prefix('finance/custom-report')->name('finance.custom_report.')->group(function () {
        Route::get('/',         [App\Http\Controllers\CustomReportController::class, 'builder'])  ->name('builder');
        Route::post('/generate',[App\Http\Controllers\CustomReportController::class, 'generate']) ->name('generate');
    });

    // ═══════════════════════════════════════════════════════════════════════════
    // 🤱 MATERNAL & CHILD / MATERNITY MODULE
    // ═══════════════════════════════════════════════════════════════════════════
    Route::prefix('maternity')->name('maternity.')->group(function () {
        // Dashboard
        Route::get('/',                          [App\Http\Controllers\MaternityController::class, 'dashboard'])->name('index');
        Route::get('/dashboard',                 [App\Http\Controllers\MaternityController::class, 'dashboard'])->name('dashboard');

        // Mothers / Pregnancies
        Route::get('/mothers',                   [App\Http\Controllers\MaternityController::class, 'mothersIndex'])->name('mothers.index');
        Route::get('/mothers/create',            [App\Http\Controllers\MaternityController::class, 'mothersCreate'])->name('mothers.create');
        Route::post('/mothers',                  [App\Http\Controllers\MaternityController::class, 'mothersStore'])->name('mothers.store');
        Route::get('/mothers/{maternity}',       [App\Http\Controllers\MaternityController::class, 'mothersShow'])->name('mothers.show');
        Route::get('/mothers/{maternity}/edit',  [App\Http\Controllers\MaternityController::class, 'mothersEdit'])->name('mothers.edit');
        Route::put('/mothers/{maternity}',       [App\Http\Controllers\MaternityController::class, 'mothersUpdate'])->name('mothers.update');
        Route::delete('/mothers/{maternity}',    [App\Http\Controllers\MaternityController::class, 'mothersDestroy'])->name('mothers.destroy');

        // Antenatal Care (ANC)
        Route::get('/anc',                       [App\Http\Controllers\MaternityController::class, 'ancIndex'])->name('anc.index');
        Route::get('/anc/create',                [App\Http\Controllers\MaternityController::class, 'ancCreate'])->name('anc.create');
        Route::post('/anc',                      [App\Http\Controllers\MaternityController::class, 'ancStore'])->name('anc.store');
        Route::get('/anc/{ancVisit}',            [App\Http\Controllers\MaternityController::class, 'ancShow'])->name('anc.show');
        Route::get('/anc/{ancVisit}/edit',       [App\Http\Controllers\MaternityController::class, 'ancEdit'])->name('anc.edit');
        Route::put('/anc/{ancVisit}',            [App\Http\Controllers\MaternityController::class, 'ancUpdate'])->name('anc.update');
        Route::delete('/anc/{ancVisit}',         [App\Http\Controllers\MaternityController::class, 'ancDestroy'])->name('anc.destroy');

        // Partograph / Labour Monitoring
        Route::get('/partograph',                        [App\Http\Controllers\MaternityController::class, 'partographIndex'])->name('partograph.index');
        Route::get('/partograph/create',                 [App\Http\Controllers\MaternityController::class, 'partographCreate'])->name('partograph.create');
        Route::post('/partograph',                       [App\Http\Controllers\MaternityController::class, 'partographStore'])->name('partograph.store');
        Route::get('/partograph/{partograph}',           [App\Http\Controllers\MaternityController::class, 'partographShow'])->name('partograph.show');
        Route::get('/partograph/{partograph}/edit',      [App\Http\Controllers\MaternityController::class, 'partographEdit'])->name('partograph.edit');
        Route::put('/partograph/{partograph}',           [App\Http\Controllers\MaternityController::class, 'partographUpdate'])->name('partograph.update');
        Route::delete('/partograph/{partograph}',        [App\Http\Controllers\MaternityController::class, 'partographDestroy'])->name('partograph.destroy');
        Route::post('/partograph/{partograph}/observations', [App\Http\Controllers\MaternityController::class, 'partographObservationStore'])->name('partograph.observations.store');
        Route::delete('/partograph/{partograph}/observations/{observation}', [App\Http\Controllers\MaternityController::class, 'partographObservationDestroy'])->name('partograph.observations.destroy');

        // Labour & Delivery
        Route::get('/deliveries',                [App\Http\Controllers\MaternityController::class, 'deliveriesIndex'])->name('deliveries.index');
        Route::get('/deliveries/create',         [App\Http\Controllers\MaternityController::class, 'deliveriesCreate'])->name('deliveries.create');
        Route::post('/deliveries',               [App\Http\Controllers\MaternityController::class, 'deliveriesStore'])->name('deliveries.store');
        Route::get('/deliveries/{delivery}',     [App\Http\Controllers\MaternityController::class, 'deliveriesShow'])->name('deliveries.show');
        Route::get('/deliveries/{delivery}/edit', [App\Http\Controllers\MaternityController::class, 'deliveriesEdit'])->name('deliveries.edit');
        Route::put('/deliveries/{delivery}',     [App\Http\Controllers\MaternityController::class, 'deliveriesUpdate'])->name('deliveries.update');
        Route::delete('/deliveries/{delivery}',  [App\Http\Controllers\MaternityController::class, 'deliveriesDestroy'])->name('deliveries.destroy');

        // Newborn Records
        Route::get('/newborns',                  [App\Http\Controllers\MaternityController::class, 'newbornsIndex'])->name('newborns.index');
        Route::get('/newborns/create',           [App\Http\Controllers\MaternityController::class, 'newbornsCreate'])->name('newborns.create');
        Route::post('/newborns',                 [App\Http\Controllers\MaternityController::class, 'newbornsStore'])->name('newborns.store');
        Route::get('/newborns/{newborn}',        [App\Http\Controllers\MaternityController::class, 'newbornsShow'])->name('newborns.show');
        Route::get('/newborns/{newborn}/edit',   [App\Http\Controllers\MaternityController::class, 'newbornsEdit'])->name('newborns.edit');
        Route::put('/newborns/{newborn}',        [App\Http\Controllers\MaternityController::class, 'newbornsUpdate'])->name('newborns.update');
        Route::delete('/newborns/{newborn}',     [App\Http\Controllers\MaternityController::class, 'newbornsDestroy'])->name('newborns.destroy');

        // Reports
        Route::get('/reports',                   [App\Http\Controllers\MaternityController::class, 'reports'])->name('reports');
    });

    Route::post('/theme/toggle', [App\Http\Controllers\ThemeController::class, 'toggle'])->name('theme.toggle');

});


// ─── CUSTOMER SUBSCRIPTION MANAGEMENT ────────────────────────────────────────
// Admin routes: manage customers, plans, subscriptions, payments
Route::middleware(['auth', 'role'])->group(function () {

    // ── Subscription Plans (admin/super_admin) ─────────────────────────────
    Route::middleware(['role:root_admin,system_admin,super_admin,admin'])->group(function () {
        Route::get('subscriptions/plans',                         [App\Http\Controllers\SubscriptionPlanController::class, 'index'])   ->name('subscriptions.plans.index');
        Route::get('subscriptions/plans/create',                  [App\Http\Controllers\SubscriptionPlanController::class, 'create'])  ->name('subscriptions.plans.create');
        Route::post('subscriptions/plans',                        [App\Http\Controllers\SubscriptionPlanController::class, 'store'])   ->name('subscriptions.plans.store');
        Route::get('subscriptions/plans/{plan}/edit',             [App\Http\Controllers\SubscriptionPlanController::class, 'edit'])    ->name('subscriptions.plans.edit');
        Route::put('subscriptions/plans/{plan}',                  [App\Http\Controllers\SubscriptionPlanController::class, 'update'])  ->name('subscriptions.plans.update');
        Route::post('subscriptions/plans/{plan}/toggle',          [App\Http\Controllers\SubscriptionPlanController::class, 'toggle'])  ->name('subscriptions.plans.toggle');
        Route::delete('subscriptions/plans/{plan}',               [App\Http\Controllers\SubscriptionPlanController::class, 'destroy']) ->name('subscriptions.plans.destroy');

        // ── Customers ──────────────────────────────────────────────────────
        Route::resource('subscriptions/customers', App\Http\Controllers\SubscriptionCustomerController::class)
             ->parameters(['customers' => 'customer'])
             ->names([
                 'index'   => 'subscriptions.customers.index',
                 'create'  => 'subscriptions.customers.create',
                 'store'   => 'subscriptions.customers.store',
                 'show'    => 'subscriptions.customers.show',
                 'edit'    => 'subscriptions.customers.edit',
                 'update'  => 'subscriptions.customers.update',
                 'destroy' => 'subscriptions.customers.destroy',
             ]);

        // ── Subscription lifecycle (assign / renew / suspend / history) ────
        Route::get('subscriptions/customers/{customer}/assign',    [App\Http\Controllers\SubscriptionController::class, 'create'])        ->name('subscriptions.assign');
        Route::post('subscriptions/customers/{customer}/assign',   [App\Http\Controllers\SubscriptionController::class, 'store'])         ->name('subscriptions.assign.store');
        Route::get('subscriptions/customers/{customer}/renew',     [App\Http\Controllers\SubscriptionController::class, 'renew'])         ->name('subscriptions.renew');
        Route::post('subscriptions/customers/{customer}/renew',    [App\Http\Controllers\SubscriptionController::class, 'storeRenewal'])  ->name('subscriptions.renew.store');
        Route::post('subscriptions/customers/{customer}/suspend',  [App\Http\Controllers\SubscriptionController::class, 'suspend'])       ->name('subscriptions.suspend');
        Route::get('subscriptions/customers/{customer}/history',   [App\Http\Controllers\SubscriptionController::class, 'history'])       ->name('subscriptions.history');
        Route::get('subscriptions/customers/{customer}/subscriptions/{subscription}/edit', [App\Http\Controllers\SubscriptionController::class, 'edit'])->name('subscriptions.edit');
        Route::put('subscriptions/customers/{customer}/subscriptions/{subscription}',      [App\Http\Controllers\SubscriptionController::class, 'update'])->name('subscriptions.update');
        Route::delete('subscriptions/customers/{customer}/subscriptions/{subscription}',   [App\Http\Controllers\SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

        // ── Payments (admin creates / views) ───────────────────────────────
        Route::get('subscriptions/payments',                                [App\Http\Controllers\SubscriptionPaymentController::class, 'index'])  ->name('subscriptions.payments.index');
        Route::get('subscriptions/customers/{customer}/payments/create',    [App\Http\Controllers\SubscriptionPaymentController::class, 'create']) ->name('subscriptions.payments.create');
        Route::post('subscriptions/customers/{customer}/payments',          [App\Http\Controllers\SubscriptionPaymentController::class, 'store'])  ->name('subscriptions.payments.store');
        Route::get('subscriptions/customers/{customer}/payments/{payment}', [App\Http\Controllers\SubscriptionPaymentController::class, 'show'])   ->name('subscriptions.payments.show');
        Route::get('subscriptions/customers/{customer}/payments/{payment}/edit', [App\Http\Controllers\SubscriptionPaymentController::class, 'edit'])->name('subscriptions.payments.edit');
        Route::put('subscriptions/customers/{customer}/payments/{payment}',      [App\Http\Controllers\SubscriptionPaymentController::class, 'update'])->name('subscriptions.payments.update');
        Route::delete('subscriptions/customers/{customer}/payments/{payment}',   [App\Http\Controllers\SubscriptionPaymentController::class, 'destroy'])->name('subscriptions.payments.destroy');
    });

    // ── Customer self-service: My Subscription (read-only) ────────────────
    Route::get('my-subscription', [App\Http\Controllers\MySubscriptionController::class, 'index'])->name('subscriptions.my');

    // ── Discount Control & Approval Routes ────────────────────────────────
    Route::get('discounts/requests', [App\Http\Controllers\DiscountControlController::class, 'index'])->name('discounts.requests.index');
    Route::post('discounts/requests', [App\Http\Controllers\DiscountControlController::class, 'storeRequest'])->name('discounts.requests.store');
    Route::post('discounts/requests/{discountRequest}/approve', [App\Http\Controllers\DiscountControlController::class, 'approve'])->name('discounts.requests.approve');
    Route::post('discounts/requests/{discountRequest}/reject', [App\Http\Controllers\DiscountControlController::class, 'reject'])->name('discounts.requests.reject');
    Route::post('discounts/requests/{discountRequest}/correct', [App\Http\Controllers\DiscountControlController::class, 'correctApprovedDiscount'])->name('discounts.requests.correct');
    Route::get('discounts/limits', [App\Http\Controllers\DiscountControlController::class, 'limitsIndex'])->name('discounts.limits.index');
    Route::post('discounts/limits', [App\Http\Controllers\DiscountControlController::class, 'saveLimit'])->name('discounts.limits.save');
    Route::put('discounts/limits/{discountRoleLimit}', [App\Http\Controllers\DiscountControlController::class, 'updateLimit'])->name('discounts.limits.update');
    Route::delete('discounts/limits/{discountRoleLimit}', [App\Http\Controllers\DiscountControlController::class, 'destroyLimit'])->name('discounts.limits.destroy');

    // ── Insurance Management Routes ───────────────────────────────────────
    Route::get('insurance', [App\Http\Controllers\InsuranceController::class, 'index'])->name('insurance.index');
    Route::get('insurance/patient/{patient}', [App\Http\Controllers\InsuranceController::class, 'patientDetail'])->name('insurance.patient.show');
    Route::get('insurance/providers', [App\Http\Controllers\InsuranceController::class, 'providersIndex'])->name('insurance.providers.index');
    Route::post('insurance/providers', [App\Http\Controllers\InsuranceController::class, 'storeProvider'])->name('insurance.providers.store');
    Route::put('insurance/providers/{provider}', [App\Http\Controllers\InsuranceController::class, 'updateProvider'])->name('insurance.providers.update');
    Route::delete('insurance/providers/{provider}', [App\Http\Controllers\InsuranceController::class, 'destroyProvider'])->name('insurance.providers.destroy');

    Route::get('insurance/organizations', [App\Http\Controllers\InsuranceController::class, 'organizationsIndex'])->name('insurance.organizations.index');
    Route::post('insurance/organizations', [App\Http\Controllers\InsuranceController::class, 'storeOrganization'])->name('insurance.organizations.store');
    Route::put('insurance/organizations/{organization}', [App\Http\Controllers\InsuranceController::class, 'updateOrganization'])->name('insurance.organizations.update');
    Route::delete('insurance/organizations/{organization}', [App\Http\Controllers\InsuranceController::class, 'destroyOrganization'])->name('insurance.organizations.destroy');

    Route::get('insurance/plans', [App\Http\Controllers\InsuranceController::class, 'plansIndex'])->name('insurance.plans.index');
    Route::post('insurance/plans', [App\Http\Controllers\InsuranceController::class, 'storePlan'])->name('insurance.plans.store');
    Route::put('insurance/plans/{plan}', [App\Http\Controllers\InsuranceController::class, 'updatePlan'])->name('insurance.plans.update');
    Route::delete('insurance/plans/{plan}', [App\Http\Controllers\InsuranceController::class, 'destroyPlan'])->name('insurance.plans.destroy');

    Route::get('insurance/cards', [App\Http\Controllers\InsuranceController::class, 'patientCardsIndex'])->name('insurance.cards.index');
    Route::post('insurance/cards', [App\Http\Controllers\InsuranceController::class, 'storePatientCard'])->name('insurance.cards.store');
    Route::put('insurance/cards/{patientInsurance}', [App\Http\Controllers\InsuranceController::class, 'updatePatientCard'])->name('insurance.cards.update');
    Route::delete('insurance/cards/{patientInsurance}', [App\Http\Controllers\InsuranceController::class, 'destroyPatientCard'])->name('insurance.cards.destroy');

    Route::post('insurance/claims/{claim}/adjudicate', [App\Http\Controllers\InsuranceController::class, 'adjudicateClaim'])->name('insurance.claims.adjudicate');
    Route::post('insurance/claims/{claim}/resolve-dispute', [App\Http\Controllers\InsuranceController::class, 'resolveDispute'])->name('insurance.claims.resolve_dispute');
    Route::post('insurance/claims/{claim}/remittance', [App\Http\Controllers\InsuranceController::class, 'recordRemittance'])->name('insurance.claims.remittance');
});

Route::get('/lockdown', function () {
    return view('errors.maintenance');
})->name('lockdown');


