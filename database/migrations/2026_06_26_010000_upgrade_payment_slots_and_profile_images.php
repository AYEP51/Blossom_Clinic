<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_date_time_unique');
            $table->string('active_slot_key')->nullable()->after('appointment_time');
        });

        DB::table('appointments')
            ->where('appointment_status', '!=', 'cancelled')
            ->update([
                'active_slot_key' => DB::raw("CONCAT(appointment_date, ' ', appointment_time)"),
            ]);

        Schema::table('appointments', function (Blueprint $table) {
            $table->unique('active_slot_key', 'appointments_active_slot_unique');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_provider')->nullable()->after('payment_method');
            $table->string('gateway_reference')->nullable()->unique()->after('gateway_provider');
            $table->text('checkout_url')->nullable()->after('gateway_reference');
            $table->timestamp('expires_at')->nullable()->after('payment_date');
            $table->timestamp('cancelled_at')->nullable()->after('expires_at');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY payment_status ENUM('pending', 'paid', 'failed', 'refunded', 'cancelled') NOT NULL DEFAULT 'pending'");
        } elseif (DB::getDriverName() === 'pgsql') {
            // Laravel implements PostgreSQL enum columns with a check constraint.
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_payment_status_check');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_payment_status_check CHECK (payment_status IN ('pending', 'paid', 'failed', 'refunded', 'cancelled'))");
        }

        Schema::table('patients', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('address');
        });

        Schema::table('admin_profiles', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('phone_number');
        });
    }

    public function down(): void
    {
        Schema::table('admin_profiles', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending'");
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_payment_status_check');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_payment_status_check CHECK (payment_status IN ('pending', 'paid', 'failed', 'refunded'))");
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['gateway_reference']);
            $table->dropColumn(['gateway_provider', 'gateway_reference', 'checkout_url', 'expires_at', 'cancelled_at']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_active_slot_unique');
            $table->dropColumn('active_slot_key');
            $table->unique(['appointment_date', 'appointment_time'], 'appointments_date_time_unique');
        });
    }
};
