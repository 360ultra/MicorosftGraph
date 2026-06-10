<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@mtm-smtp-pro.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Default admin user:');
        $this->command->info('Email: admin@mtm-smtp-pro.com');
        $this->command->info('Password: admin123');
        $this->command->info($user->wasRecentlyCreated ? 'User created successfully.' : 'User already exists.');
    }
} 