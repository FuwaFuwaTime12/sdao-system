<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intervention extends Model
{
    use HasFactory;

    protected $fillable = [
        'drug_test_id',
        'student_id',
        'intervention_start_date',
        'intervention_end_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'intervention_start_date' => 'date',
        'intervention_end_date' => 'date',
    ];

    public function drugTestRecord()
    {
        return $this->belongsTo(DrugTestRecord::class, 'drug_test_id');
    }

    public function drugTest()
    {
        return $this->belongsTo(DrugTestRecord::class, 'drug_test_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function activities()
    {
        return $this->hasMany(InterventionActivity::class)
            ->orderByDesc('activity_date')
            ->orderByDesc('id');
    }

    public function getStartDateAttribute()
    {
        return $this->intervention_start_date;
    }

    public function getEndDateAttribute()
    {
        return $this->intervention_end_date;
    }
}
