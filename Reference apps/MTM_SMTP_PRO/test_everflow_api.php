<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;

// Test with the offer that requires approval
$apiKey = 'your_api_key_here'; // Replace with actual API key
$offerId = '2954'; // The offer that requires approval

echo "Testing Everflow API for offer {$offerId}...\n";

$response = Http::timeout(30)
    ->withHeaders([
        'X-Eflow-API-Key' => $apiKey,
        'Accept' => 'application/json',
    ])
    ->get("https://api.eflow.team/v1/affiliates/offers/{$offerId}");

if ($response->successful()) {
    $data = $response->json();
    
    echo "Offer Status: " . ($data['offer_status'] ?? 'not_set') . "\n";
    echo "Approval Status: " . ($data['approval_status'] ?? 'not_set') . "\n";
    
    if (isset($data['relationship'])) {
        echo "Relationship Keys: " . implode(', ', array_keys($data['relationship'])) . "\n";
        echo "Relationship Approval Status: " . ($data['relationship']['approval_status'] ?? 'not_set') . "\n";
        echo "Relationship Status: " . ($data['relationship']['status'] ?? 'not_set') . "\n";
        echo "Relationship Availability: " . ($data['relationship']['availability'] ?? 'not_set') . "\n";
        echo "Relationship Access: " . ($data['relationship']['access'] ?? 'not_set') . "\n";
        
        // Show full relationship data
        echo "Full Relationship Data:\n";
        echo json_encode($data['relationship'], JSON_PRETTY_PRINT) . "\n";
    }
} else {
    echo "API call failed: " . $response->status() . "\n";
    echo $response->body() . "\n";
} 