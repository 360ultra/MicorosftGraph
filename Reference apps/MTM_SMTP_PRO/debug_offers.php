<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Offer;

echo "Recent offers:\n";
$offers = Offer::latest()->take(5)->get(['id', 'name', 'network_offer_id', 'approval_status', 'status', 'created_at', 'network_data']);

foreach ($offers as $offer) {
    echo "ID: {$offer->id} - Name: {$offer->name} - Status: {$offer->status} - Approval: {$offer->approval_status} - Created: {$offer->created_at}\n";
    
    // Show network data structure
    if ($offer->network_data) {
        $networkData = is_array($offer->network_data) ? $offer->network_data : json_decode($offer->network_data, true);
        echo "Network data keys: " . implode(', ', array_keys($networkData)) . "\n";
        echo "Offer status: " . ($networkData['offer_status'] ?? 'not_set') . "\n";
        echo "Approval status: " . ($networkData['approval_status'] ?? 'not_set') . "\n";
        echo "Offer affiliate status: " . ($networkData['offer_affiliate_status'] ?? 'not_set') . "\n";
        if (isset($networkData['relationship'])) {
            echo "Relationship data: " . json_encode($networkData['relationship']) . "\n";
            echo "Relationship approval status: " . ($networkData['relationship']['approval_status'] ?? 'not_set') . "\n";
            echo "Relationship status: " . ($networkData['relationship']['status'] ?? 'not_set') . "\n";
            echo "Relationship availability: " . ($networkData['relationship']['availability'] ?? 'not_set') . "\n";
        }
        echo "\n";
    }
}

echo "\nTotal offers: " . Offer::count() . "\n";
echo "Active offers: " . Offer::where('status', 'active')->count() . "\n";
echo "Approved offers: " . Offer::where('approval_status', 'approved')->count() . "\n";
echo "Pending offers: " . Offer::where('approval_status', 'pending')->count() . "\n"; 