<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_number',
        'first_name',
        'last_name',
        'email',
        'program',
        'year_level',
    ];

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function getNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function getInitialsAttribute(): string
    {
        $first = mb_substr(trim((string) $this->first_name), 0, 1);
        $last = mb_substr(trim((string) $this->last_name), 0, 1);

        return mb_strtoupper($first . $last) ?: 'ST';
    }

    public function enrollmentDocuments()
    {
        return $this->hasMany(EnrollmentDocument::class);
    }

    public function documents()
    {
        return $this->hasMany(EnrollmentDocument::class);
    }

    /**
     * Find an archived enrollment document matching any form_type spelling variant.
     */
    public function getDocument(string $type): ?EnrollmentDocument
    {
        $canonical = EnrollmentDocument::normalizeFormType($type);
        $target = $canonical
            ? strtolower(str_replace(['_', ' ', '-'], '', $canonical))
            : strtolower(str_replace(['_', ' ', '-'], '', $type));

        return $this->enrollmentDocuments->first(function (EnrollmentDocument $doc) use ($target) {
            return strtolower(str_replace(['_', ' ', '-'], '', $doc->form_type)) === $target;
        });
    }

    public function hasDocument($type)
    {
        return $this->getDocument((string) $type) !== null;
    }

    public function locker()
    {
        return $this->hasOne(Locker::class, 'student_id');
    }

    public function scholarshipApplications()
    {
        return $this->hasMany(ScholarshipApplication::class);
    }

    public function insuranceClaims()
    {
        return $this->hasMany(InsuranceClaim::class);
    }

    public function drugTestRecords()
    {
        return $this->hasMany(DrugTestRecord::class);
    }
}
