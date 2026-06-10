<?php

namespace App\Jobs;

use App\Models\Network;
use App\Models\Offer;
use App\Models\User;
use App\Http\Controllers\ApisController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BulkImportOffersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour timeout
    public $tries = 1;

    protected $networkId;
    protected $userId;
    protected $jobId;
    protected $importNonApproved;

    public function __construct($networkId, $userId, $jobId = null, $importNonApproved = false)
    {
        $this->networkId = $networkId;
        $this->userId = $userId;
        $this->jobId = $jobId ?? uniqid('bulk_import_');
        $this->importNonApproved = $importNonApproved;
    }

    public function handle()
    {
        $startTime = microtime(true);
        $jobId = $this->jobId;
        $network = Network::find($this->networkId);
        $user = User::find($this->userId);
        
        if (!$network || !$user) {
            Log::error('Network or user not found for bulk import', [
                'network_id' => $this->networkId,
                'user_id' => $this->userId
            ]);
            return;
        }

        Log::info('Starting bulk import job', [
            'job_id' => $jobId,
            'network_id' => $network->id,
            'network_name' => $network->name,
            'user_id' => $user->id,
            'import_non_approved' => $this->importNonApproved
        ]);

        try {
            // Update progress
            $this->updateProgress($jobId, 0, 'Starting bulk import...');

            $this->updateProgress($jobId, 5, 'Preparing to import offers...');

            // Get offers from network API
            $this->updateProgress($jobId, 10, 'Fetching ' . ucfirst($network->api_driver) . ' offers...');
            
            $apisController = new ApisController();
            $offers = [];
            
            switch ($network->api_driver) {
                case 'everflow':
                    $offers = $apisController->api_everflow_alloffers($network);
                    break;
                case 'hitpath':
                    $offers = $apisController->api_hitpath_alloffers($network);
                    break;
                case 'cake':
                    $offers = $apisController->api_cake_alloffers($network);
                    break;
                case 'hasoffers':
                    $offers = $apisController->api_hasoffers_alloffers($network);
                    break;
                default:
                    throw new \Exception('Unsupported API driver: ' . $network->api_driver);
            }

            if (empty($offers)) {
                $this->updateProgress($jobId, 100, 'No offers found to import');
                Log::info('Bulk import completed - no offers found', [
                    'job_id' => $jobId,
                    'network' => $network->name
                ]);
                return;
            }

            $totalOffers = count($offers);
            $this->updateProgress($jobId, 15, "Found {$totalOffers} offers to process...");

            $successCount = 0;
            $errorCount = 0;
            $skippedCount = 0;
            $updatedCount = 0;
            $createdCount = 0;
            $pendingCount = 0;
            $processedCount = 0;
            $problems = [];

            // Process offers one by one
            foreach ($offers as $offerData) {
                $processedCount++;
                $currentProgress = 15 + (80 * $processedCount / $totalOffers);
                $this->updateProgress($jobId, $currentProgress, "Processing offer {$processedCount} of {$totalOffers}...");
                
                try {
                    // Check if offer already exists
                    $existingOffer = Offer::where('network_id', $network->id)
                        ->where('network_offer_id', $offerData['network_offer_id'])
                        ->where('user_id', $user->id)
                        ->first();

                    if ($existingOffer) {
                        // Offer exists - update it
                        $result = $apisController->importOfferFromNetwork($network, $offerData['network_offer_id'], $user);
                        
                        if (strpos($result, 'successfully') !== false) {
                            $updatedCount++;
                            $successCount++;
                            Log::info('Successfully updated existing offer in bulk', [
                                'network_offer_id' => $offerData['network_offer_id'],
                                'result' => $result
                            ]);
                        } else {
                            $errorCount++;
                            $problems[] = $offerData['network_offer_id'];
                            Log::warning('Failed to update existing offer in bulk', [
                                'network_offer_id' => $offerData['network_offer_id'],
                                'result' => $result
                            ]);
                        }
                    } else {
                        // New offer - check if it's active and approved
                        $isActiveAndApproved = $this->isOfferActiveAndApproved($offerData, $network->api_driver);
                        
                        // Debug logging
                        Log::info('Checking offer approval status', [
                            'network_offer_id' => $offerData['network_offer_id'],
                            'api_driver' => $network->api_driver,
                            'is_active_and_approved' => $isActiveAndApproved,
                            'offer_data_keys' => array_keys($offerData),
                            'network_data_keys' => isset($offerData['network_data']) ? array_keys($offerData['network_data']) : 'no_network_data',
                            'status' => $offerData['status'] ?? 'not_set',
                            'approval_status' => $offerData['approval_status'] ?? 'not_set'
                        ]);
                        
                        if (!$isActiveAndApproved) {
                            $skippedCount++;
                            Log::info('Skipping non-active or non-approved offer', [
                                'network_offer_id' => $offerData['network_offer_id'],
                                'status' => $offerData['status'] ?? 'unknown',
                                'approval_status' => $offerData['approval_status'] ?? 'unknown',
                                'api_driver' => $network->api_driver
                            ]);
                            continue;
                        }

                        // Import the new offer
                        $result = $apisController->importOfferFromNetwork($network, $offerData['network_offer_id'], $user);
                        
                        if (strpos($result, 'successfully') !== false) {
                            $createdCount++;
                            $successCount++;
                            
                            Log::info('Successfully imported new offer in bulk', [
                                'network_offer_id' => $offerData['network_offer_id'],
                                'result' => $result,
                                'is_active_and_approved' => $isActiveAndApproved
                            ]);
                        } else {
                            $errorCount++;
                            $problems[] = $offerData['network_offer_id'];
                            Log::warning('Failed to import new offer in bulk', [
                                'network_offer_id' => $offerData['network_offer_id'],
                                'result' => $result
                            ]);
                        }
                    }

                } catch (\Exception $e) {
                    $errorCount++;
                    $problems[] = $offerData['network_offer_id'] ?? 'unknown';
                    Log::warning('Failed to import offer in bulk', [
                        'network_offer_id' => $offerData['network_offer_id'] ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }

                // Add a small delay to avoid rate limiting
                usleep(500000); // 0.5 second delay
            }

            $duration = round(microtime(true) - $startTime, 2);
            $this->updateProgress($jobId, 100, 'Bulk import completed!');
            
            Log::info('Bulk import job completed', [
                'job_id' => $jobId,
                'network' => $network->name,
                'duration' => $duration,
                'total_offers' => $totalOffers,
                'processed' => $processedCount,
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'skipped_count' => $skippedCount,
                'updated_count' => $updatedCount,
                'created_count' => $createdCount,
                'pending_count' => $pendingCount,
                'problems' => array_slice($problems, 0, 10) // Log first 10 problems
            ]);

        } catch (\Exception $e) {
            Log::error('Bulk import job failed', [
                'job_id' => $jobId,
                'network' => $network->name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            $this->updateProgress($jobId, 100, 'Bulk import failed: ' . $e->getMessage());
        }
    }

    /**
     * Check if an offer is both active and approved based on network data
     * Based on reference folder logic from network-e-impact-pro
     */
    private function isOfferActiveAndApproved(array $offerData, string $apiDriver): bool
    {
        $networkData = $offerData['network_data'] ?? [];
        if (is_string($networkData)) {
            $networkData = json_decode($networkData, true);
        }
        
        switch (strtolower($apiDriver)) {
            case 'everflow':
                // Check if offer is active first
                $offerStatus = $networkData['offer_status'] ?? $offerData['status'] ?? '';
                if ($offerStatus !== 'active') {
                    Log::info('Everflow offer not active', [
                        'network_offer_id' => $offerData['network_offer_id'],
                        'offer_status' => $offerStatus
                    ]);
                    return false;
                }
                
                // Check the offer_affiliate_status field (now properly extracted from relationship)
                $offerAffiliateStatus = $offerData['offer_affiliate_status'] ?? null;
                
                Log::info('Everflow approval check', [
                    'network_offer_id' => $offerData['network_offer_id'],
                    'offer_status' => $offerStatus,
                    'offer_affiliate_status' => $offerAffiliateStatus,
                    'is_approved' => $offerAffiliateStatus === 'approved'
                ]);
                
                // Only import if offer_affiliate_status is 'approved'
                return $offerAffiliateStatus === 'approved';
                
            case 'hitpath':
            case 'cake':
            case 'hasoffers':
            case 'gasmobi':
            case 'offershub':
                // For other networks, check both active and approved status
                $status = $networkData['status'] ?? $offerData['status'] ?? '';
                $approvalStatus = $networkData['approval_status'] ?? $offerData['approval_status'] ?? '';
                return $status === 'active' && $approvalStatus === 'approved';
                
            default:
                return false;
        }
    }

    /**
     * Update progress for AJAX polling
     */
    private function updateProgress($jobId, $percentage, $message, $data = null)
    {
        $progress = [
            'percentage' => $percentage,
            'message' => $message,
            'timestamp' => now()->toISOString(),
            'data' => $data
        ];

        Cache::put("bulk_import_progress_{$jobId}", $progress, 3600);
        
        Log::info("Bulk import progress", [
            'job_id' => $jobId,
            'percentage' => $percentage,
            'message' => $message
        ]);
    }

    /**
     * Get progress for AJAX polling
     */
    public static function getProgress($jobId)
    {
        return Cache::get("bulk_import_progress_{$jobId}");
    }
} 