<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Offer;

echo "Recent offers:\n";
$offers = Offer::latest()->take(5)->get(['id', 'name', 'network_offer_id', 'approval_status', 'status', 'created_at']);

foreach ($offers as $offer) {
    echo "ID: {$offer->id} - Name: {$offer->name} - Status: {$offer->status} - Approval: {$offer->approval_status} - Created: {$offer->created_at}\n";
}

echo "\nTotal offers: " . Offer::count() . "\n";
echo "Active offers: " . Offer::where('status', 'active')->count() . "\n";
echo "Approved offers: " . Offer::where('approval_status', 'approved')->count() . "\n";
echo "Pending offers: " . Offer::where('approval_status', 'pending')->count() . "\n"; 