<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Http\Controllers\ApisController;
use App\Models\Network;
use App\Models\User;
use App\Jobs\BulkImportOffersJob;

echo "Testing single offer import...\n";

$network = Network::find(1);
$user = User::find(1);

if (!$network || !$user) {
    echo "Network or user not found\n";
    exit;
}

echo "Network: {$network->name} ({$network->api_driver})\n";
echo "User: {$user->name}\n\n";

// Get offers from API
$apisController = new ApisController();
$offers = $apisController->api_everflow_alloffers($network);

echo "Found " . count($offers) . " offers from API\n\n";

if (count($offers) > 0) {
    $firstOffer = $offers[0];
    echo "First offer details:\n";
    echo "Network Offer ID: " . ($firstOffer['network_offer_id'] ?? 'N/A') . "\n";
    echo "Name: " . ($firstOffer['name'] ?? 'N/A') . "\n";
    echo "Status: " . ($firstOffer['status'] ?? 'N/A') . "\n";
    echo "Approval Status: " . ($firstOffer['approval_status'] ?? 'N/A') . "\n";
    echo "Offer Affiliate Status: " . ($firstOffer['offer_affiliate_status'] ?? 'N/A') . "\n";
    
    // Test the approval check
    $job = new BulkImportOffersJob(1, 1, 'test');
    $reflection = new ReflectionClass($job);
    $method = $reflection->getMethod('isOfferActiveAndApproved');
    $method->setAccessible(true);
    
    $isApproved = $method->invoke($job, $firstOffer, $network->api_driver);
    echo "Is Active and Approved: " . ($isApproved ? 'YES' : 'NO') . "\n";
    
    if ($isApproved) {
        echo "This offer would be imported.\n";
    } else {
        echo "This offer would be skipped.\n";
    }
} 