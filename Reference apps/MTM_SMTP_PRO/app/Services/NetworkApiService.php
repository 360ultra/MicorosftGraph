<?php

namespace App\Services;

use App\Models\Network;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NetworkApiService
{
    protected $network;
    protected $credentials;

    public function __construct(Network $network)
    {
        $this->network = $network;
        $this->credentials = $network->getApiCredentials();
    }

    public function testConnection(): bool
    {
        try {
            Log::info('Testing network API connection', [
                'network_id' => $this->network->id,
                'network_name' => $this->network->name,
                'api_driver' => $this->network->api_driver,
                'api_url' => $this->credentials['api_url'] ?? 'not set',
                'has_api_key' => !empty($this->credentials['api_key']),
                'has_affiliate_id' => !empty($this->network->affiliate_id),
            ]);

            if ($this->network->isEverflow()) {
                return $this->testEverflowConnection();
            } elseif ($this->network->isHitPath()) {
                return $this->testHitPathConnection();
            } elseif ($this->network->isHasOffers()) {
                return $this->testHasOffersConnection();
            } elseif ($this->network->isCake()) {
                return $this->testCakeConnection();
            }
            
            Log::warning('Unknown network type for connection test', [
                'api_driver' => $this->network->api_driver
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('Network API connection test failed', [
                'network_id' => $this->network->id,
                'network_name' => $this->network->name,
                'api_driver' => $this->network->api_driver,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    public function fetchOffers(array $offerIds = []): array
    {
        try {
            if ($this->network->isEverflow()) {
                return $this->fetchEverflowOffers($offerIds);
            } elseif ($this->network->isHitPath()) {
                return $this->fetchHitPathOffers($offerIds);
            } elseif ($this->network->isHasOffers()) {
                return $this->fetchHasOffersOffers($offerIds);
            } elseif ($this->network->isCake()) {
                return $this->fetchCakeOffers($offerIds);
            }
            
            return [];
        } catch (\Exception $e) {
            Log::error('Failed to fetch offers from network', [
                'network_id' => $this->network->id,
                'network_name' => $this->network->name,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    public function fetchOffer(string $offerId): ?array
    {
        try {
            if ($this->network->isEverflow()) {
                return $this->fetchEverflowOffer($offerId);
            } elseif ($this->network->isHitPath()) {
                return $this->fetchHitPathOffer($offerId);
            } elseif ($this->network->isHasOffers()) {
                return $this->fetchHasOffersOffer($offerId);
            } elseif ($this->network->isCake()) {
                return $this->fetchCakeOffer($offerId);
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('Failed to fetch offer from network', [
                'network_id' => $this->network->id,
                'network_name' => $this->network->name,
                'offer_id' => $offerId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    // Everflow API Methods
    protected function testEverflowConnection(): bool
    {
        try {
            $url = $this->credentials['api_url'] . '/api/v1/affiliate/offers';
            $headers = [
                'Authorization' => 'Bearer ' . $this->credentials['api_key'],
                'Content-Type' => 'application/json',
            ];
            $params = ['limit' => 1];

            Log::info('Testing Everflow connection', [
                'url' => $url,
                'headers' => array_keys($headers),
                'has_api_key' => !empty($this->credentials['api_key']),
                'has_affiliate_id' => !empty($this->network->affiliate_id),
            ]);

            $response = Http::withHeaders($headers)->get($url, $params);

            Log::info('Everflow connection response', [
                'status_code' => $response->status(),
                'successful' => $response->successful(),
                'body_length' => strlen($response->body()),
                'response_headers' => $response->headers(),
            ]);

            if (!$response->successful()) {
                Log::error('Everflow connection failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'error' => $response->toException()?->getMessage(),
                ]);
            }

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Everflow connection test exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    protected function fetchEverflowOffers(array $offerIds = []): array
    {
        $params = [
            'limit' => 100,
            'status' => 'active'
        ];

        if (!empty($offerIds)) {
            $params['offer_ids'] = implode(',', $offerIds);
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->credentials['api_key'],
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/api/v1/affiliate/offers', $params);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offers from Everflow: ' . $response->body());
        }

        $data = $response->json();
        $offers = [];

        foreach ($data['data'] ?? [] as $offer) {
            $offers[] = [
                'name' => $offer['name'] ?? '',
                'description' => $offer['description'] ?? '',
                'category' => $offer['category'] ?? '',
                'vertical' => $offer['vertical'] ?? '',
                'payout' => $offer['payout'] ?? 0,
                'payout_type' => $offer['payout_type'] ?? 'cpa',
                'geo_targeting' => $offer['geo_targeting'] ?? [],
                'daily_cap' => $offer['daily_cap'] ?? null,
                'total_cap' => $offer['total_cap'] ?? null,
                'tracking_link' => $offer['tracking_link'] ?? '',
                'creatives' => $offer['creatives'] ?? [],
                'network_offer_id' => $offer['id'] ?? '',
            ];
        }

        return $offers;
    }

    protected function fetchEverflowOffer(string $offerId): ?array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->credentials['api_key'],
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/api/v1/affiliate/offers/' . $offerId);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offer from Everflow: ' . $response->body());
        }

        $offer = $response->json()['data'] ?? null;

        if (!$offer) {
            return null;
        }

        return [
            'name' => $offer['name'] ?? '',
            'description' => $offer['description'] ?? '',
            'category' => $offer['category'] ?? '',
            'vertical' => $offer['vertical'] ?? '',
            'payout' => $offer['payout'] ?? 0,
            'payout_type' => $offer['payout_type'] ?? 'cpa',
            'geo_targeting' => $offer['geo_targeting'] ?? [],
            'daily_cap' => $offer['daily_cap'] ?? null,
            'total_cap' => $offer['total_cap'] ?? null,
            'tracking_link' => $offer['tracking_link'] ?? '',
            'creatives' => $offer['creatives'] ?? [],
            'network_offer_id' => $offer['id'] ?? '',
        ];
    }

    // HitPath API Methods
    protected function testHitPathConnection(): bool
    {
        $response = Http::withHeaders([
            'X-API-Key' => $this->credentials['api_key'],
            'X-API-Secret' => $this->credentials['api_secret'],
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/v1/offers', [
            'limit' => 1
        ]);

        return $response->successful();
    }

    protected function fetchHitPathOffers(array $offerIds = []): array
    {
        $params = [
            'limit' => 100,
            'status' => 'active'
        ];

        if (!empty($offerIds)) {
            $params['offer_ids'] = implode(',', $offerIds);
        }

        $response = Http::withHeaders([
            'X-API-Key' => $this->credentials['api_key'],
            'X-API-Secret' => $this->credentials['api_secret'],
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/v1/offers', $params);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offers from HitPath: ' . $response->body());
        }

        $data = $response->json();
        $offers = [];

        foreach ($data['offers'] ?? [] as $offer) {
            $offers[] = [
                'name' => $offer['name'] ?? '',
                'description' => $offer['description'] ?? '',
                'category' => $offer['category'] ?? '',
                'vertical' => $offer['vertical'] ?? '',
                'payout' => $offer['payout'] ?? 0,
                'payout_type' => $offer['payout_type'] ?? 'cpa',
                'geo_targeting' => $offer['geo_targeting'] ?? [],
                'daily_cap' => $offer['daily_cap'] ?? null,
                'total_cap' => $offer['total_cap'] ?? null,
                'tracking_link' => $offer['tracking_link'] ?? '',
                'creatives' => $offer['creatives'] ?? [],
                'network_offer_id' => $offer['id'] ?? '',
            ];
        }

        return $offers;
    }

    protected function fetchHitPathOffer(string $offerId): ?array
    {
        $response = Http::withHeaders([
            'X-API-Key' => $this->credentials['api_key'],
            'X-API-Secret' => $this->credentials['api_secret'],
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/v1/offers/' . $offerId);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offer from HitPath: ' . $response->body());
        }

        $offer = $response->json()['offer'] ?? null;

        if (!$offer) {
            return null;
        }

        return [
            'name' => $offer['name'] ?? '',
            'description' => $offer['description'] ?? '',
            'category' => $offer['category'] ?? '',
            'vertical' => $offer['vertical'] ?? '',
            'payout' => $offer['payout'] ?? 0,
            'payout_type' => $offer['payout_type'] ?? 'cpa',
            'geo_targeting' => $offer['geo_targeting'] ?? [],
            'daily_cap' => $offer['daily_cap'] ?? null,
            'total_cap' => $offer['total_cap'] ?? null,
            'tracking_link' => $offer['tracking_link'] ?? '',
            'creatives' => $offer['creatives'] ?? [],
            'network_offer_id' => $offer['id'] ?? '',
        ];
    }

    // HasOffers API Methods
    protected function testHasOffersConnection(): bool
    {
        $response = Http::get($this->credentials['api_url'], [
            'api_key' => $this->credentials['api_key'],
            'Target' => 'Affiliate_Offer',
            'Method' => 'findAll',
            'limit' => 1
        ]);

        return $response->successful();
    }

    protected function fetchHasOffersOffers(array $offerIds = []): array
    {
        $params = [
            'api_key' => $this->credentials['api_key'],
            'Target' => 'Affiliate_Offer',
            'Method' => 'findAll',
            'limit' => 100
        ];

        if (!empty($offerIds)) {
            $params['filters']['id'] = implode(',', $offerIds);
        }

        $response = Http::get($this->credentials['api_url'], $params);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offers from HasOffers: ' . $response->body());
        }

        $data = $response->json();
        $offers = [];

        foreach ($data['response']['data'] ?? [] as $offer) {
            $offers[] = [
                'name' => $offer['AffiliateOffer']['name'] ?? '',
                'description' => $offer['AffiliateOffer']['description'] ?? '',
                'category' => $offer['AffiliateOffer']['category'] ?? '',
                'vertical' => $offer['AffiliateOffer']['vertical'] ?? '',
                'payout' => $offer['AffiliateOffer']['default_payout'] ?? 0,
                'payout_type' => 'cpa',
                'geo_targeting' => [],
                'daily_cap' => $offer['AffiliateOffer']['daily_cap'] ?? null,
                'total_cap' => $offer['AffiliateOffer']['total_cap'] ?? null,
                'tracking_link' => $offer['AffiliateOffer']['preview_url'] ?? '',
                'creatives' => [],
                'network_offer_id' => $offer['AffiliateOffer']['id'] ?? '',
            ];
        }

        return $offers;
    }

    protected function fetchHasOffersOffer(string $offerId): ?array
    {
        $response = Http::get($this->credentials['api_url'], [
            'api_key' => $this->credentials['api_key'],
            'Target' => 'Affiliate_Offer',
            'Method' => 'findById',
            'id' => $offerId
        ]);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offer from HasOffers: ' . $response->body());
        }

        $data = $response->json();
        $offer = $data['response']['data']['AffiliateOffer'] ?? null;

        if (!$offer) {
            return null;
        }

        return [
            'name' => $offer['name'] ?? '',
            'description' => $offer['description'] ?? '',
            'category' => $offer['category'] ?? '',
            'vertical' => $offer['vertical'] ?? '',
            'payout' => $offer['default_payout'] ?? 0,
            'payout_type' => 'cpa',
            'geo_targeting' => [],
            'daily_cap' => $offer['daily_cap'] ?? null,
            'total_cap' => $offer['total_cap'] ?? null,
            'tracking_link' => $offer['preview_url'] ?? '',
            'creatives' => [],
            'network_offer_id' => $offer['id'] ?? '',
        ];
    }

    // Cake API Methods
    protected function testCakeConnection(): bool
    {
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($this->credentials['username'] . ':' . $this->credentials['password']),
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/api/v1/offers', [
            'limit' => 1
        ]);

        return $response->successful();
    }

    protected function fetchCakeOffers(array $offerIds = []): array
    {
        $params = [
            'limit' => 100,
            'status' => 'active'
        ];

        if (!empty($offerIds)) {
            $params['offer_ids'] = implode(',', $offerIds);
        }

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($this->credentials['username'] . ':' . $this->credentials['password']),
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/api/v1/offers', $params);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offers from Cake: ' . $response->body());
        }

        $data = $response->json();
        $offers = [];

        foreach ($data['offers'] ?? [] as $offer) {
            $offers[] = [
                'name' => $offer['offer_name'] ?? '',
                'description' => $offer['description'] ?? '',
                'category' => $offer['category'] ?? '',
                'vertical' => $offer['vertical'] ?? '',
                'payout' => $offer['payout'] ?? 0,
                'payout_type' => $offer['payout_type'] ?? 'cpa',
                'geo_targeting' => $offer['geo_targeting'] ?? [],
                'daily_cap' => $offer['daily_cap'] ?? null,
                'total_cap' => $offer['total_cap'] ?? null,
                'tracking_link' => $offer['tracking_link'] ?? '',
                'creatives' => $offer['creatives'] ?? [],
                'network_offer_id' => $offer['offer_id'] ?? '',
            ];
        }

        return $offers;
    }

    protected function fetchCakeOffer(string $offerId): ?array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($this->credentials['username'] . ':' . $this->credentials['password']),
            'Content-Type' => 'application/json',
        ])->get($this->credentials['api_url'] . '/api/v1/offers/' . $offerId);

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch offer from Cake: ' . $response->body());
        }

        $offer = $response->json()['offer'] ?? null;

        if (!$offer) {
            return null;
        }

        return [
            'name' => $offer['offer_name'] ?? '',
            'description' => $offer['description'] ?? '',
            'category' => $offer['category'] ?? '',
            'vertical' => $offer['vertical'] ?? '',
            'payout' => $offer['payout'] ?? 0,
            'payout_type' => $offer['payout_type'] ?? 'cpa',
            'geo_targeting' => $offer['geo_targeting'] ?? [],
            'daily_cap' => $offer['daily_cap'] ?? null,
            'total_cap' => $offer['total_cap'] ?? null,
            'tracking_link' => $offer['tracking_link'] ?? '',
            'creatives' => $offer['creatives'] ?? [],
            'network_offer_id' => $offer['offer_id'] ?? '',
        ];
    }

    // Debug method to get detailed connection information
    public function getConnectionDebugInfo(): array
    {
        return [
            'network_id' => $this->network->id,
            'network_name' => $this->network->name,
            'api_driver' => $this->network->api_driver,
            'api_url' => $this->credentials['api_url'] ?? 'not set',
            'has_api_key' => !empty($this->credentials['api_key']),
            'has_api_secret' => !empty($this->credentials['api_secret']),
            'has_username' => !empty($this->credentials['username']),
            'has_password' => !empty($this->credentials['password']),
            'has_affiliate_id' => !empty($this->network->affiliate_id),
            'is_active' => $this->network->is_active,
            'last_sync_at' => $this->network->last_sync_at,
            'required_fields' => $this->network->getRequiredFields(),
            'can_sync' => $this->network->canSync(),
        ];
    }
} 