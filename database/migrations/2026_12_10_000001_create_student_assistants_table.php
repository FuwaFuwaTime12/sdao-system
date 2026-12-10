<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_assistants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('assigned_office');
            $table->decimal('monthly_quota_hours', 6, 2)->default(40.00);
            $table->decimal('term_quota_hours', 6, 2)->default(160.00);
            $table->string('status')->default('active'); // active, inactive, completed
            $table->date('start_date');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_assistants');
    }
};
