<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewer_name', 80);
            $table->string('visit_type', 32)->default('general');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public."clinic_feedbacks" ENABLE ROW LEVEL SECURITY');
            $apiRolesExist = DB::table('pg_roles')
                ->whereIn('rolname', ['anon', 'authenticated'])
                ->count() === 2;
            if ($apiRolesExist) {
                DB::statement('REVOKE ALL PRIVILEGES ON TABLE public."clinic_feedbacks" FROM anon, authenticated');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_feedbacks');
    }
};
