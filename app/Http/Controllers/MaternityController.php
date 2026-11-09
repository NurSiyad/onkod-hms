<?php

namespace App\Http\Controllers;

use App\Models\Maternity;
use App\Models\MaternityAncVisit;
use App\Models\MaternityDelivery;
use App\Models\MaternityNewborn;
use App\Models\MaternityPartograph;
use App\Models\MaternityPartographObservation;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Admission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MaternityController extends Controller
{
    // ─────────────────────────── PERMISSION HELPER ────────────────────────

    protected function checkPermission(string $permission): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }
        if ($user->isRootAdmin() || $user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }
        if ($user->hasPermission($permission) || $user->canShowAction($permission)) {
            return;
        }
        abort(403, 'You do not have permission to perform this action.');
    }

    // ─────────────────────────── DASHBOARD ───────────────────────────────

    public function dashboard()
    {
        $this->checkPermission('maternity.view');

        $stats = [
            'active_pregnancies'    => Maternity::where('status', 'active')->count(),
            'deliveries_this_month' => MaternityDelivery::whereMonth('delivery_date', now()->month)
                ->whereYear('delivery_date', now()->year)->count(),
            'anc_this_month'        => MaternityAncVisit::whereMonth('visit_date', now()->month)
                ->whereYear('visit_date', now()->year)->count(),
            'newborns_this_month'   => MaternityNewborn::whereMonth('birth_date_time', now()->month)
                ->whereYear('birth_date_time', now()->year)->count(),
            'total_mothers'         => Maternity::distinct('patient_id')->count('patient_id'),
            'high_risk'             => Maternity::where('risk_level', 'high')->where('status', 'active')->count(),
        ];

        $recentAnc = MaternityAncVisit::with(['maternity', 'patient', 'staff', 'midwife'])
            ->latest('visit_date')->take(5)->get();

        $recentDeliveries = MaternityDelivery::with(['maternity', 'patient', 'attendingMidwife', 'attendingDoctor'])
            ->latest('delivery_date')->take(5)->get();

        $recentNewborns = MaternityNewborn::with(['mother', 'delivery'])
            ->latest('birth_date_time')->take(5)->get();

        $activePregnancies = Maternity::with(['patient', 'attendingDoctor', 'attendingMidwife'])
            ->where('status', 'active')
            ->latest()->take(8)->get();

        return view('maternity.dashboard', compact(
            'stats', 'recentAnc', 'recentDeliveries', 'recentNewborns', 'activePregnancies'
        ));
    }

    // ─────────────────────── MOTHERS / PREGNANCIES ───────────────────────

    public function mothersIndex(Request $request)
    {
        $this->checkPermission('maternity.view');

        $query = Maternity::with(['patient', 'attendingDoctor', 'attendingMidwife'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('risk_level')) {
            $query->where('risk_level', $request->risk_level);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('maternity_number', 'like', "%$search%")
                  ->orWhereHas('patient', function ($p) use ($search) {
                      $p->where(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%$search%")
                        ->orWhere('phone', 'like', "%$search%");
                  });
            });
        }

        $maternities = $query->paginate(20)->withQueryString();

        return view('maternity.mothers.index', compact('maternities'));
    }

    public function mothersCreate()
    {
        $this->checkPermission('maternity.create');

        $patients = Patient::where('gender', 'female')->orderBy('first_name')->get();
        $doctors  = $this->getDoctors();
        $midwives = $this->getMidwives();
        $admissions = Admission::with('patient')
            ->whereNotIn('status', ['discharged'])
            ->whereHas('patient', fn($p) => $p->where('gender', 'female'))
            ->get();

        return view('maternity.mothers.create', compact('patients', 'doctors', 'midwives', 'admissions'));
    }

    public function mothersStore(Request $request)
    {
        $this->checkPermission('maternity.create');

        $request->validate([
            'patient_id'            => 'required|exists:patients,id',
            'gravida'               => 'required|integer|min:1',
            'para'                  => 'required|integer|min:0',
            'abortions'             => 'nullable|integer|min:0',
            'living_children'       => 'nullable|integer|min:0',
            'lmp'                   => 'nullable|date',
            'edd'                   => 'nullable|date',
            'gestational_age_weeks' => 'nullable|numeric|min:0|max:45',
            'blood_group'           => 'nullable|string|max:10',
            'attending_doctor_id'   => 'nullable|exists:staff,id',
            'attending_midwife_id'  => 'nullable|exists:staff,id',
            'risk_level'            => 'required|in:low,moderate,high',
            'risk_factors'          => 'nullable|string',
            'notes'                 => 'nullable|string',
            'status'                => 'required|in:active,delivered,aborted,transferred,closed',
        ]);

        $patient = Patient::findOrFail($request->patient_id);
        if (strtolower(trim($patient->gender ?? '')) !== 'female') {
            return back()->withErrors(['patient_id' => 'Only female patients can have maternity records.'])->withInput();
        }

        $edd = $request->edd;
        if (!$edd && $request->lmp) {
            $edd = Carbon::parse($request->lmp)->addDays(280)->toDateString();
        }

        $maternity = Maternity::create([
            'maternity_number'      => Maternity::generateMaternityNumber(),
            'patient_id'            => $request->patient_id,
            'admission_id'          => $request->admission_id ?: null,
            'gravida'               => $request->gravida,
            'para'                  => $request->para,
            'abortions'             => $request->abortions ?? 0,
            'living_children'       => $request->living_children ?? 0,
            'lmp'                   => $request->lmp ?: null,
            'edd'                   => $edd,
            'gestational_age_weeks' => $request->gestational_age_weeks ?: null,
            'blood_group'           => $request->blood_group ?: null,
            'attending_doctor_id'   => $request->attending_doctor_id ?: null,
            'attending_midwife_id'  => $request->attending_midwife_id ?: null,
            'risk_level'            => $request->risk_level,
            'risk_factors'          => $request->risk_factors ?: null,
            'notes'                 => $request->notes ?: null,
            'status'                => $request->status,
            'created_by'            => Auth::id(),
        ]);

        return redirect()->route('maternity.mothers.show', $maternity->id)
            ->with('success', 'Maternity record ' . $maternity->maternity_number . ' created successfully.');
    }

    public function mothersShow(Maternity $maternity)
    {
        $this->checkPermission('maternity.view');

        $maternity->load([
            'patient', 'admission', 'attendingDoctor', 'attendingMidwife', 'creator',
            'ancVisits.staff', 'ancVisits.midwife',
            'partographs.doctor', 'partographs.midwife', 'partographs.latestObservation',
            'deliveries.attendingDoctor', 'deliveries.attendingMidwife', 'deliveries.newborns',
            'newborns.patient',
        ]);

        $prescriptions = \App\Models\Prescription::with(['staff.user', 'items'])
            ->where('patient_id', $maternity->patient_id)
            ->latest('prescribed_date')
            ->latest('id')
            ->get();

        return view('maternity.mothers.show', compact('maternity', 'prescriptions'));
    }

    public function mothersEdit(Maternity $maternity)
    {
        $this->checkPermission('maternity.edit');

        $patients   = Patient::where('gender', 'female')->orderBy('first_name')->get();
        $doctors    = $this->getDoctors();
        $midwives   = $this->getMidwives();
        $admissions = Admission::with('patient')->whereNotIn('status', ['discharged'])->get();

        return view('maternity.mothers.edit', compact('maternity', 'patients', 'doctors', 'midwives', 'admissions'));
    }

    public function mothersUpdate(Request $request, Maternity $maternity)
    {
        $this->checkPermission('maternity.edit');

        $request->validate([
            'gravida'               => 'required|integer|min:1',
            'para'                  => 'required|integer|min:0',
            'abortions'             => 'nullable|integer|min:0',
            'living_children'       => 'nullable|integer|min:0',
            'lmp'                   => 'nullable|date',
            'edd'                   => 'nullable|date',
            'gestational_age_weeks' => 'nullable|numeric|min:0|max:45',
            'blood_group'           => 'nullable|string|max:10',
            'attending_doctor_id'   => 'nullable|exists:staff,id',
            'attending_midwife_id'  => 'nullable|exists:staff,id',
            'risk_level'            => 'required|in:low,moderate,high',
            'risk_factors'          => 'nullable|string',
            'notes'                 => 'nullable|string',
            'status'                => 'required|in:active,delivered,aborted,transferred,closed',
        ]);

        $edd = $request->edd;
        if (!$edd && $request->lmp) {
            $edd = Carbon::parse($request->lmp)->addDays(280)->toDateString();
        }

        $maternity->update([
            'admission_id'          => $request->admission_id ?: null,
            'gravida'               => $request->gravida,
            'para'                  => $request->para,
            'abortions'             => $request->abortions ?? 0,
            'living_children'       => $request->living_children ?? 0,
            'lmp'                   => $request->lmp ?: null,
            'edd'                   => $edd,
            'gestational_age_weeks' => $request->gestational_age_weeks ?: null,
            'blood_group'           => $request->blood_group ?: null,
            'attending_doctor_id'   => $request->attending_doctor_id ?: null,
            'attending_midwife_id'  => $request->attending_midwife_id ?: null,
            'risk_level'            => $request->risk_level,
            'risk_factors'          => $request->risk_factors ?: null,
            'notes'                 => $request->notes ?: null,
            'status'                => $request->status,
        ]);

        return redirect()->route('maternity.mothers.show', $maternity->id)
            ->with('success', 'Maternity record updated successfully.');
    }

    public function mothersDestroy(Maternity $maternity)
    {
        $this->checkPermission('maternity.delete');

        if ($maternity->deliveries()->count() > 0) {
            return back()->with('error', 'Cannot delete this maternity record. It has delivery records. Delete the deliveries first.');
        }
        if ($maternity->ancVisits()->count() > 0) {
            return back()->with('error', 'Cannot delete this maternity record. It has ANC visit records. Delete the ANC visits first.');
        }

        $number = $maternity->maternity_number;
        $maternity->delete();

        return redirect()->route('maternity.mothers.index')
            ->with('success', "Maternity record {$number} deleted successfully.");
    }

    // ─────────────────────── ANTENATAL CARE (ANC) ────────────────────────

    public function ancIndex(Request $request)
    {
        $this->checkPermission('maternity.anc');

        $query = MaternityAncVisit::with(['maternity', 'patient', 'staff', 'midwife'])
            ->orderBy('visit_date', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('visit_number', 'like', "%$search%")
                  ->orWhereHas('patient', fn($p) => $p->where(DB::raw("CONCAT(first_name,' ',last_name)"), 'like', "%$search%"))
                  ->orWhereHas('maternity', fn($m) => $m->where('maternity_number', 'like', "%$search%"));
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('visit_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('visit_date', '<=', $request->date_to);
        }

        $visits = $query->paginate(20)->withQueryString();

        return view('maternity.anc.index', compact('visits'));
    }

    public function ancCreate(Request $request)
    {
        $this->checkPermission('maternity.anc');

        $maternities = Maternity::with('patient')->where('status', 'active')->orderBy('maternity_number')->get();
        $selectedMaternity = $request->filled('maternity_id')
            ? Maternity::with('patient')->find($request->maternity_id) : null;
        $doctors  = $this->getDoctors();
        $midwives = $this->getMidwives();

        return view('maternity.anc.create', compact('maternities', 'selectedMaternity', 'doctors', 'midwives'));
    }

    public function ancStore(Request $request)
    {
        $this->checkPermission('maternity.anc');

        $request->validate([
            'maternity_id'          => 'required|exists:maternities,id',
            'visit_date'            => 'required|date',
            'gestational_age_weeks' => 'nullable|numeric|min:0|max:45',
            'weight'                => 'nullable|numeric|min:0|max:300',
            'systolic_bp'           => 'nullable|integer|min:0|max:300',
            'diastolic_bp'          => 'nullable|integer|min:0|max:200',
            'fundal_height'         => 'nullable|numeric|min:0|max:50',
            'fetal_heart_rate'      => 'nullable|integer|min:0|max:250',
            'fetal_movement'        => 'nullable|string|max:100',
            'fetal_presentation'    => 'nullable|string|max:100',
            'urine_protein'         => 'nullable|string|max:20',
            'urine_sugar'           => 'nullable|string|max:20',
            'hemoglobin'            => 'nullable|numeric|min:0|max:25',
            'next_visit_date'       => 'nullable|date|after:visit_date',
            'staff_id'              => 'nullable|exists:staff,id',
            'midwife_id'            => 'nullable|exists:staff,id',
            'clinical_notes'        => 'nullable|string',
            'treatment_prescribed'  => 'nullable|string',
            'charges'               => 'nullable|numeric|min:0',
        ]);

        $maternity = Maternity::findOrFail($request->maternity_id);

        $visit = MaternityAncVisit::create([
            'visit_number'          => MaternityAncVisit::generateVisitNumber(),
            'maternity_id'          => $maternity->id,
            'patient_id'            => $maternity->patient_id,
            'visit_date'            => $request->visit_date,
            'gestational_age_weeks' => $request->gestational_age_weeks ?: null,
            'weight'                => $request->weight ?: null,
            'systolic_bp'           => $request->systolic_bp ?: null,
            'diastolic_bp'          => $request->diastolic_bp ?: null,
            'fundal_height'         => $request->fundal_height ?: null,
            'fetal_heart_rate'      => $request->fetal_heart_rate ?: null,
            'fetal_movement'        => $request->fetal_movement ?: null,
            'fetal_presentation'    => $request->fetal_presentation ?: null,
            'urine_protein'         => $request->urine_protein ?: null,
            'urine_sugar'           => $request->urine_sugar ?: null,
            'hemoglobin'            => $request->hemoglobin ?: null,
            'next_visit_date'       => $request->next_visit_date ?: null,
            'staff_id'              => $request->staff_id ?: null,
            'midwife_id'            => $request->midwife_id ?: null,
            'clinical_notes'        => $request->clinical_notes ?: null,
            'treatment_prescribed'  => $request->treatment_prescribed ?: null,
            'charges'               => $request->charges ?? 0,
            'payment_status'        => 'unpaid',
            'created_by'            => Auth::id(),
        ]);

        return redirect()->route('maternity.mothers.show', $maternity->id)
            ->with('success', 'ANC Visit ' . $visit->visit_number . ' recorded successfully.');
    }

    public function ancShow(MaternityAncVisit $ancVisit)
    {
        $this->checkPermission('maternity.anc');
        $ancVisit->load(['maternity.patient', 'patient', 'staff', 'midwife', 'bill', 'creator']);
        return view('maternity.anc.show', compact('ancVisit'));
    }

    public function ancEdit(MaternityAncVisit $ancVisit)
    {
        $this->checkPermission('maternity.edit');

        $maternities = Maternity::with('patient')->where('status', 'active')->orderBy('maternity_number')->get();
        $doctors  = $this->getDoctors();
        $midwives = $this->getMidwives();

        return view('maternity.anc.edit', compact('ancVisit', 'maternities', 'doctors', 'midwives'));
    }

    public function ancUpdate(Request $request, MaternityAncVisit $ancVisit)
    {
        $this->checkPermission('maternity.edit');

        $request->validate([
            'visit_date'            => 'required|date',
            'gestational_age_weeks' => 'nullable|numeric|min:0|max:45',
            'weight'                => 'nullable|numeric|min:0|max:300',
            'systolic_bp'           => 'nullable|integer|min:0|max:300',
            'diastolic_bp'          => 'nullable|integer|min:0|max:200',
            'fundal_height'         => 'nullable|numeric|min:0|max:50',
            'fetal_heart_rate'      => 'nullable|integer|min:0|max:250',
            'fetal_movement'        => 'nullable|string|max:100',
            'fetal_presentation'    => 'nullable|string|max:100',
            'urine_protein'         => 'nullable|string|max:20',
            'urine_sugar'           => 'nullable|string|max:20',
            'hemoglobin'            => 'nullable|numeric|min:0|max:25',
            'next_visit_date'       => 'nullable|date',
            'staff_id'              => 'nullable|exists:staff,id',
            'midwife_id'            => 'nullable|exists:staff,id',
            'clinical_notes'        => 'nullable|string',
            'treatment_prescribed'  => 'nullable|string',
            'charges'               => 'nullable|numeric|min:0',
        ]);

        $ancVisit->update([
            'visit_date'            => $request->visit_date,
            'gestational_age_weeks' => $request->gestational_age_weeks ?: null,
            'weight'                => $request->weight ?: null,
            'systolic_bp'           => $request->systolic_bp ?: null,
            'diastolic_bp'          => $request->diastolic_bp ?: null,
            'fundal_height'         => $request->fundal_height ?: null,
            'fetal_heart_rate'      => $request->fetal_heart_rate ?: null,
            'fetal_movement'        => $request->fetal_movement ?: null,
            'fetal_presentation'    => $request->fetal_presentation ?: null,
            'urine_protein'         => $request->urine_protein ?: null,
            'urine_sugar'           => $request->urine_sugar ?: null,
            'hemoglobin'            => $request->hemoglobin ?: null,
            'next_visit_date'       => $request->next_visit_date ?: null,
            'staff_id'              => $request->staff_id ?: null,
            'midwife_id'            => $request->midwife_id ?: null,
            'clinical_notes'        => $request->clinical_notes ?: null,
            'treatment_prescribed'  => $request->treatment_prescribed ?: null,
            'charges'               => $request->charges ?? 0,
        ]);

        return redirect()->route('maternity.anc.show', $ancVisit->id)
            ->with('success', 'ANC Visit updated successfully.');
    }

    public function ancDestroy(MaternityAncVisit $ancVisit)
    {
        $this->checkPermission('maternity.delete');

        if ($ancVisit->bill_id) {
            return back()->with('error', 'Cannot delete this ANC visit. It is linked to a bill.');
        }

        $number     = $ancVisit->visit_number;
        $maternityId = $ancVisit->maternity_id;
        $ancVisit->delete();

        return redirect()->route('maternity.mothers.show', $maternityId)
            ->with('success', "ANC Visit {$number} deleted.");
    }

    // ─────────────────────── LABOUR & DELIVERY ────────────────────────────

    public function deliveriesIndex(Request $request)
    {
        $this->checkPermission('maternity.delivery');

        $query = MaternityDelivery::with(['maternity', 'patient', 'attendingMidwife', 'attendingDoctor', 'newborns'])
            ->orderBy('delivery_date', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('delivery_number', 'like', "%$search%")
                  ->orWhereHas('patient', fn($p) => $p->where(DB::raw("CONCAT(first_name,' ',last_name)"), 'like', "%$search%"));
            });
        }
        if ($request->filled('delivery_type')) {
            $query->where('delivery_type', $request->delivery_type);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        $deliveries  = $query->paginate(20)->withQueryString();
        $deliveryTypes = $this->getDeliveryTypes();

        return view('maternity.deliveries.index', compact('deliveries', 'deliveryTypes'));
    }

    public function deliveriesCreate(Request $request)
    {
        $this->checkPermission('maternity.delivery');

        $maternities = Maternity::with('patient')->where('status', 'active')->orderBy('maternity_number')->get();
        $selectedMaternity = $request->filled('maternity_id')
            ? Maternity::with('patient')->find($request->maternity_id) : null;
        $doctors    = $this->getDoctors();
        $midwives   = $this->getMidwives();
        $admissions = Admission::with('patient')
            ->whereNotIn('status', ['discharged'])
            ->whereHas('patient', fn($p) => $p->where('gender', 'female'))
            ->get();
        $deliveryTypes = $this->getDeliveryTypes();

        return view('maternity.deliveries.create', compact(
            'maternities', 'selectedMaternity', 'doctors', 'midwives', 'admissions', 'deliveryTypes'
        ));
    }

    public function deliveriesStore(Request $request)
    {
        $this->checkPermission('maternity.delivery');

        $request->validate([
            'maternity_id'          => 'required|exists:maternities,id',
            'labour_start_time'     => 'nullable|date',
            'delivery_date'         => 'required|date',
            'delivery_type'         => 'required|string|max:100',
            'attending_doctor_id'   => 'nullable|exists:staff,id',
            'attending_midwife_id'  => 'nullable|exists:staff,id',
            'anesthetist_id'        => 'nullable|exists:staff,id',
            'episiotomy'            => 'nullable|boolean',
            'episiotomy_repair_status' => $request->boolean('episiotomy') ? 'required|in:Repair,Non-repair' : 'nullable',
            'perineal_tear'         => 'nullable|string|max:50',
            'blood_loss_ml'         => 'nullable|numeric|min:0',
            'placenta_delivery_mode'=> 'nullable|string|max:50',
            'placenta_complete'     => 'nullable|boolean',
            'complications'         => 'nullable|string',
            'notes'                 => 'nullable|string',
            'delivery_status'       => 'required|in:successful,complicated,referred',
            'charges'               => 'nullable|numeric|min:0',
        ]);

        $maternity = Maternity::findOrFail($request->maternity_id);

        $delivery = MaternityDelivery::create([
            'delivery_number'       => MaternityDelivery::generateDeliveryNumber(),
            'maternity_id'          => $maternity->id,
            'patient_id'            => $maternity->patient_id,
            'admission_id'          => $request->admission_id ?: null,
            'labour_start_time'     => $request->labour_start_time ?: null,
            'delivery_date'         => $request->delivery_date,
            'delivery_type'         => $request->delivery_type,
            'attending_doctor_id'   => $request->attending_doctor_id ?: null,
            'attending_midwife_id'  => $request->attending_midwife_id ?: null,
            'anesthetist_id'        => $request->anesthetist_id ?: null,
            'episiotomy'            => $request->boolean('episiotomy'),
            'episiotomy_repair_status' => $request->boolean('episiotomy') ? ($request->episiotomy_repair_status ?: null) : null,
            'perineal_tear'         => $request->perineal_tear ?? 'None',
            'blood_loss_ml'         => $request->blood_loss_ml ?: null,
            'placenta_delivery_mode'=> $request->placenta_delivery_mode ?? 'Spontaneous',
            'placenta_complete'     => $request->has('placenta_complete') ? $request->boolean('placenta_complete') : true,
            'complications'         => $request->complications ?: null,
            'notes'                 => $request->notes ?: null,
            'delivery_status'       => $request->delivery_status,
            'charges'               => $request->charges ?? 0,
            'created_by'            => Auth::id(),
        ]);

        if ($request->delivery_status === 'successful') {
            $maternity->update(['status' => 'delivered']);
        }

        return redirect()->route('maternity.deliveries.show', $delivery->id)
            ->with('success', 'Delivery record ' . $delivery->delivery_number . ' created successfully.');
    }

    public function deliveriesShow(MaternityDelivery $delivery)
    {
        $this->checkPermission('maternity.delivery');
        $delivery->load([
            'maternity.patient', 'patient', 'admission',
            'attendingDoctor', 'attendingMidwife', 'anesthetist',
            'newborns.patient', 'bill', 'creator',
        ]);
        return view('maternity.deliveries.show', compact('delivery'));
    }

    public function deliveriesEdit(MaternityDelivery $delivery)
    {
        $this->checkPermission('maternity.edit');

        $maternities   = Maternity::with('patient')->orderBy('maternity_number')->get();
        $doctors       = $this->getDoctors();
        $midwives      = $this->getMidwives();
        $admissions    = Admission::with('patient')->whereNotIn('status', ['discharged'])->get();
        $deliveryTypes = $this->getDeliveryTypes();

        return view('maternity.deliveries.edit', compact('delivery', 'maternities', 'doctors', 'midwives', 'admissions', 'deliveryTypes'));
    }

    public function deliveriesUpdate(Request $request, MaternityDelivery $delivery)
    {
        $this->checkPermission('maternity.edit');

        $request->validate([
            'labour_start_time'     => 'nullable|date',
            'delivery_date'         => 'required|date',
            'delivery_type'         => 'required|string|max:100',
            'attending_doctor_id'   => 'nullable|exists:staff,id',
            'attending_midwife_id'  => 'nullable|exists:staff,id',
            'anesthetist_id'        => 'nullable|exists:staff,id',
            'episiotomy'            => 'nullable|boolean',
            'episiotomy_repair_status' => $request->boolean('episiotomy') ? 'required|in:Repair,Non-repair' : 'nullable',
            'perineal_tear'         => 'nullable|string|max:50',
            'blood_loss_ml'         => 'nullable|numeric|min:0',
            'placenta_delivery_mode'=> 'nullable|string|max:50',
            'placenta_complete'     => 'nullable|boolean',
            'complications'         => 'nullable|string',
            'notes'                 => 'nullable|string',
            'delivery_status'       => 'required|in:successful,complicated,referred',
            'charges'               => 'nullable|numeric|min:0',
        ]);

        $delivery->update([
            'admission_id'          => $request->admission_id ?: null,
            'labour_start_time'     => $request->labour_start_time ?: null,
            'delivery_date'         => $request->delivery_date,
            'delivery_type'         => $request->delivery_type,
            'attending_doctor_id'   => $request->attending_doctor_id ?: null,
            'attending_midwife_id'  => $request->attending_midwife_id ?: null,
            'anesthetist_id'        => $request->anesthetist_id ?: null,
            'episiotomy'            => $request->boolean('episiotomy'),
            'episiotomy_repair_status' => $request->boolean('episiotomy') ? ($request->episiotomy_repair_status ?: null) : null,
            'perineal_tear'         => $request->perineal_tear ?? 'None',
            'blood_loss_ml'         => $request->blood_loss_ml ?: null,
            'placenta_delivery_mode'=> $request->placenta_delivery_mode ?? 'Spontaneous',
            'placenta_complete'     => $request->has('placenta_complete') ? $request->boolean('placenta_complete') : true,
            'complications'         => $request->complications ?: null,
            'notes'                 => $request->notes ?: null,
            'delivery_status'       => $request->delivery_status,
            'charges'               => $request->charges ?? 0,
        ]);

        return redirect()->route('maternity.deliveries.show', $delivery->id)
            ->with('success', 'Delivery record updated successfully.');
    }

    public function deliveriesDestroy(MaternityDelivery $delivery)
    {
        $this->checkPermission('maternity.delete');

        if ($delivery->newborns()->count() > 0) {
            return back()->with('error', 'Cannot delete this delivery. Newborn records are linked. Delete newborns first.');
        }
        if ($delivery->bill_id) {
            return back()->with('error', 'Cannot delete this delivery. It is linked to a bill.');
        }

        $number      = $delivery->delivery_number;
        $maternityId = $delivery->maternity_id;
        $delivery->delete();

        return redirect()->route('maternity.mothers.show', $maternityId)
            ->with('success', "Delivery record {$number} deleted.");
    }

    // ─────────────────────── NEWBORN RECORDS ─────────────────────────────

    public function newbornsIndex(Request $request)
    {
        $this->checkPermission('maternity.newborn');

        $query = MaternityNewborn::with(['delivery', 'mother', 'patient'])
            ->orderBy('birth_date_time', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('newborn_number', 'like', "%$search%")
                  ->orWhere('baby_name', 'like', "%$search%")
                  ->orWhereHas('mother', fn($p) => $p->where(DB::raw("CONCAT(first_name,' ',last_name)"), 'like', "%$search%"));
            });
        }
        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }
        if ($request->filled('health_status')) {
            $query->where('health_status', $request->health_status);
        }

        $newborns = $query->paginate(20)->withQueryString();

        return view('maternity.newborns.index', compact('newborns'));
    }

    public function newbornsCreate(Request $request)
    {
        $this->checkPermission('maternity.newborn');

        $deliveries = MaternityDelivery::with(['maternity.patient', 'patient'])
            ->orderBy('delivery_date', 'desc')->get();
        $selectedDelivery = $request->filled('delivery_id')
            ? MaternityDelivery::with(['maternity.patient', 'patient'])->find($request->delivery_id) : null;

        return view('maternity.newborns.create', compact('deliveries', 'selectedDelivery'));
    }

    public function newbornsStore(Request $request)
    {
        $this->checkPermission('maternity.newborn');

        $request->validate([
            'delivery_id' => 'required|exists:maternity_deliveries,id',
        ]);

        $delivery  = MaternityDelivery::findOrFail($request->delivery_id);
        $maternity = $delivery->maternity;

        $rawBabies = $request->input('babies');
        if (!is_array($rawBabies) || empty($rawBabies)) {
            // Flat request support
            $rawBabies = [
                [
                    'baby_name'                => $request->baby_name,
                    'birth_order'              => $request->birth_order ?: 1,
                    'birth_condition'          => $request->birth_condition ?: 'Alive — Healthy',
                    'birth_condition_other'    => $request->birth_condition_other,
                    'gender'                   => $request->gender,
                    'birth_date_time'          => $request->birth_date_time,
                    'birth_weight_kg'          => $request->birth_weight_kg,
                    'birth_length_cm'          => $request->birth_length_cm,
                    'head_circumference_cm'    => $request->head_circumference_cm,
                    'apgar_score_1min'         => $request->apgar_score_1min,
                    'apgar_score_5min'         => $request->apgar_score_5min,
                    'apgar_score_10min'        => $request->apgar_score_10min,
                    'gestational_age_at_birth' => $request->gestational_age_at_birth,
                    'cry_status'               => $request->cry_status,
                    'resuscitation_done'       => $request->boolean('resuscitation_done'),
                    'birth_defects'            => $request->birth_defects,
                    'vaccines_given'           => $request->vaccines_given,
                    'clinical_notes'           => $request->clinical_notes,
                    'health_status'            => $request->health_status ?: 'healthy',
                    'create_patient'           => $request->boolean('create_patient'),
                ]
            ];
        }

        // Validate babies
        $orders = [];
        foreach ($rawBabies as $idx => $b) {
            $order = (int) ($b['birth_order'] ?? ($idx + 1));
            $orders[] = $order;

            $cond = $b['birth_condition'] ?? 'Alive — Healthy';
            if (($cond === 'Other / Specify' || $cond === 'Other') && empty(trim($b['birth_condition_other'] ?? ''))) {
                return back()->withInput()->withErrors(["Baby #" . ($idx + 1) . ": Please specify the birth condition."]);
            }
            if (empty($b['gender']) || !in_array($b['gender'], ['male', 'female', 'other'])) {
                return back()->withInput()->withErrors(["Baby #" . ($idx + 1) . ": Gender is required and must be male, female, or other."]);
            }
            if (empty($b['birth_date_time'])) {
                return back()->withInput()->withErrors(["Baby #" . ($idx + 1) . ": Birth date and time is required."]);
            }
        }

        // 1. Duplicate birth-order prevention within submitted set
        if (count($orders) !== count(array_unique($orders))) {
            return back()->withInput()->withErrors(['Duplicate birth order specified. Each baby must have a unique birth order.']);
        }

        // 2. Duplicate birth-order prevention against existing delivery newborns
        $existingOrders = MaternityNewborn::where('delivery_id', $delivery->id)
            ->whereIn('birth_order', $orders)
            ->pluck('birth_order')
            ->toArray();
        if (!empty($existingOrders)) {
            return back()->withInput()->withErrors([
                'Birth order(s) ' . implode(', ', $existingOrders) . ' already registered for this delivery.'
            ]);
        }

        $createdNewborns = [];
        $createdPatientCount = 0;

        DB::transaction(function () use ($delivery, $maternity, $rawBabies, &$createdNewborns, &$createdPatientCount) {
            foreach ($rawBabies as $idx => $b) {
                $cond = $b['birth_condition'] ?? 'Alive — Healthy';
                $isStillborn = (
                    $cond === 'Stillborn — Born Without Signs of Life' ||
                    stripos($cond, 'Stillborn') !== false ||
                    stripos($cond, 'Stillbirth') !== false
                );

                $healthStatus = $isStillborn ? 'deceased' : ($b['health_status'] ?? 'healthy');
                $createPatient = !$isStillborn && !empty($b['create_patient']);

                $newPatientId = null;
                if ($createPatient) {
                    $newPatient = Patient::create([
                        'first_name'      => !empty($b['baby_name']) ? $b['baby_name'] : ('Baby ' . ($idx + 1)),
                        'last_name'       => $maternity->patient->last_name ?? 'Unknown',
                        'gender'          => $b['gender'],
                        'dob'             => Carbon::parse($b['birth_date_time'])->toDateString(),
                        'medical_history' => 'Newborn. Mother: ' . ($maternity->patient->full_name ?? 'N/A') . '. Delivery: ' . $delivery->delivery_number,
                    ]);
                    $newPatientId = $newPatient->id;
                    $createdPatientCount++;
                }

                $newborn = MaternityNewborn::create([
                    'newborn_number'           => MaternityNewborn::generateNewbornNumber(),
                    'delivery_id'              => $delivery->id,
                    'maternity_id'             => $maternity->id,
                    'mother_id'                => $maternity->patient_id,
                    'patient_id'               => $newPatientId,
                    'baby_name'                => !empty($b['baby_name']) ? $b['baby_name'] : null,
                    'birth_order'              => (int) ($b['birth_order'] ?? ($idx + 1)),
                    'birth_condition'          => $cond,
                    'birth_condition_other'    => ($cond === 'Other / Specify' || $cond === 'Other') ? ($b['birth_condition_other'] ?? null) : null,
                    'gender'                   => $b['gender'],
                    'birth_date_time'          => $b['birth_date_time'],
                    'birth_weight_kg'          => !empty($b['birth_weight_kg']) ? $b['birth_weight_kg'] : null,
                    'birth_length_cm'          => !empty($b['birth_length_cm']) ? $b['birth_length_cm'] : null,
                    'head_circumference_cm'    => !empty($b['head_circumference_cm']) ? $b['head_circumference_cm'] : null,
                    'apgar_score_1min'         => isset($b['apgar_score_1min']) && $b['apgar_score_1min'] !== '' ? (int)$b['apgar_score_1min'] : null,
                    'apgar_score_5min'         => isset($b['apgar_score_5min']) && $b['apgar_score_5min'] !== '' ? (int)$b['apgar_score_5min'] : null,
                    'apgar_score_10min'        => isset($b['apgar_score_10min']) && $b['apgar_score_10min'] !== '' ? (int)$b['apgar_score_10min'] : null,
                    'gestational_age_at_birth' => !empty($b['gestational_age_at_birth']) ? $b['gestational_age_at_birth'] : null,
                    'cry_status'               => !empty($b['cry_status']) ? $b['cry_status'] : ($isStillborn ? 'No Cry / Apneic' : 'Immediate Vigorous'),
                    'resuscitation_done'       => !empty($b['resuscitation_done']),
                    'birth_defects'            => !empty($b['birth_defects']) ? $b['birth_defects'] : null,
                    'vaccines_given'           => !empty($b['vaccines_given']) ? $b['vaccines_given'] : null,
                    'clinical_notes'           => !empty($b['clinical_notes']) ? $b['clinical_notes'] : null,
                    'health_status'            => $healthStatus,
                    'created_by'               => Auth::id(),
                ]);

                $createdNewborns[] = $newborn;
            }
        });

        $count = count($createdNewborns);
        $msg = "Registered {$count} newborn(s) successfully.";
        if ($createdPatientCount > 0) {
            $msg .= " Created {$createdPatientCount} patient profile(s).";
        }

        if ($count === 1) {
            return redirect()->route('maternity.newborns.show', $createdNewborns[0]->id)->with('success', $msg);
        }

        return redirect()->route('maternity.deliveries.show', $delivery->id)->with('success', $msg);
    }

    public function newbornsShow(MaternityNewborn $newborn)
    {
        $this->checkPermission('maternity.newborn');
        $newborn->load(['delivery.maternity', 'mother', 'patient', 'creator']);
        return view('maternity.newborns.show', compact('newborn'));
    }

    public function newbornsEdit(MaternityNewborn $newborn)
    {
        $this->checkPermission('maternity.edit');
        return view('maternity.newborns.edit', compact('newborn'));
    }

    public function newbornsUpdate(Request $request, MaternityNewborn $newborn)
    {
        $this->checkPermission('maternity.edit');

        $request->validate([
            'baby_name'                => 'nullable|string|max:255',
            'birth_order'              => 'nullable|integer|min:1|max:9',
            'birth_condition'          => 'nullable|string|max:100',
            'birth_condition_other'    => 'nullable|string|max:255',
            'gender'                   => 'required|in:male,female,other',
            'birth_date_time'          => 'required|date',
            'birth_weight_kg'          => 'nullable|numeric|min:0|max:10',
            'birth_length_cm'          => 'nullable|numeric|min:0|max:70',
            'head_circumference_cm'    => 'nullable|numeric|min:0|max:50',
            'apgar_score_1min'         => 'nullable|integer|min:0|max:10',
            'apgar_score_5min'         => 'nullable|integer|min:0|max:10',
            'apgar_score_10min'        => 'nullable|integer|min:0|max:10',
            'gestational_age_at_birth' => 'nullable|numeric',
            'cry_status'               => 'nullable|string|max:50',
            'resuscitation_done'       => 'nullable|boolean',
            'birth_defects'            => 'nullable|string',
            'vaccines_given'           => 'nullable|string|max:255',
            'clinical_notes'           => 'nullable|string',
            'health_status'            => 'required|in:healthy,in_nicu,under_observation,critical,deceased',
        ]);

        $cond = $request->birth_condition ?: 'Alive — Healthy';
        if (($cond === 'Other / Specify' || $cond === 'Other') && empty(trim($request->birth_condition_other ?? ''))) {
            return back()->withInput()->withErrors(['birth_condition_other' => 'Please specify the birth condition.']);
        }

        $newOrder = $request->birth_order ? (int) $request->birth_order : 1;
        if ($newOrder !== (int)$newborn->birth_order) {
            $orderExists = MaternityNewborn::where('delivery_id', $newborn->delivery_id)
                ->where('id', '!=', $newborn->id)
                ->where('birth_order', $newOrder)
                ->exists();
            if ($orderExists) {
                return back()->withInput()->withErrors(['birth_order' => "Birth order {$newOrder} is already assigned to another newborn for this delivery."]);
            }
        }

        $isStillborn = (
            $cond === 'Stillborn — Born Without Signs of Life' ||
            stripos($cond, 'Stillborn') !== false ||
            stripos($cond, 'Stillbirth') !== false
        );

        $healthStatus = $isStillborn ? 'deceased' : $request->health_status;

        $newborn->update([
            'baby_name'                => $request->baby_name ?: null,
            'birth_order'              => $newOrder,
            'birth_condition'          => $cond,
            'birth_condition_other'    => ($cond === 'Other / Specify' || $cond === 'Other') ? ($request->birth_condition_other ?: null) : null,
            'gender'                   => $request->gender,
            'birth_date_time'          => $request->birth_date_time,
            'birth_weight_kg'          => $request->birth_weight_kg ?: null,
            'birth_length_cm'          => $request->birth_length_cm ?: null,
            'head_circumference_cm'    => $request->head_circumference_cm ?: null,
            'apgar_score_1min'         => $request->apgar_score_1min ?: null,
            'apgar_score_5min'         => $request->apgar_score_5min ?: null,
            'apgar_score_10min'        => $request->apgar_score_10min ?: null,
            'gestational_age_at_birth' => $request->gestational_age_at_birth ?: null,
            'cry_status'               => $request->cry_status ?? ($isStillborn ? 'No Cry / Apneic' : 'Immediate Vigorous'),
            'resuscitation_done'       => $request->boolean('resuscitation_done'),
            'birth_defects'            => $request->birth_defects ?: null,
            'vaccines_given'           => $request->vaccines_given ?: null,
            'clinical_notes'           => $request->clinical_notes ?: null,
            'health_status'            => $healthStatus,
        ]);

        return redirect()->route('maternity.newborns.show', $newborn->id)
            ->with('success', 'Newborn record updated successfully.');
    }

    public function newbornsDestroy(MaternityNewborn $newborn)
    {
        $this->checkPermission('maternity.delete');

        $number     = $newborn->newborn_number;
        $deliveryId = $newborn->delivery_id;
        $newborn->delete();

        return redirect()->route('maternity.deliveries.show', $deliveryId)
            ->with('success', "Newborn record {$number} deleted.");
    }

    // ─────────────────────── REPORTS ──────────────────────────────────────

    public function reports(Request $request)
    {
        $this->checkPermission('maternity.reports');

        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->get('date_to', now()->endOfMonth()->toDateString());

        $maternities = Maternity::with(['patient', 'attendingDoctor'])
            ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->orderBy('created_at', 'desc')->get();

        $ancVisits = MaternityAncVisit::with(['maternity', 'patient', 'staff'])
            ->when($dateFrom, fn($q) => $q->whereDate('visit_date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('visit_date', '<=', $dateTo))
            ->orderBy('visit_date', 'desc')->get();

        $deliveries = MaternityDelivery::with(['maternity', 'patient', 'attendingMidwife'])
            ->when($dateFrom, fn($q) => $q->whereDate('delivery_date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('delivery_date', '<=', $dateTo))
            ->orderBy('delivery_date', 'desc')->get();

        $newborns = MaternityNewborn::with(['mother', 'delivery'])
            ->when($dateFrom, fn($q) => $q->whereDate('birth_date_time', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('birth_date_time', '<=', $dateTo))
            ->orderBy('birth_date_time', 'desc')->get();

        $deliverySummary = [];
        foreach ($this->getDeliveryTypes() as $type) {
            $deliverySummary[$type] = $deliveries->where('delivery_type', $type)->count();
        }

        return view('maternity.reports', compact(
            'maternities', 'ancVisits', 'deliveries', 'newborns',
            'dateFrom', 'dateTo', 'deliverySummary'
        ));
    }

    // ─────────────────────────── PARTOGRAPH ─────────────────────────────

    public function partographIndex(Request $request)
    {
        $this->checkPermission('maternity.view');

        $query = MaternityPartograph::with(['patient', 'maternity', 'doctor', 'midwife', 'latestObservation'])
            ->latest('start_time');

        if ($request->filled('patient_id')) {
            $query->where('patient_id', $request->patient_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('start_time', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('start_time', '<=', $request->date_to);
        }

        $partographs = $query->paginate(15)->withQueryString();
        $patients = Patient::orderBy('first_name')->get();
        $doctors = $this->getDoctors();
        $filters = $request->all();

        return view('maternity.partograph.index', compact('partographs', 'patients', 'doctors', 'filters'));
    }

    public function partographCreate(Request $request)
    {
        $this->checkPermission('maternity.create');

        $selectedPatientId = $request->get('patient_id');
        $selectedMaternityId = $request->get('maternity_id');

        $patients = Patient::where('gender', 'female')
            ->orWhereHas('maternities')
            ->orderBy('first_name')
            ->get();
        if ($patients->isEmpty()) {
            $patients = Patient::orderBy('first_name')->get();
        }

        $activeMaternities = Maternity::with('patient')
            ->where('status', 'active')
            ->latest()
            ->get();

        $doctors = $this->getDoctors();
        $midwives = $this->getMidwives();

        return view('maternity.partograph.create', compact(
            'patients', 'activeMaternities', 'doctors', 'midwives',
            'selectedPatientId', 'selectedMaternityId'
        ));
    }

    public function partographStore(Request $request)
    {
        $this->checkPermission('maternity.create');

        $validated = $request->validate([
            'patient_id'                => 'required|exists:patients,id',
            'maternity_id'              => 'nullable|exists:maternities,id',
            'admission_id'              => 'nullable|exists:admissions,id',
            'doctor_id'                 => 'nullable|exists:staff,id',
            'midwife_id'                => 'nullable|exists:staff,id',
            'start_time'                => 'required|date',
            'rupture_of_membranes_time' => 'nullable|date',
            'initial_cervix_dilation'   => 'nullable|numeric|min:0|max:10',
            'status'                    => 'nullable|in:in_progress,completed,delivered,emergency_cesarean,transferred,cancelled',
            'clinical_notes'            => 'nullable|string',
            'fetal_heart_rate'          => 'nullable|integer|min:50|max:250',
            'cervix_dilation'           => 'nullable|numeric|min:0|max:10',
            'fetal_head_descent'        => 'nullable|integer|min:0|max:5',
            'contractions_count'        => 'nullable|integer|min:0|max:10',
            'contractions_duration'     => 'nullable|in:mild,moderate,strong',
            'pulse'                     => 'nullable|integer|min:30|max:200',
            'systolic_bp'               => 'nullable|integer|min:50|max:300',
            'diastolic_bp'              => 'nullable|integer|min:30|max:200',
            'temperature'               => 'nullable|numeric|min:30|max:45',
            'amniotic_fluid'            => 'nullable|string|max:20',
            'moulding'                  => 'nullable|string|max:20',
        ]);

        $partograph = MaternityPartograph::create([
            'partograph_number'         => MaternityPartograph::generatePartographNumber(),
            'patient_id'                => $validated['patient_id'],
            'maternity_id'              => $validated['maternity_id'] ?? null,
            'admission_id'              => $validated['admission_id'] ?? null,
            'doctor_id'                 => $validated['doctor_id'] ?? null,
            'midwife_id'                => $validated['midwife_id'] ?? null,
            'start_time'                => $validated['start_time'],
            'rupture_of_membranes_time' => $validated['rupture_of_membranes_time'] ?? null,
            'initial_cervix_dilation'   => $validated['initial_cervix_dilation'] ?? ($validated['cervix_dilation'] ?? 4.0),
            'status'                    => $validated['status'] ?? 'in_progress',
            'clinical_notes'            => $validated['clinical_notes'] ?? null,
            'created_by'                => Auth::id(),
        ]);

        if ($request->filled('fetal_heart_rate') || $request->filled('cervix_dilation') || $request->filled('pulse') || $request->filled('systolic_bp')) {
            MaternityPartographObservation::create([
                'partograph_id'         => $partograph->id,
                'recorded_at'           => $validated['start_time'],
                'fetal_heart_rate'      => $request->fetal_heart_rate,
                'amniotic_fluid'        => $request->amniotic_fluid,
                'moulding'              => $request->moulding,
                'cervix_dilation'       => $request->cervix_dilation ?? $partograph->initial_cervix_dilation,
                'fetal_head_descent'    => $request->fetal_head_descent,
                'contractions_count'    => $request->contractions_count,
                'contractions_duration' => $request->contractions_duration,
                'pulse'                 => $request->pulse,
                'systolic_bp'           => $request->systolic_bp,
                'diastolic_bp'          => $request->diastolic_bp,
                'temperature'           => $request->temperature,
                'urine_protein'         => $request->urine_protein,
                'urine_glucose'         => $request->urine_glucose,
                'recorded_by'           => $validated['midwife_id'] ?? ($validated['doctor_id'] ?? null),
            ]);
        }

        return redirect()->route('maternity.partograph.show', $partograph->id)
            ->with('success', "Partograph {$partograph->partograph_number} created successfully.");
    }

    public function partographShow(MaternityPartograph $partograph)
    {
        $this->checkPermission('maternity.view');

        $partograph->load([
            'patient',
            'maternity',
            'doctor',
            'midwife',
            'creator',
            'admission.ward',
            'admission.bed',
            'observations.recordedBy',
        ]);

        $observations = $partograph->observations()->orderBy('recorded_at', 'asc')->get();
        $doctors = $this->getDoctors();
        $midwives = $this->getMidwives();

        return view('maternity.partograph.show', compact(
            'partograph', 'observations', 'doctors', 'midwives'
        ));
    }

    public function partographEdit(MaternityPartograph $partograph)
    {
        $this->checkPermission('maternity.edit');

        $partograph->load(['patient', 'maternity', 'doctor', 'midwife']);
        $doctors = $this->getDoctors();
        $midwives = $this->getMidwives();

        return view('maternity.partograph.edit', compact('partograph', 'doctors', 'midwives'));
    }

    public function partographUpdate(Request $request, MaternityPartograph $partograph)
    {
        $this->checkPermission('maternity.edit');

        $validated = $request->validate([
            'doctor_id'                 => 'nullable|exists:staff,id',
            'midwife_id'                => 'nullable|exists:staff,id',
            'start_time'                => 'required|date',
            'rupture_of_membranes_time' => 'nullable|date',
            'initial_cervix_dilation'   => 'nullable|numeric|min:0|max:10',
            'status'                    => 'required|in:in_progress,completed,delivered,emergency_cesarean,transferred,cancelled',
            'clinical_notes'            => 'nullable|string',
        ]);

        $partograph->update($validated);

        return redirect()->route('maternity.partograph.show', $partograph->id)
            ->with('success', "Partograph {$partograph->partograph_number} updated successfully.");
    }

    public function partographDestroy(MaternityPartograph $partograph)
    {
        $this->checkPermission('maternity.delete');

        $number = $partograph->partograph_number;
        $partograph->delete();

        return redirect()->route('maternity.partograph.index')
            ->with('success', "Partograph {$number} deleted successfully.");
    }

    public function partographObservationStore(Request $request, MaternityPartograph $partograph)
    {
        $this->checkPermission('maternity.edit');

        $validated = $request->validate([
            'recorded_at'                    => 'required|date',
            'fetal_heart_rate'               => 'nullable|integer|min:50|max:250',
            'amniotic_fluid'                 => 'nullable|string|max:20',
            'moulding'                       => 'nullable|string|max:20',
            'cervix_dilation'                => 'nullable|numeric|min:0|max:10',
            'fetal_head_descent'             => 'nullable|integer|min:0|max:5',
            'contractions_count'             => 'nullable|integer|min:0|max:10',
            'contractions_duration'          => 'nullable|in:mild,moderate,strong',
            'contractions_intensity_seconds' => 'nullable|integer|min:0|max:180',
            'pulse'                          => 'nullable|integer|min:30|max:200',
            'systolic_bp'                    => 'nullable|integer|min:50|max:300',
            'diastolic_bp'                   => 'nullable|integer|min:30|max:200',
            'temperature'                    => 'nullable|numeric|min:30|max:45',
            'urine_protein'                  => 'nullable|string|max:20',
            'urine_glucose'                  => 'nullable|string|max:20',
            'urine_acetone'                  => 'nullable|string|max:20',
            'urine_volume_ml'                => 'nullable|integer|min:0|max:2000',
            'oxytocin_units'                 => 'nullable|numeric|min:0|max:100',
            'oxytocin_drops_per_min'         => 'nullable|integer|min:0|max:120',
            'iv_fluids'                      => 'nullable|string|max:255',
            'drugs_given'                    => 'nullable|string',
            'remarks'                        => 'nullable|string',
            'recorded_by'                    => 'nullable|exists:staff,id',
        ]);

        $validated['partograph_id'] = $partograph->id;
        $obs = MaternityPartographObservation::create($validated);

        if (isset($validated['cervix_dilation']) && (float)$validated['cervix_dilation'] >= 10.0 && $partograph->status === 'in_progress') {
            $partograph->update(['status' => 'delivered']);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'observation' => $obs]);
        }

        return redirect()->route('maternity.partograph.show', $partograph->id)
            ->with('success', 'Observation recorded successfully.');
    }

    public function partographObservationDestroy(MaternityPartograph $partograph, MaternityPartographObservation $observation)
    {
        $this->checkPermission('maternity.edit');

        if ($observation->partograph_id !== $partograph->id) {
            abort(404);
        }

        $observation->delete();

        return redirect()->route('maternity.partograph.show', $partograph->id)
            ->with('success', 'Observation removed successfully.');
    }

    // ─────────────────────── PRIVATE HELPERS ──────────────────────────────

    private function getDoctors()
    {
        return Staff::with('user')
            ->where(function ($q) {
                $q->whereIn('designation', ['Doctor', 'Consultant', 'Specialist', 'Obstetrician', 'Gynaecologist', 'Surgeon'])
                  ->orWhereHas('user', fn($u) => $u->where('role', 'doctor'));
            })->orderBy('first_name')->get();
    }

    private function getMidwives()
    {
        return Staff::with('user')
            ->where(function ($q) {
                $q->whereIn('designation', ['Midwife', 'Nurse', 'Staff Nurse', 'Head Nurse', 'Community Health Worker'])
                  ->orWhereHas('user', fn($u) => $u->whereIn('role', ['nurse', 'midwife']));
            })->orderBy('first_name')->get();
    }

    private function getDeliveryTypes(): array
    {
        return [
            'Normal Vaginal Delivery',
            'Caesarean Section',
            'Assisted Delivery (Vacuum/Forceps)',
            'Breech Delivery',
            'Other',
        ];
    }
}

