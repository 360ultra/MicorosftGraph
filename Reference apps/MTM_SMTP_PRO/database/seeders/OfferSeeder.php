<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Offer;
use App\Models\User;

class OfferSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();

        if ($user) {
            Offer::create([
                'user_id' => $user->id,
                'name' => 'Premium Hosting Package',
                'description' => 'High-performance hosting with 99.9% uptime guarantee',
                'category' => 'Hosting',
                'vertical' => 'Technology',
                'payout' => 50.00,
                'payout_type' => 'cpa',
                'geo_targeting' => ['US', 'CA', 'UK'],
                'daily_cap' => 100,
                'total_cap' => 1000,
                'status' => 'active',
                'is_active' => true,
                'settings' => [
                    'tracking_link' => 'https://example.com/hosting?ref=mtm',
                    'creatives' => ['banner1.jpg', 'banner2.jpg']
                ],
            ]);

            Offer::create([
                'user_id' => $user->id,
                'name' => 'SEO Optimization Service',
                'description' => 'Professional SEO services to improve your website ranking',
                'category' => 'Marketing',
                'vertical' => 'Business',
                'payout' => 75.00,
                'payout_type' => 'cpa',
                'geo_targeting' => ['US', 'CA'],
                'daily_cap' => 50,
                'total_cap' => 500,
                'status' => 'active',
                'is_active' => true,
                'settings' => [
                    'tracking_link' => 'https://example.com/seo?ref=mtm',
                    'creatives' => ['seo-banner.jpg']
                ],
            ]);
        }
    }
}
