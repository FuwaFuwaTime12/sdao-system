<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScholarshipApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'scholarship_type',
        'semester',
        'academic_year',
        'status',
        'eligibility_verified',
        'eligibility_status',
        'eligibility_notes',
        'remarks',
        'processed_by',
        'decided_at',
    ];

    protected $casts = [
        'status' => 'string',
        'eligibility_verified' => 'boolean',
        'eligibility_status' => 'string',
        'decided_at' => 'datetime',
    ];

    public function getTypeLabelAttribute(): string
    {
        return in_array($this->scholarship_type, ['INR', 'Iskolar_ni_Rizal'], true)
            ? 'Iskolar ni Rizal (INR)'
            : (string) $this->scholarship_type;
    }

    public function getEligibilityLabelAttribute(): string
    {
        return match ($this->eligibility_status) {
            'eligible' => 'Eligible',
            'incomplete' => 'Incomplete',
            'ineligible' => 'Ineligible',
            default => 'Pending Check',
        };
    }

    public function getTurnaroundTimeAttribute(): ?string
    {
        if (!$this->decided_at || !$this->created_at) {
            return null;
        }
        return $this->created_at->diffForHumans($this->decided_at, [
            'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
            'parts' => 2,
        ]);
    }

    public function getTurnaroundHoursAttribute(): ?float
    {
        if (!$this->decided_at || !$this->created_at) {
            return null;
        }
        return round($this->created_at->diffInMinutes($this->decided_at) / 60, 1);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
