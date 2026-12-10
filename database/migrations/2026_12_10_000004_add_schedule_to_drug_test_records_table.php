<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drug_test_records', function (Blueprint $table) {
            $table->date('scheduled_date')->nullable()->after('student_id');
            $table->string('status', 20)->default('completed')->after('scheduled_date');
            $table->date('test_date')->nullable()->change();
            $table->string('result', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('drug_test_records', function (Blueprint $table) {
            $table->dropColumn(['scheduled_date', 'status']);
        });
    }
};
