<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'uaeb_scholar_id',
        'semester',
        'academic_year',
        'gpa',
        'academic_standing',
    ];

    public function getStandingAttribute()
    {
        return $this->academic_standing;
    }

    public function uaebScholar()
    {
        return $this->belongsTo(UaebScholar::class);
    }
}
