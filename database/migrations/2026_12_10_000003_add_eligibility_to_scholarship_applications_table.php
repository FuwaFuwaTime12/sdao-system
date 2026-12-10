<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table) {
            $table->boolean('eligibility_verified')->default(false)->after('status');
            $table->string('eligibility_status')->default('pending')->after('eligibility_verified');
            $table->text('eligibility_notes')->nullable()->after('eligibility_status');
        });
    }

    public function down(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table) {
            $table->dropColumn(['eligibility_verified', 'eligibility_status', 'eligibility_notes']);
        });
    }
};
