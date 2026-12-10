<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uaeb_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uaeb_scholar_id')->constrained('uaeb_scholars')->cascadeOnDelete();
            $table->string('activity_name');
            $table->date('activity_date');
            $table->decimal('hours_rendered', 4, 1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uaeb_participations');
    }
};
