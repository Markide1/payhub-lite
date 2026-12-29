<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creates the first operator (the person who signs in to the admin panel). Reads PAYHUB_OPERATOR_EMAIL,
 * PAYHUB_OPERATOR_NAME and PAYHUB_OPERATOR_PASSWORD from .env. With no password it generates one and prints
 * it once. Safe to run again: an existing operator is never changed.
 */
class OperatorSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('payhub.operator.email');
        $password = config('payhub.operator.password');

        if (app()->environment('production') && blank($password)) {
            throw new InvalidArgumentException('Set PAYHUB_OPERATOR_PASSWORD before seeding production.');
        }
        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Operator {$email} already exists. Nothing changed.");

            return;
        }

        $generated = blank($password);
        $password = $generated ? Str::password(24) : (string) $password;

        User::create([
            'name' => (string) config('payhub.operator.name'),
            'email' => $email,
            'password' => $password,
            'email_verified_at' => now(),
        ]);

        $this->command?->info("Created operator {$email}.");
        if ($generated) {
            $this->command?->warn("Generated password (shown once): {$password}");
            $this->command?->line('Sign in at /admin, then change it under your profile.');
        }
    }
}
