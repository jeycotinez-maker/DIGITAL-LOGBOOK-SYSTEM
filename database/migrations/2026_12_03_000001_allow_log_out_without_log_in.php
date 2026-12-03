<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dateTime('time_in')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('attendances')->whereNull('time_in')->exists()) {
            throw new RuntimeException('Cannot make time_in required while Log Out-only records exist.');
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->dateTime('time_in')->nullable(false)->change();
        });
    }
};
