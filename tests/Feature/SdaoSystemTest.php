<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Student;
use App\Models\EnrollmentDocument;
use App\Models\Locker;
use App\Models\UaebScholar;
use App\Models\ScholarshipApplication;
use App\Models\InsuranceClaim;
use App\Models\DrugTestRecord;
use App\Models\Intervention;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

use Illuminate\Foundation\Testing\RefreshDatabase;

class SdaoSystemTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::first() ?? User::factory()->create([
            'email' => 'admin@sdao.nu-laguna.edu.ph',
            'name' => 'SDAO Admin'
        ]);
    }

    public function test_dashboard_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard');
        $response->assertOk();
    }

    public function test_lockers_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/lockers');
        $response->assertOk();
    }

    public function test_documents_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/documents');
        $response->assertOk();
        $response->assertSee('Total Students');
        $response->assertSee('forms archived');
        $response->assertSee('data-live-results', false);
        $response->assertSee('data-live-sync-href="documents-pdf-report"', false);
    }

    public function test_documents_show_loads(): void
    {
        $student = Student::first();
        if ($student) {
            $response = $this->actingAs($this->user)->get("/documents/{$student->id}");
            $response->assertOk();
        }
    }

    public function test_uaeb_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/uaeb');
        $response->assertOk();
    }

    public function test_uaeb_create_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/uaeb/create');
        $response->assertOk();
    }

    public function test_uaeb_analytics_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/uaeb/analytics');
        $response->assertOk();
    }

    public function test_uaeb_show_loads(): void
    {
        $scholar = UaebScholar::first();
        if ($scholar) {
            $response = $this->actingAs($this->user)->get("/uaeb/{$scholar->id}");
            $response->assertOk();
        }
    }

    public function test_scholarships_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/scholarships');
        $response->assertOk();
    }

    public function test_scholarships_create_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/scholarships/create');
        $response->assertOk();
    }

    public function test_scholarships_show_loads(): void
    {
        $application = ScholarshipApplication::first();
        if ($application) {
            $response = $this->actingAs($this->user)->get("/scholarships/{$application->id}");
            $response->assertOk();
        }
    }

    public function test_insurance_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/insurance');
        $response->assertOk();
    }

    public function test_insurance_create_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/insurance/create');
        $response->assertOk();
    }

    public function test_insurance_show_loads(): void
    {
        $claim = InsuranceClaim::first();
        if ($claim) {
            $response = $this->actingAs($this->user)->get("/insurance/{$claim->id}");
            $response->assertOk();
        }
    }

    public function test_drug_tests_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/drug-tests');
        $response->assertOk();
    }

    public function test_drug_tests_create_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/drug-tests/create');
        $response->assertOk();
    }

    public function test_drug_tests_show_loads(): void
    {
        $test = DrugTestRecord::first();
        if ($test) {
            $response = $this->actingAs($this->user)->get("/drug-tests/{$test->id}");
            $response->assertOk();
        }
    }

    public function test_interventions_index_loads(): void
    {
        $response = $this->actingAs($this->user)->get('/interventions');
        $response->assertOk();
    }

    public function test_scholarship_status_update_tracks_decided_at(): void
    {
        $application = ScholarshipApplication::first();
        $this->assertNotNull($application);

        $response = $this->actingAs($this->user)->put("/scholarships/{$application->id}", [
            'status' => 'approved',
            'remarks' => 'Meets academic merit criteria.',
        ]);

        $response->assertSessionHasNoErrors();
        $application->refresh();
        $this->assertEquals('approved', $application->status);
        $this->assertNotNull($application->decided_at);
        $this->assertNotNull($application->turnaround_time);
    }

    public function test_scholarship_status_pending_requires_remarks(): void
    {
        $application = ScholarshipApplication::first();
        $this->assertNotNull($application);

        $response = $this->actingAs($this->user)->put("/scholarships/{$application->id}", [
            'status' => 'pending',
            'remarks' => '',
        ]);

        $response->assertSessionHasErrors('remarks');
    }

    public function test_insurance_status_update_tracks_decided_at(): void
    {
        $claim = InsuranceClaim::first();
        $this->assertNotNull($claim);

        $response = $this->actingAs($this->user)->put("/insurance/{$claim->id}", [
            'status' => 'approved',
            'remarks' => 'Medical certificate verified.',
        ]);

        $response->assertSessionHasNoErrors();
        $claim->refresh();
        $this->assertEquals('approved', $claim->status);
        $this->assertNotNull($claim->decided_at);
        $this->assertNotNull($claim->turnaround_time);
    }

    public function test_insurance_status_disapproved_requires_remarks(): void
    {
        $claim = InsuranceClaim::first();
        $this->assertNotNull($claim);

        $response = $this->actingAs($this->user)->put("/insurance/{$claim->id}", [
            'status' => 'disapproved',
            'remarks' => '',
        ]);

        $response->assertSessionHasErrors('remarks');
    }

    public function test_dashboard_renders_top_nav_side_nav_and_home_charts(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('charts', function (array $charts) {
            return isset(
                $charts['activity_trends']['labels'],
                $charts['program_distribution']['labels'],
                $charts['locker_breakdown']['total'],
                $charts['compliance_gauges']['docs_pct'],
                $charts['decision_mix']['total'],
                $charts['uaeb_summary']['active_scholars']
            );
        });

        $response->assertSee('top-navbar', false);
        $response->assertDontSee('top-nav-links', false);
        $response->assertSee('side-rail', false);
        $response->assertSee('Student Services', false);
        $response->assertSee('Health & Welfare');
        $response->assertSee('activityTrendChart', false);
        $response->assertSee('programBarChart', false);
        $response->assertSee('lockerDonutChart', false);
        $response->assertSee('ringDocs', false);
        $response->assertSee('ringApproval', false);
        $response->assertSee('ringClearance', false);
    }

    public function test_dashboard_handles_empty_data_without_errors(): void
    {
        Intervention::query()->delete();
        DrugTestRecord::query()->delete();
        InsuranceClaim::query()->delete();
        ScholarshipApplication::query()->delete();
        UaebScholar::query()->delete();
        Locker::query()->delete();
        Student::query()->delete();

        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('charts', function (array $charts) {
            return $charts['locker_breakdown']['total'] === 0
                && $charts['compliance_gauges']['docs_pct'] == 0;
        });
    }

    public function test_documents_index_displays_compliance_summary_and_applies_filters(): void
    {
        $target = Student::create([
            'student_number' => '2026-1099901',
            'first_name' => 'FilterTest',
            'last_name' => 'Alpha',
            'email' => 'filtertest@students.nu-laguna.edu.ph',
            'program' => 'BS Computer Science',
            'year_level' => 2,
        ]);

        // Give target 0 documents, then check search + complete filter excludes target
        $completeWithSearch = $this->actingAs($this->user)->get('/documents?search=FilterTest&compliance=complete');
        $completeWithSearch->assertOk();
        $completeWithSearch->assertViewHas('students', function ($paginator) use ($target) {
            return !$paginator->getCollection()->contains('id', $target->id);
        });

        // Search + missing filter returns target and summary data is present
        $missingWithSearch = $this->actingAs($this->user)->get('/documents?search=FilterTest%20Alpha&program=BS%20Computer%20Science&year_level=2&compliance=missing');
        $missingWithSearch->assertOk();
        $missingWithSearch->assertViewHas('summary');
        $missingWithSearch->assertViewHas('students', function ($paginator) use ($target) {
            return $paginator->getCollection()->contains('id', $target->id);
        });
    }

    public function test_documents_upload_preview_download_and_delete(): void
    {
        Storage::fake('local');

        $student = Student::create([
            'student_number' => '2026-1099902',
            'first_name' => 'Vault',
            'last_name' => 'Tester',
            'email' => 'vaulttester@students.nu-laguna.edu.ph',
            'program' => 'BS Information Technology',
            'year_level' => 3,
        ]);

        $file = UploadedFile::fake()->create('signed_waiver.pdf', 120, 'application/pdf');

        $storeResp = $this->actingAs($this->user)->post('/documents', [
            'student_id' => $student->id,
            'form_type' => 'drug_testing_waiver',
            'file' => $file,
        ]);
        $storeResp->assertSessionHasNoErrors();

        $document = EnrollmentDocument::where('student_id', $student->id)
            ->where('form_type', 'Drug_Testing_Waiver')
            ->first();
        $this->assertNotNull($document);
        Storage::disk('local')->assertExists($document->file_path);

        $previewResp = $this->actingAs($this->user)->get(route('documents.preview', $document->id));
        $previewResp->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResp->headers->get('Content-Disposition'));

        $downloadResp = $this->actingAs($this->user)->get(route('documents.download', $document->id));
        $downloadResp->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResp->headers->get('Content-Disposition'));

        $deleteResp = $this->actingAs($this->user)->delete(route('documents.destroy', $document->id));
        $deleteResp->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('enrollment_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_seeded_document_preview_returns_valid_pdf_fallback(): void
    {
        $document = EnrollmentDocument::first();
        $this->assertNotNull($document);

        $response = $this->actingAs($this->user)->get(route('documents.preview', $document->id));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
    }

    public function test_documents_report_pdf_downloads_valid_pdf_and_respects_filters(): void
    {
        $response = $this->actingAs($this->user)->get('/documents/report/pdf');
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('enrollment-documents-report-', (string) $response->headers->get('Content-Disposition'));

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', trim($pdf));
        $this->assertStringContainsString('Enrollment Document Archiving Report', $pdf);

        $filtered = $this->actingAs($this->user)->get('/documents/report/pdf?compliance=incomplete');
        $filtered->assertOk();
        $this->assertSame('application/pdf', $filtered->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $filtered->headers->get('Content-Disposition'));

        $filteredPdf = $filtered->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $filteredPdf);
        $this->assertStringContainsString('Compliance: Incomplete', $filteredPdf);
    }

    public function test_documents_student_report_pdf_downloads_individual_compliance_summary(): void
    {
        $student = Student::first();
        $this->assertNotNull($student);

        $response = $this->actingAs($this->user)->get("/documents/{$student->id}/report/pdf");
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', trim($pdf));
        $this->assertStringContainsString('Student Enrollment Document Compliance Summary', $pdf);
        $this->assertStringContainsString($student->student_number, $pdf);
        $this->assertStringContainsString('Drug Testing Waiver', $pdf);
        $this->assertStringContainsString('Photography Consent', $pdf);
        $this->assertStringContainsString('Non-Fraternity Contract', $pdf);
    }

    public function test_uaeb_analytics_returns_descriptive_metrics_and_supports_filters(): void
    {
        $response = $this->actingAs($this->user)->get('/uaeb/analytics');
        $response->assertOk();
        $response->assertSee('UAEB Descriptive Analytics');
        $response->assertSee('Academic Standing Distribution');
        $response->assertViewHas('analytics', function (array $analytics) {
            return isset(
                $analytics['kpis']['active_scholars'],
                $analytics['kpis']['cohort_avg_gpa'],
                $analytics['kpis']['total_participation_hours'],
                $analytics['category_breakdown'],
                $analytics['gpa_trends']['labels'],
                $analytics['scholar_rankings'],
                $analytics['activity_breakdown'],
                $analytics['standings']
            ) && $analytics['kpis']['cohort_avg_gpa'] >= 3.0;
        });

        $filtered = $this->actingAs($this->user)->get('/uaeb/analytics?academic_year=2026-2027&category=Leadership%20Scholar');
        $filtered->assertOk();
        $filtered->assertViewHas('analytics', function (array $analytics) {
            return $analytics['filters']['academic_year'] === '2026-2027'
                && $analytics['filters']['category'] === 'Leadership Scholar';
        });
    }

    public function test_uaeb_analytics_export_streams_csv_report(): void
    {
        $response = $this->actingAs($this->user)->get(route('uaeb.analytics.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('uaeb-descriptive-analytics-', (string) $response->headers->get('Content-Disposition'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('UAEB Descriptive Analytics Report', $csv);
        $this->assertStringContainsString('ACADEMIC STANDING DISTRIBUTION', $csv);
    }
}
