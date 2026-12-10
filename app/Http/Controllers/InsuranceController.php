<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InsuranceProvider;
use App\Models\InsuranceOrganization;
use App\Models\InsurancePlan;
use App\Models\PatientInsurance;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimRemittance;
use App\Models\Patient;
use App\Models\Account;
use App\Services\InsuranceService;

class InsuranceController extends Controller
{
    protected InsuranceService $insuranceService;

    public function __construct(InsuranceService $insuranceService)
    {
        $this->insuranceService = $insuranceService;
    }

    /**
     * Authorize the authenticated user against a configurable Insurance permission.
     * Enforces Level 1 (sidebar access) + Level 2 (role/user permission) via User::hasPermission().
     */
    private function authorizeInsurancePermission(string $permissionSlug): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission($permissionSlug)) {
            abort(403, 'Unauthorized: You do not have permission to perform this Insurance action.');
        }
    }

    /**
     * Insurance Overview & Claims Dashboard.
     * Groups claims by patient with expandable per-claim drilldown.
     */
    public function index(Request $request)
    {
        $this->authorizeInsurancePermission('insurance.view');

        $claimsQuery = InsuranceClaim::with([
            'bill.patient',
            'bill.insuranceClaim',
            'pharmacySale.patient',
            'patientInsurance.patient',
            'provider',
            'patientInsurance.plan'
        ]);

        if ($request->filled('status')) {
            $claimsQuery->where('status', $request->status);
        }
        if ($request->filled('provider_id')) {
            $claimsQuery->where('insurance_provider_id', $request->provider_id);
        }

        $allClaims = $claimsQuery->latest()->get();

        // Group claims by resolved patient
        $groupedByPatient = $allClaims->groupBy(function ($claim) {
            $p = $claim->patient;
            return $p ? $p->id : 0;
        });

        $patientGroups = $groupedByPatient->map(function ($claims, $patientId) {
            $firstClaim = $claims->first();
            $patient = $firstClaim->patient;

            $totalClaims      = $claims->count();
            $totalBilled      = (float)$claims->sum('total_bill_amount');
            $totalClaimAmount = (float)$claims->sum('claim_amount');
            $totalRemitted    = (float)$claims->sum('remitted_amount');
            $totalOutstanding = (float)$claims->sum(fn($c) => $c->outstanding_insurer_receivable);

            // Live patient-allocation totals derived from unique linked bills / pharmacy sales
            $billGroups = $claims->whereNotNull('bill_id')->unique('bill_id');
            $rxGroups   = $claims->whereNull('bill_id')->whereNotNull('pharmacy_sale_id')->unique('pharmacy_sale_id');
            $otherClaims = $claims->whereNull('bill_id')->whereNull('pharmacy_sale_id');

            $totalCopay = round(
                (float)$billGroups->sum(fn($c) => $c->bill ? (float)$c->bill->patient_copay : (float)$c->patient_copay_amount)
                + (float)$rxGroups->sum('patient_copay_amount')
                + (float)$otherClaims->sum('patient_copay_amount'),
                2
            );
            $totalPatientPaid = round(
                (float)$billGroups->sum(fn($c) => $c->bill ? (float)$c->bill->paid_amount : 0.00)
                + (float)$rxGroups->sum(fn($c) => $c->pharmacySale ? (float)$c->pharmacySale->paid_amount : 0.00),
                2
            );
            $totalPatientRemaining = round(
                (float)$billGroups->sum(fn($c) => $c->bill ? $c->bill->patient_balance : (float)$c->patient_copay_amount)
                + (float)$rxGroups->sum(fn($c) => $c->pharmacySale ? max(0.00, (float)$c->patient_copay_amount - (float)$c->pharmacySale->paid_amount) : (float)$c->patient_copay_amount)
                + (float)$otherClaims->sum('patient_copay_amount'),
                2
            );

            // Overall Status Summary
            $statuses = $claims->pluck('status')->unique();
            if ($statuses->count() === 1) {
                $statusSummary = match($statuses->first()) {
                    'settled'            => 'All Settled',
                    'submitted'          => 'Pending Adjudication',
                    'disputed'           => 'Disputed',
                    'partially_remitted' => 'Partially Remitted',
                    'adjudicated'        => 'Adjudicated',
                    default              => ucfirst($statuses->first()),
                };
            } else {
                if ($statuses->contains('disputed')) {
                    $statusSummary = 'Disputed';
                } elseif ($statuses->contains('submitted')) {
                    $statusSummary = 'Pending Action';
                } else {
                    $statusSummary = 'Mixed';
                }
            }

            $providerNames = $claims->map(fn($c) => $c->provider?->name)->filter()->unique()->values()->all();

            return (object)[
                'patient_id'              => $patientId ?: null,
                'patient'                 => $patient,
                'patient_name'            => $patient ? ($patient->first_name . ' ' . $patient->last_name) : 'Unassigned Patient',
                'patient_number'          => $patient?->patient_number ?: ($patient ? 'PT-' . str_pad($patient->id, 5, '0', STR_PAD_LEFT) : 'N/A'),
                'total_claims'            => $totalClaims,
                'total_billed'            => $totalBilled,
                'total_copay'             => $totalCopay,
                'total_patient_paid'      => $totalPatientPaid,
                'total_patient_remaining' => $totalPatientRemaining,
                'total_claim_amount'      => $totalClaimAmount,
                'total_remitted'          => $totalRemitted,
                'total_outstanding'       => $totalOutstanding,
                'status_summary'          => $statusSummary,
                'provider_names'          => $providerNames,
                'claims'                  => $claims,
            ];
        })->values();

        // Paginate grouped patients (15 patients per page)
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;
        $currentPageItems = $patientGroups->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginatedPatients = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentPageItems,
            $patientGroups->count(),
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $providers = InsuranceProvider::where('is_active', true)->orderBy('name')->orderBy('id')->get();
        $duplicateProviderNames = $providers->countBy('name');
        $bankAccounts = Account::selectableActive()->where('is_coa_only', false)->orderBy('name')->get();

        // Unified dashboard KPI totals: scoped by selected provider_id ONLY (never narrowed by table status filter)
        $kpiClaimsQuery = InsuranceClaim::query();
        if ($request->filled('provider_id')) {
            $kpiClaimsQuery->where('insurance_provider_id', $request->provider_id);
        }

        $totalClaimsSubmitted      = (float) (clone $kpiClaimsQuery)->whereNotIn('status', ['draft', 'cancelled'])->sum('claim_amount');
        $totalRemitted             = (float) (clone $kpiClaimsQuery)->sum('remitted_amount');
        $totalDisputed             = (float) (clone $kpiClaimsQuery)->sum('disputed_amount');
        $totalWrittenOff           = (float) (clone $kpiClaimsQuery)->sum('written_off_amount');
        $totalPatientTransferred   = (float) (clone $kpiClaimsQuery)->sum('patient_transferred_amount');
        $totalOutstandingInsurerAR = max(0.00, round($totalClaimsSubmitted - $totalRemitted - $totalWrittenOff - $totalPatientTransferred, 2));
        $totalClaimsCount          = $allClaims->count();

        return view('insurance.index', compact(
            'paginatedPatients',
            'providers',
            'duplicateProviderNames',
            'bankAccounts',
            'totalClaimsSubmitted',
            'totalRemitted',
            'totalDisputed',
            'totalOutstandingInsurerAR',
            'totalClaimsCount'
        ));
    }

    /**
     * Patient-specific Insurance Claim details.
     */
    public function patientDetail(Patient $patient)
    {
        $this->authorizeInsurancePermission('insurance.view');

        $claims = InsuranceClaim::where(function ($q) use ($patient) {
            $q->whereHas('bill', function ($b) use ($patient) {
                $b->where('patient_id', $patient->id);
            })->orWhereHas('pharmacySale', function ($p) use ($patient) {
                $p->where('patient_id', $patient->id);
            })->orWhereHas('patientInsurance', function ($pi) use ($patient) {
                $pi->where('patient_id', $patient->id);
            });
        })->with([
            'bill.patient',
            'bill.insuranceClaim',
            'pharmacySale.patient',
            'patientInsurance.patient',
            'provider',
            'patientInsurance.plan'
        ])->latest()->get();

        $bankAccounts = Account::selectableActive()->where('is_coa_only', false)->orderBy('name')->get();

        $billGroups  = $claims->whereNotNull('bill_id')->unique('bill_id');
        $rxGroups    = $claims->whereNull('bill_id')->whereNotNull('pharmacy_sale_id')->unique('pharmacy_sale_id');
        $otherClaims = $claims->whereNull('bill_id')->whereNull('pharmacy_sale_id');

        $totalBilled      = (float)$claims->sum('total_bill_amount');
        $totalCopay       = round(
            (float)$billGroups->sum(fn($c) => $c->bill ? (float)$c->bill->patient_copay : (float)$c->patient_copay_amount)
            + (float)$rxGroups->sum('patient_copay_amount')
            + (float)$otherClaims->sum('patient_copay_amount'),
            2
        );
        $totalPatientPaid = round(
            (float)$billGroups->sum(fn($c) => $c->bill ? (float)$c->bill->paid_amount : 0.00)
            + (float)$rxGroups->sum(fn($c) => $c->pharmacySale ? (float)$c->pharmacySale->paid_amount : 0.00),
            2
        );
        $totalPatientRemaining = round(
            (float)$billGroups->sum(fn($c) => $c->bill ? $c->bill->patient_balance : (float)$c->patient_copay_amount)
            + (float)$rxGroups->sum(fn($c) => $c->pharmacySale ? max(0.00, (float)$c->patient_copay_amount - (float)$c->pharmacySale->paid_amount) : (float)$c->patient_copay_amount)
            + (float)$otherClaims->sum('patient_copay_amount'),
            2
        );
        $totalClaimAmount = (float)$claims->sum('claim_amount');
        $totalRemitted    = (float)$claims->sum('remitted_amount');
        $totalOutstanding = (float)$claims->sum(fn($c) => $c->outstanding_insurer_receivable);

        return view('insurance.patient_detail', compact(
            'patient',
            'claims',
            'bankAccounts',
            'totalBilled',
            'totalCopay',
            'totalPatientPaid',
            'totalPatientRemaining',
            'totalClaimAmount',
            'totalRemitted',
            'totalOutstanding'
        ));
    }

    /**
     * Insurance Providers & Companies list.
     */
    public function providersIndex()
    {
        $this->authorizeInsurancePermission('insurance.providers.view');

        $providers = InsuranceProvider::with('plans')->latest()->get();
        $accounts = Account::where('is_coa_only', true)->where('type', 'asset')->get();
        return view('insurance.providers_index', compact('providers', 'accounts'));
    }

    /**
     * Store insurance company / provider.
     */
    public function storeProvider(Request $request)
    {
        $this->authorizeInsurancePermission('insurance.providers.create');
        $request->validate([
            'code'                  => 'required|string|max:50|unique:insurance_providers,code',
            'name'                  => 'required|string|max:255',
            'contact_person'        => 'nullable|string|max:100',
            'phone'                 => 'nullable|string|max:50',
            'email'                 => 'nullable|email|max:100',
            'receivable_account_id' => 'nullable|exists:accounts,id',
        ]);

        InsuranceProvider::create($request->all());
        return back()->with('success', 'Insurance provider created successfully.');
    }

    /**
     * Employer Organizations.
     */
    public function organizationsIndex()
    {
        $this->authorizeInsurancePermission('insurance.organizations.view');

        $organizations = InsuranceOrganization::latest()->get();
        return view('insurance.organizations_index', compact('organizations'));
    }

    /**
     * Store employer organization.
     */
    public function storeOrganization(Request $request)
    {
        $this->authorizeInsurancePermission('insurance.organizations.create');

        $request->validate([
            'code'           => 'required|string|max:50|unique:insurance_organizations,code',
            'name'           => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:50',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string',
        ]);

        InsuranceOrganization::create($request->all());
        return back()->with('success', 'Employer organization created successfully.');
    }

    /**
     * Insurance Coverage Plans / Agreements.
     */
    public function plansIndex()
    {
        $this->authorizeInsurancePermission('insurance.plans.view');

        $plans = InsurancePlan::with(['provider', 'organization'])->latest()->get();
        $providers = InsuranceProvider::where('is_active', true)->get();
        $organizations = InsuranceOrganization::where('is_active', true)->get();

        return view('insurance.plans_index', compact('plans', 'providers', 'organizations'));
    }

    /**
     * Store insurance coverage agreement / plan.
     */
    public function storePlan(Request $request)
    {
        $this->authorizeInsurancePermission('insurance.plans.create');

        $request->validate([
            'insurance_provider_id'    => 'required|exists:insurance_providers,id',
            'organization_id'          => 'nullable|exists:insurance_organizations,id',
            'plan_name'                => 'required|string|max:255',
            'plan_code'                => 'nullable|string|max:100',
            'coverage_type'            => 'required|in:full,partial,zero',
            'default_coverage_percent' => 'required|numeric|min:0|max:100',
            'default_copay_amount'     => 'nullable|numeric|min:0',
            'annual_limit'             => 'nullable|numeric|min:0',
        ]);

        $isUnlimited = !$request->filled('annual_limit') || (float)$request->annual_limit == 0;

        InsurancePlan::create([
            'insurance_provider_id'    => $request->insurance_provider_id,
            'organization_id'          => $request->organization_id,
            'plan_name'                => $request->plan_name,
            'plan_code'                => $request->plan_code,
            'coverage_type'            => $request->coverage_type,
            'default_coverage_percent' => $request->default_coverage_percent,
            'default_copay_amount'     => $request->default_copay_amount ?? 0.00,
            'annual_limit'             => $request->annual_limit ?? 0.00,
            'is_unlimited'             => $isUnlimited,
            'is_active'                => true,
        ]);

        return back()->with('success', 'Insurance coverage agreement created successfully.');
    }

    /**
     * Patient Insurance Cards & Policies list.
     */
    public function patientCardsIndex()
    {
        $this->authorizeInsurancePermission('insurance.cards.view');

        $patientCards = PatientInsurance::with(['patient', 'provider', 'plan'])->latest()->paginate(20);
        $patients = Patient::select('id', 'first_name', 'last_name')->get();
        $providers = InsuranceProvider::where('is_active', true)->get();
        $plans = InsurancePlan::where('is_active', true)->get();

        return view('insurance.patient_cards_index', compact('patientCards', 'patients', 'providers', 'plans'));
    }

    /**
     * Store patient insurance card.
     */
    public function storePatientCard(Request $request)
    {
        $this->authorizeInsurancePermission('insurance.cards.create');

        $request->validate([
            'patient_id'            => 'required|exists:patients,id',
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'insurance_plan_id'     => 'required|exists:insurance_plans,id',
            'policy_number'         => 'required|string|max:100',
            'card_number'           => 'nullable|string|max:100',
            'member_relationship'   => 'required|in:self,spouse,child,other',
            'principal_member_name' => 'nullable|string|max:255',
            'valid_from'            => 'required|date',
            'valid_to'              => 'required|date|after_or_equal:valid_from',
        ]);

        $plan = InsurancePlan::findOrFail($request->insurance_plan_id);

        PatientInsurance::create([
            'patient_id'            => $request->patient_id,
            'insurance_provider_id' => $request->insurance_provider_id,
            'insurance_plan_id'     => $request->insurance_plan_id,
            'policy_number'         => $request->policy_number,
            'card_number'           => $request->card_number,
            'member_relationship'   => $request->member_relationship,
            'principal_member_name' => $request->principal_member_name,
            'annual_limit'          => $plan->annual_limit,
            'is_unlimited'          => $plan->is_unlimited,
            'utilized_amount'       => 0.00,
            'valid_from'            => $request->valid_from,
            'valid_to'              => $request->valid_to,
            'is_active'             => true,
        ]);

        return back()->with('success', 'Patient insurance card registered successfully.');
    }

    /**
     * Adjudicate claim (EOB).
     */
    public function adjudicateClaim(Request $request, InsuranceClaim $claim)
    {
        $this->authorizeInsurancePermission('insurance.claims.adjudicate');

        $request->validate([
            'approved_amount'   => 'required|numeric|min:0',
            'disallowed_amount' => 'required|numeric|min:0',
            'dispute_disallowed'=> 'nullable|boolean',
            'notes'             => 'nullable|string|max:1000',
        ]);

        try {
            $this->insuranceService->adjudicateClaim(
                $claim,
                (float)$request->approved_amount,
                (float)$request->disallowed_amount,
                (bool)$request->dispute_disallowed,
                $request->notes
            );

            return back()->with('success', "Claim #{$claim->claim_number} adjudicated successfully.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Resolve disputed claim.
     */
    public function resolveDispute(Request $request, InsuranceClaim $claim)
    {
        $this->authorizeInsurancePermission('insurance.claims.resolve_dispute');

        $request->validate([
            'recovered_amount'            => 'required|numeric|min:0',
            'transfer_to_patient_amount'  => 'required|numeric|min:0',
            'write_off_amount'            => 'required|numeric|min:0',
            'notes'                       => 'nullable|string|max:1000',
        ]);

        try {
            $this->insuranceService->resolveDispute(
                $claim,
                (float)$request->recovered_amount,
                (float)$request->transfer_to_patient_amount,
                (float)$request->write_off_amount,
                $request->notes
            );

            return back()->with('success', "Disputed claim #{$claim->claim_number} resolved successfully.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Record cash remittance.
     */
    public function recordRemittance(Request $request, InsuranceClaim $claim)
    {
        $this->authorizeInsurancePermission('insurance.claims.remittance');

        $request->validate([
            'remitted_amount'      => 'required|numeric|min:0.01',
            'bank_account_id'      => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if (!$acc) {
                        $fail('The selected destination account does not exist.');
                    } elseif ($acc->is_coa_only) {
                        $fail("The selected account ({$acc->name}) is a COA-only account and cannot accept remittance deposits.");
                    } elseif (!$acc->isOperationalActive()) {
                        $statusLabel = $acc->status ?? ($acc->is_active === false ? 'inactive' : 'unavailable');
                        $fail("The selected destination account ({$acc->name}) is {$statusLabel} and cannot accept remittance transactions.");
                    }
                },
            ],
            'remittance_reference' => 'required|string|max:100',
            'remittance_date'      => 'required|date',
            'notes'                => 'nullable|string|max:1000',
        ]);

        try {
            $this->insuranceService->recordRemittance(
                $claim,
                (float)$request->remitted_amount,
                (int)$request->bank_account_id,
                $request->remittance_reference,
                $request->remittance_date,
                $request->notes
            );

            return back()->with('success', "Insurance cash remittance for Claim #{$claim->claim_number} recorded successfully.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update employer organization.
     */
    public function updateOrganization(Request $request, InsuranceOrganization $organization)
    {
        $this->authorizeInsurancePermission('insurance.organizations.edit');

        $request->validate([
            'code'           => 'required|string|max:50|unique:insurance_organizations,code,' . $organization->id,
            'name'           => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:50',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string',
            'is_active'      => 'nullable|boolean',
        ]);

        $organization->update([
            'code'           => $request->code,
            'name'           => $request->name,
            'contact_person' => $request->contact_person,
            'phone'          => $request->phone,
            'email'          => $request->email,
            'address'        => $request->address,
            'is_active'      => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        return back()->with('success', 'Employer organization updated successfully.');
    }

    /**
     * Delete employer organization with dependency guard.
     */
    public function destroyOrganization(InsuranceOrganization $organization)
    {
        $this->authorizeInsurancePermission('insurance.organizations.delete');

        $planCount = InsurancePlan::where('organization_id', $organization->id)->count();
        if ($planCount > 0) {
            return back()->with('error', "Cannot delete organization '{$organization->name}' because it is associated with {$planCount} insurance plan(s). Please remove or reassign those plans first, or deactivate this organization.");
        }

        $organization->delete();
        return back()->with('success', 'Employer organization deleted successfully.');
    }

    /**
     * Update insurance provider.
     */
    public function updateProvider(Request $request, InsuranceProvider $provider)
    {
        $this->authorizeInsurancePermission('insurance.providers.edit');

        $request->validate([
            'code'                  => 'required|string|max:50|unique:insurance_providers,code,' . $provider->id,
            'name'                  => 'required|string|max:255',
            'contact_person'        => 'nullable|string|max:100',
            'phone'                 => 'nullable|string|max:50',
            'email'                 => 'nullable|email|max:100',
            'receivable_account_id' => 'nullable|exists:accounts,id',
            'is_active'             => 'nullable|boolean',
        ]);

        $provider->update([
            'code'                  => $request->code,
            'name'                  => $request->name,
            'contact_person'        => $request->contact_person,
            'phone'                 => $request->phone,
            'email'                 => $request->email,
            'receivable_account_id' => $request->receivable_account_id,
            'is_active'             => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        return back()->with('success', 'Insurance provider updated successfully.');
    }

    /**
     * Delete insurance provider with dependency guard.
     */
    public function destroyProvider(InsuranceProvider $provider)
    {
        $this->authorizeInsurancePermission('insurance.providers.delete');

        $planCount = InsurancePlan::where('insurance_provider_id', $provider->id)->count();
        $cardCount = PatientInsurance::where('insurance_provider_id', $provider->id)->count();
        $claimCount = InsuranceClaim::where('insurance_provider_id', $provider->id)->count();

        if ($planCount > 0 || $cardCount > 0 || $claimCount > 0) {
            return back()->with('error', "Cannot delete provider '{$provider->name}' because active dependencies exist ({$planCount} plans, {$cardCount} patient cards, {$claimCount} claims). Consider deactivating the provider instead.");
        }

        $provider->delete();
        return back()->with('success', 'Insurance provider deleted successfully.');
    }

    /**
     * Update insurance plan.
     */
    public function updatePlan(Request $request, InsurancePlan $plan)
    {
        $this->authorizeInsurancePermission('insurance.plans.edit');

        $request->validate([
            'insurance_provider_id'    => 'required|exists:insurance_providers,id',
            'organization_id'          => 'nullable|exists:insurance_organizations,id',
            'plan_name'                => 'required|string|max:255',
            'plan_code'                => 'nullable|string|max:100',
            'coverage_type'            => 'required|in:full,partial,zero',
            'default_coverage_percent' => 'required|numeric|min:0|max:100',
            'default_copay_amount'     => 'nullable|numeric|min:0',
            'annual_limit'             => 'nullable|numeric|min:0',
            'is_active'                => 'nullable|boolean',
        ]);

        $isUnlimited = !$request->filled('annual_limit') || (float)$request->annual_limit == 0;

        $plan->update([
            'insurance_provider_id'    => $request->insurance_provider_id,
            'organization_id'          => $request->organization_id,
            'plan_name'                => $request->plan_name,
            'plan_code'                => $request->plan_code,
            'coverage_type'            => $request->coverage_type,
            'default_coverage_percent' => $request->default_coverage_percent,
            'default_copay_amount'     => $request->default_copay_amount ?? 0.00,
            'annual_limit'             => $request->annual_limit ?? 0.00,
            'is_unlimited'             => $isUnlimited,
            'is_active'                => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        return back()->with('success', 'Insurance plan updated successfully.');
    }

    /**
     * Delete insurance plan with dependency guard.
     */
    public function destroyPlan(InsurancePlan $plan)
    {
        $this->authorizeInsurancePermission('insurance.plans.delete');

        $cardCount = PatientInsurance::where('insurance_plan_id', $plan->id)->count();
        if ($cardCount > 0) {
            return back()->with('error', "Cannot delete plan '{$plan->plan_name}' because it is assigned to {$cardCount} patient insurance card(s). Consider deactivating the plan instead.");
        }

        $plan->delete();
        return back()->with('success', 'Insurance plan deleted successfully.');
    }

    /**
     * Update patient insurance card.
     */
    public function updatePatientCard(Request $request, PatientInsurance $patientInsurance)
    {
        $this->authorizeInsurancePermission('insurance.cards.edit');

        $request->validate([
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'insurance_plan_id'     => 'required|exists:insurance_plans,id',
            'policy_number'         => 'required|string|max:100',
            'card_number'           => 'nullable|string|max:100',
            'member_relationship'   => 'required|in:self,spouse,child,other',
            'principal_member_name' => 'nullable|string|max:255',
            'valid_from'            => 'required|date',
            'valid_to'              => 'required|date|after_or_equal:valid_from',
            'is_active'             => 'nullable|boolean',
        ]);

        $plan = InsurancePlan::findOrFail($request->insurance_plan_id);

        $patientInsurance->update([
            'insurance_provider_id' => $request->insurance_provider_id,
            'insurance_plan_id'     => $request->insurance_plan_id,
            'policy_number'         => $request->policy_number,
            'card_number'           => $request->card_number,
            'member_relationship'   => $request->member_relationship,
            'principal_member_name' => $request->principal_member_name,
            'annual_limit'          => $plan->annual_limit,
            'is_unlimited'          => $plan->is_unlimited,
            'valid_from'            => $request->valid_from,
            'valid_to'              => $request->valid_to,
            'is_active'             => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        return back()->with('success', 'Patient insurance card updated successfully.');
    }

    /**
     * Delete patient insurance card with dependency guard.
     */
    public function destroyPatientCard(PatientInsurance $patientInsurance)
    {
        $this->authorizeInsurancePermission('insurance.cards.delete');

        $claimCount = InsuranceClaim::where('patient_insurance_id', $patientInsurance->id)->count();
        $billCount = \App\Models\Bill::where('patient_insurance_id', $patientInsurance->id)->count();

        if ($claimCount > 0 || $billCount > 0) {
            return back()->with('error', "Cannot delete patient insurance card '{$patientInsurance->policy_number}' because {$claimCount} claim(s) and {$billCount} bill(s) reference it. You can deactivate this card to prevent future usage.");
        }

        $patientInsurance->delete();
        return back()->with('success', 'Patient insurance card deleted successfully.');
    }
}
