<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Locker extends Model
{
    use HasFactory;

    protected $fillable = [
        'locker_number',
        'location',
        'floor',
        'status',
        'student_id',
        'assigned_at',
        'contract_file_path',
        'contract_file_name',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    public static function floorDefinitions(): array
    {
        return [
            '1st Floor' => [
                'floor' => '1st Floor',
                'set' => 'Set A',
                'wing' => 'Main Hallway',
                'location' => 'Campus Building - 1st Floor, Set A',
            ],
            '2nd Floor' => [
                'floor' => '2nd Floor',
                'set' => 'Set B',
                'wing' => 'Academic Wing',
                'location' => 'Campus Building - 2nd Floor, Set B',
            ],
            '5th Floor' => [
                'floor' => '5th Floor',
                'set' => 'Set C',
                'wing' => 'Upper Wing',
                'location' => 'Campus Building - 5th Floor, Set C',
            ],
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function hasContract(): bool
    {
        return ! empty($this->contract_file_path);
    }

    public function isContractImage(): bool
    {
        $source = (string) ($this->contract_file_name ?: $this->contract_file_path);
        $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    public function getFloorSetLabelAttribute(): string
    {
        $defs = self::floorDefinitions();
        if ($this->floor && isset($defs[$this->floor])) {
            return $this->floor . ' • ' . $defs[$this->floor]['set'];
        }

        return $this->floor ?: 'Campus Building';
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeOccupied($query)
    {
        return $query->where('status', 'occupied');
    }
}
