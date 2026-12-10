<?php

namespace Tests\Feature;

use App\Mail\InsuranceStatusMail;
use App\Mail\ScholarshipStatusMail;
use App\Models\InsuranceClaim;
use App\Models\ScholarshipApplication;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ScholarshipsAndInsuranceTest extends TestCase
{
    use RefreshDatabase;

    protected User $staff;
    protected Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::factory()->create([
            'name' => 'SDAO Staff',
            'email' => 'staff@sdao.nu-laguna.edu.ph',
        ]);

        $this->student = Student::create([
            'student_number' => '2026-100042',
            'first_name' => 'Maria',
            'last_name' => 'Dela Cruz',
            'email' => 'maria.delacruz@students.nu-laguna.edu.ph',
            'program' => 'BSIT',
            'year_level' => 3,
        ]);
    }

    public function test_scholarship_status_mail_renders_cleanly_for_inr_and_ched(): void
    {
        $inrApp = ScholarshipApplication::create([
            'student_id' => $this->student->id,
            'scholarship_type' => 'Iskolar_ni_Rizal',
            'semester' => '1st',
            'academic_year' => '2026-2027',
            'status' => 'approved',
            'remarks' => 'All residency and grade requirements verified.',
        ]);

        $inrMail = new ScholarshipStatusMail($inrApp);
        $inrMail->assertSeeInHtml('Dear Maria Dela Cruz,');
        $inrMail->assertSeeInHtml('Iskolar ni Rizal (INR)');
        $inrMail->assertSeeInHtml('APPROVED');
        $inrMail->assertSeeInHtml('All residency and grade requirements verified.');
        $inrMail->assertSeeInHtml('Student Development and Activities Office (SDAO), NU Laguna');

        $chedApp = ScholarshipApplication::create([
            'student_id' => $this->student->id,
            'scholarship_type' => 'CHED',
            'semester' => '2nd',
            'academic_year' => '2026-2027',
            'status' => 'disapproved',
            'remarks' => 'Missing CHED endorsement certificate.',
        ]);

        $chedMail = new ScholarshipStatusMail($chedApp);
        $chedMail->assertSeeInHtml('Dear Maria Dela Cruz,');
        $chedMail->assertSeeInHtml('CHED');
        $chedMail->assertSeeInHtml('DISAPPROVED');
        $chedMail->assertSeeInHtml('Student Development and Activities Office (SDAO), NU Laguna');
    }

    public function test_scholarship_status_update_sends_mail_via_mail_fake(): void
    {
        Mail::fake();

        $application = ScholarshipApplication::create([
            'student_id' => $this->student->id,
            'scholarship_type' => 'Iskolar_ni_Rizal',
            'semester' => '1st',
            'academic_year' => '2026-2027',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->staff)
            ->patch("/scholarships/{$application->id}/status", [
                'status' => 'approved',
                'remarks' => 'Approved for 1st Semester.',
            ]);

        $response->assertRedirect();

        Mail::assertSent(ScholarshipStatusMail::class, function (ScholarshipStatusMail $mail) {
            $mail->assertSeeInHtml('Maria Dela Cruz');
            $mail->assertSeeInHtml('Iskolar ni Rizal (INR)');
            $mail->assertSeeInHtml('Student Development and Activities Office (SDAO), NU Laguna');

            return $mail->hasTo($this->student->email);
        });
    }

    public function test_insurance_status_mail_renders_cleanly_and_sends_via_mail_fake(): void
    {
        Mail::fake();

        $claim = InsuranceClaim::create([
            'student_id' => $this->student->id,
            'incident_description' => 'Minor ankle sprain during PE laboratory activity.',
            'incident_date' => now()->subDays(3)->toDateString(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->staff)
            ->patch("/insurance/{$claim->id}/status", [
                'status' => 'approved',
                'remarks' => 'Medical receipts validated and approved.',
            ]);

        $response->assertRedirect();

        $claim->refresh();
        $mailable = new InsuranceStatusMail($claim);
        $mailable->assertSeeInHtml('Dear Maria Dela Cruz,');
        $mailable->assertSeeInHtml('APPROVED');
        $mailable->assertSeeInHtml('Medical receipts validated and approved.');
        $mailable->assertSeeInHtml('Student Development and Activities Office (SDAO), NU Laguna');

        Mail::assertSent(InsuranceStatusMail::class, function (InsuranceStatusMail $mail) {
            return $mail->hasTo($this->student->email);
        });
    }

    public function test_scholarship_eligibility_verification_update_and_views(): void
    {
        $application = ScholarshipApplication::create([
            'student_id' => $this->student->id,
            'scholarship_type' => 'Iskolar_ni_Rizal',
            'semester' => '1st',
            'academic_year' => '2026-2027',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->staff)
            ->patch("/scholarships/{$application->id}/eligibility", [
                'eligibility_status' => 'eligible',
                'eligibility_verified' => '1',
                'eligibility_notes' => 'COR, grades, and barangay residency verified.',
            ]);

        $response->assertRedirect();

        $application->refresh();
        $this->assertTrue($application->eligibility_verified);
        $this->assertSame('eligible', $application->eligibility_status);
        $this->assertSame('COR, grades, and barangay residency verified.', $application->eligibility_notes);

        $indexResponse = $this->actingAs($this->staff)->get('/scholarships');
        $indexResponse->assertOk();
        $indexResponse->assertSee('Iskolar ni Rizal (INR)');
        $indexResponse->assertSee('data-live-sync-href="scholarships-pdf-report"', false);
        $indexResponse->assertSee('Eligible');

        $showResponse = $this->actingAs($this->staff)->get("/scholarships/{$application->id}");
        $showResponse->assertOk();
        $showResponse->assertSee('Iskolar ni Rizal (INR)');
        $showResponse->assertSee('Applicant Eligibility Check');
        $showResponse->assertSee('COR, grades, and barangay residency verified.');
    }

    public function test_scholarships_pdf_report_returns_valid_pdf(): void
    {
        ScholarshipApplication::create([
            'student_id' => $this->student->id,
            'scholarship_type' => 'Iskolar_ni_Rizal',
            'semester' => '1st',
            'academic_year' => '2026-2027',
            'status' => 'approved',
            'eligibility_verified' => true,
            'eligibility_status' => 'eligible',
        ]);

        $response = $this->actingAs($this->staff)
            ->get('/scholarships/report/pdf?type=INR&status=approved');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
    }

    public function test_insurance_pdf_report_returns_valid_pdf(): void
    {
        InsuranceClaim::create([
            'student_id' => $this->student->id,
            'incident_description' => 'Sports clinic consultation after intramurals.',
            'incident_date' => now()->subDays(2)->toDateString(),
            'status' => 'pending',
        ]);

        $indexResponse = $this->actingAs($this->staff)->get('/insurance');
        $indexResponse->assertOk();
        $indexResponse->assertSee('data-live-sync-href="insurance-pdf-report"', false);

        $response = $this->actingAs($this->staff)
            ->get('/insurance/report/pdf?status=pending');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
    }
}
