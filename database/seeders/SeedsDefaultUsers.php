<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait SeedsDefaultUsers
{
    /**
     * Create a seeded user without modifying existing accounts.
     *
     * In production, never uses the literal password "password": uses a non-empty
     * SEED_DEFAULT_PASSWORD env value (when not "password"), or a random 16-char
     * password printed once via warn() when the account is newly created.
     */
    protected function firstOrCreateSeededUser(string $email, string $name, string $role): User
    {
        $existing = User::where('email', $email)->first();

        if ($existing !== null) {
            return $existing;
        }

        $isGeneratedRandom = false;
        $plainPassword = 'password';

        if (app()->isProduction()) {
            $configuredPassword = env('SEED_DEFAULT_PASSWORD');

            if (is_string($configuredPassword) && trim($configuredPassword) !== '' && $configuredPassword !== 'password') {
                $plainPassword = $configuredPassword;
            } else {
                $plainPassword = Str::random(16);
                $isGeneratedRandom = true;
            }
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($plainPassword),
                'role' => $role,
            ]
        );

        if ($user->wasRecentlyCreated && $isGeneratedRandom) {
            $this->command?->warn("Created account {$user->email} with generated password: {$plainPassword}");
        }

        return $user;
    }
}
