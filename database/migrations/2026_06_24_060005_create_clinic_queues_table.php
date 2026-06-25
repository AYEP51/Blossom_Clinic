<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clinic_queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('queue_number')->nullable();
            $table->enum('queue_status', [
                'pending_payment',
                'awaiting_scan',
                'waiting',
                'called',
                'in_consultation',
                'completed',
            ])->default('pending_payment');
            $table->string('qr_code')->unique();
            $table->timestamp('check_in_time')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('room')->default('Room 2');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_queues');
    }
};
