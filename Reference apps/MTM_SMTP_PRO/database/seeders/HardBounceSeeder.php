<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\HardBounce;
use App\Models\User;
use App\Models\Campaign;
use App\Models\EmailList;

class HardBounceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        $user = $users->first();
        $campaigns = Campaign::where('user_id', $user->id)->get();
        $emailLists = EmailList::where('user_id', $user->id)->get();

        $bounceData = [
            // Hard bounces
            [
                'email' => 'hard1@nonexistent.com',
                'bounce_type' => 'hard',
                'bounce_category' => 'domain_not_found',
                'bounce_code' => '550',
                'bounce_message' => 'Domain not found',
                'smtp_response' => '550 5.1.2 Domain not found',
                'is_processed' => false,
                'bounced_at' => now()->subDays(2),
            ],
            [
                'email' => 'hard2@invalid.com',
                'bounce_type' => 'hard',
                'bounce_category' => 'user_not_found',
                'bounce_code' => '550',
                'bounce_message' => 'User not found',
                'smtp_response' => '550 5.1.1 User not found',
                'is_processed' => false,
                'bounced_at' => now()->subDays(1),
            ],
            [
                'email' => 'hard3@policy.com',
                'bounce_type' => 'hard',
                'bounce_category' => 'policy_violation',
                'bounce_code' => '550',
                'bounce_message' => 'Policy violation',
                'smtp_response' => '550 5.7.1 Policy violation',
                'is_processed' => true,
                'processed_at' => now()->subHours(6),
                'bounced_at' => now()->subDays(3),
            ],
            [
                'email' => 'hard4@invalid-email.com',
                'bounce_type' => 'hard',
                'bounce_category' => 'invalid_email',
                'bounce_code' => '550',
                'bounce_message' => 'Invalid email address',
                'smtp_response' => '550 5.1.3 Invalid email address',
                'is_processed' => false,
                'bounced_at' => now()->subHours(12),
            ],

            // Soft bounces
            [
                'email' => 'soft1@quota.com',
                'bounce_type' => 'soft',
                'bounce_category' => 'quota_exceeded',
                'bounce_code' => '552',
                'bounce_message' => 'Mailbox quota exceeded',
                'smtp_response' => '552 5.2.2 Mailbox quota exceeded',
                'is_processed' => false,
                'bounced_at' => now()->subDays(1),
            ],
            [
                'email' => 'soft2@full.com',
                'bounce_type' => 'soft',
                'bounce_category' => 'mailbox_full',
                'bounce_code' => '552',
                'bounce_message' => 'Mailbox full',
                'smtp_response' => '552 5.2.2 Mailbox full',
                'is_processed' => false,
                'bounced_at' => now()->subHours(8),
            ],
            [
                'email' => 'soft3@temporary.com',
                'bounce_type' => 'soft',
                'bounce_category' => 'temporary_failure',
                'bounce_code' => '451',
                'bounce_message' => 'Temporary failure',
                'smtp_response' => '451 4.3.0 Temporary failure',
                'is_processed' => false,
                'bounced_at' => now()->subHours(4),
            ],

            // Blocked
            [
                'email' => 'blocked1@server.com',
                'bounce_type' => 'blocked',
                'bounce_category' => 'policy_violation',
                'bounce_code' => '554',
                'bounce_message' => 'Access denied',
                'smtp_response' => '554 5.7.1 Access denied',
                'is_processed' => false,
                'bounced_at' => now()->subDays(2),
            ],
            [
                'email' => 'blocked2@firewall.com',
                'bounce_type' => 'blocked',
                'bounce_category' => 'policy_violation',
                'bounce_code' => '554',
                'bounce_message' => 'Blocked by firewall',
                'smtp_response' => '554 5.7.1 Blocked by firewall',
                'is_processed' => true,
                'processed_at' => now()->subHours(2),
                'bounced_at' => now()->subDays(1),
            ],

            // Spam
            [
                'email' => 'spam1@filter.com',
                'bounce_type' => 'spam',
                'bounce_category' => 'spam_detected',
                'bounce_code' => '550',
                'bounce_message' => 'Marked as spam',
                'smtp_response' => '550 5.7.1 Marked as spam',
                'is_processed' => false,
                'bounced_at' => now()->subHours(6),
            ],
            [
                'email' => 'spam2@detector.com',
                'bounce_type' => 'spam',
                'bounce_category' => 'spam_detected',
                'bounce_code' => '550',
                'bounce_message' => 'Spam detected',
                'smtp_response' => '550 5.7.1 Spam detected',
                'is_processed' => true,
                'processed_at' => now()->subHours(1),
                'bounced_at' => now()->subDays(1),
            ],

            // Complaints
            [
                'email' => 'complaint1@user.com',
                'bounce_type' => 'complaint',
                'bounce_category' => 'policy_violation',
                'bounce_code' => '550',
                'bounce_message' => 'User complaint',
                'smtp_response' => '550 5.7.1 User complaint',
                'is_processed' => false,
                'bounced_at' => now()->subHours(3),
            ],
            [
                'email' => 'complaint2@reporter.com',
                'bounce_type' => 'complaint',
                'bounce_category' => 'policy_violation',
                'bounce_code' => '550',
                'bounce_message' => 'Spam complaint',
                'smtp_response' => '550 5.7.1 Spam complaint',
                'is_processed' => true,
                'processed_at' => now()->subHours(5),
                'bounced_at' => now()->subDays(1),
            ],

            // Unsubscribed
            [
                'email' => 'unsub1@user.com',
                'bounce_type' => 'unsubscribed',
                'bounce_category' => 'unknown',
                'bounce_code' => '550',
                'bounce_message' => 'User unsubscribed',
                'smtp_response' => '550 5.7.1 User unsubscribed',
                'is_processed' => false,
                'bounced_at' => now()->subHours(2),
            ],
            [
                'email' => 'unsub2@optout.com',
                'bounce_type' => 'unsubscribed',
                'bounce_category' => 'unknown',
                'bounce_code' => '550',
                'bounce_message' => 'Opt-out request',
                'smtp_response' => '550 5.7.1 Opt-out request',
                'is_processed' => true,
                'processed_at' => now()->subHours(4),
                'bounced_at' => now()->subDays(1),
            ],

            // More processed bounces
            [
                'email' => 'processed1@example.com',
                'bounce_type' => 'hard',
                'bounce_category' => 'user_not_found',
                'bounce_code' => '550',
                'bounce_message' => 'User not found',
                'smtp_response' => '550 5.1.1 User not found',
                'is_processed' => true,
                'processed_at' => now()->subDays(1),
                'bounced_at' => now()->subDays(5),
            ],
            [
                'email' => 'processed2@example.com',
                'bounce_type' => 'soft',
                'bounce_category' => 'mailbox_full',
                'bounce_code' => '552',
                'bounce_message' => 'Mailbox full',
                'smtp_response' => '552 5.2.2 Mailbox full',
                'is_processed' => true,
                'processed_at' => now()->subDays(2),
                'bounced_at' => now()->subDays(7),
            ],
        ];

        foreach ($bounceData as $data) {
            $bounceData = array_merge($data, ['user_id' => $user->id]);
            
            // Randomly assign campaign and email list if available
            if (!$campaigns->isEmpty() && rand(0, 1)) {
                $bounceData['campaign_id'] = $campaigns->random()->id;
            }
            
            if (!$emailLists->isEmpty() && rand(0, 1)) {
                $bounceData['email_list_id'] = $emailLists->random()->id;
            }

            HardBounce::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'email' => $data['email']
                ],
                $bounceData
            );
        }

        $this->command->info('Hard Bounce seeded successfully with ' . count($bounceData) . ' entries.');
    }
}
