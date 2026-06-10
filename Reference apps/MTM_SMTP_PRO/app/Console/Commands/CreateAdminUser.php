<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an admin user for the application';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Check if admin user already exists
        $existingUser = User::where('email', 'admin@mtm.com')->first();
        
        if ($existingUser) {
            $this->info('Admin user already exists!');
            $this->info('Email: admin@mtm.com');
            $this->info('Password: password123');
            return;
        }

        // Create admin user
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@mtm.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        $this->info('Admin user created successfully!');
        $this->info('Email: admin@mtm.com');
        $this->info('Password: password123');
    }
}
