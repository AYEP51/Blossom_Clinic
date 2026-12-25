<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_mail_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 64)->unique();
            $table->string('sender_email', 255)->nullable();
            $table->text('encrypted_token');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE clinic_mail_tokens ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_mail_tokens');
    }
};
