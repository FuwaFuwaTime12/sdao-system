<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Locker;
use App\Models\Student;
use App\Models\UaebParticipation;
use App\Models\UaebScholar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LockersAndUaebTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::factory()->create([
            'name' => 'SDAO Staff',
            'email' => 'staff@sdao.nu-laguna.edu.ph',
        ]);
    }

    public function test_locker_search_and_status_filter_are_properly_grouped(): void
    {
        $student = Student::create([
            'student_number' => '2025-9000001',
            'first_name' => 'SearchTarget',
            'last_name' => 'Alpha',
            'email' => 'alpha@students.nu-laguna.edu.ph',
            'program' => 'BSCS',
            'year_level' => 2,
        ]);

        Locker::create([
            'locker_number' => 'L-901',
            'location' => 'Building A - 2nd Floor',
            'status' => 'occupied',
            'student_id' => $student->id,
            'assigned_at' => now()->subDays(3),
        ]);

        Locker::create([
            'locker_number' => 'L-902',
            'location' => 'Building A - 2nd Floor',
            'status' => 'available',
            'student_id' => null,
            'assigned_at' => null,
        ]);

        // Searching for Alpha while filtering for available MUST NOT return occupied locker L-901
        $availableResponse = $this->actingAs($this->staff)
            ->get('/lockers?search=Alpha&status=available');

        $availableResponse->assertOk();
        $availableResponse->assertDontSee('#L-901');
        $availableResponse->assertSee('No lockers found.');

        // Searching for Alpha while filtering for occupied MUST return L-901 with student ID
        $occupiedResponse = $this->actingAs($this->staff)
            ->get('/lockers?search=Alpha&status=occupied');

        $occupiedResponse->assertOk();
        $occupiedResponse->assertSee('#L-901');
        $occupiedResponse->assertSee('2025-9000001');
        $occupiedResponse->assertSee('Update / Reassign');
    }

    public function test_occupied_locker_can_be_reassigned_and_updated(): void
    {
        $studentA = Student::create([
            'student_number' => '2025-9000011',
            'first_name' => 'Juan',
            'last_name' => 'DelaCruz',
            'email' => 'juan@students.nu-laguna.edu.ph',
            'program' => 'BSIT',
            'year_level' => 3,
        ]);

        $studentB = Student::create([
            'student_number' => '2025-9000012',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@students.nu-laguna.edu.ph',
            'program' => 'BSCS',
            'year_level' => 2,
        ]);

        $locker = Locker::create([
            'locker_number' => 'L-105',
            'location' => 'Main Hallway',
            'status' => 'occupied',
            'student_id' => $studentA->id,
            'assigned_at' => now()->subWeek(),
        ]);

        // Reassign via PATCH /lockers/{locker}
        $patchResponse = $this->actingAs($this->staff)
            ->patch("/lockers/{$locker->id}", [
                'status' => 'occupied',
                'student_id' => $studentB->id,
            ]);

        $patchResponse->assertRedirect();
        $locker->refresh();
        $this->assertSame('occupied', $locker->status);
        $this->assertSame($studentB->id, $locker->student_id);
        $this->assertNotNull($locker->assigned_at);

        // Reassign via POST /lockers/{locker}/reassign
        $reassignResponse = $this->actingAs($this->staff)
            ->post("/lockers/{$locker->id}/reassign", [
                'student_id' => $studentA->id,
            ]);

        $reassignResponse->assertRedirect();
        $locker->refresh();
        $this->assertSame('occupied', $locker->status);
        $this->assertSame($studentA->id, $locker->student_id);
    }

    public function test_lockers_pdf_report_returns_valid_pdf(): void
    {
        $student = Student::create([
            'student_number' => '2025-9000020',
            'first_name' => 'Clara',
            'last_name' => 'Reyes',
            'email' => 'clara@students.nu-laguna.edu.ph',
            'program' => 'BSN',
            'year_level' => 1,
        ]);

        Locker::create([
            'locker_number' => 'L-201',
            'location' => 'East Wing',
            'status' => 'occupied',
            'student_id' => $student->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($this->staff)->get('/lockers/report/pdf');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
    }

    public function test_lockers_can_be_filtered_by_campus_building_floor(): void
    {
        Locker::create([
            'locker_number' => 'L-101',
            'location' => 'Campus Building - 1st Floor, Set A',
            'floor' => '1st Floor',
            'status' => 'available',
        ]);

        Locker::create([
            'locker_number' => 'L-501',
            'location' => 'Campus Building - 5th Floor, Set C',
            'floor' => '5th Floor',
            'status' => 'available',
        ]);

        $response = $this->actingAs($this->staff)->get('/lockers?floor=5th+Floor');

        $response->assertOk();
        $response->assertSee('#L-501');
        $response->assertSee('5th Floor');
        $response->assertDontSee('#L-101');
    }

    public function test_locker_assign_with_contract_preview_download_and_release_cleanup(): void
    {
        Storage::fake('local');

        $student = Student::create([
            'student_number' => '2025-9000033',
            'first_name' => 'Paolo',
            'last_name' => 'Navarro',
            'email' => 'paolo@students.nu-laguna.edu.ph',
            'program' => 'BSIT',
            'year_level' => 2,
        ]);

        $locker = Locker::create([
            'locker_number' => 'L-205',
            'location' => 'Campus Building - 2nd Floor, Set B',
            'floor' => '2nd Floor',
            'status' => 'available',
        ]);

        $fakePdf = UploadedFile::fake()->create('locker-policy-contract.pdf', 120, 'application/pdf');

        $assignResponse = $this->actingAs($this->staff)
            ->post("/lockers/{$locker->id}/assign", [
                'student_id' => $student->id,
                'contract_file' => $fakePdf,
            ]);

        $assignResponse->assertRedirect();
        $locker->refresh();

        $this->assertSame('occupied', $locker->status);
        $this->assertSame($student->id, $locker->student_id);
        $this->assertNotNull($locker->contract_file_path);
        $this->assertSame('locker-policy-contract.pdf', $locker->contract_file_name);
        Storage::disk('local')->assertExists($locker->contract_file_path);

        $storedPath = $locker->contract_file_path;

        // Inline preview
        $previewResponse = $this->actingAs($this->staff)
            ->get("/lockers/{$locker->id}/contract/preview");
        $previewResponse->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResponse->headers->get('Content-Disposition'));

        // Attachment download
        $downloadResponse = $this->actingAs($this->staff)
            ->get("/lockers/{$locker->id}/contract/download");
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResponse->headers->get('Content-Disposition'));

        // Release clears contract columns & deletes stored file
        $releaseResponse = $this->actingAs($this->staff)
            ->post("/lockers/{$locker->id}/release");
        $releaseResponse->assertRedirect();

        $locker->refresh();
        $this->assertSame('available', $locker->status);
        $this->assertNull($locker->student_id);
        $this->assertNull($locker->contract_file_path);
        $this->assertNull($locker->contract_file_name);
        Storage::disk('local')->assertMissing($storedPath);

        // Preview after release returns 404
        $this->actingAs($this->staff)
            ->get("/lockers/{$locker->id}/contract/preview")
            ->assertNotFound();
    }

    public function test_nuis_csv_import_matches_scholars_normalizes_standing_and_skips_unmatched(): void
    {
        $student = Student::create([
            'student_number' => '2024-1022571',
            'first_name' => 'Elena',
            'last_name' => 'Mendoza',
            'email' => 'elena@students.nu-laguna.edu.ph',
            'program' => 'BSCS',
            'year_level' => 3,
        ]);

        $scholar = UaebScholar::create([
            'student_id' => $student->id,
            'scholarship_category' => 'Deans List Scholar',
            'year_granted' => '2025',
            'status' => 'active',
        ]);

        $csvContent = implode("\n", [
            'student_number,academic_year,semester,gpa,academic_standing',
            "2024-1022571,2026-2027,1st Semester,3.85,Dean's List",
            '2099-9999999,2026-2027,1st,3.40,Good Standing',
        ]);

        $file = UploadedFile::fake()->createWithContent('nuis_export.csv', $csvContent);

        $response = $this->actingAs($this->staff)
            ->post('/uaeb/import-nuis', [
                'nuis_csv' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Imported 1 NUIS records; skipped 1 unmatched rows.');

        $this->assertDatabaseHas('academic_records', [
            'uaeb_scholar_id' => $scholar->id,
            'academic_year' => '2026-2027',
            'semester' => '1st',
            'gpa' => 3.85,
            'academic_standing' => 'Deans List',
        ]);
        $this->assertSame(1, AcademicRecord::count());
    }

    public function test_uaeb_normalizes_deans_list_apostrophes_on_manual_record_and_profile_update(): void
    {
        $student = Student::create([
            'student_number' => '2024-1022588',
            'first_name' => 'Marco',
            'last_name' => 'Villanueva',
            'email' => 'marco@students.nu-laguna.edu.ph',
            'program' => 'BSIT',
            'year_level' => 2,
        ]);

        $scholar = UaebScholar::create([
            'student_id' => $student->id,
            'scholarship_category' => 'Academic Excellence',
            'year_granted' => '2025',
            'status' => 'active',
        ]);

        $academicResponse = $this->actingAs($this->staff)
            ->post("/uaeb/{$scholar->id}/academic", [
                'semester' => '2nd Semester',
                'academic_year' => '2026-2027',
                'gpa' => 3.90,
                'standing' => "Dean's List",
            ]);

        $academicResponse->assertRedirect();
        $this->assertDatabaseHas('academic_records', [
            'uaeb_scholar_id' => $scholar->id,
            'semester' => '2nd',
            'academic_standing' => 'Deans List',
        ]);

        $profileResponse = $this->actingAs($this->staff)
            ->patch("/uaeb/{$scholar->id}", [
                'scholarship_category' => "Dean's List Scholar",
                'status' => 'active',
            ]);

        $profileResponse->assertRedirect();
        $scholar->refresh();
        $this->assertSame('Deans List Scholar', $scholar->scholarship_category);
    }

    public function test_uaeb_roster_and_analytics_pdf_reports_return_valid_pdf(): void
    {
        $student = Student::create([
            'student_number' => '2024-1022599',
            'first_name' => 'Sofia',
            'last_name' => 'Bautista',
            'email' => 'sofia@students.nu-laguna.edu.ph',
            'program' => 'BSA',
            'year_level' => 4,
        ]);

        $scholar = UaebScholar::create([
            'student_id' => $student->id,
            'scholarship_category' => 'Deans List Scholar',
            'year_granted' => '2024',
            'status' => 'active',
        ]);

        AcademicRecord::create([
            'uaeb_scholar_id' => $scholar->id,
            'academic_year' => '2026-2027',
            'semester' => '1st',
            'gpa' => 3.75,
            'academic_standing' => 'Deans List',
        ]);

        UaebParticipation::create([
            'uaeb_scholar_id' => $scholar->id,
            'activity_name' => 'SDAO Leadership Summit',
            'activity_date' => now()->toDateString(),
            'hours_rendered' => 6.0,
        ]);

        $rosterResponse = $this->actingAs($this->staff)->get('/uaeb/report/pdf');
        $rosterResponse->assertOk();
        $rosterResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $rosterResponse->getContent());

        $analyticsResponse = $this->actingAs($this->staff)->get('/uaeb/analytics/report/pdf');
        $analyticsResponse->assertOk();
        $analyticsResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $analyticsResponse->getContent());
    }

    public function test_uaeb_analytics_replaces_gpa_trend_chart_with_interactive_category_scholars_list(): void
    {
        $student = Student::create([
            'student_number' => '2024-1022610',
            'first_name' => 'Bianca',
            'last_name' => 'Lopez',
            'email' => 'bianca@students.nu-laguna.edu.ph',
            'program' => 'BSCS',
            'year_level' => 3,
        ]);

        $scholar = UaebScholar::create([
            'student_id' => $student->id,
            'scholarship_category' => 'Deans List Scholar',
            'year_granted' => '2025',
            'status' => 'active',
        ]);

        AcademicRecord::create([
            'uaeb_scholar_id' => $scholar->id,
            'academic_year' => '2026-2027',
            'semester' => '1st',
            'gpa' => 3.88,
            'academic_standing' => 'Deans List',
        ]);

        UaebParticipation::create([
            'uaeb_scholar_id' => $scholar->id,
            'activity_name' => 'COL Community Outreach',
            'activity_date' => now()->toDateString(),
            'hours_rendered' => 5.5,
        ]);

        $response = $this->actingAs($this->staff)->get('/uaeb/analytics');

        $response->assertOk();
        $response->assertDontSee('Average GPA Trend Across Terms');
        $response->assertDontSee('gpaChart');
        $response->assertSee('Category Scholars');
        $response->assertSee('Click a slice or category to view scholars');
        $response->assertSee('Bianca Lopez');
        $response->assertSee('2024-1022610');

        $response->assertViewHas('analytics', function (array $analytics) use ($scholar) {
            $rows = $analytics['category_scholars'] ?? [];
            if (count($rows) !== 1) {
                return false;
            }
            $row = $rows[0];
            return $row['id'] === $scholar->id
                && $row['name'] === 'Bianca Lopez'
                && $row['student_number'] === '2024-1022610'
                && $row['program'] === 'BSCS'
                && $row['year_level'] === 3
                && $row['category_key'] === 'Deans List Scholar'
                && $row['category_label'] === "Dean's List Scholar"
                && $row['category_color'] === '#1b2453'
                && $row['latest_gpa'] === '3.88'
                && $row['latest_standing'] === "Dean's List"
                && $row['total_hours'] === 5.5
                && $row['event_count'] === 1
                && str_ends_with($row['profile_url'], "/uaeb/{$scholar->id}");
        });
    }
}
