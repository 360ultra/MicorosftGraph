<?php 

namespace App\Http\Controllers; 

use App\Http\Controllers\Controller; 
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Http; 
use Illuminate\Support\Facades\Log; 
use App\Models\Offer;
use App\Models\Network;
use Illuminate\Support\Facades\Cache;
use App\Models\Creative;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class ApisController extends Controller 
{ 
    /**
     * Import a single offer from network
     */
    public function importOffer(Request $request)
    {
        try {
            $request->validate([
                'network_id' => 'required|exists:networks,id',
                'network_offer_id' => 'required|string',
            ]);

            $network = Network::findOrFail($request->network_id);
            $user = auth()->user();

            Log::info("Starting offer import", [
                'network_id' => $network->id,
                'network_name' => $network->name,
                'network_offer_id' => $request->network_offer_id,
                'user_id' => $user->id
            ]);

            $result = $this->importOfferFromNetwork($network, $request->network_offer_id, $user);

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'offer_id' => $result['offer_id'] ?? null
            ]);

        } catch (\Exception $e) {
            Log::error("Offer import failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Import offer from specific network
     */
    public function importOfferFromNetwork(Network $network, string $networkOfferId, User $user)
    {
        $startTime = microtime(true);
        
        Log::info("Importing offer from network", [
            'network' => $network->name,
            'api_driver' => $network->api_driver,
            'network_offer_id' => $networkOfferId
        ]);

        // Check if offer already exists
        $existingOffer = Offer::where('network_id', $network->id)
            ->where('network_offer_id', $networkOfferId)
            ->where('user_id', $user->id)
            ->first();

        $isUpdate = $existingOffer !== null;

        // Call appropriate API method based on network type
        switch (strtolower($network->api_driver)) {
            case 'everflow':
                $result = $this->apiEverflow($networkOfferId, $network, $user, $isUpdate, $existingOffer);
                break;
            case 'hitpath':
                $result = $this->apiHitpath($networkOfferId, $network, $user, $isUpdate, $existingOffer);
                break;
            case 'cake':
                $result = $this->apiCake($networkOfferId, $network, $user, $isUpdate, $existingOffer);
                break;
            case 'hasoffers':
                $result = $this->apiHasOffers($networkOfferId, $network, $user, $isUpdate, $existingOffer);
                break;
            case 'gasmobi':
                $result = $this->apiGasmobi($networkOfferId, $network, $user, $isUpdate, $existingOffer);
                break;
            case 'offershub':
                $result = $this->apiOffersHub($networkOfferId, $network, $user, $isUpdate, $existingOffer);
                break;
            default:
                throw new \Exception("Unsupported network type: {$network->api_driver}");
        }

        $duration = microtime(true) - $startTime;
        
        Log::info("Offer import completed", [
            'network' => $network->name,
            'network_offer_id' => $networkOfferId,
            'duration' => round($duration, 2),
            'result' => $result
        ]);

        return $result;
    }

    /**
     * Everflow API Integration
     */
    public function apiEverflow(string $networkOfferId, Network $network, User $user, bool $isUpdate = false, ?Offer $existingOffer = null)
    {
        $apiKey = $network->api_key;
        $url = "https://api.eflow.team/v1/affiliates/offers/{$networkOfferId}";

        Log::info("Making Everflow API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::withHeaders([
            'X-Eflow-API-Key' => $apiKey,
            'Content-Type' => 'application/json'
        ])->timeout(30)->get($url);

        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Everflow API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body()),
            'has_error' => $statusCode !== 200
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Everflow API error: HTTP {$statusCode}");
        }

        if (empty($responseData)) {
            throw new \Exception('Offer not found');
        }

        // Check if offer is active
        if ($responseData['offer_status'] !== 'active') {
            throw new \Exception('Offer is not active');
        }

        // Check if offer requires approval (for new imports only)
        if (!$isUpdate) {
            $relationship = $responseData['relationship'] ?? [];
            $offerAffiliateStatus = $relationship['offer_affiliate_status'] ?? '';
            
            if ($offerAffiliateStatus === 'require_approval') {
                throw new \Exception('Offer requires approval and cannot be imported');
            }
            
            if ($offerAffiliateStatus !== 'approved') {
                throw new \Exception('Offer is not approved for import');
            }
        }

        // Get lead link
        $leadLink = $responseData['tracking_url'] ?? '';
        if (empty($leadLink)) {
            throw new \Exception('Offer does not have a lead link');
        }

        Log::info("Everflow API response fields", [
            'available_fields' => array_keys($responseData),
            'tracking_url_exists' => !empty($responseData['tracking_url']),
            'tracking_url_value' => $responseData['tracking_url'] ?? ''
        ]);

        // Set approval status based on network data
        $approvalStatus = 'pending';
        $approvalNotes = null;

        // Check if offer is approved in the network
        if (isset($responseData['relationship']['approval_status'])) {
            $networkApprovalStatus = $responseData['relationship']['approval_status'];
            if ($networkApprovalStatus === 'approved') {
                $approvalStatus = 'approved';
            } elseif ($networkApprovalStatus === 'rejected') {
                $approvalStatus = 'rejected';
                $approvalNotes = 'Rejected by network';
            }
        }

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $responseData['network_offer_id'],
            'name' => $responseData['name'],
            'description' => $responseData['html_description'] ?? '',
            'restriction' => $responseData['html_description'] ?? '',
            'currency' => $responseData['currency_id'] ?? 'USD',
            'unit_of_measure' => $responseData['relationship']['payouts']['entries'][0]['payout_type'] ?? 'CPA',
            'payout' => $responseData['relationship']['payouts']['entries'][0]['payout_amount'] ?? 0,
            'lead_link' => rtrim($leadLink, '?'),
            'vertical' => $responseData['relationship']['category']['name'] ?? 'General',
            'preview_url' => $responseData['preview_url'] ?? null,
            'subject_lines' => $this->formatLines($responseData['relationship']['email']['subject_lines'] ?? 'Use Approved Subject'),
            'from_lines' => $this->formatLines($responseData['relationship']['email']['from_lines'] ?? 'Use Approved From'),
            'status' => 'active',
            'approval_status' => $approvalStatus,
            'approval_notes' => $approvalNotes,
            'is_active' => true,
            'network_data' => $responseData,
            'last_synced_at' => now(),
        ];

        // Handle suppression and unsubscribe links
        if (isset($responseData['relationship']['integrations']['optizmo'])) {
            $offerData['supression_link'] = $responseData['relationship']['integrations']['optizmo']['mailer_access_key'] ?? null;
            $offerData['unsub_link'] = $responseData['relationship']['integrations']['optizmo']['optout_link'] ?? null;
        } elseif (isset($responseData['relationship']['email_optout'])) {
            $offerData['supression_link'] = $responseData['relationship']['email_optout']['suppression_file_link'] ?? null;
            $offerData['unsub_link'] = $responseData['relationship']['email_optout']['unsub_link'] ?? null;
        }

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        // Process creatives
        $this->processEverflowCreatives($offer, $responseData, $network);

        return $message;
    }

    /**
     * Hitpath API Integration
     */
    public function apiHitpath(string $networkOfferId, Network $network, User $user, bool $isUpdate = false, ?Offer $existingOffer = null)
    {
        $apiToken = $network->api_key;
        $urlDomain = $network->api_url;
        $url = "https://{$urlDomain}/api/campaigns/{$networkOfferId}";

        Log::info("Making Hitpath API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $apiToken
        ])->timeout(30)->get($url);

        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Hitpath API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Hitpath API error: HTTP {$statusCode}");
        }

        if (empty($responseData['data'])) {
            throw new \Exception('Offer not found');
        }

        $info = $responseData['data'];

        if ($info['status'] !== 'Active') {
            throw new \Exception('Offer is not active');
        }

        if (empty($info['redirect'][0]['url'])) {
            throw new \Exception('Offer does not have a lead link');
        }

        // Get suppression data
        $suppressionUrl = "https://{$urlDomain}/api/campaigns/{$networkOfferId}/suppression";
        $suppressionResponse = Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $apiToken
        ])->get($suppressionUrl);

        $suppressionData = $suppressionResponse->json();

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $info['id'],
            'name' => $info['name'],
            'description' => $info['description'] ?? '',
            'restriction' => $info['notice'] ?? '',
            'currency' => $info['currency']['name'] ?? 'USD',
            'unit_of_measure' => $info['unit'] ?? 'CPA',
            'payout' => $info['payout'] ?? 0,
            'lead_link' => $info['redirect'][0]['url'],
            'vertical' => 'General',
            'preview_url' => $info['preview'] ?? null,
            'unsub_link' => $info['optout'] ?? null,
            'supression_link' => $suppressionData['data']['download_url'] ?? null,
            'subject_lines' => 'Use Approved Subject',
            'from_lines' => 'Use Approved From',
            'status' => 'active',
            'is_active' => true,
            'network_data' => $info,
            'last_synced_at' => now(),
        ];

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        // Process creatives
        $this->processHitpathCreatives($offer, $info, $network);

        return $message;
    }

    /**
     * Cake API Integration
     */
    public function apiCake(string $networkOfferId, Network $network, User $user, bool $isUpdate = false, ?Offer $existingOffer = null)
    {
        $apiKey = $network->api_key;
        $affiliateId = $network->affiliate_id;
        $urlDomain = $network->api_url;
        $url = "https://{$urlDomain}/affiliates/api/Offers/Campaign/{$networkOfferId}?api_key={$apiKey}&affiliate_id={$affiliateId}";

        Log::info("Making Cake API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::timeout(30)->get($url);
        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Cake API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Cake API error: HTTP {$statusCode}");
        }

        if (empty($responseData['data'])) {
            throw new \Exception('Offer not found');
        }

        $info = $responseData['data'];

        if ($info['offer_status_id'] !== 1) {
            throw new \Exception('Offer is not active');
        }

        if (empty($info['tracking_url'])) {
            throw new \Exception('Offer does not have a lead link');
        }

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $info['campaign_id'],
            'name' => $info['campaign_name'],
            'description' => $info['campaign_description'] ?? '',
            'restriction' => $info['campaign_restrictions'] ?? '',
            'currency' => $info['currency'] ?? 'USD',
            'unit_of_measure' => $info['payout_type'] ?? 'CPA',
            'payout' => $info['payout'] ?? 0,
            'lead_link' => $info['tracking_url'],
            'vertical' => $info['vertical'] ?? 'General',
            'preview_url' => $info['preview_url'] ?? null,
            'subject_lines' => $this->formatLines($info['subject_lines'] ?? 'Use Approved Subject'),
            'from_lines' => $this->formatLines($info['from_lines'] ?? 'Use Approved From'),
            'status' => 'active',
            'approval_status' => $info['approval_status'] ?? $info['status_name'] ?? '',
            'is_active' => true,
            'network_data' => $info,
            'last_synced_at' => now(),
        ];

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        // Process creatives
        $this->processCakeCreatives($offer, $info, $network);

        return $message;
    }

    /**
     * HasOffers API Integration
     */
    public function apiHasOffers(string $networkOfferId, Network $network, User $user, bool $isUpdate = false, ?Offer $existingOffer = null)
    {
        $apiKey = $network->api_key;
        $urlDomain = $network->api_url;
        $url = "https://{$urlDomain}/Apiv3/json?api_key={$apiKey}&Target=Affiliate_Offer&Method=findById&id={$networkOfferId}";

        Log::info("Making HasOffers API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::timeout(30)->get($url);
        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("HasOffers API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("HasOffers API error: HTTP {$statusCode}");
        }

        if (empty($responseData['response']['data'])) {
            throw new \Exception('Offer not found');
        }

        $info = $responseData['response']['data']['Offer'];

        if ($info['approval_status'] !== 'approved') {
            throw new \Exception('Offer is not approved');
        }

        if (empty($info['preview_url'])) {
            throw new \Exception('Offer does not have a preview URL');
        }

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $info['id'],
            'name' => $info['name'],
            'description' => $info['description'] ?? '',
            'restriction' => $info['notice'] ?? '',
            'currency' => $info['currency']['name'] ?? 'USD',
            'unit_of_measure' => $info['unit'] ?? 'CPA',
            'payout' => $info['payout'] ?? 0,
            'lead_link' => $info['preview_url'],
            'vertical' => $info['vertical']['name'] ?? 'General',
            'preview_url' => $info['preview_url'] ?? null,
            'subject_lines' => $this->formatLines($info['subject_lines'] ?? 'Use Approved Subject'),
            'from_lines' => $this->formatLines($info['from_lines'] ?? 'Use Approved From'),
            'status' => 'active',
            'is_active' => true,
            'network_data' => $info,
            'last_synced_at' => now(),
        ];

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        // Process creatives
        $this->processHasOffersCreatives($offer, $info, $network);

        return $message;
    }

    /**
     * Affise API Integration
     */
    private function apiAffise(string $networkOfferId, Network $network, User $user, bool $isUpdate, ?Offer $existingOffer = null)
    {
        $apiKey = $network->api_key;
        $urlDomain = $network->api_url;
        $url = "http://api.{$urlDomain}/3.0/offer/{$networkOfferId}";

        Log::info("Making Affise API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::withHeaders(['API-Key' => $apiKey])
            ->timeout(30)
            ->get($url);

        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Affise API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Affise API error: HTTP {$statusCode}");
        }

        if ($responseData['status'] !== 1) {
            throw new \Exception('Offer is not active');
        }

        if (empty($responseData['offer']['link'])) {
            throw new \Exception('Offer does not have a lead link');
        }

        // Find payment with revenue
        $payout = 0;
        $currency = 'USD';
        foreach ($responseData['offer']['payments'] as $payment) {
            if ($payment['revenue'] > 0) {
                $payout = $payment['revenue'];
                $currency = $payment['currency'];
                break;
            }
        }

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $responseData['offer']['id'],
            'name' => $responseData['offer']['title'],
            'description' => $responseData['offer']['description_lang']['en'] ?? '',
            'restriction' => $responseData['offer']['restriction_isp'] ?? '',
            'currency' => $currency,
            'unit_of_measure' => $responseData['offer']['categories'][0] ?? 'CPA',
            'payout' => $payout,
            'lead_link' => $responseData['offer']['link'],
            'vertical' => 'General',
            'preview_url' => $responseData['offer']['preview_url'] ?? null,
            'subject_lines' => 'Use Approved Subject',
            'from_lines' => 'Use Approved From',
            'status' => 'active',
            'is_active' => true,
            'network_data' => $responseData,
            'last_synced_at' => now(),
        ];

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        return [
            'message' => $message,
            'offer_id' => $offer->id
        ];
    }

    /**
     * Gasmobi API Integration
     */
    public function apiGasmobi(string $networkOfferId, Network $network, User $user, bool $isUpdate = false, ?Offer $existingOffer = null)
    {
        $apiKey = $network->api_key;
        $urlDomain = $network->api_url ?: 'gasmobi.com';
        $url = "http://api.{$urlDomain}/offersrunnable?offer_id={$networkOfferId}&token={$apiKey}";

        Log::info("Making Gasmobi API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::timeout(30)->get($url);
        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Gasmobi API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Gasmobi API error: HTTP {$statusCode}");
        }

        if (empty($responseData) || empty($responseData[0])) {
            throw new \Exception('Offer not found');
        }

        $info = $responseData[0];

        if (empty($info['tracking_url'])) {
            throw new \Exception('Offer does not have a lead link');
        }

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $info['offer_id'],
            'name' => $info['name'],
            'description' => $info['description'] ?? '',
            'restriction' => '',
            'currency' => 'USD',
            'unit_of_measure' => 'CPA',
            'payout' => $info['payout'] ?? 0,
            'lead_link' => $info['tracking_url'],
            'vertical' => $info['vertical']['name'] ?? 'General',
            'preview_url' => $info['preview_url'] ?? null,
            'supression_link' => $info['suppression_list_url'] ?? null,
            'unsub_link' => $info['opt_int_list_url'] ?? null,
            'subject_lines' => $this->formatLines($info['subject_lines'] ?? ''),
            'from_lines' => $this->formatLines($info['from_lines'] ?? ''),
            'status' => 'active',
            'is_active' => true,
            'network_data' => $info,
            'last_synced_at' => now(),
        ];

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        return $message;
    }

    /**
     * OffersHub API Integration
     */
    public function apiOffersHub(string $networkOfferId, Network $network, User $user, bool $isUpdate = false, ?Offer $existingOffer = null)
    {
        $apiKey = $network->api_key;
        $urlDomain = $network->api_url ?: 'offershub.com';
        $url = "https://digitalmedia.{$urlDomain}/affiliate/api/v1/offers/{$networkOfferId}?key={$apiKey}";

        Log::info("Making OffersHub API call", [
            'url' => $url,
            'network_offer_id' => $networkOfferId
        ]);

        $response = Http::timeout(30)->get($url);
        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("OffersHub API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("OffersHub API error: HTTP {$statusCode}");
        }

        if (isset($responseData['message']) && $responseData['message'] === 'No offers found') {
            throw new \Exception('Offer not found');
        }

        if (empty($responseData['tracking_url'])) {
            throw new \Exception('Offer does not have a lead link');
        }

        // Prepare offer data
        $offerData = [
            'user_id' => $user->id,
            'network_id' => $network->id,
            'network_offer_id' => $responseData['id'],
            'name' => $responseData['name'],
            'description' => $responseData['description'] ?? '',
            'restriction' => '',
            'currency' => $responseData['offer_currency'] ?? 'USD',
            'unit_of_measure' => 'CPA',
            'payout' => $responseData['payout'] ?? 0,
            'lead_link' => $responseData['tracking_url'],
            'vertical' => 'General',
            'preview_url' => $responseData['preview_url'] ?? null,
            'supression_link' => $responseData['suppression_list_url'] ?? null,
            'unsub_link' => $responseData['opt_int_list_url'] ?? null,
            'subject_lines' => '',
            'from_lines' => '',
            'status' => 'active',
            'is_active' => true,
            'network_data' => $responseData,
            'last_synced_at' => now(),
        ];

        // Create or update offer
        if ($isUpdate && $existingOffer) {
            $offer = $existingOffer;
            $offer->update($offerData);
            $message = 'Offer updated successfully';
        } else {
            $offer = Offer::create($offerData);
            $message = 'Offer created successfully';
        }

        return $message;
    }

    /**
     * Process Everflow creatives
     */
    private function processEverflowCreatives(Offer $offer, array $responseData, Network $network)
    {
        if (!isset($responseData['relationship']['creatives']['entries'])) {
            return;
        }

        // Delete existing creatives for this offer
        $offer->creatives()->delete();

        foreach ($responseData['relationship']['creatives']['entries'] as $entry) {
            if (!empty($entry['html_code'])) {
                // Direct HTML content
                Creative::create([
                    'offer_id' => $offer->id,
                    'content' => $entry['html_code'],
                    'type' => 'html',
                    'is_active' => true,
                ]);
            } elseif (!empty($entry['resource_url']) && Str::contains($entry['resource_url'], '.zip')) {
                // ZIP file with creatives
                $this->processCreativeZip($offer, $entry['resource_url'], $network);
            }
        }
    }

    /**
     * Process Hitpath creatives
     */
    private function processHitpathCreatives(Offer $offer, array $responseData, Network $network)
    {
        if (!isset($responseData['creatives'])) {
            return;
        }

        // Delete existing creatives for this offer
        $offer->creatives()->delete();

        foreach ($responseData['creatives'] as $creative) {
            if (!empty($creative['html_content'])) {
                Creative::create([
                    'offer_id' => $offer->id,
                    'content' => $creative['html_content'],
                    'type' => 'html',
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Process Cake creatives
     */
    private function processCakeCreatives(Offer $offer, array $responseData, Network $network)
    {
        if (!isset($responseData['creatives'])) {
            return;
        }

        // Delete existing creatives for this offer
        $offer->creatives()->delete();

        foreach ($responseData['creatives'] as $creative) {
            if (!empty($creative['html_content'])) {
                Creative::create([
                    'offer_id' => $offer->id,
                    'content' => $creative['html_content'],
                    'type' => 'html',
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Process HasOffers creatives
     */
    private function processHasOffersCreatives(Offer $offer, array $responseData, Network $network)
    {
        if (!isset($responseData['creatives'])) {
            return;
        }

        // Delete existing creatives for this offer
        $offer->creatives()->delete();

        foreach ($responseData['creatives'] as $creative) {
            if (!empty($creative['html_content'])) {
                Creative::create([
                    'offer_id' => $offer->id,
                    'content' => $creative['html_content'],
                    'type' => 'html',
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Process creative ZIP file
     */
    private function processCreativeZip(Offer $offer, string $zipUrl, Network $network)
    {
        try {
            $response = Http::timeout(60)->get($zipUrl);
            if ($response->status() !== 200) {
                Log::warning("Failed to download creative ZIP", ['url' => $zipUrl]);
                return;
            }

            $dirName = $network->name . '__offerid__' . $offer->id;
            $dirName = str_replace(' ', '', $dirName);
            $zipName = $dirName . '.zip';

            // Save ZIP file
            Storage::put('creatives/' . $zipName, $response->getBody());

            $zipPath = storage_path('app/creatives/' . $zipName);
            $extractPath = storage_path('app/creatives/' . $dirName);

            // Extract ZIP
            $zip = new ZipArchive();
            if ($zip->open($zipPath) === true) {
                $zip->extractTo($extractPath);
                $zip->close();

                // Process extracted files
                $this->processExtractedFiles($offer, $extractPath);

                // Cleanup
                unlink($zipPath);
                $this->deleteDirectory($extractPath);
            }
        } catch (\Exception $e) {
            Log::error("Error processing creative ZIP", [
                'error' => $e->getMessage(),
                'zip_url' => $zipUrl
            ]);
        }
    }

    /**
     * Process extracted files from ZIP
     */
    private function processExtractedFiles(Offer $offer, string $directory)
    {
        $this->scanDirectoryForHtml($offer, $directory);
    }

    /**
     * Recursively scan directory for HTML files
     */
    private function scanDirectoryForHtml(Offer $offer, string $directory)
    {
        $handle = scandir($directory);
        
        foreach ($handle as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . '/' . $item;

            if (is_dir($path)) {
                $this->scanDirectoryForHtml($offer, $path);
            } elseif (Str::contains($path, '.html')) {
                $this->processHtmlFile($offer, $path);
            }
        }
    }

    /**
     * Process HTML file
     */
    private function processHtmlFile(Offer $offer, string $filePath)
    {
        try {
            $content = file_get_contents($filePath);
            
            // Handle UTF-16 encoding
            if (mb_check_encoding($content, "UTF-16LE")) {
                $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16LE');
            }

            // Check if creative already exists
            $existingCreative = Creative::where('offer_id', $offer->id)
                ->where('content', $content)
                ->first();

            if (!$existingCreative) {
                Creative::create([
                    'offer_id' => $offer->id,
                    'content' => $content,
                    'type' => 'html',
                    'filename' => basename($filePath),
                    'is_active' => true,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error processing HTML file", [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Delete directory recursively
     */
    private function deleteDirectory(string $path)
    {
        if (!is_dir($path)) {
            return;
        }

        $files = array_diff(scandir($path), ['.', '..']);
        foreach ($files as $file) {
            $filePath = $path . '/' . $file;
            if (is_dir($filePath)) {
                $this->deleteDirectory($filePath);
            } else {
                unlink($filePath);
            }
        }
        rmdir($path);
    }

    /**
     * Format lines (subject lines, from lines)
     */
    private function formatLines($lines): string
    {
        if (empty($lines)) {
            return 'Use Approved Subject';
        }

        if (is_array($lines)) {
            return implode(',', $lines);
        }

        return str_replace("\n", ",", $lines);
    }

    /**
     * Update existing offer from network
     */
    public function updateOffer(Request $request)
    {
        try {
            $request->validate([
                'offer_id' => 'required|exists:offers,id',
            ]);

            $offer = Offer::findOrFail($request->offer_id);
            $network = $offer->network;
            $user = auth()->user();

            if ($offer->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            $result = $this->importOfferFromNetwork($network, $offer->network_offer_id, $user);

            return response()->json([
                'success' => true,
                'message' => $result['message']
            ]);

        } catch (\Exception $e) {
            Log::error("Offer update failed", [
                'error' => $e->getMessage(),
                'offer_id' => $request->offer_id ?? null
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Update failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all offers from Everflow network
     */
    public function api_everflow_alloffers(Network $network): array
    {
        $apiKey = $network->api_key;
        $url = "https://api.eflow.team/v1/affiliates/alloffers";

        Log::info("Making Everflow alloffers API call", [
            'url' => $url,
            'network_id' => $network->id,
            'network_name' => $network->name
        ]);

        // Try to get all offers with larger page size first
        $response = Http::timeout(30)
            ->withHeaders([
                'X-Eflow-API-Key' => $apiKey,
                'Accept' => 'application/json',
            ])
            ->get($url . '?page_size=1000');

        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Everflow alloffers API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body()),
            'has_error' => isset($responseData['error'])
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Everflow alloffers API error: HTTP {$statusCode}");
        }

        if (isset($responseData['error'])) {
            throw new \Exception('Everflow alloffers API error: ' . $responseData['error']);
        }

        $offers = [];
        
        // Get pagination info
        $pageSize = $responseData['paging']['page_size'] ?? 50;
        $totalPages = $responseData['paging']['total_pages'] ?? 1;
        $totalOffers = $responseData['paging']['total_count'] ?? 0;
        
        Log::info("Everflow pagination info", [
            'page_size' => $pageSize,
            'total_pages' => $totalPages,
            'total_count' => $totalOffers,
            'network_id' => $network->id
        ]);

        // Process first page (already fetched)
        if (isset($responseData['offers']) && is_array($responseData['offers'])) {
            foreach ($responseData['offers'] as $offer) {
                $relationship = $offer['relationship'] ?? [];
                $offers[] = [
                    'network_offer_id' => $offer['network_offer_id'] ?? '',
                    'name' => $offer['name'] ?? '',
                    'tracking_url' => $offer['tracking_url'] ?? '',
                    'tracking_url_value' => $offer['tracking_url'] ?? '',
                    'lead_link' => $offer['tracking_url'] ?? '',
                    'status' => $offer['offer_status'] ?? '',
                    'approval_status' => $offer['approval_status'] ?? $relationship['approval_status'] ?? '',
                    'offer_affiliate_status' => $relationship['offer_affiliate_status'] ?? '',
                    'payout' => $offer['payout'] ?? 0,
                    'currency' => $offer['currency_id'] ?? 'USD',
                    'vertical' => $offer['category'] ?? 'General',
                    'description' => $offer['html_description'] ?? '',
                    'preview_url' => $offer['preview_url'] ?? '',
                    'network_data' => $offer
                ];
            }
        }

        // If API reports only 1 page but we know there should be more offers,
        // manually calculate the number of pages needed and fetch them
        if ($totalPages == 1 && $totalOffers > $pageSize) {
            $calculatedPages = ceil($totalOffers / $pageSize);
            Log::info("API reported only 1 page but calculated pages needed", [
                'api_total_pages' => $totalPages,
                'calculated_pages' => $calculatedPages,
                'total_offers' => $totalOffers,
                'page_size' => $pageSize
            ]);
            
            // Fetch additional pages manually
            for ($i = 2; $i <= $calculatedPages; $i++) {
                Log::info("Manually fetching page {$i} of {$calculatedPages}", [
                    'network_id' => $network->id,
                    'page' => $i
                ]);

                $pageResponse = Http::timeout(30)
                    ->withHeaders([
                        'X-Eflow-API-Key' => $apiKey,
                        'Accept' => 'application/json',
                    ])
                    ->get($url . '?page=' . $i . '&page_size=' . $pageSize);

                $pageData = $pageResponse->json();
                
                if ($pageResponse->status() === 200 && isset($pageData['offers']) && is_array($pageData['offers'])) {
                    foreach ($pageData['offers'] as $offer) {
                        $relationship = $offer['relationship'] ?? [];
                        $offers[] = [
                            'network_offer_id' => $offer['network_offer_id'] ?? '',
                            'name' => $offer['name'] ?? '',
                            'tracking_url' => $offer['tracking_url'] ?? '',
                            'tracking_url_value' => $offer['tracking_url'] ?? '',
                            'lead_link' => $offer['tracking_url'] ?? '',
                            'status' => $offer['offer_status'] ?? '',
                            'approval_status' => $offer['approval_status'] ?? $relationship['approval_status'] ?? '',
                            'offer_affiliate_status' => $relationship['offer_affiliate_status'] ?? '',
                            'payout' => $offer['payout'] ?? 0,
                            'currency' => $offer['currency_id'] ?? 'USD',
                            'vertical' => $offer['category'] ?? 'General',
                            'description' => $offer['html_description'] ?? '',
                            'preview_url' => $offer['preview_url'] ?? '',
                            'network_data' => $offer
                        ];
                    }
                } else {
                    Log::warning("Failed to fetch page {$i}", [
                        'status_code' => $pageResponse->status(),
                        'response' => $pageData
                    ]);
                }

                // Add delay between pages to avoid rate limiting
                usleep(100000); // 0.1 second delay
            }
        } else {
            // Use the API's reported pagination (like reference code)
            for ($i = $totalPages; $i > 1; $i--) {
                Log::info("Fetching Everflow page {$i} of {$totalPages}", [
                    'network_id' => $network->id,
                    'page' => $i
                ]);

                $pageResponse = Http::timeout(30)
                    ->withHeaders([
                        'X-Eflow-API-Key' => $apiKey,
                        'Accept' => 'application/json',
                    ])
                    ->get($url . '?page=' . $i . '&page_size=' . $pageSize);

                $pageData = $pageResponse->json();
                
                if ($pageResponse->status() === 200 && isset($pageData['offers']) && is_array($pageData['offers'])) {
                    foreach ($pageData['offers'] as $offer) {
                        $relationship = $offer['relationship'] ?? [];
                        $offers[] = [
                            'network_offer_id' => $offer['network_offer_id'] ?? '',
                            'name' => $offer['name'] ?? '',
                            'tracking_url' => $offer['tracking_url'] ?? '',
                            'tracking_url_value' => $offer['tracking_url'] ?? '',
                            'lead_link' => $offer['tracking_url'] ?? '',
                            'status' => $offer['offer_status'] ?? '',
                            'approval_status' => $offer['approval_status'] ?? $relationship['approval_status'] ?? '',
                            'offer_affiliate_status' => $relationship['offer_affiliate_status'] ?? '',
                            'payout' => $offer['payout'] ?? 0,
                            'currency' => $offer['currency_id'] ?? 'USD',
                            'vertical' => $offer['category'] ?? 'General',
                            'description' => $offer['html_description'] ?? '',
                            'preview_url' => $offer['preview_url'] ?? '',
                            'network_data' => $offer
                        ];
                    }
                }

                // Add delay between pages to avoid rate limiting
                usleep(100000); // 0.1 second delay
            }
        }

        Log::info("Everflow alloffers processed", [
            'total_offers_found' => count($offers),
            'total_pages_processed' => $totalPages,
            'expected_total' => $totalOffers,
            'network_id' => $network->id
        ]);

        return $offers;
    }

    /**
     * Get all offers from Hitpath network
     */
    public function api_hitpath_alloffers(Network $network): array
    {
        $apiToken = $network->api_key;
        $urlDomain = $network->api_url;
        $url = "https://{$urlDomain}/api/campaigns";

        Log::info("Making Hitpath alloffers API call", [
            'url' => $url,
            'network_id' => $network->id,
            'network_name' => $network->name
        ]);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $apiToken
        ])->timeout(30)->get($url);

        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Hitpath alloffers API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Hitpath alloffers API error: HTTP {$statusCode}");
        }

        $offers = [];
        if (isset($responseData['data']) && is_array($responseData['data'])) {
            foreach ($responseData['data'] as $offer) {
                $offers[] = [
                    'network_offer_id' => $offer['id'] ?? '',
                    'name' => $offer['name'] ?? '',
                    'tracking_url' => $offer['redirect'][0]['url'] ?? '',
                    'tracking_url_value' => $offer['redirect'][0]['url'] ?? '',
                    'lead_link' => $offer['redirect'][0]['url'] ?? '',
                    'status' => $offer['status'] ?? '',
                    'approval_status' => $offer['approval_status'] ?? $offer['availability'] ?? '',
                    'payout' => $offer['payout'] ?? 0,
                    'currency' => $offer['currency']['name'] ?? 'USD',
                    'vertical' => $offer['vertical']['name'] ?? 'General',
                    'description' => $offer['description'] ?? '',
                    'preview_url' => $offer['preview'] ?? '',
                    'network_data' => $offer
                ];
            }
        }

        Log::info("Hitpath alloffers processed", [
            'total_offers_found' => count($offers),
            'network_id' => $network->id
        ]);

        return $offers;
    }

    /**
     * Get all offers from Cake network
     */
    public function api_cake_alloffers(Network $network): array
    {
        $apiKey = $network->api_key;
        $affiliateId = $network->affiliate_id;
        $urlDomain = $network->api_url;
        $url = "https://{$urlDomain}/affiliates/api/Offers/Campaign?api_key={$apiKey}&affiliate_id={$affiliateId}";

        Log::info("Making Cake alloffers API call", [
            'url' => $url,
            'network_id' => $network->id,
            'network_name' => $network->name
        ]);

        $response = Http::timeout(30)->get($url);
        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("Cake alloffers API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("Cake alloffers API error: HTTP {$statusCode}");
        }

        $offers = [];
        if (isset($responseData['data']) && is_array($responseData['data'])) {
            foreach ($responseData['data'] as $offer) {
                $offers[] = [
                    'network_offer_id' => $offer['campaign_id'] ?? '',
                    'name' => $offer['campaign_name'] ?? '',
                    'tracking_url' => $offer['tracking_url'] ?? '',
                    'tracking_url_value' => $offer['tracking_url'] ?? '',
                    'lead_link' => $offer['tracking_url'] ?? '',
                    'status' => $offer['offer_status_id'] ?? '',
                    'approval_status' => $offer['approval_status'] ?? $offer['status_name'] ?? '',
                    'payout' => $offer['payout'] ?? 0,
                    'currency' => $offer['currency'] ?? 'USD',
                    'vertical' => $offer['vertical'] ?? 'General',
                    'description' => $offer['campaign_description'] ?? '',
                    'preview_url' => $offer['preview_url'] ?? '',
                    'network_data' => $offer
                ];
            }
        }

        Log::info("Cake alloffers processed", [
            'total_offers_found' => count($offers),
            'network_id' => $network->id
        ]);

        return $offers;
    }

    /**
     * Get all offers from HasOffers network
     */
    public function api_hasoffers_alloffers(Network $network): array
    {
        $apiKey = $network->api_key;
        $urlDomain = $network->api_url;
        $url = "https://{$urlDomain}/Apiv3";

        Log::info("Making HasOffers alloffers API call", [
            'url' => $url,
            'network_id' => $network->id,
            'network_name' => $network->name
        ]);

        $response = Http::timeout(30)
            ->withHeaders([
                'X-HasOffers-ApiKey' => $apiKey,
                'Accept' => 'application/json',
            ])
            ->get($url, [
                'Target' => 'Offer',
                'Method' => 'findAll',
                'api_key' => $apiKey
            ]);

        $responseData = $response->json();
        $statusCode = $response->status();

        Log::info("HasOffers alloffers API response", [
            'status_code' => $statusCode,
            'response_size' => strlen($response->body())
        ]);

        if ($statusCode !== 200) {
            throw new \Exception("HasOffers alloffers API error: HTTP {$statusCode}");
        }

        $offers = [];
        if (isset($responseData['response']['data']) && is_array($responseData['response']['data'])) {
            foreach ($responseData['response']['data'] as $offer) {
                $offers[] = [
                    'network_offer_id' => $offer['Offer']['id'] ?? '',
                    'name' => $offer['Offer']['name'] ?? '',
                    'tracking_url' => $offer['Offer']['preview_url'] ?? '',
                    'tracking_url_value' => $offer['Offer']['preview_url'] ?? '',
                    'lead_link' => $offer['Offer']['preview_url'] ?? '',
                    'status' => $offer['Offer']['status'] ?? '',
                    'approval_status' => $offer['Offer']['approval_status'] ?? $offer['Offer']['status'] ?? '',
                    'payout' => $offer['Offer']['default_payout'] ?? 0,
                    'currency' => $offer['Offer']['currency'] ?? 'USD',
                    'vertical' => $offer['Offer']['vertical']['name'] ?? 'General',
                    'description' => $offer['Offer']['description'] ?? '',
                    'preview_url' => $offer['Offer']['preview_url'] ?? '',
                    'network_data' => $offer
                ];
            }
        }

        Log::info("HasOffers alloffers processed", [
            'total_offers_found' => count($offers),
            'network_id' => $network->id
        ]);

        return $offers;
    }
} 