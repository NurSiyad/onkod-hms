<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    use HasFactory;

    protected static function booted()
    {
        static::addGlobalScope('exclude_root_admin', function ($builder) {
            $builder->where(function ($query) {
                $query->whereNull('user_id')
                      ->orWhereHas('user', function ($q) {
                          $q->where('role', '!=', 'root_admin');
                      });
            });
        });
    }

    protected $table = 'staff';

    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'email', 'phone',
        'designation', 'department_id', 'specialization', 'experience_years',
        'has_system_access', 'status',
        // HRM fields
        'photo', 'address', 'emergency_contact_name', 'emergency_contact_phone',
        'basic_salary', 'joining_date', 'employment_type', 'shift_id',
        'clock_in_time', 'clock_out_time', 'late_grace_period',
        'nssf_number', 'nhif_number',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'basic_salary' => 'decimal:2',
    ];

    // --- Working Schedule Accessors ---
    public function getScheduleClockInAttribute(): string
    {
        if ($this->shift && $this->shift->start_time) {
            return \Carbon\Carbon::parse($this->shift->start_time)->format('H:i');
        }
        if ($this->clock_in_time) {
            return \Carbon\Carbon::parse($this->clock_in_time)->format('H:i');
        }
        return '08:00';
    }

    public function getScheduleClockOutAttribute(): string
    {
        if ($this->shift && $this->shift->end_time) {
            return \Carbon\Carbon::parse($this->shift->end_time)->format('H:i');
        }
        if ($this->clock_out_time) {
            return \Carbon\Carbon::parse($this->clock_out_time)->format('H:i');
        }
        return '17:00';
    }

    public function getFormattedWorkingScheduleAttribute(): string
    {
        $in  = \Carbon\Carbon::parse($this->schedule_clock_in)->format('h:i A');
        $out = \Carbon\Carbon::parse($this->schedule_clock_out)->format('h:i A');
        return "{$in} - {$out}";
    }

    // --- OPD/IPD Relationships ---
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class, 'staff_id');
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class, 'staff_id');
    }

    public function admissionNotes()
    {
        return $this->hasMany(AdmissionNote::class, 'staff_id');
    }

    // --- HRM Relationships ---
    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    public function salaryAdvances()
    {
        return $this->hasMany(SalaryAdvance::class);
    }

    // --- Attendance Device Mappings ---
    public function deviceMappings()
    {
        return $this->hasMany(StaffDeviceMapping::class);
    }

    public function activeDeviceMappings()
    {
        return $this->hasMany(StaffDeviceMapping::class)->where('is_active', true);
    }

    // --- Accessors ---
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . ($this->last_name ?? ''));
    }

    public function getEmploymentTypeLabelAttribute(): string
    {
        return match($this->employment_type) {
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract'  => 'Contract',
            'intern'    => 'Intern',
            default     => ucfirst($this->employment_type ?? 'Full Time'),
        };
    }

    /**
     * Determines whether the staff member has any active clinical, financial, HRM,
     * biometric, or operational historical activity that prevents safe deletion.
     */
    public function hasHistoricalActivity(): bool
    {
        $sid = $this->id;

        // Clinical records
        if ($this->appointments()->exists()) return true;
        if ($this->prescriptions()->exists()) return true;
        if ($this->admissions()->exists()) return true;
        if ($this->admissionNotes()->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('lab_reports') && \Illuminate\Support\Facades\DB::table('lab_reports')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('radiology_requests') && \Illuminate\Support\Facades\DB::table('radiology_requests')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('emergency_cases') && \Illuminate\Support\Facades\DB::table('emergency_cases')->where('staff_id', $sid)->exists()) return true;

        // HRM, Attendance & Payroll
        if (\Illuminate\Support\Facades\Schema::hasTable('payrolls') && \Illuminate\Support\Facades\DB::table('payrolls')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('attendances') && \Illuminate\Support\Facades\DB::table('attendances')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('salary_advances') && \Illuminate\Support\Facades\DB::table('salary_advances')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('leave_requests') && \Illuminate\Support\Facades\DB::table('leave_requests')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('biometric_punch_logs') && \Illuminate\Support\Facades\DB::table('biometric_punch_logs')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('staff_device_mappings') && \Illuminate\Support\Facades\DB::table('staff_device_mappings')->where('staff_id', $sid)->exists()) return true;

        // Department & Assets
        if (\Illuminate\Support\Facades\Schema::hasTable('ambulance_drivers') && \Illuminate\Support\Facades\DB::table('ambulance_drivers')->where('staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_assets') && \Illuminate\Support\Facades\DB::table('fixed_assets')->where('assigned_staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_maintenances') && \Illuminate\Support\Facades\DB::table('fixed_asset_maintenances')->where('technician_staff_id', $sid)->exists()) return true;

        // Blood Bank
        if (\Illuminate\Support\Facades\Schema::hasTable('blood_donations') && \Illuminate\Support\Facades\DB::table('blood_donations')->where('collection_staff_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('blood_requests') && \Illuminate\Support\Facades\DB::table('blood_requests')->where('doctor_id', $sid)->exists()) return true;
        if (\Illuminate\Support\Facades\Schema::hasTable('blood_transfers') && \Illuminate\Support\Facades\DB::table('blood_transfers')->where('staff_id', $sid)->exists()) return true;

        // Maternity
        if (\Illuminate\Support\Facades\Schema::hasTable('maternities') && \Illuminate\Support\Facades\DB::table('maternities')->where(function($q) use ($sid) {
            $q->where('attending_doctor_id', $sid)->orWhere('attending_midwife_id', $sid);
        })->exists()) return true;

        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_anc_visits') && \Illuminate\Support\Facades\DB::table('maternity_anc_visits')->where(function($q) use ($sid) {
            $q->where('midwife_id', $sid)->orWhere('staff_id', $sid);
        })->exists()) return true;

        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_deliveries') && \Illuminate\Support\Facades\DB::table('maternity_deliveries')->where(function($q) use ($sid) {
            $q->where('anesthetist_id', $sid)->orWhere('attending_doctor_id', $sid)->orWhere('attending_midwife_id', $sid);
        })->exists()) return true;

        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_partographs') && \Illuminate\Support\Facades\DB::table('maternity_partographs')->where(function($q) use ($sid) {
            $q->where('doctor_id', $sid)->orWhere('midwife_id', $sid);
        })->exists()) return true;

        if (\Illuminate\Support\Facades\Schema::hasTable('maternity_partograph_observations') && \Illuminate\Support\Facades\DB::table('maternity_partograph_observations')->where('recorded_by', $sid)->exists()) return true;

        return false;
    }
}
