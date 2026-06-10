<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Isp;

class IspSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $isps = [
            // ISPs with specific domains
            [
                'name' => 'Comcast',
                'domain' => 'comcast.com',
                'country_code' => 'US',
                'description' => 'Comcast Corporation is an American telecommunications conglomerate headquartered in Philadelphia, Pennsylvania.',
                'is_active' => true,
                'deliverability_score' => 0.85,
                'daily_limit' => 10000,
                'monthly_limit' => 300000,
                'bounce_rate' => 0.08,
                'spam_score' => 0.12,
                'notes' => 'Major US ISP with good deliverability rates.'
            ],
            [
                'name' => 'Verizon',
                'domain' => 'verizon.com',
                'country_code' => 'US',
                'description' => 'Verizon Communications Inc. is an American multinational telecommunications conglomerate.',
                'is_active' => true,
                'deliverability_score' => 0.88,
                'daily_limit' => 15000,
                'monthly_limit' => 450000,
                'bounce_rate' => 0.06,
                'spam_score' => 0.10,
                'notes' => 'Excellent deliverability and low bounce rates.'
            ],
            [
                'name' => 'AT&T',
                'domain' => 'att.com',
                'country_code' => 'US',
                'description' => 'AT&T Inc. is an American multinational telecommunications holding company.',
                'is_active' => true,
                'deliverability_score' => 0.82,
                'daily_limit' => 12000,
                'monthly_limit' => 360000,
                'bounce_rate' => 0.09,
                'spam_score' => 0.15,
                'notes' => 'Reliable ISP with moderate spam filtering.'
            ],
            [
                'name' => 'Charter Spectrum',
                'domain' => 'charter.com',
                'country_code' => 'US',
                'description' => 'Charter Communications, Inc. is an American telecommunications and mass media company.',
                'is_active' => true,
                'deliverability_score' => 0.79,
                'daily_limit' => 8000,
                'monthly_limit' => 240000,
                'bounce_rate' => 0.11,
                'spam_score' => 0.18,
                'notes' => 'Good coverage but stricter spam filtering.'
            ],
            [
                'name' => 'Cox Communications',
                'domain' => 'cox.com',
                'country_code' => 'US',
                'description' => 'Cox Communications is a privately owned American digital cable television provider.',
                'is_active' => true,
                'deliverability_score' => 0.81,
                'daily_limit' => 9000,
                'monthly_limit' => 270000,
                'bounce_rate' => 0.10,
                'spam_score' => 0.14,
                'notes' => 'Regional ISP with decent deliverability.'
            ],
            [
                'name' => 'CenturyLink',
                'domain' => 'centurylink.com',
                'country_code' => 'US',
                'description' => 'CenturyLink, Inc. is an American telecommunications company.',
                'is_active' => false,
                'deliverability_score' => 0.65,
                'daily_limit' => 5000,
                'monthly_limit' => 150000,
                'bounce_rate' => 0.18,
                'spam_score' => 0.25,
                'notes' => 'Currently inactive due to high bounce rates.'
            ],
            [
                'name' => 'Frontier Communications',
                'domain' => 'frontier.com',
                'country_code' => 'US',
                'description' => 'Frontier Communications Corporation is an American telecommunications company.',
                'is_active' => true,
                'deliverability_score' => 0.75,
                'daily_limit' => 7000,
                'monthly_limit' => 210000,
                'bounce_rate' => 0.13,
                'spam_score' => 0.20,
                'notes' => 'Moderate performance, monitoring closely.'
            ],
            [
                'name' => 'Windstream',
                'domain' => 'windstream.com',
                'country_code' => 'US',
                'description' => 'Windstream Holdings is an American telecommunications company.',
                'is_active' => true,
                'deliverability_score' => 0.78,
                'daily_limit' => 6000,
                'monthly_limit' => 180000,
                'bounce_rate' => 0.12,
                'spam_score' => 0.16,
                'notes' => 'Rural ISP with growing user base.'
            ],
            [
                'name' => 'Mediacom',
                'domain' => 'mediacom.com',
                'country_code' => 'US',
                'description' => 'Mediacom Communications Corporation is an American cable television and communications company.',
                'is_active' => true,
                'deliverability_score' => 0.80,
                'daily_limit' => 7500,
                'monthly_limit' => 225000,
                'bounce_rate' => 0.09,
                'spam_score' => 0.13,
                'notes' => 'Midwest-focused ISP with good performance.'
            ],
            [
                'name' => 'Optimum',
                'domain' => 'optimum.com',
                'country_code' => 'US',
                'description' => 'Optimum is a brand of Altice USA, providing cable television, internet, and telephone services.',
                'is_active' => true,
                'deliverability_score' => 0.83,
                'daily_limit' => 11000,
                'monthly_limit' => 330000,
                'bounce_rate' => 0.07,
                'spam_score' => 0.11,
                'notes' => 'Northeast US provider with strong deliverability.'
            ],
            [
                'name' => 'Rogers',
                'domain' => 'rogers.com',
                'country_code' => 'CA',
                'description' => 'Rogers Communications Inc. is a Canadian communications and media company.',
                'is_active' => true,
                'deliverability_score' => 0.86,
                'daily_limit' => 13000,
                'monthly_limit' => 390000,
                'bounce_rate' => 0.05,
                'spam_score' => 0.09,
                'notes' => 'Major Canadian ISP with excellent metrics.'
            ],
            [
                'name' => 'Bell Canada',
                'domain' => 'bell.ca',
                'country_code' => 'CA',
                'description' => 'Bell Canada is a Canadian telecommunications company.',
                'is_active' => true,
                'deliverability_score' => 0.84,
                'daily_limit' => 12000,
                'monthly_limit' => 360000,
                'bounce_rate' => 0.06,
                'spam_score' => 0.10,
                'notes' => 'Leading Canadian telecommunications provider.'
            ],
            [
                'name' => 'BT Group',
                'domain' => 'bt.com',
                'country_code' => 'GB',
                'description' => 'BT Group plc is a British multinational telecommunications holding company.',
                'is_active' => true,
                'deliverability_score' => 0.87,
                'daily_limit' => 14000,
                'monthly_limit' => 420000,
                'bounce_rate' => 0.05,
                'spam_score' => 0.08,
                'notes' => 'UK\'s largest ISP with excellent deliverability.'
            ],
            [
                'name' => 'Sky Broadband',
                'domain' => 'sky.com',
                'country_code' => 'GB',
                'description' => 'Sky UK Limited is a British telecommunications company.',
                'is_active' => true,
                'deliverability_score' => 0.82,
                'daily_limit' => 10000,
                'monthly_limit' => 300000,
                'bounce_rate' => 0.08,
                'spam_score' => 0.12,
                'notes' => 'Popular UK ISP with good performance.'
            ],
            [
                'name' => 'Deutsche Telekom',
                'domain' => 'telekom.de',
                'country_code' => 'DE',
                'description' => 'Deutsche Telekom AG is a German telecommunications company.',
                'is_active' => true,
                'deliverability_score' => 0.85,
                'daily_limit' => 12500,
                'monthly_limit' => 375000,
                'bounce_rate' => 0.07,
                'spam_score' => 0.11,
                'notes' => 'Germany\'s largest telecommunications provider.'
            ],

            // ISPs that accept all domains (null domain)
            [
                'name' => 'Generic US ISP',
                'domain' => null,
                'country_code' => 'US',
                'description' => 'Generic US internet service provider accepting all domains',
                'is_active' => true,
                'deliverability_score' => 0.75,
                'daily_limit' => 20000,
                'monthly_limit' => 600000,
                'bounce_rate' => 0.06,
                'spam_score' => 0.04,
                'notes' => 'Accepts emails from any domain'
            ],
            [
                'name' => 'Generic European ISP',
                'domain' => null,
                'country_code' => 'DE',
                'description' => 'Generic European internet service provider accepting all domains',
                'is_active' => true,
                'deliverability_score' => 0.72,
                'daily_limit' => 15000,
                'monthly_limit' => 450000,
                'bounce_rate' => 0.07,
                'spam_score' => 0.045,
                'notes' => 'Accepts emails from any domain'
            ],
            [
                'name' => 'Small Business ISP',
                'domain' => null,
                'country_code' => 'US',
                'description' => 'Small business focused ISP with flexible domain acceptance',
                'is_active' => true,
                'deliverability_score' => 0.68,
                'daily_limit' => 10000,
                'monthly_limit' => 300000,
                'bounce_rate' => 0.08,
                'spam_score' => 0.05,
                'notes' => 'Flexible domain acceptance for small businesses'
            ],
            [
                'name' => 'International ISP',
                'domain' => null,
                'country_code' => 'GB',
                'description' => 'International ISP serving multiple countries',
                'is_active' => true,
                'deliverability_score' => 0.70,
                'daily_limit' => 12000,
                'monthly_limit' => 360000,
                'bounce_rate' => 0.075,
                'spam_score' => 0.04,
                'notes' => 'Multi-country service with flexible domain acceptance'
            ],
            [
                'name' => 'Regional ISP',
                'domain' => null,
                'country_code' => 'FR',
                'description' => 'Regional ISP with broad domain acceptance',
                'is_active' => false,
                'deliverability_score' => 0.65,
                'daily_limit' => 8000,
                'monthly_limit' => 240000,
                'bounce_rate' => 0.09,
                'spam_score' => 0.06,
                'notes' => 'Currently inactive, accepts all domains'
            ]
        ];

        foreach ($isps as $ispData) {
            Isp::updateOrCreate(
                ['name' => $ispData['name']],
                $ispData
            );
        }

        $this->command->info('ISPs seeded successfully!');
        $this->command->info('Created ' . count($isps) . ' ISPs');
        $this->command->info('- ' . count(array_filter($isps, fn($isp) => $isp['domain'])) . ' with specific domains');
        $this->command->info('- ' . count(array_filter($isps, fn($isp) => is_null($isp['domain']))) . ' accepting all domains');
    }
} 