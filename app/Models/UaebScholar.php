<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UaebScholar extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'scholarship_category',
        'year_granted',
        'status',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function getCategoryAttribute()
    {
        return $this->scholarship_category;
    }

    public function academicRecords()
    {
        return $this->hasMany(AcademicRecord::class);
    }

    public function participations()
    {
        return $this->hasMany(UaebParticipation::class);
    }

    public function participationRecords()
    {
        return $this->hasMany(UaebParticipation::class);
    }
}
