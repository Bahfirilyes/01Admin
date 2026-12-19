<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Administrateur de l'admin central. Identifiants lus dans .env : ADMIN01_EMAIL / ADMIN01_PASSWORD. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN01_EMAIL', 'admin@01solutions.test')],
            ['name' => 'Administrateur', 'password' => env('ADMIN01_PASSWORD', 'change-me'), 'role' => 'admin']
        );
    }
}
