<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users',function(Blueprint $t){$t->boolean('email_updates')->default(false);$t->boolean('email_second_factor')->default(false);});
  Schema::create('identity_reviews',function(Blueprint $t){$t->id();$t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();$t->string('document_path');$t->string('mime');$t->string('status')->default('pending');$t->text('review_note')->nullable();$t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('identity_reviews');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['email_updates','email_second_factor']));}
};
