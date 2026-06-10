<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\EmailList;
use App\Models\Email;
use App\Models\User;

class EmailListSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();

        if ($user) {
            // Create sample email lists
            $emailList1 = EmailList::create([
                'user_id' => $user->id,
                'name' => 'Newsletter Subscribers',
                'description' => 'Main newsletter subscriber list',
                'is_active' => true,
            ]);

            $emailList2 = EmailList::create([
                'user_id' => $user->id,
                'name' => 'VIP Customers',
                'description' => 'High-value customer list',
                'is_active' => true,
            ]);

            // Add sample emails to the first list
            $sampleEmails = [
                'john.doe@example.com',
                'jane.smith@example.com',
                'mike.johnson@example.com',
                'sarah.wilson@example.com',
                'david.brown@example.com',
            ];

            foreach ($sampleEmails as $email) {
                Email::create([
                    'email_list_id' => $emailList1->id,
                    'email' => $email,
                    'is_valid' => true,
                ]);
            }

            // Add sample emails to the second list
            $vipEmails = [
                'vip1@example.com',
                'vip2@example.com',
                'vip3@example.com',
            ];

            foreach ($vipEmails as $email) {
                Email::create([
                    'email_list_id' => $emailList2->id,
                    'email' => $email,
                    'is_valid' => true,
                ]);
            }
        }
    }
}
