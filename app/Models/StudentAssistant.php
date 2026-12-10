<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentAssistant extends Model
{
    use HasFactory;

    public const OFFICES = [
        'Student Development & Activities Office (SDAO)',
        'Office of the Registrar',
        'Learning Resource Center (Library)',
        'Admissions Office',
        'Information Technology Services Office (ITSO)',
        'Accounting & Finance Office',
        'Guidance & Counseling Office',
        'College of Computing & Information Technologies',
    ];

    public const STATUSES = [
        'active',
        'inactive',
        'completed',
    ];

    protected $fillable = [
        'student_id',
        'assigned_office',
        'monthly_quota_hours',
        'term_quota_hours',
        'status',
        'start_date',
        'remarks',
    ];

    protected $casts = [
        'monthly_quota_hours' => 'float',
        'term_quota_hours' => 'float',
        'start_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function logs()
    {
        return $this->hasMany(StudentAssistantLog::class)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByDesc('id');
    }

    public function getTotalHoursRenderedAttribute(): float
    {
        if (array_key_exists('logs_sum_hours_rendered', $this->attributes)) {
            return round((float) ($this->attributes['logs_sum_hours_rendered'] ?? 0), 2);
        }

        if ($this->relationLoaded('logs')) {
            return round((float) $this->logs->sum('hours_rendered'), 2);
        }

        return round((float) $this->logs()->sum('hours_rendered'), 2);
    }

    public function getQuotaProgressPctAttribute(): int
    {
        $quota = (float) $this->term_quota_hours;
        if ($quota <= 0) {
            return 0;
        }

        return min(100, (int) round(($this->total_hours_rendered / $quota) * 100));
    }

    public function getRemainingHoursAttribute(): float
    {
        $quota = (float) $this->term_quota_hours;
        return max(0.0, round($quota - $this->total_hours_rendered, 2));
    }

    public function getCapacityBandAttribute(): string
    {
        $pct = $this->quota_progress_pct;

        if ($pct >= 100) {
            return 'Quota Met (100%+)';
        }
        if ($pct >= 75) {
            return 'Near Quota (75-99%)';
        }
        if ($pct >= 40) {
            return 'On Track (40-74%)';
        }

        return 'Low Utilization (<40%)';
    }
}
