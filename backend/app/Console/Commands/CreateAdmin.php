<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';
    protected $description = 'Create the first administrator, or promote an existing account, without a default password';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->ask('Admin email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error('That is not a valid email address.');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            if (!$this->confirm('This account already exists. Make it an administrator? Its password is not changed.')) return self::FAILURE;
        } else {
            $name = trim((string) $this->ask('Display name', 'TruthHubBD Admin'));
            $password = (string) $this->secret('Password (at least 12 characters; typing is hidden)');
            if (Validator::make(['password' => $password], ['password' => ['required', Password::min(12)]])->fails()) {
                $this->error('Use a password of at least 12 characters.');
                return self::FAILURE;
            }
            $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        }

        $user->forceFill(['role' => 'admin', 'email_verified_at' => $user->email_verified_at ?: now()])->save();
        $this->info($email.' is now an administrator.');
        return self::SUCCESS;
    }
}
