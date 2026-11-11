<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('clinic_notifications', function(Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('message'); $t->string('url'); $t->timestamp('read_at')->nullable(); $t->timestamps(); });
  Schema::table('appointments', function(Blueprint $t) { $t->decimal('height_cm',5,1)->nullable(); $t->decimal('weight_kg',5,1)->nullable(); $t->timestamp('vitals_recorded_at')->nullable(); });
 }
 public function down(): void { Schema::dropIfExists('clinic_notifications'); Schema::table('appointments',fn(Blueprint $t)=>$t->dropColumn(['height_cm','weight_kg','vitals_recorded_at'])); }
};