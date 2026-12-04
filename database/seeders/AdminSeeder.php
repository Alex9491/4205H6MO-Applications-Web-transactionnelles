<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (
            ! is_string($email)
            || trim($email) === ''
            || ! is_string($password)
            || trim($password) === ''
        ) {
            return;
        }

        $user = User::firstOrCreate(
            ['courriel' => trim($email)],
            [
                'nom' => 'Administrateur',
                'motdepasse' => $password,
            ],
        );

        $user->forceFill([
            'role' => User::ROLE_MANAGER,
        ])->save();
    }
}
