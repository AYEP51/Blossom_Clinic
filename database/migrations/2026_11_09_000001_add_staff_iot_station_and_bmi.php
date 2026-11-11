<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // The original MySQL enum does not allow staff accounts.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'patient'");
        }
        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('bmi', 5, 2)->nullable()->after('weight_kg');
        });
        Schema::create('iot_stations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Clinic station');
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('sensor_active')->default(false);
            $table->string('status')->default('ready');
            $table->timestamp('last_camera_seen_at')->nullable();
            $table->timestamp('last_sensor_seen_at')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamp('measured_at')->nullable();
            $table->timestamps();
        });
        DB::table('iot_stations')->insert(['id' => 1, 'name' => 'Reception station', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_stations');
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('bmi'));
        // Keep the role column flexible so existing staff accounts are not lost.
    }
};
