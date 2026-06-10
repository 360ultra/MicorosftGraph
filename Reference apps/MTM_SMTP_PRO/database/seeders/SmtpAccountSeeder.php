<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\SmtpAccount;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class SmtpAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();
        
        if (!$user) {
            $user = User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
            ]);
        }

        // Create sample SMTP accounts
        $accounts = [
            [
                'provider' => 'office365',
                'email' => 'test@outlook.com',
                'password' => 'testpassword123',
                'smtp_host' => 'smtp.office365.com',
                'smtp_port' => 587,
                'daily_limit' => 1000,
                'hourly_limit' => 100,
                'monthly_limit' => 25000,
                'weekly_limit' => 5000,
                'health_score' => 0.95,
                'notes' => 'Test Office 365 account',
            ],
            [
                'provider' => 'gmail',
                'email' => 'test@gmail.com',
                'password' => 'testpassword123',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'daily_limit' => 500,
                'hourly_limit' => 50,
                'monthly_limit' => 10000,
                'weekly_limit' => 2000,
                'health_score' => 0.88,
                'notes' => 'Test Gmail account',
            ],
            [
                'provider' => 'yahoo',
                'email' => 'test@yahoo.com',
                'password' => 'testpassword123',
                'smtp_host' => 'smtp.mail.yahoo.com',
                'smtp_port' => 587,
                'daily_limit' => 300,
                'hourly_limit' => 30,
                'monthly_limit' => 5000,
                'weekly_limit' => 1000,
                'health_score' => 0.75,
                'notes' => 'Test Yahoo account',
            ],
        ];

        foreach ($accounts as $accountData) {
            SmtpAccount::create([
                'user_id' => $user->id,
                'provider' => $accountData['provider'],
                'email' => $accountData['email'],
                'password' => Crypt::encryptString($accountData['password']),
                'smtp_host' => $accountData['smtp_host'],
                'smtp_port' => $accountData['smtp_port'],
                'is_active' => true,
                'daily_limit' => $accountData['daily_limit'],
                'hourly_limit' => $accountData['hourly_limit'],
                'monthly_limit' => $accountData['monthly_limit'],
                'weekly_limit' => $accountData['weekly_limit'],
                'health_score' => $accountData['health_score'],
                'notes' => $accountData['notes'],
            ]);
        }
    }
}
