<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lockers', function (Blueprint $table) {
            $table->string('floor')->nullable()->after('location');
            $table->string('contract_file_path')->nullable()->after('assigned_at');
            $table->string('contract_file_name')->nullable()->after('contract_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('lockers', function (Blueprint $table) {
            $table->dropColumn(['floor', 'contract_file_path', 'contract_file_name']);
        });
    }
};
