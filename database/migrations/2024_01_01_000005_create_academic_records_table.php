<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uaeb_scholar_id')->constrained('uaeb_scholars')->cascadeOnDelete();
            $table->enum('semester', ['1st', '2nd', 'Summer']);
            $table->string('academic_year');
            $table->decimal('gpa', 3, 2);
            $table->enum('academic_standing', ['Good Standing', 'Deans List', 'Academic Warning', 'Probation']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_records');
    }
};


