<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Blacklist;
use App\Models\User;

class BlacklistSeeder extends Seeder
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

        $blacklistData = [
            // Manual entries
            [
                'email' => 'test@example.com',
                'reason' => 'Test email for development',
                'source' => 'manual',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(5),
                'expires_at' => null, // Permanent
            ],
            [
                'email' => 'spam@spammer.com',
                'reason' => 'Marked as spam by user',
                'source' => 'spam',
                'bounce_type' => 'spam',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(10),
                'expires_at' => null, // Permanent
            ],
            [
                'email' => 'bounce@invalid-domain.com',
                'reason' => 'Hard bounce - domain not found',
                'source' => 'bounce',
                'bounce_type' => 'hard',
                'bounce_message' => '550 Domain not found',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(3),
                'expires_at' => null, // Permanent
            ],
            [
                'email' => 'complaint@user.com',
                'reason' => 'User reported as spam',
                'source' => 'complaint',
                'bounce_type' => 'complaint',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(7),
                'expires_at' => null, // Permanent
            ],
            [
                'email' => 'unsub@user.com',
                'reason' => 'User unsubscribed',
                'source' => 'unsubscribe',
                'bounce_type' => 'unsubscribed',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(2),
                'expires_at' => null, // Permanent
            ],
            [
                'email' => 'temp@example.com',
                'reason' => 'Temporary blacklist for testing',
                'source' => 'manual',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(1),
                'expires_at' => now()->addDays(30), // Expires in 30 days
            ],
            [
                'email' => 'expired@example.com',
                'reason' => 'Expired blacklist entry',
                'source' => 'manual',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(60),
                'expires_at' => now()->subDays(1), // Already expired
            ],
            [
                'email' => 'inactive@example.com',
                'reason' => 'Inactive blacklist entry',
                'source' => 'manual',
                'is_active' => false,
                'blacklisted_at' => now()->subDays(15),
                'expires_at' => null,
            ],
            [
                'email' => 'api@example.com',
                'reason' => 'Added via API',
                'source' => 'api',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(4),
                'expires_at' => null,
            ],
            [
                'email' => 'import@example.com',
                'reason' => 'Imported from file',
                'source' => 'import',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(6),
                'expires_at' => now()->addDays(90), // Expires in 90 days
            ],
            // More sample data
            [
                'email' => 'user1@nonexistent.com',
                'reason' => 'Domain does not exist',
                'source' => 'bounce',
                'bounce_type' => 'hard',
                'bounce_message' => '550 No such user',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(8),
                'expires_at' => null,
            ],
            [
                'email' => 'user2@blocked.com',
                'reason' => 'Server blocked emails',
                'source' => 'bounce',
                'bounce_type' => 'blocked',
                'bounce_message' => '554 Access denied',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(12),
                'expires_at' => null,
            ],
            [
                'email' => 'user3@quota.com',
                'reason' => 'Mailbox quota exceeded',
                'source' => 'bounce',
                'bounce_type' => 'soft',
                'bounce_message' => '552 Mailbox full',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(9),
                'expires_at' => now()->addDays(7), // Short expiry
            ],
            [
                'email' => 'user4@policy.com',
                'reason' => 'Policy violation',
                'source' => 'bounce',
                'bounce_type' => 'hard',
                'bounce_message' => '550 Policy violation',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(11),
                'expires_at' => null,
            ],
            [
                'email' => 'user5@temporary.com',
                'reason' => 'Temporary failure',
                'source' => 'bounce',
                'bounce_type' => 'soft',
                'bounce_message' => '451 Temporary failure',
                'is_active' => true,
                'blacklisted_at' => now()->subDays(14),
                'expires_at' => now()->addDays(14), // 2 weeks
            ],
        ];

        foreach ($blacklistData as $data) {
            Blacklist::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'email' => $data['email']
                ],
                array_merge($data, ['user_id' => $user->id])
            );
        }

        $this->command->info('Blacklist seeded successfully with ' . count($blacklistData) . ' entries.');
    }
}
