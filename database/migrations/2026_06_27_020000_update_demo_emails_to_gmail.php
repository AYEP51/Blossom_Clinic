<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Demo account emails must pass the Gmail-only login and register validation.
        $emailMap = [
            'admin@blossom.test' => 'admin.blossom@gmail.com',
            'doctor@blossom.test' => 'doctor.blossom@gmail.com',
            'doctor.liyana@blossom.test' => 'doctor.liyana.blossom@gmail.com',
            'patient@blossom.test' => 'patient.blossom@gmail.com',
            'amir@blossom.test' => 'amir.blossom@gmail.com',
        ];

        foreach ($emailMap as $oldEmail => $newEmail) {
            DB::table('users')->where('email', $oldEmail)->update(['email' => $newEmail]);
            DB::table('patients')->where('email', $oldEmail)->update(['email' => $newEmail]);
            DB::table('doctors')->where('email', $oldEmail)->update(['email' => $newEmail]);
            DB::table('admin_profiles')->where('email', $oldEmail)->update(['email' => $newEmail]);
        }
    }

    public function down(): void
    {
        $emailMap = [
            'admin.blossom@gmail.com' => 'admin@blossom.test',
            'doctor.blossom@gmail.com' => 'doctor@blossom.test',
            'doctor.liyana.blossom@gmail.com' => 'doctor.liyana@blossom.test',
            'patient.blossom@gmail.com' => 'patient@blossom.test',
            'amir.blossom@gmail.com' => 'amir@blossom.test',
        ];

        foreach ($emailMap as $oldEmail => $newEmail) {
            DB::table('users')->where('email', $oldEmail)->update(['email' => $newEmail]);
            DB::table('patients')->where('email', $oldEmail)->update(['email' => $newEmail]);
            DB::table('doctors')->where('email', $oldEmail)->update(['email' => $newEmail]);
            DB::table('admin_profiles')->where('email', $oldEmail)->update(['email' => $newEmail]);
        }
    }
};
