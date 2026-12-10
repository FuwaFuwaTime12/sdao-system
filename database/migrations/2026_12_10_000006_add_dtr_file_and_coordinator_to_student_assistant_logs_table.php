<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_assistant_logs', function (Blueprint $table) {
            $table->string('dtr_file_path')->nullable()->after('dtr_reference');
            $table->string('dtr_file_name')->nullable()->after('dtr_file_path');
            $table->string('office_coordinator')->nullable()->after('dtr_file_name');
        });
    }

    public function down(): void
    {
        Schema::table('student_assistant_logs', function (Blueprint $table) {
            $table->dropColumn(['dtr_file_path', 'dtr_file_name', 'office_coordinator']);
        });
    }
};
