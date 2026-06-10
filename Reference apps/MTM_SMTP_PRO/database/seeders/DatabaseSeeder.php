<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        $this->call([
            AdminUserSeeder::class,
            SmtpAccountSeeder::class,
            EmailListSeeder::class,
            CampaignSeeder::class,
            OfferSeeder::class,
            IspSeeder::class,
            GeoSeeder::class,
            BlacklistSeeder::class,
            // HardBounceSeeder::class, // Temporarily disabled due to model loading issue
        ]);
    }
}
