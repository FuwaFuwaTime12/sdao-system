<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\StudentAssistant;
use App\Models\StudentAssistantLog;
use App\Models\User;
use Database\Seeders\StudentAssistantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'SDAO Staff',
            'email' => 'sa-staff@sdao.nu-laguna.edu.ph',
        ]);
    }

    private function createStudent(string $number = '2026-100001', string $first = 'Juan', string $last = 'Dela Cruz'): Student
    {
        return Student::create([
            'student_number' => $number,
            'first_name' => $first,
            'last_name' => $last,
            'email' => strtolower($first . '.' . $last) . '@students.nu-laguna.edu.ph',
            'program' => 'BSIT',
            'year_level' => 3,
        ]);
    }

    public function test_index_loads_and_supports_filters(): void
    {
        $studentA = $this->createStudent('2026-100011', 'Maria', 'Santos');
        $studentB = $this->createStudent('2026-100012', 'Carlo', 'Reyes');

        StudentAssistant::create([
            'student_id' => $studentA->id,
            'assigned_office' => 'Office of the Registrar',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'active',
            'start_date' => '2026-08-03',
        ]);

        StudentAssistant::create([
            'student_id' => $studentB->id,
            'assigned_office' => 'Admissions Office',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'completed',
            'start_date' => '2026-08-03',
        ]);

        $response = $this->actingAs($this->user)->get('/student-assistants');
        $response->assertOk();
        $response->assertSee('data-live-results', false);
        $response->assertSee('data-live-sync-href="sa-pdf-report"', false);
        $response->assertSee('Maria Santos');
        $response->assertSee('Carlo Reyes');

        $filtered = $this->actingAs($this->user)->get('/student-assistants?office=Office+of+the+Registrar&status=active&search=Maria');
        $filtered->assertOk();
        $filtered->assertSee('Maria Santos');
        $filtered->assertDontSee('Carlo Reyes');
    }

    public function test_create_page_loads(): void
    {
        $this->createStudent();

        $response = $this->actingAs($this->user)->get('/student-assistants/create');
        $response->assertOk();
        $response->assertSee('New Student Assistant Assignment');
        $response->assertSee('js-student-picker', false);
    }

    public function test_store_creates_student_assistant_profile(): void
    {
        $student = $this->createStudent('2026-100020', 'Ana', 'Mendoza');

        $response = $this->actingAs($this->user)->post('/student-assistants', [
            'student_id' => $student->id,
            'assigned_office' => 'Student Development & Activities Office (SDAO)',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'active',
            'start_date' => '2026-08-10',
            'remarks' => 'Morning shift at SDAO counter',
        ]);

        $response->assertRedirect(route('student-assistants.index'));

        $this->assertDatabaseHas('student_assistants', [
            'student_id' => $student->id,
            'assigned_office' => 'Student Development & Activities Office (SDAO)',
            'status' => 'active',
        ]);
    }

    public function test_show_and_update_student_assistant_profile(): void
    {
        $student = $this->createStudent('2026-100030', 'Miguel', 'Torres');
        $assistant = StudentAssistant::create([
            'student_id' => $student->id,
            'assigned_office' => 'Learning Resource Center (Library)',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'active',
            'start_date' => '2026-08-03',
        ]);

        $showResponse = $this->actingAs($this->user)->get("/student-assistants/{$assistant->id}");
        $showResponse->assertOk();
        $showResponse->assertSee('Miguel Torres');
        $showResponse->assertSee('Quota &amp; Workload Capacity Progress', false);

        $updateResponse = $this->actingAs($this->user)->patch("/student-assistants/{$assistant->id}", [
            'assigned_office' => 'Information Technology Services Office (ITSO)',
            'monthly_quota_hours' => 35,
            'term_quota_hours' => 140,
            'status' => 'completed',
            'start_date' => '2026-08-03',
            'remarks' => 'Transferred and completed quota',
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('student_assistants', [
            'id' => $assistant->id,
            'assigned_office' => 'Information Technology Services Office (ITSO)',
            'status' => 'completed',
        ]);
    }

    public function test_store_log_records_physical_dtr_hours(): void
    {
        $student = $this->createStudent('2026-100040', 'Sofia', 'Bautista');
        $assistant = StudentAssistant::create([
            'student_id' => $student->id,
            'assigned_office' => 'Admissions Office',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'active',
            'start_date' => '2026-08-03',
        ]);

        $response = $this->actingAs($this->user)->post("/student-assistants/{$assistant->id}/logs", [
            'month' => 9,
            'year' => 2026,
            'hours_rendered' => 38.5,
            'dtr_reference' => 'DTR-2026-09-007',
            'remarks' => 'Verified physical DTR sheet',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('student_assistant_logs', [
            'student_assistant_id' => $assistant->id,
            'month' => 9,
            'year' => 2026,
            'hours_rendered' => 38.5,
            'dtr_reference' => 'DTR-2026-09-007',
            'recorded_by' => $this->user->id,
        ]);

        $assistant->refresh();
        $this->assertEquals(38.5, $assistant->total_hours_rendered);
        $this->assertEquals(24, $assistant->quota_progress_pct);

        // Log without scan file should return 404 for preview & download
        $log = StudentAssistantLog::where('student_assistant_id', $assistant->id)->firstOrFail();
        $this->actingAs($this->user)->get("/student-assistants/logs/{$log->id}/preview")->assertNotFound();
        $this->actingAs($this->user)->get("/student-assistants/logs/{$log->id}/download")->assertNotFound();
    }

    public function test_store_log_uploads_scanned_pdf_and_supports_preview_and_download(): void
    {
        Storage::fake('local');

        $student = $this->createStudent('2026-100045', 'Clara', 'Villanueva');
        $assistant = StudentAssistant::create([
            'student_id' => $student->id,
            'assigned_office' => 'Student Development & Activities Office (SDAO)',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'active',
            'start_date' => '2026-08-03',
        ]);

        $file = UploadedFile::fake()->create('sa-log-sheet-dec-2026.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->user)->post("/student-assistants/{$assistant->id}/logs", [
            'month' => 12,
            'year' => 2026,
            'hours_rendered' => 40.0,
            'office_coordinator' => 'Ms. Elena Villanueva',
            'dtr_reference' => 'DTR-2026-12-001',
            'dtr_file' => $file,
            'remarks' => 'Signed NU Laguna SA Log Sheet',
        ]);

        $response->assertRedirect();

        $log = StudentAssistantLog::where('student_assistant_id', $assistant->id)
            ->where('month', 12)
            ->where('year', 2026)
            ->firstOrFail();

        $this->assertSame('Ms. Elena Villanueva', $log->office_coordinator);
        $this->assertSame('sa-log-sheet-dec-2026.pdf', $log->dtr_file_name);
        $this->assertNotNull($log->dtr_file_path);
        Storage::disk('local')->assertExists($log->dtr_file_path);

        // Show page renders Preview & Download actions and coordinator name
        $show = $this->actingAs($this->user)->get("/student-assistants/{$assistant->id}");
        $show->assertOk();
        $show->assertSee('Ms. Elena Villanueva');
        $show->assertSee(route('student-assistants.logs.preview', $log->id), false);
        $show->assertSee(route('student-assistants.logs.download', $log->id), false);

        // Inline preview
        $preview = $this->actingAs($this->user)->get(route('student-assistants.logs.preview', $log->id));
        $preview->assertOk();
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));

        // Attachment download
        $download = $this->actingAs($this->user)->get(route('student-assistants.logs.download', $log->id));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));
    }

    public function test_analytics_page_loads_with_chart_data(): void
    {
        $student = $this->createStudent('2026-100050', 'Gabriel', 'Navarro');
        $assistant = StudentAssistant::create([
            'student_id' => $student->id,
            'assigned_office' => 'Student Development & Activities Office (SDAO)',
            'monthly_quota_hours' => 40,
            'term_quota_hours' => 160,
            'status' => 'active',
            'start_date' => '2026-08-03',
        ]);

        StudentAssistantLog::create([
            'student_assistant_id' => $assistant->id,
            'month' => 8,
            'year' => 2026,
            'hours_rendered' => 40.0,
            'dtr_reference' => 'DTR-2026-08-050',
            'recorded_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get('/student-assistants/analytics');
        $response->assertOk();
        $response->assertSee('Student Assistant Descriptive Analytics');
        $response->assertSee('utilizationDonutChart', false);
        $response->assertSee('monthlyHoursChart', false);
        $response->assertSee('officeHoursChart', false);
    }

    public function test_export_pdf_and_analytics_pdf_return_valid_pdf_documents(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->createStudent('2026-10006' . $i, 'Student' . $i, 'Test');
        }
        $this->seed(StudentAssistantSeeder::class);

        $rosterPdf = $this->actingAs($this->user)->get('/student-assistants/report/pdf');
        $rosterPdf->assertOk();
        $rosterPdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $rosterPdf->getContent());

        $analyticsPdf = $this->actingAs($this->user)->get('/student-assistants/analytics/report/pdf');
        $analyticsPdf->assertOk();
        $analyticsPdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $analyticsPdf->getContent());
    }
}
