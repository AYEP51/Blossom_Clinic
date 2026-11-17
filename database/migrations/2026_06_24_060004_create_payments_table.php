<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('payment_amount', 8, 2)->default(80.00);
            $table->string('payment_method')->default('FPX');
            // A later migration adds "cancelled"; keep the PostgreSQL column extensible.
            if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
                $table->string('payment_status', 20)->default('pending');
            } else {
                $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            }
            $table->timestamp('payment_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
