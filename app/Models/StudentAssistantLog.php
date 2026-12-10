<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentAssistantLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_assistant_id',
        'month',
        'year',
        'hours_rendered',
        'dtr_reference',
        'dtr_file_path',
        'dtr_file_name',
        'office_coordinator',
        'remarks',
        'recorded_by',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'hours_rendered' => 'float',
    ];

    public function studentAssistant()
    {
        return $this->belongsTo(StudentAssistant::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getMonthNameAttribute(): string
    {
        if ($this->month < 1 || $this->month > 12) {
            return 'Month ' . $this->month;
        }

        return Carbon::createFromDate(null, $this->month, 1)->format('F');
    }

    public function getPeriodLabelAttribute(): string
    {
        return $this->month_name . ' ' . $this->year;
    }
}
