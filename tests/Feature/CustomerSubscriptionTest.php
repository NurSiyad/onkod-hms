<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SubCustomer;
use App\Models\SubPayment;
use App\Models\SubPaymentAllocation;
use App\Models\SubPlan;
use App\Models\SubSubscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerSubscriptionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $rootAdmin;
    protected User $adminUser;
    protected User $unauthorizedUser;
    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Root Admin (full access)
        $this->rootAdmin = User::firstOrCreate(
            ['email' => 'root_test_admin@example.com'],
            ['name' => 'Root Test Admin', 'role' => 'root_admin', 'status' => 1, 'password' => bcrypt('password')]
        );
        $this->rootAdmin->update(['status' => 1]);

        // 2. Admin User
        $this->adminUser = User::firstOrCreate(
            ['email' => 'admin_test_user@example.com'],
            ['name' => 'Admin Test User', 'role' => 'admin', 'status' => 1, 'password' => bcrypt('password')]
        );
        $this->adminUser->update(['status' => 1]);

        // 3. Unauthorized User (e.g., nurse / receptionist without subscription permissions)
        $this->unauthorizedUser = User::firstOrCreate(
            ['email' => 'nurse_test_user@example.com'],
            ['name' => 'Nurse Test User', 'role' => 'nurse', 'status' => 1, 'password' => bcrypt('password')]
        );
        $this->unauthorizedUser->update(['status' => 1]);

        // 4. Customer User (regular user account linked to SubCustomer)
        $this->customerUser = User::firstOrCreate(
            ['email' => 'customer_rep@example.com'],
            ['name' => 'Customer Representative', 'role' => 'nurse', 'status' => 1, 'password' => bcrypt('password')]
        );
        $this->customerUser->update(['status' => 1]);
    }

    /**
     * Test 1: Administrator can create and manage subscription plans.
     */
    public function test_admin_can_create_and_manage_plans(): void
    {
        $this->actingAs($this->rootAdmin);

        // Create
        $response = $this->post(route('subscriptions.plans.store'), [
            'name'           => 'Enterprise Clinic Plan',
            'default_price'  => 499.00,
            'user_limit'     => 20,
            'billing_period' => 'monthly',
            'description'    => 'Plan for medium clinics',
            'features'       => "EMR Module\nPharmacy\nLab Integration",
            'is_active'      => 1,
        ]);
        $response->assertRedirect(route('subscriptions.plans.index'));

        $plan = SubPlan::where('name', 'Enterprise Clinic Plan')->first();
        $this->assertNotNull($plan);
        $this->assertEquals(499.00, (float) $plan->default_price);
        $this->assertEquals(20, $plan->user_limit);
        $this->assertEquals('monthly', $plan->billing_period);
        $this->assertTrue((bool) $plan->is_active);

        // Toggle active
        $this->post(route('subscriptions.plans.toggle', $plan));
        $plan->refresh();
        $this->assertFalse((bool) $plan->is_active);

        // Update
        $this->put(route('subscriptions.plans.update', $plan), [
            'name'           => 'Enterprise Clinic Plan Updated',
            'default_price'  => 550.00,
            'user_limit'     => 30,
            'billing_period' => 'annual',
            'description'    => 'Updated description',
            'features'       => 'Updated features',
            'is_active'      => 1,
        ]);
        $plan->refresh();
        $this->assertEquals('Enterprise Clinic Plan Updated', $plan->name);
        $this->assertEquals(550.00, (float) $plan->default_price);
        $this->assertEquals(30, $plan->user_limit);
    }

    /**
     * Test 2 & 3: Administrator can register customers, assign subscriptions, and statuses derive correctly.
     */
    public function test_customer_registration_and_subscription_derived_statuses(): void
    {
        $this->actingAs($this->rootAdmin);

        // Create Customer
        $this->post(route('subscriptions.customers.store'), [
            'name'                => 'St. Jude Community Hospital',
            'contact_person'      => 'Dr. Robert Smith',
            'email'               => 'admin@stjude.org',
            'phone'               => '+1-555-0199',
            'registration_number' => 'REG-998822',
            'status'              => 'active',
            'notes'               => 'Primary customer test',
        ]);
        $customer = SubCustomer::where('name', 'St. Jude Community Hospital')->first();
        $this->assertNotNull($customer);

        // Create Plan
        $plan = SubPlan::create([
            'name'           => 'Standard Plan',
            'slug'           => 'standard-plan-' . uniqid(),
            'default_price'  => 300.00,
            'billing_period' => 'monthly',
            'is_active'      => true,
        ]);

        // Case A: Active Subscription (expires in 60 days)
        $startDate = Carbon::today();
        $expiryDate = Carbon::today()->addDays(60);

        $this->post(route('subscriptions.assign.store', $customer), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 280.00, // discounted price
            'billing_period' => 'monthly',
            'start_date'     => $startDate->toDateString(),
            'expiry_date'    => $expiryDate->toDateString(),
            'notes'          => 'First subscription period',
        ]);

        $sub = $customer->currentSubscription;
        $this->assertNotNull($sub);
        $this->assertEquals('active', $sub->derived_status);
        $this->assertEquals('Active', $sub->status_label);
        $this->assertEquals(280.00, (float) $sub->agreed_price);

        // Case B: Expiring Soon (expires in 10 days)
        $sub->update(['expiry_date' => Carbon::today()->addDays(10)]);
        $this->assertEquals('expiring_soon', $sub->derived_status);
        $this->assertEquals('Expiring Soon', $sub->status_label);

        // Case C: Expired (expired yesterday)
        $sub->update(['expiry_date' => Carbon::today()->subDay()]);
        $this->assertEquals('expired', $sub->derived_status);
        $this->assertEquals('Expired', $sub->status_label);

        // Case D: Suspended (stored_status = suspended overrides all dates)
        $this->post(route('subscriptions.suspend', $customer));
        $sub->refresh();
        $this->assertEquals('suspended', $sub->derived_status);
        $this->assertEquals('Suspended', $sub->status_label);

        // Reactivate
        $this->post(route('subscriptions.suspend', $customer));
        $sub->refresh();
        $this->assertEquals('expired', $sub->derived_status); // Reverts to date-derived status
    }

    /**
     * Test 4: Renewal preserves historical records without silently overwriting.
     */
    public function test_renewal_preserves_subscription_history(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'History Test Clinic', 'status' => 'active']);
        $plan = SubPlan::create(['name' => 'Plan A', 'slug' => 'plan-a-' . uniqid(), 'default_price' => 200, 'billing_period' => 'monthly']);

        // Period 1
        $this->post(route('subscriptions.assign.store', $customer), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 200.00,
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->subMonth()->toDateString(),
            'expiry_date'    => Carbon::today()->toDateString(),
        ]);

        $period1 = $customer->currentSubscription;
        $this->assertTrue((bool) $period1->is_current);

        // Renew with Period 2
        $this->post(route('subscriptions.renew.store', $customer), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 220.00, // Price adjusted for renewal
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->toDateString(),
            'expiry_date'    => Carbon::today()->addMonth()->toDateString(),
            'notes'          => 'Renewal period',
        ]);

        // Verify history: customer must now have 2 records
        $allSubs = $customer->subscriptions()->orderBy('id')->get();
        $this->assertCount(2, $allSubs);

        // Period 1 is archived, not deleted or overwritten
        $period1->refresh();
        $this->assertFalse((bool) $period1->is_current);
        $this->assertEquals(200.00, (float) $period1->agreed_price);

        // Period 2 is current
        $customer->refresh();
        $customer->unsetRelation('currentSubscription');
        $period2 = $customer->currentSubscription;
        $this->assertNotNull($period2);
        $this->assertTrue((bool) $period2->is_current);
        $this->assertEquals(220.00, (float) $period2->agreed_price);
        $this->assertEquals('active', $period2->derived_status);
    }

    /**
     * Test 5, 6, 7: Payment recording (full and partial), balance calculation, and rejection of invalid / duplicate payments.
     */
    public function test_payment_recording_balances_and_validation(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Payment Test Org', 'status' => 'active']);
        $plan = SubPlan::create(['name' => 'Silver Plan', 'slug' => 'silver-' . uniqid(), 'default_price' => 1000, 'billing_period' => 'annual']);

        $sub = SubSubscription::create([
            'customer_id'   => $customer->id,
            'plan_id'       => $plan->id,
            'agreed_price'  => 1000.00,
            'billing_period'=> 'annual',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addYear(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);

        // Initially balance is full agreed price
        $this->assertEquals(0.00, $sub->total_paid);
        $this->assertEquals(1000.00, $sub->outstanding_balance);

        // Partial Payment 1: $400
        $response = $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id'  => $sub->id,
            'amount'           => 400.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'bank_transfer',
            'reference_number' => 'REF-PARTIAL-1',
            'notes'            => 'Initial deposit',
        ]);
        $response->assertSessionHasNoErrors();

        $sub->refresh();
        $this->assertEquals(400.00, $sub->total_paid);
        $this->assertEquals(600.00, $sub->outstanding_balance);

        // Partial Payment 2: $600 (completes payment)
        $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id'  => $sub->id,
            'amount'           => 600.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'cash',
            'reference_number' => 'REF-FINAL-2',
            'notes'            => 'Balance settled',
        ]);

        $sub->refresh();
        $this->assertEquals(1000.00, $sub->total_paid);
        $this->assertEquals(0.00, $sub->outstanding_balance);

        // Validation A: Reject zero payment amount
        $responseZero = $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id'  => $sub->id,
            'amount'           => 0.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'cash',
        ]);
        $responseZero->assertSessionHasErrors(['amount']);

        // Validation B: Reject negative payment amount
        $responseNegative = $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id'  => $sub->id,
            'amount'           => -50.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'cash',
        ]);
        $responseNegative->assertSessionHasErrors(['amount']);

        // Validation C: Reject duplicate reference number on same subscription
        $responseDup = $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id'  => $sub->id,
            'amount'           => 100.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'bank_transfer',
            'reference_number' => 'REF-PARTIAL-1', // Already used
        ]);
        $responseDup->assertSessionHasErrors(['reference_number']);
    }

    /**
     * Test 8 & 9: Customer self-service page ("My Subscription") isolation.
     * Customers view only their own record; cannot access admin routes or other customers' data.
     */
    public function test_customer_isolation_and_read_only_access(): void
    {
        // Setup Customer A linked to customerUser
        $customerA = SubCustomer::create([
            'name'    => 'Hospital Alpha',
            'user_id' => $this->customerUser->id,
            'status'  => 'active',
        ]);
        $planA = SubPlan::create(['name' => 'Alpha Plan', 'slug' => 'alpha-' . uniqid(), 'default_price' => 500, 'billing_period' => 'monthly']);
        $subA = SubSubscription::create([
            'customer_id'   => $customerA->id,
            'plan_id'       => $planA->id,
            'agreed_price'  => 500.00,
            'billing_period'=> 'monthly',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addMonth(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);
        SubPayment::create([
            'customer_id'      => $customerA->id,
            'subscription_id'  => $subA->id,
            'amount'           => 500.00,
            'payment_date'     => Carbon::today(),
            'payment_method'   => 'bank_transfer',
            'reference_number' => 'ALPHA-RECEIPT-01',
            'recorded_by'      => $this->rootAdmin->id,
        ]);

        // Setup Customer B (different organization)
        $customerB = SubCustomer::create([
            'name'   => 'Hospital Beta (Confidential)',
            'status' => 'active',
        ]);
        $planB = SubPlan::create(['name' => 'Beta Plan', 'slug' => 'beta-' . uniqid(), 'default_price' => 9999, 'billing_period' => 'annual']);
        $subB = SubSubscription::create([
            'customer_id'   => $customerB->id,
            'plan_id'       => $planB->id,
            'agreed_price'  => 9999.00,
            'billing_period'=> 'annual',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addYear(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);

        // Authenticate as Customer User
        $this->actingAs($this->customerUser);

        // 1. Customer accesses their own My Subscription page
        $response = $this->get(route('subscriptions.my'));
        $response->assertStatus(200);
        $response->assertSee('Hospital Alpha');
        $response->assertSee('Alpha Plan');
        $response->assertSee('ALPHA-RECEIPT-01');
        // Must NOT leak Hospital Beta
        $response->assertDontSee('Hospital Beta (Confidential)');
        $response->assertDontSee('9,999.00');

        // 2. Customer attempts to access administrative customer list -> Forbidden
        $adminCustResponse = $this->get(route('subscriptions.customers.index'));
        $adminCustResponse->assertStatus(403);

        // 3. Customer attempts to access administrative plan creation -> Forbidden
        $adminPlanResponse = $this->get(route('subscriptions.plans.create'));
        $adminPlanResponse->assertStatus(403);

        // 4. Customer attempts to record a payment -> Forbidden
        $recordPayResponse = $this->post(route('subscriptions.payments.store', $customerA), [
            'subscription_id' => $subA->id,
            'amount'          => 100.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
        ]);
        $recordPayResponse->assertStatus(403);
    }

    /**
     * Test 10 & 11: Unauthorized roles cannot bypass server-side permissions.
     */
    public function test_unauthorized_roles_cannot_access_subscription_administration(): void
    {
        $this->actingAs($this->unauthorizedUser);

        // Customers index -> 403
        $this->get(route('subscriptions.customers.index'))->assertStatus(403);

        // Plans index -> 403
        $this->get(route('subscriptions.plans.index'))->assertStatus(403);

        // Payments master index -> 403
        $this->get(route('subscriptions.payments.index'))->assertStatus(403);

        // My Subscription without link or permission -> 403
        $this->get(route('subscriptions.my'))->assertStatus(403);
    }

    /**
     * Test 12: Existing HMS workflows remain unaffected.
     */
    public function test_existing_hms_workflows_remain_unaffected(): void
    {
        $this->actingAs($this->rootAdmin);

        // Verify existing billing module route responds
        $this->get(route('bills.index'))->assertStatus(200);

        // Verify existing medicines inventory route responds
        $this->get(route('medicines.index'))->assertStatus(200);

        // Verify existing accounts route responds
        $this->get(route('accounts.index'))->assertStatus(200);

        // Verify existing patients route responds
        $this->get(route('patients.index'))->assertStatus(200);
    }

    /**
     * Requirement 1: Multi-period outstanding balance aggregation.
     * - Month 1: $200 charge, $150 paid, $50 outstanding.
     * - Month 2: $200 charge, $0 paid, $200 outstanding.
     * - Expected customer total: $250.
     * - Payments are allocated to the correct period only.
     * - Renewal preserves the previous period's unpaid balance.
     * - Customer isolation is preserved.
     */
    public function test_multi_period_outstanding_balance_aggregation(): void
    {
        $this->actingAs($this->rootAdmin);

        // Setup Customer A
        $customerA = SubCustomer::create([
            'name'    => 'Multi-Period Hospital',
            'user_id' => $this->customerUser->id,
            'status'  => 'active',
        ]);

        $plan = SubPlan::create([
            'name'           => 'Multi-Period Plan',
            'slug'           => 'multi-period-' . uniqid(),
            'default_price'  => 200.00,
            'user_limit'     => 15,
            'billing_period' => 'monthly',
        ]);

        // Period 1: Month 1 ($200 charge)
        $this->post(route('subscriptions.assign.store', $customerA), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 200.00,
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->subMonths(2)->toDateString(),
            'expiry_date'    => Carbon::today()->subMonth()->toDateString(),
        ]);

        $period1 = $customerA->currentSubscription;
        $this->assertNotNull($period1);

        // Payment for Period 1: $150
        $this->post(route('subscriptions.payments.store', $customerA), [
            'subscription_id'  => $period1->id,
            'amount'           => 150.00,
            'payment_date'     => Carbon::today()->subMonths(2)->toDateString(),
            'payment_method'   => 'bank_transfer',
            'reference_number' => 'REF-M1-150',
        ]);

        $period1->refresh();
        $this->assertEquals(150.00, $period1->total_paid);
        $this->assertEquals(50.00, $period1->outstanding_balance);
        $this->assertEquals(50.00, $customerA->fresh()->outstanding_balance);

        // Period 2: Month 2 renewal ($200 charge, no payment)
        $this->post(route('subscriptions.renew.store', $customerA), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 200.00,
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->subMonth()->toDateString(),
            'expiry_date'    => Carbon::today()->addMonth()->toDateString(),
        ]);

        $period1->refresh();
        $period2 = $customerA->fresh()->currentSubscription;
        $this->assertNotNull($period2);
        $this->assertNotEquals($period1->id, $period2->id);

        // Period 1 remains: $200 agreed - $150 paid = $50 balance
        $this->assertEquals(50.00, $period1->outstanding_balance);
        // Period 2: $200 agreed - $0 paid = $200 balance
        $this->assertEquals(0.00, $period2->total_paid);
        $this->assertEquals(200.00, $period2->outstanding_balance);

        // Customer A overall balance = 50 + 200 = 250!
        $this->assertEquals(250.00, $customerA->fresh()->outstanding_balance);

        // Setup Customer B to verify isolation
        $customerB = SubCustomer::create([
            'name'   => 'Isolated Customer B',
            'status' => 'active',
        ]);
        $subB = SubSubscription::create([
            'customer_id'   => $customerB->id,
            'plan_id'       => $plan->id,
            'agreed_price'  => 500.00,
            'billing_period'=> 'monthly',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addMonth(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);
        SubPayment::create([
            'customer_id'      => $customerB->id,
            'subscription_id'  => $subB->id,
            'amount'           => 500.00,
            'payment_date'     => Carbon::today(),
            'payment_method'   => 'cash',
            'reference_number' => 'REF-B-PAID',
            'recorded_by'      => $this->rootAdmin->id,
        ]);

        // Customer B is fully paid
        $this->assertEquals(0.00, $customerB->fresh()->outstanding_balance);
        // Customer A's balance remains strictly 250.00 (not affected by Customer B)
        $this->assertEquals(250.00, $customerA->fresh()->outstanding_balance);

        // Admin Customer Index: shows 250.00 for Customer A
        $indexResponse = $this->get(route('subscriptions.customers.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('250.00');

        // Admin Customer Show: shows 250.00 total outstanding for Customer A
        $showResponse = $this->get(route('subscriptions.customers.show', $customerA));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('250.00');

        // Customer-facing My Subscription: shows $250.00 total outstanding
        $this->actingAs($this->customerUser);
        $myResponse = $this->get(route('subscriptions.my'));
        $myResponse->assertStatus(200);
        $myResponse->assertSee('250.00');
    }

    /**
     * Requirement 2A: Plan user limit validation and persistence.
     */
    public function test_plan_user_limit_validation(): void
    {
        $this->actingAs($this->rootAdmin);

        // Reject 0 user limit
        $resZero = $this->post(route('subscriptions.plans.store'), [
            'name'           => 'Zero Limit Plan',
            'default_price'  => 100,
            'user_limit'     => 0,
            'billing_period' => 'monthly',
        ]);
        $resZero->assertSessionHasErrors(['user_limit']);

        // Reject negative user limit
        $resNeg = $this->post(route('subscriptions.plans.store'), [
            'name'           => 'Negative Limit Plan',
            'default_price'  => 100,
            'user_limit'     => -5,
            'billing_period' => 'monthly',
        ]);
        $resNeg->assertSessionHasErrors(['user_limit']);

        // Reject non-integer user limit
        $resFloat = $this->post(route('subscriptions.plans.store'), [
            'name'           => 'Float Limit Plan',
            'default_price'  => 100,
            'user_limit'     => 'abc',
            'billing_period' => 'monthly',
        ]);
        $resFloat->assertSessionHasErrors(['user_limit']);

        // Accept valid user limit (e.g. 20)
        $resValid = $this->post(route('subscriptions.plans.store'), [
            'name'           => 'Valid 20 Users Plan',
            'default_price'  => 299,
            'user_limit'     => 20,
            'billing_period' => 'monthly',
        ]);
        $resValid->assertSessionHasNoErrors();

        $plan = SubPlan::where('name', 'Valid 20 Users Plan')->first();
        $this->assertNotNull($plan);
        $this->assertEquals(20, $plan->user_limit);
    }

    /**
     * Requirement 2C: Active user count excludes root_admin, patients, and inactive accounts.
     */
    public function test_active_user_counting_rules(): void
    {
        $customer = SubCustomer::create([
            'name'   => 'User Count Test Clinic',
            'status' => 'active',
        ]);

        $initialCount = $customer->active_user_count;

        // Create an active doctor (should count)
        $doctor = User::create([
            'name'     => 'Active Test Doctor',
            'email'    => 'active_doc_' . uniqid() . '@example.com',
            'role'     => 'doctor',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);

        $this->assertEquals($initialCount + 1, $customer->fresh()->active_user_count);

        // Create an inactive staff member (status = 0, should NOT count)
        $inactiveNurse = User::create([
            'name'     => 'Inactive Test Nurse',
            'email'    => 'inactive_nurse_' . uniqid() . '@example.com',
            'role'     => 'nurse',
            'status'   => 0,
            'password' => bcrypt('password'),
        ]);

        $this->assertEquals($initialCount + 1, $customer->fresh()->active_user_count);

        // Create another root_admin (role = root_admin, should NOT count)
        $newRoot = User::create([
            'name'     => 'Another Root Admin',
            'email'    => 'another_root_' . uniqid() . '@example.com',
            'role'     => 'root_admin',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);

        $this->assertEquals($initialCount + 1, $customer->fresh()->active_user_count);

        // Deactivating the doctor decreases the count
        $doctor->update(['status' => 0]);
        $this->assertEquals($initialCount, $customer->fresh()->active_user_count);
    }

    /**
     * Requirement 2B & 2D: Plan change, remaining slots, and over-limit warning without locking users.
     */
    public function test_plan_change_and_over_limit_warning_without_locking_users(): void
    {
        // Setup Customer linked to customerUser
        $customer = SubCustomer::create([
            'name'    => 'Capacity Test Hospital',
            'user_id' => $this->customerUser->id,
            'status'  => 'active',
        ]);

        $activeUsers = $customer->active_user_count;

        // Plan High: Limit greater than current active users
        $highPlan = SubPlan::create([
            'name'           => 'High Limit Plan',
            'slug'           => 'high-plan-' . uniqid(),
            'default_price'  => 500,
            'user_limit'     => $activeUsers + 10,
            'billing_period' => 'monthly',
        ]);

        // Assign High Plan
        $this->actingAs($this->rootAdmin);
        $this->post(route('subscriptions.assign.store', $customer), [
            'plan_id'        => $highPlan->id,
            'agreed_price'   => 500.00,
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->toDateString(),
            'expiry_date'    => Carbon::today()->addMonth()->toDateString(),
        ]);

        // Customer views My Subscription under high plan: no over-limit warning
        $this->actingAs($this->customerUser);
        $responseHigh = $this->get(route('subscriptions.my'));
        $responseHigh->assertStatus(200);
        $responseHigh->assertSee((string) $highPlan->user_limit);
        $responseHigh->assertSee('Within plan limit');
        $responseHigh->assertDontSee('Subscription User Limit Exceeded');

        // Now plan is changed/renewed to a low-limit plan (less than current users)
        $lowPlan = SubPlan::create([
            'name'           => 'Low Limit Plan',
            'slug'           => 'low-plan-' . uniqid(),
            'default_price'  => 100,
            'user_limit'     => max(1, $activeUsers - 2),
            'billing_period' => 'monthly',
        ]);

        $this->actingAs($this->rootAdmin);
        $this->post(route('subscriptions.renew.store', $customer), [
            'plan_id'        => $lowPlan->id,
            'agreed_price'   => 100.00,
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->toDateString(),
            'expiry_date'    => Carbon::today()->addMonth()->toDateString(),
        ]);

        // Customer views My Subscription: over-limit warning is displayed clearly
        $this->actingAs($this->customerUser);
        $responseLow = $this->get(route('subscriptions.my'));
        $responseLow->assertStatus(200);
        $responseLow->assertSee('Subscription User Limit Exceeded');
        $responseLow->assertSee((string) $lowPlan->user_limit);
        $responseLow->assertSee('No accounts have been locked or deactivated');

        // Verify non-blocking nature: all active users remain status = 1
        $this->assertEquals($activeUsers, $customer->fresh()->active_user_count);
        $this->assertEquals(1, $this->customerUser->fresh()->status);

        // Core system routes remain functional (non-blocking)
        $this->actingAs($this->rootAdmin);
        $this->get(route('bills.index'))->assertStatus(200);
        $this->get(route('patients.index'))->assertStatus(200);
    }

    /**
     * Requirement 1: Multiple Linked HMS User Accounts & Access Protection.
     */
    public function test_multiple_linked_users_and_cross_organization_isolation(): void
    {
        $this->actingAs($this->rootAdmin);

        // Create 3 distinct non-admin users
        $user1 = User::create([
            'name'     => 'Rep One',
            'email'    => 'rep1_' . uniqid() . '@example.com',
            'role'     => 'nurse',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);

        $user2 = User::create([
            'name'     => 'Rep Two',
            'email'    => 'rep2_' . uniqid() . '@example.com',
            'role'     => 'receptionist',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);

        $user3 = User::create([
            'name'     => 'Unlinked Rep Three',
            'email'    => 'rep3_' . uniqid() . '@example.com',
            'role'     => 'accountant',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);

        $plan = SubPlan::create([
            'name'           => 'Multi-User Plan',
            'slug'           => 'multi-user-' . uniqid(),
            'default_price'  => 350.00,
            'user_limit'     => 15,
            'billing_period' => 'monthly',
        ]);

        // 1. Create Organization A with multiple linked users (user1 and user2, with duplicate user1 in input)
        $response = $this->post(route('subscriptions.customers.store'), [
            'name'     => 'St. Teresa Clinic',
            'status'   => 'active',
            'user_ids' => [$user1->id, $user2->id, $user1->id], // duplicate should be safely handled
        ]);
        $response->assertRedirect(route('subscriptions.customers.index'));

        $customerA = SubCustomer::where('name', 'St. Teresa Clinic')->first();
        $this->assertNotNull($customerA);

        // Verify pivot table entries are deduplicated
        $this->assertEquals(2, $customerA->users()->count());
        $this->assertTrue($customerA->isUserLinked($user1->id));
        $this->assertTrue($customerA->isUserLinked($user2->id));
        $this->assertFalse($customerA->isUserLinked($user3->id));

        // Assign active subscription to Customer A
        SubSubscription::create([
            'customer_id'   => $customerA->id,
            'plan_id'       => $plan->id,
            'agreed_price'  => 350.00,
            'billing_period'=> 'monthly',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addMonth(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);

        // 2. Both linked users (user1 and user2) can access My Subscription for Customer A
        $this->actingAs($user1);
        $res1 = $this->get(route('subscriptions.my'));
        $res1->assertStatus(200);
        $res1->assertSee('St. Teresa Clinic');

        $this->actingAs($user2);
        $res2 = $this->get(route('subscriptions.my'));
        $res2->assertStatus(200);
        $res2->assertSee('St. Teresa Clinic');

        // 3. Unlinked user3 is denied access (403)
        $this->actingAs($user3);
        $res3 = $this->get(route('subscriptions.my'));
        $res3->assertStatus(403);

        // 4. Setup Customer B (Private Hospital)
        $customerB = SubCustomer::create([
            'name'   => 'Private Clinic Confidential',
            'status' => 'active',
        ]);

        // User 1 attempts URL parameter tampering to view Customer B -> Denied 403
        $this->actingAs($user1);
        $tamperRes = $this->get(route('subscriptions.my', ['customer_id' => $customerB->id]));
        $tamperRes->assertStatus(403);

        // 5. Update Customer A: remove user2 and add user3
        $this->actingAs($this->rootAdmin);
        $this->put(route('subscriptions.customers.update', $customerA), [
            'name'     => 'St. Teresa Clinic Updated',
            'status'   => 'active',
            'user_ids' => [$user1->id, $user3->id],
        ]);

        $customerA->refresh();
        $this->assertTrue($customerA->isUserLinked($user1->id));
        $this->assertFalse($customerA->isUserLinked($user2->id));
        $this->assertTrue($customerA->isUserLinked($user3->id));

        // Former linked user2 now receives 403
        $this->actingAs($user2);
        $this->get(route('subscriptions.my'))->assertStatus(403);

        // Newly linked user3 now has access (200)
        $this->actingAs($user3);
        $res3Updated = $this->get(route('subscriptions.my'));
        $res3Updated->assertStatus(200);
        $res3Updated->assertSee('St. Teresa Clinic Updated');
    }

    /**
     * Requirement 2: Server-side User Limit Enforcement on all operational creation paths.
     */
    public function test_server_side_user_limit_enforcement_on_creation_endpoints(): void
    {
        $this->actingAs($this->rootAdmin);

        // Ensure clean customer with known user limit
        $customer = SubCustomer::create([
            'name'   => 'Enforcement Hospital',
            'status' => 'active',
        ]);

        $currentActive = User::where('status', 1)->whereNotIn('role', ['root_admin', 'patient'])->count();

        // Set plan limit exactly equal to (currentActive + 1)
        // This means creating 1 more user will hit the limit, and the next creation MUST be blocked
        $limit = $currentActive + 1;

        $plan = SubPlan::create([
            'name'           => 'Strict Enforcement Plan',
            'slug'           => 'strict-plan-' . uniqid(),
            'default_price'  => 500,
            'user_limit'     => $limit,
            'billing_period' => 'monthly',
        ]);

        SubSubscription::create([
            'customer_id'   => $customer->id,
            'plan_id'       => $plan->id,
            'agreed_price'  => 500.00,
            'billing_period'=> 'monthly',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addMonth(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);

        // 1. Boundary check 1: Active users < limit (limit - 1 active). Creating 1 user succeeds!
        $this->post(route('users.store'), [
            'name'     => 'Allowed Operational User',
            'email'    => 'allowed_op_' . uniqid() . '@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role'     => 'pharmacist',
        ])->assertSessionHasNoErrors();

        // Now active count is exactly at the limit!
        $this->assertEquals($limit, User::where('status', 1)->whereNotIn('role', ['root_admin', 'patient'])->count());

        // 2. Boundary check 2: Active users == limit. Creating another operational user MUST be blocked!
        $resBlocked = $this->post(route('users.store'), [
            'name'     => 'Blocked Operational User',
            'email'    => 'blocked_op_' . uniqid() . '@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role'     => 'receptionist',
        ]);

        $resBlocked->assertSessionHasErrors(['subscription']);
        $this->assertStringContainsString("Your subscription allows a maximum of {$limit} active users", session('errors')->first('subscription'));
        $this->assertNull(User::where('email', 'blocked_op@example.com')->first());

        // 3. Direct HTTP request to Doctor creation path is also blocked
        $dept = \App\Models\Department::firstOrCreate(['name' => 'General Medicine'], ['status' => 1]);
        $resDocBlocked = $this->post(route('doctors.store'), [
            'name'            => 'Blocked Doctor',
            'email'           => 'blocked_doc_' . uniqid() . '@example.com',
            'department_id'   => $dept->id,
            'specialization'  => 'Cardiology',
        ]);
        $resDocBlocked->assertSessionHasErrors(['subscription']);

        // 4. Excluded accounts (patient role) are NOT blocked even when operational users are at the limit
        $patientUser = User::create([
            'name'     => 'Self Registered Patient',
            'email'    => 'patient_reg_' . uniqid() . '@example.com',
            'role'     => 'patient',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);
        $this->assertNotNull($patientUser);

        // Excluded accounts (root_admin role) are NOT blocked
        $rootUser = User::create([
            'name'     => 'Maintenance Root User',
            'email'    => 'maint_root_' . uniqid() . '@example.com',
            'role'     => 'root_admin',
            'status'   => 1,
            'password' => bcrypt('password'),
        ]);
        $this->assertNotNull($rootUser);

        // 5. Reactivating a disabled user when at limit is also blocked
        $disabledUser = User::create([
            'name'     => 'Disabled Nurse',
            'email'    => 'disabled_nurse_' . uniqid() . '@example.com',
            'role'     => 'nurse',
            'status'   => 0,
            'password' => bcrypt('password'),
        ]);

        $reactivateRes = $this->put(route('users.update', $disabledUser), [
            'name'   => $disabledUser->name,
            'email'  => $disabledUser->email,
            'role'   => 'nurse',
            'status' => 1, // Attempt reactivation
        ]);
        $reactivateRes->assertSessionHasErrors(['subscription']);
        $this->assertEquals(0, $disabledUser->fresh()->status);

        // 6. Normal profile editing of existing active users continues to work
        $activeUser = User::where('status', 1)->where('role', 'pharmacist')->first();
        $this->put(route('users.update', $activeUser), [
            'name'   => 'Pharmacist Renamed',
            'email'  => $activeUser->email,
            'role'   => $activeUser->role,
            'status' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertEquals('Pharmacist Renamed', $activeUser->fresh()->name);
    }

    /**
     * Requirement 3: Add Edit and Delete Actions to Payment History with Audit Logging.
     */
    public function test_payment_history_edit_and_delete_actions(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create([
            'name'   => 'Payment Actions Clinic',
            'status' => 'active',
        ]);

        $plan = SubPlan::create([
            'name'           => 'Actions Plan',
            'slug'           => 'actions-plan-' . uniqid(),
            'default_price'  => 500,
            'user_limit'     => 10,
            'billing_period' => 'monthly',
        ]);

        $sub = SubSubscription::create([
            'customer_id'   => $customer->id,
            'plan_id'       => $plan->id,
            'agreed_price'  => 500.00,
            'billing_period'=> 'monthly',
            'start_date'    => Carbon::today(),
            'expiry_date'   => Carbon::today()->addMonth(),
            'is_current'    => true,
            'stored_status' => 'active',
        ]);

        // Record initial payment of $200
        $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id'  => $sub->id,
            'amount'           => 200.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'bank_transfer',
            'reference_number' => 'REF-ORIG-200',
            'notes'            => 'Initial deposit',
        ]);

        $payment = SubPayment::where('reference_number', 'REF-ORIG-200')->first();
        $this->assertNotNull($payment);

        // Initial balance: 500 - 200 = 300
        $this->assertEquals(200.00, $sub->fresh()->total_paid);
        $this->assertEquals(300.00, $sub->fresh()->outstanding_balance);
        $this->assertEquals(300.00, $customer->fresh()->outstanding_balance);

        // 1. Authorized admin edits payment: change amount from 200 to 350
        $editResponse = $this->put(route('subscriptions.payments.update', [$customer, $payment]), [
            'subscription_id'  => $sub->id,
            'amount'           => 350.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'cash',
            'reference_number' => 'REF-EDITED-350',
            'notes'            => 'Corrected amount to 350',
        ]);
        $editResponse->assertRedirect(route('subscriptions.customers.show', $customer));

        $payment->refresh();
        $this->assertEquals(350.00, (float) $payment->amount);
        $this->assertEquals('cash', $payment->payment_method);
        $this->assertEquals('REF-EDITED-350', $payment->reference_number);

        // Balances recalculate accurately: 500 - 350 = 150
        $this->assertEquals(350.00, $sub->fresh()->total_paid);
        $this->assertEquals(150.00, $sub->fresh()->outstanding_balance);
        $this->assertEquals(150.00, $customer->fresh()->outstanding_balance);

        // Verify audit log for payment edit
        $auditEdit = \App\Models\AuditLog::where('event_type', 'payment_edited')
            ->where('description', 'like', "%#{$payment->id}%")
            ->first();
        $this->assertNotNull($auditEdit);
        $this->assertEquals('Subscription Management', $auditEdit->module);

        // 2. Unauthorized user cannot edit or delete payments
        $this->actingAs($this->unauthorizedUser);

        $unauthEdit = $this->put(route('subscriptions.payments.update', [$customer, $payment]), [
            'subscription_id'  => $sub->id,
            'amount'           => 10.00,
            'payment_date'     => Carbon::today()->toDateString(),
            'payment_method'   => 'cash',
        ]);
        $unauthEdit->assertStatus(403);

        $unauthDel = $this->delete(route('subscriptions.payments.destroy', [$customer, $payment]));
        $unauthDel->assertStatus(403);

        // 3. Authorized admin deletes the payment
        $this->actingAs($this->rootAdmin);
        $deleteResponse = $this->delete(route('subscriptions.payments.destroy', [$customer, $payment]));
        $deleteResponse->assertSessionHas('success');

        // Payment is deleted from active payments
        $this->assertNull(SubPayment::find($payment->id));

        // Balances recalculate back to full agreed price: 500 - 0 = 500
        $this->assertEquals(0.00, $sub->fresh()->total_paid);
        $this->assertEquals(500.00, $sub->fresh()->outstanding_balance);
        $this->assertEquals(500.00, $customer->fresh()->outstanding_balance);

        // Verify audit log for payment deletion
        $auditDel = \App\Models\AuditLog::where('event_type', 'payment_deleted')
            ->where('description', 'like', "%#{$payment->id}%")
            ->first();
        $this->assertNotNull($auditDel);

        // Verify customer and subscription records remain intact
        $this->assertNotNull(SubCustomer::find($customer->id));
        $this->assertNotNull(SubSubscription::find($sub->id));
    }

    /**
     * Requirement 1: Subscription History Edit — Authorized admin can edit a subscription period.
     */
    public function test_subscription_history_edit_updates_period_and_logs_audit(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Edit History Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Edit Test Plan', 'slug' => 'edit-test-' . uniqid(),
            'default_price' => 400, 'billing_period' => 'monthly',
        ]);
        $sub = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 400.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        $editRes = $this->put(route('subscriptions.update', [$customer, $sub]), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 450.00,
            'billing_period' => 'quarterly',
            'start_date'     => Carbon::today()->toDateString(),
            'expiry_date'    => Carbon::today()->addMonths(3)->toDateString(),
            'stored_status'  => 'active',
            'notes'          => 'Updated via test',
        ]);

        $editRes->assertRedirect(route('subscriptions.history', $customer));
        $sub->refresh();
        $this->assertEquals(450.00, (float) $sub->agreed_price);
        $this->assertEquals('quarterly', $sub->billing_period);
        $this->assertEquals('Updated via test', $sub->notes);

        // Verify audit log
        $auditLog = AuditLog::where('event_type', 'subscription_edited')
            ->where('description', 'like', "%#{$sub->id}%")
            ->first();
        $this->assertNotNull($auditLog);
        $this->assertEquals('Subscription Management', $auditLog->module);
    }

    /**
     * Requirement 1: Subscription History Edit — Cannot set agreed_price below already paid amount.
     */
    public function test_subscription_history_edit_blocked_when_price_below_paid(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Price Block Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Price Block Plan', 'slug' => 'price-block-' . uniqid(),
            'default_price' => 500, 'billing_period' => 'monthly',
        ]);
        $sub = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 500.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Record $300 payment via store
        $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id' => $sub->id,
            'amount'          => 300.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
        ]);

        // Try to set agreed_price to $200 (below $300 paid) — must fail
        $editRes = $this->put(route('subscriptions.update', [$customer, $sub]), [
            'plan_id'        => $plan->id,
            'agreed_price'   => 200.00,
            'billing_period' => 'monthly',
            'start_date'     => Carbon::today()->toDateString(),
            'expiry_date'    => Carbon::today()->addMonth()->toDateString(),
            'stored_status'  => 'active',
        ]);
        $editRes->assertSessionHasErrors(['agreed_price']);

        // Original price remains unchanged
        $sub->refresh();
        $this->assertEquals(500.00, (float) $sub->agreed_price);
    }

    /**
     * Requirement 1: Subscription History Delete — Blocked when period has associated payments.
     */
    public function test_subscription_history_delete_blocked_with_payments(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Delete Block Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Delete Block Plan', 'slug' => 'delete-block-' . uniqid(),
            'default_price' => 300, 'billing_period' => 'monthly',
        ]);
        $sub = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 300.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id' => $sub->id,
            'amount'          => 150.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'bank_transfer',
        ]);

        // Delete is blocked
        $deleteRes = $this->delete(route('subscriptions.destroy', [$customer, $sub]));
        $deleteRes->assertSessionHas('error');

        // Sub still exists
        $this->assertNotNull(SubSubscription::find($sub->id));
    }

    /**
     * Requirement 1: Subscription History Delete — Succeeds for period with no payments.
     */
    public function test_subscription_history_delete_succeeds_for_period_with_no_payments(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Delete OK Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Delete OK Plan', 'slug' => 'delete-ok-' . uniqid(),
            'default_price' => 200, 'billing_period' => 'monthly',
        ]);

        // Create 2 subscription periods
        $sub1 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 200.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today()->subMonth(), 'expiry_date' => Carbon::today(),
            'is_current' => false, 'stored_status' => 'active',
        ]);
        $sub2 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 200.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Delete sub1 (no payments)
        $deleteRes = $this->delete(route('subscriptions.destroy', [$customer, $sub1]));
        $deleteRes->assertSessionHas('success');
        $this->assertNull(SubSubscription::find($sub1->id));

        // Verify audit log
        $auditLog = AuditLog::where('event_type', 'subscription_deleted')
            ->where('description', 'like', "%#{$sub1->id}%")
            ->first();
        $this->assertNotNull($auditLog);

        // sub2 remains intact
        $this->assertNotNull(SubSubscription::find($sub2->id));

        // Unauthorized user cannot delete
        $this->actingAs($this->unauthorizedUser);
        $deleteUnauth = $this->delete(route('subscriptions.destroy', [$customer, $sub2]));
        $deleteUnauth->assertStatus(403);
    }

    /**
     * Requirement 2: Period selector defaults to empty, manual selection records to that period only.
     */
    public function test_payment_form_period_selector_and_manual_payment_recording(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Period Selector Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Period Selector Plan', 'slug' => 'period-sel-' . uniqid(),
            'default_price' => 500, 'billing_period' => 'monthly',
        ]);
        $sub = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 500.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Submitting without subscription_id (no period selected) must fail validation
        $missingPeriod = $this->post(route('subscriptions.payments.store', $customer), [
            'amount'        => 100.00,
            'payment_date'  => Carbon::today()->toDateString(),
            'payment_method'=> 'cash',
        ]);
        $missingPeriod->assertSessionHasErrors(['subscription_id']);

        // Manual specific-period payment succeeds
        $manualRes = $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id' => $sub->id,
            'amount'          => 100.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
            'reference_number'=> 'MANUAL-001',
            'allocation_mode' => 'specific',
        ]);
        $manualRes->assertSessionHasNoErrors();

        $payment = SubPayment::where('reference_number', 'MANUAL-001')->first();
        $this->assertNotNull($payment);
        $this->assertEquals($sub->id, $payment->subscription_id);
        $this->assertEquals(100.00, (float) $payment->amount);

        // One allocation record pointing to the selected sub
        $allocs = SubPaymentAllocation::where('payment_id', $payment->id)->get();
        $this->assertCount(1, $allocs);
        $this->assertEquals($sub->id, $allocs->first()->subscription_id);
        $this->assertEquals(100.00, (float) $allocs->first()->amount);

        // Period balance updated correctly
        $this->assertEquals(100.00, $sub->fresh()->total_paid);
        $this->assertEquals(400.00, $sub->fresh()->outstanding_balance);
    }

    /**
     * Requirement 3: Automatic allocation across oldest outstanding periods.
     */
    public function test_auto_allocation_oldest_first_across_multiple_periods(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Auto Alloc Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Auto Alloc Plan', 'slug' => 'auto-alloc-' . uniqid(),
            'default_price' => 100, 'billing_period' => 'monthly',
        ]);

        // 3 subscription periods, oldest first
        $sub1 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 100.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today()->subMonths(2), 'expiry_date' => Carbon::today()->subMonth(),
            'is_current' => false, 'stored_status' => 'active',
        ]);
        $sub2 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 100.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today()->subMonth(), 'expiry_date' => Carbon::today(),
            'is_current' => false, 'stored_status' => 'active',
        ]);
        $sub3 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 100.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Total outstanding: $300. Auto-allocate $250.
        $res = $this->post(route('subscriptions.payments.store', $customer), [
            'allocation_mode' => 'auto',
            'amount'          => 250.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'bank_transfer',
            'reference_number'=> 'AUTO-250',
        ]);
        $res->assertSessionHasNoErrors();

        $payment = SubPayment::where('reference_number', 'AUTO-250')->first();
        $this->assertNotNull($payment);
        $this->assertEquals(250.00, (float) $payment->amount);

        // Allocations: sub1=$100, sub2=$100, sub3=$50
        $allocs = SubPaymentAllocation::where('payment_id', $payment->id)
            ->orderBy('subscription_id')->get();
        $this->assertCount(3, $allocs);

        $allocsBySub = $allocs->keyBy('subscription_id');
        $this->assertEquals(100.00, (float) $allocsBySub[$sub1->id]->amount);
        $this->assertEquals(100.00, (float) $allocsBySub[$sub2->id]->amount);
        $this->assertEquals(50.00,  (float) $allocsBySub[$sub3->id]->amount);

        // Period balances
        $this->assertEquals(0.00,  $sub1->fresh()->outstanding_balance);
        $this->assertEquals(0.00,  $sub2->fresh()->outstanding_balance);
        $this->assertEquals(50.00, $sub3->fresh()->outstanding_balance);

        // Customer total outstanding decreased by exactly $250
        $this->assertEquals(50.00, $customer->fresh()->outstanding_balance);
    }

    /**
     * Requirement 3: Example 2 — Payment smaller than oldest outstanding balance.
     */
    public function test_auto_allocation_partial_payment_against_oldest_period(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Partial Alloc Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Partial Alloc Plan', 'slug' => 'partial-alloc-' . uniqid(),
            'default_price' => 100, 'billing_period' => 'monthly',
        ]);
        $sub1 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 100.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today()->subMonth(), 'expiry_date' => Carbon::today(),
            'is_current' => false, 'stored_status' => 'active',
        ]);
        $sub2 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 200.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Amount $60 < oldest balance $100
        $res = $this->post(route('subscriptions.payments.store', $customer), [
            'allocation_mode' => 'auto',
            'amount'          => 60.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
            'reference_number'=> 'PARTIAL-60',
        ]);
        $res->assertSessionHasNoErrors();

        $payment = SubPayment::where('reference_number', 'PARTIAL-60')->first();
        $this->assertNotNull($payment);

        $allocs = SubPaymentAllocation::where('payment_id', $payment->id)->get();
        $this->assertCount(1, $allocs);
        $this->assertEquals($sub1->id, $allocs->first()->subscription_id);
        $this->assertEquals(60.00, (float) $allocs->first()->amount);

        // sub1 remaining balance: 100 - 60 = 40
        $this->assertEquals(40.00, $sub1->fresh()->outstanding_balance);
        // sub2 unchanged
        $this->assertEquals(200.00, $sub2->fresh()->outstanding_balance);
        // Customer total: 40 + 200 = 240
        $this->assertEquals(240.00, $customer->fresh()->outstanding_balance);
    }

    /**
     * Requirement 3: Example 3 — Amount exceeding total outstanding is rejected.
     */
    public function test_auto_allocation_rejects_excess_amount(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Excess Alloc Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Excess Plan', 'slug' => 'excess-plan-' . uniqid(),
            'default_price' => 100, 'billing_period' => 'monthly',
        ]);
        $sub1 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 100.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today()->subMonth(), 'expiry_date' => Carbon::today(),
            'is_current' => false, 'stored_status' => 'active',
        ]);
        $sub2 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 50.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Total outstanding: $150. Attempt $200 — must be rejected.
        $res = $this->post(route('subscriptions.payments.store', $customer), [
            'allocation_mode' => 'auto',
            'amount'          => 200.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
            'reference_number'=> 'EXCESS-200',
        ]);
        $res->assertSessionHasErrors(['amount']);

        // No payment recorded
        $this->assertNull(SubPayment::where('reference_number', 'EXCESS-200')->first());
        // No allocations orphaned
        $this->assertEquals(0, SubPaymentAllocation::whereIn('subscription_id', [$sub1->id, $sub2->id])->count());
        // Balances unchanged
        $this->assertEquals(150.00, $customer->fresh()->outstanding_balance);
    }

    /**
     * Requirement 3: Auto-allocation rejects when no outstanding balances exist.
     */
    public function test_auto_allocation_rejects_when_no_outstanding_balance(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Zero Balance Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Zero Balance Plan', 'slug' => 'zero-bal-' . uniqid(),
            'default_price' => 100, 'billing_period' => 'monthly',
        ]);
        $sub = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 100.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Pay in full
        $this->post(route('subscriptions.payments.store', $customer), [
            'subscription_id' => $sub->id,
            'amount'          => 100.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
        ]);
        $this->assertEquals(0.00, $sub->fresh()->outstanding_balance);

        // Auto-allocation attempt on zero balance
        $res = $this->post(route('subscriptions.payments.store', $customer), [
            'allocation_mode' => 'auto',
            'amount'          => 50.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
        ]);
        $res->assertSessionHasErrors(['amount']);
    }

    /**
     * Requirement 3: Multi-period payment edit/delete correctly reverses all allocations.
     */
    public function test_auto_allocated_payment_edit_and_delete_correctly_updates_balances(): void
    {
        $this->actingAs($this->rootAdmin);

        $customer = SubCustomer::create(['name' => 'Edit Del Alloc Hospital', 'status' => 'active']);
        $plan = SubPlan::create([
            'name' => 'Edit Del Plan', 'slug' => 'edit-del-' . uniqid(),
            'default_price' => 200, 'billing_period' => 'monthly',
        ]);
        $sub1 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 200.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today()->subMonth(), 'expiry_date' => Carbon::today(),
            'is_current' => false, 'stored_status' => 'active',
        ]);
        $sub2 = SubSubscription::create([
            'customer_id' => $customer->id, 'plan_id' => $plan->id,
            'agreed_price' => 200.00, 'billing_period' => 'monthly',
            'start_date' => Carbon::today(), 'expiry_date' => Carbon::today()->addMonth(),
            'is_current' => true, 'stored_status' => 'active',
        ]);

        // Auto-allocate $300 (sub1=$200, sub2=$100)
        $this->post(route('subscriptions.payments.store', $customer), [
            'allocation_mode' => 'auto',
            'amount'          => 300.00,
            'payment_date'    => Carbon::today()->toDateString(),
            'payment_method'  => 'cash',
            'reference_number'=> 'MULTI-300',
        ]);

        $payment = SubPayment::where('reference_number', 'MULTI-300')->first();
        $this->assertNotNull($payment);
        $this->assertEquals(0.00,   $sub1->fresh()->outstanding_balance);
        $this->assertEquals(100.00, $sub2->fresh()->outstanding_balance);
        $this->assertEquals(100.00, $customer->fresh()->outstanding_balance);

        // Delete the multi-period payment
        $delRes = $this->delete(route('subscriptions.payments.destroy', [$customer, $payment]));
        $delRes->assertSessionHas('success');

        // Payment and allocations removed
        $this->assertNull(SubPayment::find($payment->id));
        $this->assertEquals(0, SubPaymentAllocation::where('payment_id', $payment->id)->count());

        // Balances restored
        $this->assertEquals(200.00, $sub1->fresh()->outstanding_balance);
        $this->assertEquals(200.00, $sub2->fresh()->outstanding_balance);
        $this->assertEquals(400.00, $customer->fresh()->outstanding_balance);

        // Audit log present
        $auditLog = AuditLog::where('event_type', 'payment_deleted')
            ->where('description', 'like', "%#{$payment->id}%")
            ->first();
        $this->assertNotNull($auditLog);
    }
}
