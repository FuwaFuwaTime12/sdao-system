Dear {{ $student?->name ?? 'Student' }},

Your {{ in_array($scholarship->scholarship_type, ['INR', 'Iskolar_ni_Rizal'], true) ? 'Iskolar ni Rizal (INR)' : 'CHED' }} scholarship application for the {{ $scholarship->semester }} Semester, A.Y. {{ $scholarship->academic_year }} has been {{ strtoupper($scholarship->status) }}.

@if($scholarship->remarks)
Remarks/Notes:
{{ $scholarship->remarks }}
@endif

If you have any questions, please visit the SDAO office.

Regards,
Student Development and Activities Office (SDAO), NU Laguna
