Dear {{ $student?->name ?? 'Student' }},

Your insurance claim filed on {{ $claim->created_at?->format('F d, Y') ?? 'N/A' }} regarding the incident on {{ \Carbon\Carbon::parse($claim->incident_date)->format('F d, Y') }} has been {{ strtoupper($claim->status) }}.

@if($claim->remarks)
Remarks/Notes:
{{ $claim->remarks }}
@endif

If you have any questions, please visit the SDAO office.

Regards,
Student Development and Activities Office (SDAO), NU Laguna
