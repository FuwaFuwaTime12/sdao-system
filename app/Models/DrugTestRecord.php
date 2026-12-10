<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DrugTestRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'scheduled_date',
        'status',
        'test_date',
        'result',
        'substance_flagged',
        'recorded_by',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'test_date' => 'date',
        'status' => 'string',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function intervention()
    {
        return $this->hasOne(Intervention::class, 'drug_test_id');
    }
}
