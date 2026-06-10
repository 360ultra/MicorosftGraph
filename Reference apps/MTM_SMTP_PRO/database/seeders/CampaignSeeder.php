<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Campaign;
use App\Models\User;
use App\Models\EmailList;

class CampaignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();
        $emailList = \App\Models\EmailList::first();

        if ($user && $emailList) {
            Campaign::create([
                'user_id' => $user->id,
                'name' => 'Welcome Campaign',
                'subject' => 'Welcome to MTM_SMTP_PRO!',
                'body' => '<h1>Welcome!</h1><p>Thank you for joining our platform.</p>',
                'status' => 'draft',
                'total_emails' => 0,
            ]);

            Campaign::create([
                'user_id' => $user->id,
                'name' => 'Product Launch',
                'subject' => 'New Features Available!',
                'body' => '<h1>New Features!</h1><p>Check out our latest updates.</p>',
                'status' => 'draft',
                'total_emails' => 0,
            ]);
        }
    }
}
