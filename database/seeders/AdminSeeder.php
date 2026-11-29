<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Change these in your .env (ADMIN_EMAIL / ADMIN_PASSWORD) before showing the project to anyone.
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@tutormatch.bd')],
            [
                'name' => 'Platform Admin',
                'password' => env('ADMIN_PASSWORD', 'Admin@12345'),   // hashed automatically by the User model
                'role' => 'admin',
                'status' => 'active',
                'phone' => '01700000000',
            ]
        );
    }
}
