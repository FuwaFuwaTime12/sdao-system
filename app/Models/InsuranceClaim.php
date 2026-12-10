<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsuranceClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'incident_description',
        'incident_date',
        'status',
        'remarks',
        'processed_by',
        'decided_at',
    ];

    protected $casts = [
        'incident_date' => 'date',
        'decided_at' => 'datetime',
    ];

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

    public function getDescriptionAttribute()
    {
        return $this->incident_description;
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
