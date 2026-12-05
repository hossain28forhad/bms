<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateManagerUser extends Command
{
    protected $signature = 'bms:create-manager';

    protected $description = 'Create a Manager account securely';

    public function handle(): int
    {
        $name = trim($this->ask('Manager name'));
        $email = strtolower(trim($this->ask('Manager email')));

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid name and email.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('This email is already registered.');
            return self::FAILURE;
        }

        $password = $this->secret('Enter password (minimum 12 characters)');
        $confirmation = $this->secret('Confirm password');

        if (
            strlen($password) < 12 ||
            $password !== $confirmation
        ) {
            $this->error('Password must be at least 12 characters and match.');
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->assignRole('Manager');

        $this->info('Manager account created successfully.');

        return self::SUCCESS;
    }
}
