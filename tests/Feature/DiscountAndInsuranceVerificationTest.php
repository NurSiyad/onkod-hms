<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\Account;
use App\Models\DiscountRoleLimit;
use App\Models\DiscountRequest;
use App\Models\InsuranceProvider;
use App\Models\InsuranceOrganization;
use App\Models\InsurancePlan;
use App\Models\PatientInsurance;
use App\Models\InsuranceClaim;
use App\Services\DiscountControlService;
use App\Services\InsuranceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscountAndInsuranceVerificationTest extends TestCase
{
    protected User $adminUser;
    protected User $staffUser;
    protected User $managerUser;
    protected Patient $patient;
    protected Account $arAccount;
    protected Account $discountExpenseAccount;
    protected Account $bankAccount;

    protected function setUp(): void
    {
        parent::setUp();

        // Retrieve existing accounts
        $this->arAccount = Account::withoutGlobalScope('payment_methods_only')->where('code', '103000')->firstOrFail();
        $this->discountExpenseAccount = Account::withoutGlobalScope('payment_methods_only')->where('code', '508000')->firstOrFail();
        $this->bankAccount = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', false)->firstOrFail();

        // Retrieve or create users
        $this->adminUser = User::where('role', 'root_admin')->first() ?? User::factory()->create(['role' => 'root_admin']);
        $this->managerUser = User::where('role', 'super_admin')->first() ?? User::factory()->create(['role' => 'super_admin']);
        $this->staffUser = User::where('role', 'receptionist')->first() ?? User::factory()->create(['role' => 'receptionist']);

        $this->patient = Patient::first() ?? Patient::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'phone' => '1234567890',
            'dob' => '1990-01-01',
            'gender' => 'male',
        ]);
    }

    /**
     * TEST 1: Role & Staff Discount Authorization Limits & Manager Escalation
     */
    public function test_discount_limits_and_manager_approval_escalation()
    {
        $discountService = app(DiscountControlService::class);

        // Configure limit for staff user: max 10% or max $50
        DiscountRoleLimit::updateOrCreate(
            ['user_id' => $this->staffUser->id],
            [
                'role_id' => null,
                'max_discount_percent' => 10.00,
                'max_discount_amount' => 50.00,
                'is_active' => true,
            ]
        );

        // Bill of $500: 5% discount ($25) is within limit -> does NOT require approval
        $req1 = $discountService->requiresApproval($this->staffUser, 25.00, 500.00);
        $this->assertFalse($req1, 'A 5% ($25) discount should not require approval when limit is 10% / $50.');

        // Bill of $500: 15% discount ($75) exceeds percent and amount limit -> REQUIRES approval
        $req2 = $discountService->requiresApproval($this->staffUser, 75.00, 500.00);
        $this->assertTrue($req2, 'A 15% ($75) discount must require manager approval.');

        // Bill of $1000: 8% discount ($80) is within percent (8% <= 10%) but exceeds amount limit ($80 > $50) -> REQUIRES approval
        $req3 = $discountService->requiresApproval($this->staffUser, 80.00, 1000.00);
        $this->assertTrue($req3, 'Exceeding the fixed amount ceiling alone must trigger approval.');
    }

    /**
     * TEST 2: Strict Four-Eyes Principle (Requester Cannot Approve Self)
     */
    public function test_strict_four_eyes_approval_blocks_self_approval()
    {
        $discountService = app(DiscountControlService::class);

        // Create a bill
        $bill = Bill::create([
            'bill_number' => 'BL-TEST-' . uniqid(),
            'patient_id' => $this->patient->id,
            'bill_date' => now()->toDateString(),
            'amount' => 400.00,
            'discount' => 0.00,
            'tax' => 0.00,
            'total' => 400.00,
            'paid_amount' => 0.00,
            'payment_status' => 'unpaid',
        ]);

        // Staff user submits discount request
        $drq = $discountService->submitDiscountRequest(
            requester: $this->staffUser,
            bill: $bill,
            sale: null,
            discountAmount: 100.00,
            discountPercent: 25.00,
            discountAccountId: $this->discountExpenseAccount->id,
            reason: 'Financial hardship assistance'
        );

        $this->assertEquals('pending', $drq->status);
        $this->assertEquals($this->staffUser->id, $drq->requested_by);

        // ATTEMPT 1: Staff user tries to approve their own request -> MUST THROW EXCEPTION
        $this->expectException(ValidationException::class);
        $discountService->approveDiscountRequest($drq, $this->staffUser);
    }

    /**
     * TEST 3: Manager Approval & Four-Eyes Success
     */
    public function test_manager_approves_discount_successfully()
    {
        $discountService = app(DiscountControlService::class);

        $bill = Bill::create([
            'bill_number' => 'BL-TEST-' . uniqid(),
            'patient_id' => $this->patient->id,
            'bill_date' => now()->toDateString(),
            'amount' => 500.00,
            'discount' => 0.00,
            'tax' => 0.00,
            'total' => 500.00,
            'paid_amount' => 0.00,
            'payment_status' => 'unpaid',
        ]);

        $drq = $discountService->submitDiscountRequest(
            requester: $this->staffUser,
            bill: $bill,
            sale: null,
            discountAmount: 50.00,
            discountPercent: 10.00,
            discountAccountId: $this->discountExpenseAccount->id,
            reason: 'Approved hardship'
        );

        // Manager (distinct from requester) approves
        $success = $discountService->approveDiscountRequest($drq, $this->managerUser);
        $this->assertTrue($success);

        $drq->refresh();
        $this->assertEquals('approved', $drq->status);
        $this->assertEquals($this->managerUser->id, $drq->approved_by);

        $bill->refresh();
        $this->assertEquals(50.00, (float)$bill->discount);
        $this->assertEquals(450.00, (float)$bill->total);
    }

    /**
     * TEST 4: MD-05 Option B — Partial-Payment Discount on Unpaid Balance Only
     * Prior payments remain 100% UNCHANGED; discount cannot exceed unpaid balance.
     */
    public function test_md05_partial_payment_discount_preserves_prior_payments()
    {
        $discountService = app(DiscountControlService::class);

        // Bill of $1,000 with prior payment of $600 collected. Unpaid balance = $400.
        $bill = Bill::create([
            'bill_number' => 'BL-PARTIAL-' . uniqid(),
            'patient_id' => $this->patient->id,
            'bill_date' => now()->toDateString(),
            'amount' => 1000.00,
            'discount' => 0.00,
            'tax' => 0.00,
            'total' => 1000.00,
            'paid_amount' => 600.00,
            'payment_status' => 'partial',
        ]);

        // Attempting a discount of $500 (exceeds $400 unpaid balance) -> MUST FAIL
        try {
            $discountService->applyDiscountToBill($bill, 500.00, $this->discountExpenseAccount->id);
            $this->fail('Discount exceeding unpaid balance should have failed under MD-05.');
        } catch (ValidationException $e) {
            $this->assertTrue(true, 'Correctly blocked discount exceeding remaining unpaid balance.');
        }

        // Applying a valid discount of $150 to the $400 unpaid balance
        $discountService->applyDiscountToBill($bill, 150.00, $this->discountExpenseAccount->id);

        $bill->refresh();
        $this->assertEquals(150.00, (float)$bill->discount);
        $this->assertEquals(850.00, (float)$bill->total);
        $this->assertEquals(600.00, (float)$bill->paid_amount, 'Prior payment must remain exactly $600.00 untouched!');
        $this->assertEquals('partial', $bill->payment_status);
        $this->assertEquals(250.00, round((float)$bill->total - (float)$bill->paid_amount, 2), 'Remaining balance should be $250.00.');
    }

    /**
     * TEST 5: Insurance Coverage Arrangements (Full, Partial, Zero Coverage)
     */
    public function test_insurance_coverage_calculation_full_partial_zero()
    {
        $insuranceService = app(InsuranceService::class);

        // 1. Provider
        $provider = InsuranceProvider::create([
            'code' => 'TEST-INS-' . uniqid(),
            'name' => 'AAR Insurance',
            'is_active' => true,
        ]);

        // 2. Full Coverage Plan (100% insurer, 0% patient)
        $fullPlan = InsurancePlan::create([
            'insurance_provider_id' => $provider->id,
            'plan_name' => 'Comprehensive 100%',
            'coverage_type' => 'full',
            'default_coverage_percent' => 100.00,
            'is_unlimited' => true,
        ]);

        $fullPolicy = PatientInsurance::create([
            'patient_id' => $this->patient->id,
            'insurance_provider_id' => $provider->id,
            'insurance_plan_id' => $fullPlan->id,
            'policy_number' => 'POL-FULL-1',
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_to' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        $covFull = $insuranceService->calculateCoverage($fullPolicy, 1000.00);
        $this->assertEquals(1000.00, $covFull['insurer_claim_amount']);
        $this->assertEquals(0.00, $covFull['patient_copay_amount']);

        // 3. Partial Coverage Plan (80% insurer, 20% patient copay)
        $partialPlan = InsurancePlan::create([
            'insurance_provider_id' => $provider->id,
            'plan_name' => 'Standard 80/20',
            'coverage_type' => 'partial',
            'default_coverage_percent' => 80.00,
            'is_unlimited' => true,
        ]);

        $partialPolicy = PatientInsurance::create([
            'patient_id' => $this->patient->id,
            'insurance_provider_id' => $provider->id,
            'insurance_plan_id' => $partialPlan->id,
            'policy_number' => 'POL-PART-1',
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_to' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        $covPartial = $insuranceService->calculateCoverage($partialPolicy, 1000.00);
        $this->assertEquals(800.00, $covPartial['insurer_claim_amount']);
        $this->assertEquals(200.00, $covPartial['patient_copay_amount']);

        // 4. Zero Coverage Plan (0% insurer, 100% patient)
        $zeroPlan = InsurancePlan::create([
            'insurance_provider_id' => $provider->id,
            'plan_name' => 'Excluded Category',
            'coverage_type' => 'zero',
            'default_coverage_percent' => 0.00,
            'is_unlimited' => true,
        ]);

        $zeroPolicy = PatientInsurance::create([
            'patient_id' => $this->patient->id,
            'insurance_provider_id' => $provider->id,
            'insurance_plan_id' => $zeroPlan->id,
            'policy_number' => 'POL-ZERO-1',
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_to' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        $covZero = $insuranceService->calculateCoverage($zeroPolicy, 1000.00);
        $this->assertEquals(0.00, $covZero['insurer_claim_amount']);
        $this->assertEquals(1000.00, $covZero['patient_copay_amount']);
    }

    /**
     * TEST 6: Insurance Claims Lifecycle: Submission, Adjudication, Dispute, and Cash Remittance
     */
    public function test_insurance_claims_lifecycle_and_remittance_reconciliation()
    {
        $insuranceService = app(InsuranceService::class);

        $provider = InsuranceProvider::create([
            'code' => 'INS-CARE-' . uniqid(),
            'name' => 'First Care Health',
            'is_active' => true,
        ]);

        $plan = InsurancePlan::create([
            'insurance_provider_id' => $provider->id,
            'plan_name' => 'Corporate Care',
            'coverage_type' => 'partial',
            'default_coverage_percent' => 80.00,
            'is_unlimited' => true,
        ]);

        $policy = PatientInsurance::create([
            'patient_id' => $this->patient->id,
            'insurance_provider_id' => $provider->id,
            'insurance_plan_id' => $plan->id,
            'policy_number' => 'POL-CORP-' . uniqid(),
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_to' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        // 1. Submit claim on Bill of $1,000 (Insurer share = $800, Copay = $200)
        $bill = Bill::create([
            'bill_number' => 'BL-INS-' . uniqid(),
            'patient_id' => $this->patient->id,
            'bill_date' => now()->toDateString(),
            'amount' => 1000.00,
            'discount' => 0.00,
            'tax' => 0.00,
            'total' => 1000.00,
            'paid_amount' => 0.00,
            'payment_status' => 'unpaid',
        ]);

        $claim = $insuranceService->submitClaim($bill, $policy, 800.00, 200.00, 'Test submission');
        $this->assertEquals('submitted', $claim->status);
        $this->assertEquals(800.00, (float)$claim->claim_amount);
        $this->assertEquals(800.00, $claim->outstanding_insurer_receivable);

        // 2. Adjudication: Insurer approves $750, disallows $50, hospital disputes the $50
        $insuranceService->adjudicateClaim($claim, 750.00, 50.00, disputeDisallowed: true, notes: 'Appealing $50 rejection');
        $claim->refresh();
        $this->assertEquals('disputed', $claim->status);
        $this->assertEquals(50.00, (float)$claim->disputed_amount);

        // 3. Resolve Dispute: Hospital recovers $30, writes off $20
        $insuranceService->resolveDispute($claim, recoveredAmount: 30.00, transferToPatientAmount: 0.00, writeOffAmount: 20.00, notes: 'Settled appeal');
        $claim->refresh();
        $this->assertEquals('adjudicated', $claim->status);
        $this->assertEquals(780.00, (float)$claim->adjudicated_amount);
        $this->assertEquals(20.00, (float)$claim->written_off_amount);
        $this->assertEquals(780.00, $claim->outstanding_insurer_receivable);

        // 4. Cash Remittance: Insurer pays $780 cash into bank account
        $initBankBalance = (float)$this->bankAccount->balance;

        $remittance = $insuranceService->recordRemittance(
            claim: $claim,
            remittedAmount: 780.00,
            bankAccountId: $this->bankAccount->id,
            referenceNumber: 'EFT-889911',
            remittanceDate: now()->toDateString(),
            notes: 'Final electronic settlement'
        );

        $claim->refresh();
        $this->assertEquals('settled', $claim->status);
        $this->assertEquals(780.00, (float)$claim->remitted_amount);
        $this->assertEquals(0.00, $claim->outstanding_insurer_receivable, 'Outstanding insurer receivable must be zero after full settlement.');

        // Verify bank balance increment
        $this->bankAccount->refresh();
        $this->assertEquals($initBankBalance + 780.00, (float)$this->bankAccount->balance);

        // Verify double-entry journal entry was posted
        $this->assertNotNull($remittance->journal_entry_id);
    }
}
