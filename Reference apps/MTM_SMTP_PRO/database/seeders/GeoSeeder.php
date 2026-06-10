<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Geo;

class GeoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $geos = [
            // North America
            [
                'name' => 'United States',
                'country_code' => 'US',
                'description' => 'United States of America - Major market for email campaigns',
                'is_active' => true,
            ],
            [
                'name' => 'Canada',
                'country_code' => 'CA',
                'description' => 'Canada - English and French speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Mexico',
                'country_code' => 'MX',
                'description' => 'Mexico - Spanish speaking market',
                'is_active' => true,
            ],

            // Europe
            [
                'name' => 'United Kingdom',
                'country_code' => 'GB',
                'description' => 'United Kingdom - English speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Germany',
                'country_code' => 'DE',
                'description' => 'Germany - German speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'France',
                'country_code' => 'FR',
                'description' => 'France - French speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Italy',
                'country_code' => 'IT',
                'description' => 'Italy - Italian speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Spain',
                'country_code' => 'ES',
                'description' => 'Spain - Spanish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Netherlands',
                'country_code' => 'NL',
                'description' => 'Netherlands - Dutch speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Belgium',
                'country_code' => 'BE',
                'description' => 'Belgium - Dutch and French speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Switzerland',
                'country_code' => 'CH',
                'description' => 'Switzerland - German, French, and Italian speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Austria',
                'country_code' => 'AT',
                'description' => 'Austria - German speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Sweden',
                'country_code' => 'SE',
                'description' => 'Sweden - Swedish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Norway',
                'country_code' => 'NO',
                'description' => 'Norway - Norwegian speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Denmark',
                'country_code' => 'DK',
                'description' => 'Denmark - Danish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Finland',
                'country_code' => 'FI',
                'description' => 'Finland - Finnish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Poland',
                'country_code' => 'PL',
                'description' => 'Poland - Polish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Czech Republic',
                'country_code' => 'CZ',
                'description' => 'Czech Republic - Czech speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Hungary',
                'country_code' => 'HU',
                'description' => 'Hungary - Hungarian speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Romania',
                'country_code' => 'RO',
                'description' => 'Romania - Romanian speaking market',
                'is_active' => true,
            ],

            // Asia-Pacific
            [
                'name' => 'Australia',
                'country_code' => 'AU',
                'description' => 'Australia - English speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'New Zealand',
                'country_code' => 'NZ',
                'description' => 'New Zealand - English speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Japan',
                'country_code' => 'JP',
                'description' => 'Japan - Japanese speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'South Korea',
                'country_code' => 'KR',
                'description' => 'South Korea - Korean speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'China',
                'country_code' => 'CN',
                'description' => 'China - Chinese speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'India',
                'country_code' => 'IN',
                'description' => 'India - Multi-language market',
                'is_active' => true,
            ],
            [
                'name' => 'Singapore',
                'country_code' => 'SG',
                'description' => 'Singapore - Multi-language market',
                'is_active' => true,
            ],
            [
                'name' => 'Malaysia',
                'country_code' => 'MY',
                'description' => 'Malaysia - Multi-language market',
                'is_active' => true,
            ],
            [
                'name' => 'Thailand',
                'country_code' => 'TH',
                'description' => 'Thailand - Thai speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Philippines',
                'country_code' => 'PH',
                'description' => 'Philippines - English and Filipino speaking market',
                'is_active' => true,
            ],

            // South America
            [
                'name' => 'Brazil',
                'country_code' => 'BR',
                'description' => 'Brazil - Portuguese speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Argentina',
                'country_code' => 'AR',
                'description' => 'Argentina - Spanish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Chile',
                'country_code' => 'CL',
                'description' => 'Chile - Spanish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Colombia',
                'country_code' => 'CO',
                'description' => 'Colombia - Spanish speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Peru',
                'country_code' => 'PE',
                'description' => 'Peru - Spanish speaking market',
                'is_active' => true,
            ],

            // Africa
            [
                'name' => 'South Africa',
                'country_code' => 'ZA',
                'description' => 'South Africa - Multi-language market',
                'is_active' => true,
            ],
            [
                'name' => 'Egypt',
                'country_code' => 'EG',
                'description' => 'Egypt - Arabic speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Nigeria',
                'country_code' => 'NG',
                'description' => 'Nigeria - English speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Kenya',
                'country_code' => 'KE',
                'description' => 'Kenya - English and Swahili speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Ghana',
                'country_code' => 'GH',
                'description' => 'Ghana - English speaking market',
                'is_active' => true,
            ],

            // Middle East
            [
                'name' => 'Israel',
                'country_code' => 'IL',
                'description' => 'Israel - Hebrew and Arabic speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Saudi Arabia',
                'country_code' => 'SA',
                'description' => 'Saudi Arabia - Arabic speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'United Arab Emirates',
                'country_code' => 'AE',
                'description' => 'UAE - Arabic and English speaking market',
                'is_active' => true,
            ],
            [
                'name' => 'Turkey',
                'country_code' => 'TR',
                'description' => 'Turkey - Turkish speaking market',
                'is_active' => true,
            ],

            // Regional groupings
            [
                'name' => 'North America',
                'country_code' => 'NA',
                'description' => 'North American region - US, Canada, Mexico',
                'is_active' => true,
            ],
            [
                'name' => 'Europe',
                'country_code' => 'EU',
                'description' => 'European Union and European countries',
                'is_active' => true,
            ],
            [
                'name' => 'Asia-Pacific',
                'country_code' => 'AP',
                'description' => 'Asia-Pacific region',
                'is_active' => true,
            ],
            [
                'name' => 'Latin America',
                'country_code' => 'LA',
                'description' => 'Latin American countries',
                'is_active' => true,
            ],
            [
                'name' => 'Middle East',
                'country_code' => 'ME',
                'description' => 'Middle Eastern countries',
                'is_active' => true,
            ],
            [
                'name' => 'Africa',
                'country_code' => 'AF',
                'description' => 'African continent',
                'is_active' => true,
            ],
            [
                'name' => 'Global',
                'country_code' => 'GL',
                'description' => 'Worldwide targeting',
                'is_active' => true,
            ],
        ];

        foreach ($geos as $geoData) {
            Geo::updateOrCreate(
                ['country_code' => $geoData['country_code']],
                $geoData
            );
        }

        $this->command->info('Geographic locations seeded successfully!');
        $this->command->info('Created ' . count($geos) . ' geographic locations');
    }
} 