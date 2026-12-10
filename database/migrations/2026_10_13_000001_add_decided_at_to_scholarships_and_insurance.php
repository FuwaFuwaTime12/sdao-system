<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table) {
            $table->timestamp('decided_at')->nullable()->after('status');
        });

        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->timestamp('decided_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table) {
            $table->dropColumn('decided_at');
        });

        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->dropColumn('decided_at');
        });
    }
};
