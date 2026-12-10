<?php

namespace App\Http\Controllers;

use App\Models\EnrollmentDocument;
use App\Models\Student;
use App\Services\PdfReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EnrollmentDocumentController extends Controller
{
    /**
     * Display the student enrollment document archiving matrix with filters & compliance summary.
     */
    public function index(Request $request)
    {
        $formDefinitions = EnrollmentDocument::formDefinitions();
        $requiredCount = count($formDefinitions);

        $totalStudents = Student::count();
        $compliantStudents = Student::has('enrollmentDocuments', '>=', $requiredCount)->count();
        $missingStudents = Student::doesntHave('enrollmentDocuments')->count();
        $partialStudents = max(0, $totalStudents - $compliantStudents - $missingStudents);
        $incompleteStudents = $partialStudents + $missingStudents;

        $perFormCounts = EnrollmentDocument::selectRaw('form_type, count(*) as total')
            ->groupBy('form_type')
            ->pluck('total', 'form_type');

        $perForm = [];
        $totalArchived = 0;
        foreach ($formDefinitions as $key => $meta) {
            $count = (int) ($perFormCounts[$key] ?? 0);
            $totalArchived += $count;
            $perForm[$key] = array_merge($meta, [
                'count' => $count,
                'pct' => $totalStudents > 0 ? (int) round(($count / $totalStudents) * 100) : 0,
            ]);
        }

        $summary = [
            'total_students' => $totalStudents,
            'compliant_students' => $compliantStudents,
            'partial_students' => $partialStudents,
            'missing_students' => $missingStudents,
            'incomplete_students' => $incompleteStudents,
            'compliance_rate' => $totalStudents > 0 ? (int) round(($compliantStudents / $totalStudents) * 100) : 0,
            'total_archived' => $totalArchived,
            'expected_total' => $totalStudents * $requiredCount,
            'per_form' => $perForm,
        ];

        $programs = Student::select('program')->distinct()->orderBy('program')->pluck('program');

        $students = $this->buildFilteredStudentsQuery($request, $requiredCount)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('documents.index', compact('students', 'summary', 'programs', 'formDefinitions'));
    }

    /**
     * Export the filtered enrollment document archiving report as a landscape PDF.
     */
    public function exportPdf(Request $request, PdfReportService $pdfReportService)
    {
        $formDefinitions = EnrollmentDocument::formDefinitions();
        $requiredCount = count($formDefinitions);

        $students = $this->buildFilteredStudentsQuery($request, $requiredCount)
            ->orderBy('id')
            ->get();

        $totalStudents = $students->count();
        $compliantCount = 0;
        $partialCount = 0;
        $missingCount = 0;
        $totalArchived = 0;
        $rows = [];

        foreach ($students as $student) {
            $drugDoc = $student->getDocument('Drug_Testing_Waiver');
            $photoDoc = $student->getDocument('Photography_Consent');
            $nonFratDoc = $student->getDocument('Non_Fraternity_Contract');

            $docCount = ($drugDoc ? 1 : 0) + ($photoDoc ? 1 : 0) + ($nonFratDoc ? 1 : 0);
            $totalArchived += $docCount;

            if ($docCount >= $requiredCount) {
                $compliantCount++;
                $complianceLabel = '3/3 Complete';
            } elseif ($docCount > 0) {
                $partialCount++;
                $complianceLabel = "Partial ({$docCount}/{$requiredCount})";
            } else {
                $missingCount++;
                $complianceLabel = 'Missing';
            }

            $rows[] = [
                (string) $student->student_number,
                (string) $student->name,
                $student->program . ' (Yr ' . $student->year_level . ')',
                $drugDoc ? 'Archived' : 'Missing',
                $photoDoc ? 'Archived' : 'Missing',
                $nonFratDoc ? 'Archived' : 'Missing',
                $complianceLabel,
            ];
        }

        $actionRequired = $partialCount + $missingCount;
        $complianceRate = $totalStudents > 0 ? (int) round(($compliantCount / $totalStudents) * 100) : 0;

        $filterParts = [];
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . trim((string) $request->input('search'));
        }
        if ($request->filled('program')) {
            $filterParts[] = 'Program: ' . (string) $request->input('program');
        }
        if ($request->filled('year_level')) {
            $filterParts[] = 'Year: ' . (string) $request->input('year_level');
        }
        if ($request->filled('compliance')) {
            $filterParts[] = 'Compliance: ' . ucfirst((string) $request->input('compliance'));
        }

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Prepared By' => auth()->user()?->name ?? 'SDAO Staff',
            'Filter Scope' => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All Tracked Students',
            'Total Records' => $totalStudents . ' student(s)',
        ];

        $kpis = [
            [
                'label' => 'Total Students',
                'value' => (string) $totalStudents,
                'sub' => $totalArchived . ' / ' . ($totalStudents * $requiredCount) . ' forms archived',
            ],
            [
                'label' => 'Compliant (3/3)',
                'value' => (string) $compliantCount,
                'sub' => 'All 3 forms submitted',
            ],
            [
                'label' => 'Action Required',
                'value' => (string) $actionRequired,
                'sub' => $partialCount . ' partial, ' . $missingCount . ' missing',
            ],
            [
                'label' => 'Compliance Rate',
                'value' => $complianceRate . '%',
                'sub' => 'Active filter scope',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 90.0, 'align' => 'left'],
            ['label' => 'Student Name', 'width' => 140.0, 'align' => 'left'],
            ['label' => 'Program & Year', 'width' => 150.0, 'align' => 'left'],
            ['label' => 'Drug Waiver', 'width' => 85.0, 'align' => 'center'],
            ['label' => 'Photo Consent', 'width' => 85.0, 'align' => 'center'],
            ['label' => 'Non-Frat Contract', 'width' => 85.0, 'align' => 'center'],
            ['label' => 'Compliance', 'width' => 85.0, 'align' => 'center'],
        ];

        $pdfBytes = $pdfReportService->generateTableReport(
            'Enrollment Document Archiving Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Confidential SDAO compliance record generated via SDAOne Portal.',
            true
        );

        $filename = 'enrollment-documents-report-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Export an individual student's enrollment document compliance summary as a portrait PDF.
     */
    public function exportStudentPdf(Student $student, PdfReportService $pdfReportService)
    {
        $student->load('enrollmentDocuments.uploader');

        $formDefinitions = EnrollmentDocument::formDefinitions();
        $requiredCount = count($formDefinitions);
        $archivedCount = 0;
        $rows = [];

        foreach ($formDefinitions as $formKey => $formMeta) {
            $doc = $student->getDocument($formKey);
            if ($doc) {
                $archivedCount++;
            }

            $rows[] = [
                $formMeta['code'],
                $formMeta['label'],
                $doc ? 'Archived' : 'Missing',
                $doc ? (string) $doc->original_filename : 'Not yet submitted',
                $doc && $doc->created_at ? $doc->created_at->format('M d, Y h:i A') : '-',
            ];
        }

        $completionPct = $requiredCount > 0 ? (int) round(($archivedCount / $requiredCount) * 100) : 0;
        if ($archivedCount >= $requiredCount) {
            $statusLabel = '3/3 Complete';
        } elseif ($archivedCount > 0) {
            $statusLabel = 'Partial';
        } else {
            $statusLabel = 'Missing';
        }

        $meta = [
            'Student Name' => (string) $student->name,
            'Student ID' => (string) $student->student_number,
            'School Email' => $student->email ?: 'N/A',
            'Program & Year' => $student->program . ' (Year ' . $student->year_level . ')',
            'Generated' => now()->format('F d, Y h:i A'),
        ];

        $kpis = [
            [
                'label' => 'Compliance Status',
                'value' => $statusLabel,
                'sub' => 'Enrollment vault standing',
            ],
            [
                'label' => 'Archived Forms',
                'value' => $archivedCount . ' / ' . $requiredCount,
                'sub' => 'Mandatory SDAO forms',
            ],
            [
                'label' => 'Completion Rate',
                'value' => $completionPct . '%',
                'sub' => ($requiredCount - $archivedCount) . ' form(s) remaining',
            ],
        ];

        $columns = [
            ['label' => 'Code', 'width' => 60.0, 'align' => 'left'],
            ['label' => 'Mandatory Form', 'width' => 145.0, 'align' => 'left'],
            ['label' => 'Status', 'width' => 70.0, 'align' => 'center'],
            ['label' => 'Archived File Name', 'width' => 165.0, 'align' => 'left'],
            ['label' => 'Upload Date', 'width' => 100.0, 'align' => 'right'],
        ];

        $pdfBytes = $pdfReportService->generateTableReport(
            'Student Enrollment Document Compliance Summary',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Individual student compliance summary generated via SDAOne Portal.',
            false
        );

        $safeId = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $student->student_number) ?: (string) $student->id;
        $filename = 'enrollment-compliance-' . $safeId . '-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Build the shared filtered Student query for both the matrix view and PDF export.
     */
    private function buildFilteredStudentsQuery(Request $request, int $requiredCount): Builder
    {
        $query = Student::with('enrollmentDocuments')->withCount('enrollmentDocuments');

        if ($request->filled('search')) {
            $tokens = preg_split('/\s+/', trim((string) $request->input('search')), -1, PREG_SPLIT_NO_EMPTY);
            foreach ($tokens as $token) {
                $query->where(function ($q) use ($token) {
                    $q->where('first_name', 'like', "%{$token}%")
                        ->orWhere('last_name', 'like', "%{$token}%")
                        ->orWhere('student_number', 'like', "%{$token}%")
                        ->orWhere('program', 'like', "%{$token}%");
                });
            }
        }

        if ($request->filled('program')) {
            $query->where('program', $request->input('program'));
        }

        if ($request->filled('year_level')) {
            $query->where('year_level', (int) $request->input('year_level'));
        }

        $compliance = $request->input('compliance');
        if ($compliance === 'complete') {
            $query->has('enrollmentDocuments', '>=', $requiredCount);
        } elseif ($compliance === 'incomplete') {
            $query->has('enrollmentDocuments', '<', $requiredCount);
        } elseif ($compliance === 'partial') {
            $query->has('enrollmentDocuments', '>=', 1)
                ->has('enrollmentDocuments', '<', $requiredCount);
        } elseif ($compliance === 'missing') {
            $query->doesntHave('enrollmentDocuments');
        }

        return $query;
    }

    /**
     * Display an individual student's archived document vault.
     */
    public function show($student)
    {
        if ($student instanceof Student) {
            $student->load('enrollmentDocuments.uploader');
        } else {
            $student = Student::with('enrollmentDocuments.uploader')->findOrFail($student);
        }

        $formDefinitions = EnrollmentDocument::formDefinitions();

        return view('documents.show', compact('student', 'formDefinitions'));
    }

    /**
     * Archive a newly uploaded student document.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'form_type' => 'required|string',
            'file' => 'required|mimes:pdf,jpg,png|max:5120',
        ]);

        $formType = EnrollmentDocument::normalizeFormType($validated['form_type']);
        if (! $formType) {
            return back()->withErrors(['form_type' => 'Invalid enrollment document form type selected.']);
        }

        $exists = EnrollmentDocument::where('student_id', $validated['student_id'])
            ->where('form_type', $formType)
            ->exists();

        if ($exists) {
            return back()->withErrors(['form_type' => 'Document already uploaded.']);
        }

        $path = $request->file('file')->store('private/docs/' . $validated['student_id'], 'local');

        EnrollmentDocument::create([
            'student_id' => $validated['student_id'],
            'form_type' => $formType,
            'file_path' => $path,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('success', 'Document uploaded and archived successfully.');
    }

    /**
     * Stream an archived document inline for the in-browser preview modal.
     */
    public function preview(EnrollmentDocument $document)
    {
        return $this->serveDocument($document, true);
    }

    /**
     * Force-download an archived document file.
     */
    public function download(EnrollmentDocument $document)
    {
        return $this->serveDocument($document, false);
    }

    /**
     * Delete an archived document from storage and the database.
     */
    public function destroy(EnrollmentDocument $document)
    {
        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document deleted successfully.');
    }

    /**
     * Serve an uploaded file from local disk or stream a placeholder archival PDF for seeded rows.
     */
    private function serveDocument(EnrollmentDocument $document, bool $inline)
    {
        $filename = basename((string) ($document->original_filename ?: 'document.pdf'));

        if (Storage::disk('local')->exists($document->file_path)) {
            if ($inline) {
                return response()->file(
                    Storage::disk('local')->path($document->file_path),
                    ['Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"']
                );
            }

            return Storage::disk('local')->download($document->file_path, $filename);
        }

        // Seeded demo records point to a placeholder path; synthesize a clean PDF so preview & download always work.
        $pdfBytes = $this->buildPlaceholderPdf($document);
        $disposition = $inline ? 'inline' : 'attachment';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . addslashes($filename) . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Build a minimal valid PDF 1.4 summary sheet for seeded archival records.
     */
    private function buildPlaceholderPdf(EnrollmentDocument $document): string
    {
        $document->loadMissing(['student', 'uploader']);
        $student = $document->student;

        $escape = function (?string $text): string {
            $ascii = preg_replace('/[^\x20-\x7E]/', ' ', (string) $text);

            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        $lines = [
            ['y' => 768, 'size' => 16, 'font' => 'F2', 'color' => '1 1 1', 'text' => 'NATIONAL UNIVERSITY LAGUNA'],
            ['y' => 746, 'size' => 10, 'font' => 'F1', 'color' => '0.961 0.651 0.137', 'text' => 'SDAOne - Student Development and Activities Office Archive'],
            ['y' => 686, 'size' => 15, 'font' => 'F2', 'color' => '0.137 0.176 0.396', 'text' => strtoupper($document->form_label)],
            ['y' => 664, 'size' => 10, 'font' => 'F1', 'color' => '0.392 0.455 0.545', 'text' => 'Official Enrollment Compliance Record Preview'],
            ['y' => 612, 'size' => 11, 'font' => 'F2', 'color' => '0.059 0.090 0.165', 'text' => 'Student Name:  ' . ($student?->name ?? 'N/A')],
            ['y' => 588, 'size' => 11, 'font' => 'F1', 'color' => '0.200 0.255 0.333', 'text' => 'Student ID:    ' . ($student?->student_number ?? 'N/A')],
            ['y' => 564, 'size' => 11, 'font' => 'F1', 'color' => '0.200 0.255 0.333', 'text' => 'Program:       ' . ($student?->program ?? 'N/A') . ($student ? ' (Year ' . $student->year_level . ')' : '')],
            ['y' => 540, 'size' => 11, 'font' => 'F1', 'color' => '0.200 0.255 0.333', 'text' => 'File Archived: ' . $document->original_filename],
            ['y' => 516, 'size' => 11, 'font' => 'F1', 'color' => '0.200 0.255 0.333', 'text' => 'Recorded Date: ' . ($document->created_at?->format('F d, Y') ?? 'N/A')],
            ['y' => 492, 'size' => 11, 'font' => 'F1', 'color' => '0.200 0.255 0.333', 'text' => 'Verified By:   ' . ($document->uploader?->name ?? 'SDAO Staff')],
            ['y' => 436, 'size' => 11, 'font' => 'F2', 'color' => '0.020 0.588 0.412', 'text' => 'STATUS: SUBMITTED & ARCHIVED (DEMO SAMPLE RECORD)'],
            ['y' => 414, 'size' => 9, 'font' => 'F1', 'color' => '0.392 0.455 0.545', 'text' => 'Generated dynamically because this seeded entry uses a sample placeholder. Upload a scanned PDF or image to view the live file.'],
        ];

        $stream = "0.137 0.176 0.396 rg 0 726 595 116 re f\n";
        $stream .= "0.961 0.651 0.137 rg 0 720 595 6 re f\n";
        $stream .= "0.973 0.980 0.988 rg 42 465 511 172 re f\n";
        $stream .= "0.886 0.910 0.941 RG 1 w 42 465 511 172 re S\n";

        foreach ($lines as $line) {
            $stream .= sprintf(
                "BT /%s %d Tf %s rg 48 %d Td (%s) Tj ET\n",
                $line['font'],
                $line['size'],
                $line['color'],
                $line['y'],
                $escape($line['text'])
            );
        }

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
            6 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }
}
