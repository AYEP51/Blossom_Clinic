<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('missed_check_in_at')->nullable();
            $table->index(['appointment_status', 'appointment_date', 'appointment_time'], 'appointments_check_in_deadline_idx');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_check_in_deadline_idx');
            $table->dropColumn('missed_check_in_at');
        });
    }
};
