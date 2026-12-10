<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LockerController;
use App\Http\Controllers\EnrollmentDocumentController;
use App\Http\Controllers\ScholarshipController;
use App\Http\Controllers\UaebController;
use App\Http\Controllers\InsuranceController;
use App\Http\Controllers\DrugTestController;
use App\Http\Controllers\InterventionController;
use App\Http\Controllers\StudentAssistantController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', fn() => redirect()->route('login'));

Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Students (global registration with uniqueness enforcement)
    Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');

    // Lockers
    Route::get('/lockers', [LockerController::class, 'index'])->name('lockers.index');
    Route::get('/lockers/report/pdf', [LockerController::class, 'exportPdf'])->name('lockers.report.pdf');
    Route::get('/lockers/{locker}/contract/preview', [LockerController::class, 'previewContract'])->name('lockers.contract.preview');
    Route::get('/lockers/{locker}/contract/download', [LockerController::class, 'downloadContract'])->name('lockers.contract.download');
    Route::post('/lockers/{locker}/assign', [LockerController::class, 'assign'])->name('lockers.assign');
    Route::post('/lockers/{locker}/reassign', [LockerController::class, 'reassign'])->name('lockers.reassign');
    Route::post('/lockers/{locker}/release', [LockerController::class, 'release'])->name('lockers.release');
    Route::post('/lockers/{locker}/toggle-maintenance', [LockerController::class, 'toggleMaintenance'])->name('lockers.toggle-maintenance');
    Route::patch('/lockers/{locker}', [LockerController::class, 'update'])->name('lockers.update');

    // Enrollment Documents
    Route::get('/documents', [EnrollmentDocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/report/pdf', [EnrollmentDocumentController::class, 'exportPdf'])->name('documents.report.pdf');
    Route::get('/documents/preview/{document}', [EnrollmentDocumentController::class, 'preview'])->name('documents.preview');
    Route::get('/documents/download/{document}', [EnrollmentDocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{student}/report/pdf', [EnrollmentDocumentController::class, 'exportStudentPdf'])->name('documents.student.report.pdf');
    Route::get('/documents/{student}', [EnrollmentDocumentController::class, 'show'])->name('documents.show');
    Route::post('/documents', [EnrollmentDocumentController::class, 'store'])->name('documents.store');
    Route::delete('/documents/{document}', [EnrollmentDocumentController::class, 'destroy'])->name('documents.destroy');

    // CHED / Iskolar ni Rizal Scholarships
    Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
    Route::get('/scholarships/report/pdf', [ScholarshipController::class, 'exportPdf'])->name('scholarships.report.pdf');
    Route::get('/scholarships/create', [ScholarshipController::class, 'create'])->name('scholarships.create');
    Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
    Route::get('/scholarships/{application}', [ScholarshipController::class, 'show'])->name('scholarships.show');
    Route::patch('/scholarships/{application}/eligibility', [ScholarshipController::class, 'updateEligibility'])->name('scholarships.eligibility');
    Route::patch('/scholarships/{application}/status', [ScholarshipController::class, 'updateStatus'])->name('scholarships.updateStatus');
    Route::match(['put', 'patch', 'post'], '/scholarships/{application}', [ScholarshipController::class, 'updateStatus'])->name('scholarships.update');

    // UAEB Scholars
    Route::get('/uaeb', [UaebController::class, 'index'])->name('uaeb.index');
    Route::get('/uaeb/report/pdf', [UaebController::class, 'exportRosterPdf'])->name('uaeb.report.pdf');
    Route::get('/uaeb/analytics', [UaebController::class, 'analytics'])->name('uaeb.analytics');
    Route::get('/uaeb/analytics/export', [UaebController::class, 'exportAnalytics'])->name('uaeb.analytics.export');
    Route::get('/uaeb/analytics/report/pdf', [UaebController::class, 'exportAnalyticsPdf'])->name('uaeb.analytics.report.pdf');
    Route::post('/uaeb/import-nuis', [UaebController::class, 'importNuis'])->name('uaeb.import-nuis');
    Route::get('/uaeb/import-nuis/sample', [UaebController::class, 'downloadNuisSample'])->name('uaeb.import-nuis.sample');
    Route::get('/uaeb/create', [UaebController::class, 'create'])->name('uaeb.create');
    Route::post('/uaeb', [UaebController::class, 'store'])->name('uaeb.store');
    Route::get('/uaeb/{scholar}', [UaebController::class, 'show'])->name('uaeb.show');
    Route::post('/uaeb/{scholar}/academic', [UaebController::class, 'storeAcademic'])->name('uaeb.storeAcademic');
    Route::post('/uaeb/{scholar}/academic-records', [UaebController::class, 'storeAcademic'])->name('uaeb.academic-records.store');
    Route::post('/uaeb/{scholar}/participation', [UaebController::class, 'storeParticipation'])->name('uaeb.storeParticipation');
    Route::post('/uaeb/{scholar}/participation-records', [UaebController::class, 'storeParticipation'])->name('uaeb.participation-records.store');
    Route::patch('/uaeb/{scholar}', [UaebController::class, 'update'])->name('uaeb.update');

    // Insurance
    Route::get('/insurance', [InsuranceController::class, 'index'])->name('insurance.index');
    Route::get('/insurance/report/pdf', [InsuranceController::class, 'exportPdf'])->name('insurance.report.pdf');
    Route::get('/insurance/create', [InsuranceController::class, 'create'])->name('insurance.create');
    Route::post('/insurance', [InsuranceController::class, 'store'])->name('insurance.store');
    Route::get('/insurance/{claim}', [InsuranceController::class, 'show'])->name('insurance.show');
    Route::patch('/insurance/{claim}/status', [InsuranceController::class, 'updateStatus'])->name('insurance.updateStatus');
    Route::match(['put', 'patch', 'post'], '/insurance/{claim}', [InsuranceController::class, 'updateStatus'])->name('insurance.update');

    // Drug Testing
    Route::get('/drug-tests', [DrugTestController::class, 'index'])->name('drug-tests.index');
    Route::get('/drug-tests/report/pdf', [DrugTestController::class, 'exportPdf'])->name('drug-tests.report.pdf');
    Route::get('/drug-tests/create', [DrugTestController::class, 'create'])->name('drug-tests.create');
    Route::post('/drug-tests', [DrugTestController::class, 'store'])->name('drug-tests.store');
    Route::get('/drug-tests/{record}', [DrugTestController::class, 'show'])->name('drug-tests.show');
    Route::patch('/drug-tests/{record}/result', [DrugTestController::class, 'recordResult'])->name('drug-tests.record-result');

    // Interventions
    Route::get('/interventions', [InterventionController::class, 'index'])->name('interventions.index');
    Route::get('/interventions/report/pdf', [InterventionController::class, 'exportPdf'])->name('interventions.report.pdf');
    Route::get('/interventions/{intervention}', [InterventionController::class, 'show'])->name('interventions.show');
    Route::match(['put', 'patch'], '/interventions/{intervention}', [InterventionController::class, 'update'])->name('interventions.update');
    Route::post('/interventions/{intervention}/activities', [InterventionController::class, 'storeActivity'])->name('interventions.activities.store');

    // Student Assistants (Module 7)
    Route::get('/student-assistants', [StudentAssistantController::class, 'index'])->name('student-assistants.index');
    Route::get('/student-assistants/create', [StudentAssistantController::class, 'create'])->name('student-assistants.create');
    Route::post('/student-assistants', [StudentAssistantController::class, 'store'])->name('student-assistants.store');
    Route::get('/student-assistants/analytics', [StudentAssistantController::class, 'analytics'])->name('student-assistants.analytics');
    Route::get('/student-assistants/analytics/report/pdf', [StudentAssistantController::class, 'exportAnalyticsPdf'])->name('student-assistants.analytics.report.pdf');
    Route::get('/student-assistants/report/pdf', [StudentAssistantController::class, 'exportPdf'])->name('student-assistants.report.pdf');
    Route::get('/student-assistants/logs/{log}/preview', [StudentAssistantController::class, 'previewLog'])->name('student-assistants.logs.preview');
    Route::get('/student-assistants/logs/{log}/download', [StudentAssistantController::class, 'downloadLog'])->name('student-assistants.logs.download');
    Route::get('/student-assistants/{studentAssistant}', [StudentAssistantController::class, 'show'])->name('student-assistants.show');
    Route::match(['put', 'patch'], '/student-assistants/{studentAssistant}', [StudentAssistantController::class, 'update'])->name('student-assistants.update');
    Route::post('/student-assistants/{studentAssistant}/logs', [StudentAssistantController::class, 'storeLog'])->name('student-assistants.logs.store');
});

require __DIR__.'/auth.php';
