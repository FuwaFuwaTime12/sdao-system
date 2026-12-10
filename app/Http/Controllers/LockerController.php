<?php

namespace App\Http\Controllers;

use App\Models\Locker;
use App\Models\Student;
use App\Services\PdfReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LockerController extends Controller
{
    public function index(Request $request)
    {
        $lockers = $this->buildFilteredLockersQuery($request)
            ->orderBy('locker_number')
            ->paginate(16)
            ->withQueryString();

        $students = Student::orderBy('last_name')->get();
        $floorSummary = $this->buildFloorSummary();

        return view('lockers.index', compact('lockers', 'students', 'floorSummary'));
    }

    public function exportPdf(Request $request, PdfReportService $pdf)
    {
        $lockers = $this->buildFilteredLockersQuery($request)
            ->orderBy('locker_number')
            ->get();

        $totalLockers = $lockers->count();
        $availableCount = $lockers->where('status', 'available')->count();
        $occupiedCount = $lockers->where('status', 'occupied')->count();
        $maintenanceCount = $lockers->where('status', 'maintenance')->count();

        $rows = [];
        foreach ($lockers as $locker) {
            $studentNumber = $locker->student?->student_number ?? '--';
            $studentName = $locker->student?->name ?? 'Unassigned';
            $assignedDate = $locker->assigned_at
                ? $locker->assigned_at->format('M d, Y')
                : '--';
            $contractStatus = $locker->hasContract() ? 'Attached' : 'None';

            $rows[] = [
                '#' . $locker->locker_number,
                (string) ($locker->floor ?? '--'),
                (string) $locker->location,
                ucfirst((string) $locker->status),
                (string) $studentNumber,
                (string) $studentName,
                $assignedDate,
                $contractStatus,
            ];
        }

        $filterParts = [];
        if ($request->filled('floor')) {
            $filterParts[] = 'Floor: ' . (string) $request->input('floor');
        }
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . trim((string) $request->input('search'));
        }
        if ($request->filled('status')) {
            $filterParts[] = 'Status: ' . ucfirst((string) $request->input('status'));
        }

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Prepared By' => auth()->user()?->name ?? 'SDAO Staff',
            'Filter Scope' => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All Campus Floors & Lockers',
            'Total Records' => $totalLockers . ' locker(s)',
        ];

        $kpis = [
            [
                'label' => 'Total Lockers',
                'value' => (string) $totalLockers,
                'sub' => 'Active filter scope',
            ],
            [
                'label' => 'Available',
                'value' => (string) $availableCount,
                'sub' => 'Ready for assignment',
            ],
            [
                'label' => 'Occupied',
                'value' => (string) $occupiedCount,
                'sub' => 'Assigned to students',
            ],
            [
                'label' => 'Maintenance',
                'value' => (string) $maintenanceCount,
                'sub' => 'Temporarily unavailable',
            ],
        ];

        $columns = [
            ['label' => 'Locker #', 'width' => 65.0, 'align' => 'left'],
            ['label' => 'Floor', 'width' => 70.0, 'align' => 'left'],
            ['label' => 'Location', 'width' => 140.0, 'align' => 'left'],
            ['label' => 'Status', 'width' => 75.0, 'align' => 'center'],
            ['label' => 'Student ID', 'width' => 95.0, 'align' => 'left'],
            ['label' => 'Assigned Student', 'width' => 130.0, 'align' => 'left'],
            ['label' => 'Assigned Date', 'width' => 80.0, 'align' => 'center'],
            ['label' => 'Contract', 'width' => 65.0, 'align' => 'center'],
        ];

        $pdfBytes = $pdf->generateTableReport(
            'Locker Management Inventory Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Official SDAO locker inventory report generated via SDAOne Portal.',
            true
        );

        $filename = 'locker-inventory-report-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function assign(Request $request, Locker $locker)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'contract_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $contractData = $this->storeContractFile($request, $locker);

        $locker->update(array_merge([
            'student_id' => $validated['student_id'],
            'status' => 'occupied',
            'assigned_at' => now(),
        ], $contractData));

        return back()->with('success', 'Locker assigned successfully.');
    }

    public function reassign(Request $request, Locker $locker)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'contract_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $contractData = $this->storeContractFile($request, $locker);

        $locker->update(array_merge([
            'student_id' => $validated['student_id'],
            'status' => 'occupied',
            'assigned_at' => now(),
        ], $contractData));

        return back()->with('success', "Locker #{$locker->locker_number} reassigned successfully.");
    }

    public function release(Locker $locker)
    {
        $this->deleteContractFile($locker);

        $locker->update([
            'student_id' => null,
            'status' => 'available',
            'assigned_at' => null,
            'contract_file_path' => null,
            'contract_file_name' => null,
        ]);

        return back()->with('success', 'Locker released successfully.');
    }

    public function toggleMaintenance(Locker $locker)
    {
        $newStatus = $locker->status === 'maintenance' ? 'available' : 'maintenance';

        if ($newStatus === 'maintenance') {
            $this->deleteContractFile($locker);
        }

        $locker->update([
            'status' => $newStatus,
            'student_id' => $newStatus === 'maintenance' ? null : $locker->student_id,
            'assigned_at' => $newStatus === 'maintenance' ? null : $locker->assigned_at,
            'contract_file_path' => $newStatus === 'maintenance' ? null : $locker->contract_file_path,
            'contract_file_name' => $newStatus === 'maintenance' ? null : $locker->contract_file_name,
        ]);

        return back()->with('success', 'Locker maintenance status toggled.');
    }

    public function update(Request $request, Locker $locker)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,occupied,maintenance',
            'student_id' => 'nullable|exists:students,id',
            'contract_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if ($validated['status'] === 'occupied') {
            $studentId = $validated['student_id'] ?? $locker->student_id;
            if (! $studentId) {
                return back()->withErrors(['student_id' => 'Please select a student when setting a locker to occupied.']);
            }

            $studentChanged = (int) $studentId !== (int) $locker->student_id;
            $contractData = $this->storeContractFile($request, $locker);

            $locker->update(array_merge([
                'status' => 'occupied',
                'student_id' => $studentId,
                'assigned_at' => ($studentChanged || ! $locker->assigned_at) ? now() : $locker->assigned_at,
            ], $contractData));

            return back()->with('success', "Locker #{$locker->locker_number} assignment updated successfully.");
        }

        $this->deleteContractFile($locker);

        $locker->update([
            'status' => $validated['status'],
            'student_id' => null,
            'assigned_at' => null,
            'contract_file_path' => null,
            'contract_file_name' => null,
        ]);

        return back()->with('success', 'Locker status updated successfully.');
    }

    public function previewContract(Locker $locker)
    {
        if (! $locker->contract_file_path || ! Storage::disk('local')->exists($locker->contract_file_path)) {
            abort(404);
        }

        $filename = $locker->contract_file_name ?: basename($locker->contract_file_path);

        return Storage::disk('local')->response($locker->contract_file_path, $filename, [
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function downloadContract(Locker $locker)
    {
        if (! $locker->contract_file_path || ! Storage::disk('local')->exists($locker->contract_file_path)) {
            abort(404);
        }

        $filename = $locker->contract_file_name ?: basename($locker->contract_file_path);

        return Storage::disk('local')->download($locker->contract_file_path, $filename);
    }

    private function storeContractFile(Request $request, Locker $locker): array
    {
        if (! $request->hasFile('contract_file')) {
            return [];
        }

        $this->deleteContractFile($locker);

        $file = $request->file('contract_file');
        $path = $file->store("locker_contracts/{$locker->id}", 'local');

        return [
            'contract_file_path' => $path,
            'contract_file_name' => $file->getClientOriginalName(),
        ];
    }

    private function deleteContractFile(Locker $locker): void
    {
        if ($locker->contract_file_path && Storage::disk('local')->exists($locker->contract_file_path)) {
            Storage::disk('local')->delete($locker->contract_file_path);
        }
    }

    private function buildFloorSummary(): array
    {
        $allLockers = Locker::select('floor', 'status')->get();
        $summary = [];

        foreach (Locker::floorDefinitions() as $floorKey => $meta) {
            $group = $allLockers->where('floor', $floorKey);
            $summary[$floorKey] = [
                'floor' => $meta['floor'],
                'set' => $meta['set'],
                'wing' => $meta['wing'],
                'location' => $meta['location'],
                'total' => $group->count(),
                'available' => $group->where('status', 'available')->count(),
                'occupied' => $group->where('status', 'occupied')->count(),
                'maintenance' => $group->where('status', 'maintenance')->count(),
            ];
        }

        return $summary;
    }

    private function buildFilteredLockersQuery(Request $request): Builder
    {
        $query = Locker::with('student');

        if ($request->filled('floor')) {
            $query->where('floor', $request->input('floor'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $q) use ($search) {
                $q->where('locker_number', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('floor', 'like', "%{$search}%")
                    ->orWhereHas('student', function (Builder $studentQuery) use ($search) {
                        $studentQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('student_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $query;
    }
}
