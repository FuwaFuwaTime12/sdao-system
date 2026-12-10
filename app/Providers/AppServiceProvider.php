<?php

namespace App\Providers;

use App\Models\InsuranceClaim;
use App\Models\Intervention;
use App\Models\ScholarshipApplication;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        View::composer('layouts.app', function ($view) {
            $navAlerts = [
                'pending_scholarships' => 0,
                'pending_insurance' => 0,
                'ongoing_interventions' => 0,
                'total' => 0,
            ];

            try {
                if (Auth::check() && Schema::hasTable('scholarship_applications')) {
                    $pendingScholarships = ScholarshipApplication::where('status', 'pending')->count();
                    $pendingInsurance = InsuranceClaim::where('status', 'pending')->count();
                    $ongoingInterventions = Intervention::where('status', 'ongoing')->count();

                    $navAlerts = [
                        'pending_scholarships' => $pendingScholarships,
                        'pending_insurance' => $pendingInsurance,
                        'ongoing_interventions' => $ongoingInterventions,
                        'total' => $pendingScholarships + $pendingInsurance,
                    ];
                }
            } catch (\Throwable $e) {
                // Keep zero defaults if tables are unavailable during bootstrap/CLI tasks
            }

            $view->with('navAlerts', $navAlerts);
        });
    }
}
