<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UaebParticipation extends Model
{
    use HasFactory;

    protected $fillable = [
        'uaeb_scholar_id',
        'activity_name',
        'activity_date',
        'hours_rendered',
    ];

    public function getHoursAttribute()
    {
        return $this->hours_rendered;
    }

    public function uaebScholar()
    {
        return $this->belongsTo(UaebScholar::class);
    }
}
