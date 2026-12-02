<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_SEED_PASSWORD');

        if (! is_string($password) || $password === '') {
            throw new \RuntimeException(
                'Add ADMIN_SEED_PASSWORD to your local .env file first.'
            );
        }

        $admin = User::firstOrNew([
            'email' => env('ADMIN_SEED_EMAIL', 'admin@example.test'),
        ]);

        $admin->name = 'Local Admin';
        $admin->password = $password;
        $admin->role = 'super_admin';
        $admin->save();
    }
}
