<?php

namespace Tests\Feature;

use App\Models\DrugTestRecord;
use App\Models\Intervention;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrugTestingAndInterventionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name'  => 'SDAO Staff',
            'email' => 'staff@sdao.nu-laguna.edu.ph',
        ]);

        $this->student = Student::create([
            'student_number' => '2026-100099',
            'first_name'     => 'Maria',
            'last_name'      => 'Santos',
            'email'          => 'msantos@students.nu-laguna.edu.ph',
            'program'        => 'BSIT',
            'year_level'     => 3,
        ]);
    }

    public function test_can_schedule_future_drug_test(): void
    {
        $futureDate = now()->addDays(7)->format('Y-m-d');

        $response = $this->actingAs($this->user)->post('/drug-tests', [
            'student_id'     => $this->student->id,
            'status'         => 'scheduled',
            'scheduled_date' => $futureDate,
        ]);

        $response->assertRedirect(route('drug-tests.index'));
        $response->assertSessionHasNoErrors();

        $record = DrugTestRecord::where('student_id', $this->student->id)->first();
        $this->assertNotNull($record);
        $this->assertSame('scheduled', $record->status);
        $this->assertSame($futureDate, $record->scheduled_date->format('Y-m-d'));
        $this->assertNull($record->test_date);
        $this->assertNull($record->result);

        $indexResponse = $this->actingAs($this->user)->get('/drug-tests');
        $indexResponse->assertOk();
        $indexResponse->assertSee('RA 10173');
        $indexResponse->assertSee('Scheduled');
        $indexResponse->assertSee('data-live-sync-href="drug-tests-pdf-report"', false);
    }

    public function test_can_record_positive_result_for_scheduled_test_and_auto_create_intervention(): void
    {
        $record = DrugTestRecord::create([
            'student_id'     => $this->student->id,
            'scheduled_date' => now()->addDays(2)->format('Y-m-d'),
            'status'         => 'scheduled',
            'test_date'      => null,
            'result'         => null,
            'recorded_by'    => $this->user->id,
        ]);

        $testDate = now()->format('Y-m-d');

        $response = $this->actingAs($this->user)->patch("/drug-tests/{$record->id}/result", [
            'test_date'         => $testDate,
            'result'            => 'positive',
            'substance_flagged' => 'THC',
        ]);

        $response->assertRedirect(route('drug-tests.show', $record));
        $response->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame('completed', $record->status);
        $this->assertSame('positive', $record->result);
        $this->assertSame('THC', $record->substance_flagged);
        $this->assertSame($testDate, $record->test_date->format('Y-m-d'));

        $intervention = Intervention::where('drug_test_id', $record->id)->first();
        $this->assertNotNull($intervention);
        $this->assertSame($this->student->id, $intervention->student_id);
        $this->assertSame('ongoing', $intervention->status);
        $this->assertSame(
            now()->addDay()->format('Y-m-d'),
            $intervention->intervention_start_date->format('Y-m-d')
        );
        $this->assertSame(
            now()->addDay()->addMonths(6)->format('Y-m-d'),
            $intervention->intervention_end_date->format('Y-m-d')
        );
    }

    public function test_can_log_intervention_activity_and_view_timeline(): void
    {
        $record = DrugTestRecord::create([
            'student_id'        => $this->student->id,
            'status'            => 'completed',
            'test_date'         => now()->subDays(5)->format('Y-m-d'),
            'result'            => 'positive',
            'substance_flagged' => 'THC',
            'recorded_by'       => $this->user->id,
        ]);

        $intervention = Intervention::create([
            'drug_test_id'            => $record->id,
            'student_id'              => $this->student->id,
            'intervention_start_date' => now()->subDays(4)->format('Y-m-d'),
            'intervention_end_date'   => now()->subDays(4)->addMonths(6)->format('Y-m-d'),
            'status'                  => 'ongoing',
            'notes'                   => 'Mandatory counseling initiated.',
        ]);

        $activityDate = now()->format('Y-m-d');

        $response = $this->actingAs($this->user)->post("/interventions/{$intervention->id}/activities", [
            'activity_date'  => $activityDate,
            'activity_title' => 'Month 1 Mandatory Counseling Session',
            'status'         => 'completed',
            'notes'          => 'Student attended on time and cooperated well.',
        ]);

        $response->assertRedirect(route('interventions.show', $intervention));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('intervention_activities', [
            'intervention_id' => $intervention->id,
            'activity_title'  => 'Month 1 Mandatory Counseling Session',
            'status'          => 'completed',
        ]);

        $showResponse = $this->actingAs($this->user)->get("/interventions/{$intervention->id}");
        $showResponse->assertOk();
        $showResponse->assertSee('RA 10173');
        $showResponse->assertSee('Month 1 Mandatory Counseling Session');
        $showResponse->assertSee('Student attended on time and cooperated well.');
    }

    public function test_drug_tests_pdf_report_returns_valid_pdf_with_ra10173_notice(): void
    {
        DrugTestRecord::create([
            'student_id'        => $this->student->id,
            'status'            => 'completed',
            'test_date'         => now()->subDay()->format('Y-m-d'),
            'result'            => 'positive',
            'substance_flagged' => 'SecretSubstanceXYZ',
            'recorded_by'       => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get('/drug-tests/report/pdf');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('RA 10173', $content);
        $this->assertStringNotContainsString('SecretSubstanceXYZ', $content);
    }

    public function test_interventions_pdf_report_returns_valid_pdf_with_ra10173_notice(): void
    {
        $record = DrugTestRecord::create([
            'student_id'        => $this->student->id,
            'status'            => 'completed',
            'test_date'         => now()->subDays(3)->format('Y-m-d'),
            'result'            => 'positive',
            'substance_flagged' => 'SecretSubstanceABC',
            'recorded_by'       => $this->user->id,
        ]);

        Intervention::create([
            'drug_test_id'            => $record->id,
            'student_id'              => $this->student->id,
            'intervention_start_date' => now()->subDays(2)->format('Y-m-d'),
            'intervention_end_date'   => now()->subDays(2)->addMonths(6)->format('Y-m-d'),
            'status'                  => 'ongoing',
            'notes'                   => 'Ongoing monitoring.',
        ]);

        $response = $this->actingAs($this->user)->get('/interventions/report/pdf');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('RA 10173', $content);
        $this->assertStringNotContainsString('SecretSubstanceABC', $content);
    }
}
