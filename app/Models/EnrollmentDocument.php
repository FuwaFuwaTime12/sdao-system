<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnrollmentDocument extends Model
{
    use HasFactory;

    public const FORM_TYPES = [
        'Drug_Testing_Waiver',
        'Photography_Consent',
        'Non_Fraternity_Contract',
    ];

    protected $fillable = [
        'student_id',
        'form_type',
        'file_path',
        'original_filename',
        'uploaded_by',
    ];

    /**
     * Metadata definitions for all mandatory enrollment compliance forms.
     */
    public static function formDefinitions(): array
    {
        return [
            'Drug_Testing_Waiver' => [
                'label' => 'Drug Testing Waiver',
                'short' => 'Drug Waiver',
                'code' => 'DTW-01',
                'description' => 'Mandatory student drug screening consent & waiver form.',
                'icon' => 'fa-file-medical',
                'tint' => 'blue',
                'bar_color' => '#2563eb',
            ],
            'Photography_Consent' => [
                'label' => 'Photography Consent',
                'short' => 'Photo Consent',
                'code' => 'PCF-02',
                'description' => 'NU Laguna campus event media & publication release form.',
                'icon' => 'fa-camera',
                'tint' => 'purple',
                'bar_color' => '#7c3aed',
            ],
            'Non_Fraternity_Contract' => [
                'label' => 'Non-Fraternity Contract',
                'short' => 'Non-Frat Contract',
                'code' => 'NFC-03',
                'description' => 'Signed anti-hazing & unrecognized organization undertaking.',
                'icon' => 'fa-file-signature',
                'tint' => 'amber',
                'bar_color' => '#d97706',
            ],
        ];
    }

    /**
     * Resolve case/separator variants to a canonical form_type enum value.
     */
    public static function normalizeFormType(string $type): ?string
    {
        $stripped = strtolower(str_replace(['_', ' ', '-'], '', trim($type)));
        $aliases = [
            'drugtestingwaiver' => 'Drug_Testing_Waiver',
            'drugwaiver' => 'Drug_Testing_Waiver',
            'photographyconsent' => 'Photography_Consent',
            'photoconsent' => 'Photography_Consent',
            'nonfraternitycontract' => 'Non_Fraternity_Contract',
            'nonfratcontract' => 'Non_Fraternity_Contract',
        ];

        return $aliases[$stripped] ?? null;
    }

    public function getTypeAttribute(): string
    {
        return strtolower(str_replace(['_', ' ', '-'], '', (string) $this->form_type));
    }

    public function getFormLabelAttribute(): string
    {
        return self::formDefinitions()[$this->form_type]['label']
            ?? str_replace('_', ' ', (string) $this->form_type);
    }

    public function isImage(): bool
    {
        $ext = strtolower(pathinfo((string) $this->original_filename, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
