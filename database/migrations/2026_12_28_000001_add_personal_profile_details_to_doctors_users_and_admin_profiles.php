<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            if (! Schema::hasColumn('doctors', 'ic_number')) {
                $table->string('ic_number', 30)->nullable()->after('doctor_name');
            }
            if (! Schema::hasColumn('doctors', 'gender')) {
                $table->string('gender', 20)->nullable()->after('email');
            }
            if (! Schema::hasColumn('doctors', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('doctors', 'address')) {
                $table->string('address', 255)->nullable()->after('date_of_birth');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'ic_number')) {
                $table->string('ic_number', 30)->nullable()->after('display_name');
            }
            if (! Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number', 30)->nullable()->after('ic_number');
            }
            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 20)->nullable()->after('phone_number');
            }
            if (! Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->string('address', 255)->nullable()->after('date_of_birth');
            }
        });

        Schema::table('admin_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('admin_profiles', 'ic_number')) {
                $table->string('ic_number', 30)->nullable()->after('admin_name');
            }
            if (! Schema::hasColumn('admin_profiles', 'gender')) {
                $table->string('gender', 20)->nullable()->after('phone_number');
            }
            if (! Schema::hasColumn('admin_profiles', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('admin_profiles', 'address')) {
                $table->string('address', 255)->nullable()->after('date_of_birth');
            }
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            foreach (['ic_number', 'gender', 'date_of_birth', 'address'] as $col) {
                if (Schema::hasColumn('doctors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['ic_number', 'phone_number', 'gender', 'date_of_birth', 'address'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('admin_profiles', function (Blueprint $table) {
            foreach (['ic_number', 'gender', 'date_of_birth', 'address'] as $col) {
                if (Schema::hasColumn('admin_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
