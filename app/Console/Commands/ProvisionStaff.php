<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ProvisionStaff extends Command
{
    protected $signature = 'clinic:provision-staff {email} {--name=Clinic Staff}';
    protected $description = 'Create or update a staff login without putting its password in shell history.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid staff email.');
            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if ($user && $user->role !== 'staff') {
            $this->error('This email belongs to a different role.');
            return self::FAILURE;
        }
        $password = (string) $this->secret('Staff password');
        if (strlen($password) < 10 || ! preg_match('/[A-Za-z]/', $password)
            || ! preg_match('/[0-9]/', $password) || ! preg_match('/[^A-Za-z0-9]/', $password)) {
            $this->error('Password needs 10 characters, letters, numbers and a symbol.');
            return self::FAILURE;
        }
        if ($user) {
            $user->update(['password' => Hash::make($password)]);
            $this->info('Existing staff login password updated.');
        } else {
            User::create(['name' => (string) $this->option('name'), 'email' => $email,
                'role' => 'staff', 'password' => Hash::make($password),
                'avatar' => 'images/avatars/bloom-1.svg']);
            $this->info('Staff login created.');
        }
        return self::SUCCESS;
    }
}
