<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SmtpAccountController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\EmailListController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\IspController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\AiAnalyticsController;
use App\Http\Controllers\BlacklistController;
use App\Http\Controllers\HardBounceController;
use App\Http\Controllers\OfferApprovalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Redirect root to dashboard or login
Route::get('/', function () {
    return auth()->check() ? redirect('/dashboard') : redirect('/login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Public tracking routes (no auth required)
Route::get('track/open/{campaign}/{email}/{token}', function($campaign, $email, $token) {
    // Track email open
    $sendHistory = \App\Models\SendHistory::where('campaign_id', $campaign)
        ->where('email_id', $email)
        ->first();
    
    if ($sendHistory) {
        $sendHistory->markAsOpened();
    }
    
    // Return 1x1 transparent pixel
    return response()->make(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 200, [
        'Content-Type' => 'image/gif',
        'Cache-Control' => 'no-cache, no-store, must-revalidate'
    ]);
})->name('track.open');

Route::get('track/click/{campaign}/{email}/{url}/{token}', function($campaign, $email, $url, $token) {
    // Track link click
    $sendHistory = \App\Models\SendHistory::where('campaign_id', $campaign)
        ->where('email_id', $email)
        ->first();
    
    if ($sendHistory) {
        $sendHistory->markAsClicked();
    }
    
    // Redirect to original URL
    $originalUrl = base64_decode($url);
    return redirect($originalUrl);
})->name('track.click');

Route::get('unsubscribe/{email}/{token}', function($email, $token) {
    $emailModel = \App\Models\Email::where('email', $email)->first();
    
    if ($emailModel && hash('sha256', $emailModel->id . config('app.key')) === $token) {
        $emailModel->update(['unsubscribed' => true]);
        return view('unsubscribe', ['email' => $email]);
    }
    
    abort(404);
})->name('unsubscribe');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ISP Test Route
    Route::get('/isps-test', function () {
        return view('isps.test', ['isps' => App\Models\Isp::all()]);
    })->name('isps.test');

    // SMTP Accounts
    Route::resource('smtp-accounts', SmtpAccountController::class);
    Route::post('smtp-accounts/{smtp_account}/test', [SmtpAccountController::class, 'testConnection'])->name('smtp-accounts.test');
    Route::post('smtp-accounts/{smtp_account}/toggle-status', [SmtpAccountController::class, 'toggleStatus'])->name('smtp-accounts.toggle-status');

    // Campaigns
    Route::resource('campaigns', CampaignController::class);
    Route::post('campaigns/{campaign}/duplicate', [CampaignController::class, 'duplicate'])->name('campaigns.duplicate');
    Route::post('campaigns/{campaign}/toggle-status', [CampaignController::class, 'toggleStatus'])->name('campaigns.toggle-status');
    Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
    Route::post('campaigns/{campaign}/start', [CampaignController::class, 'start'])->name('campaigns.start');
    Route::post('campaigns/{campaign}/pause', [CampaignController::class, 'pause'])->name('campaigns.pause');
    Route::get('campaigns/offers-by-network/{networkId}', [CampaignController::class, 'offersByNetwork'])->name('campaigns.offers-by-network');

    // Email Lists
    Route::resource('email-lists', EmailListController::class);
    Route::post('email-lists/{email_list}/duplicate', [EmailListController::class, 'duplicate'])->name('email-lists.duplicate');
    Route::post('email-lists/{email_list}/toggle-status', [EmailListController::class, 'toggleStatus'])->name('email-lists.toggle-status');
    Route::get('email-lists/{email_list}/emails', [EmailListController::class, 'emails'])->name('email-lists.emails');
    Route::post('email-lists/{email_list}/emails', [EmailListController::class, 'storeEmails'])->name('email-lists.store-emails');
    Route::delete('email-lists/{email_list}/emails/{email}', [EmailListController::class, 'destroyEmail'])->name('email-lists.destroy-email');
    Route::post('email-lists/{email_list}/validate', [EmailListController::class, 'validateEmails'])->name('email-lists.validate');
    Route::get('email-lists/{email_list}/export', [EmailListController::class, 'export'])->name('email-lists.export');

    // Networks
    Route::resource('networks', NetworkController::class);
    Route::post('networks/{network}/sync', [NetworkController::class, 'sync'])->name('networks.sync');
    Route::post('networks/{network}/test-connection', [NetworkController::class, 'testConnection'])->name('networks.test-connection');
    Route::get('networks/{network}/debug', [NetworkController::class, 'debugConnection'])->name('networks.debug');

    // Offers - Specific routes first to avoid conflicts with resource route
    Route::post('offers/import', [OfferController::class, 'importFromNetwork'])->name('offers.import');
    Route::post('offers/import-single', [OfferController::class, 'importSingleOffer'])->name('offers.import-single');
    Route::post('offers/import-all', [OfferController::class, 'importAllOffers'])->name('offers.import-all');
    Route::get('offers/import-progress', [OfferController::class, 'getImportProgress'])->name('offers.import-progress');
    Route::post('offers/debug-api', [OfferController::class, 'debugApiResponse'])->name('offers.debug-api');
    Route::get('offers/creatives', [OfferController::class, 'creatives'])->name('offers.creatives');
    Route::get('offers/creatives/{creative}/content', [OfferController::class, 'getCreativeContent'])->name('offers.creative-content');
    Route::post('offers/bulk-delete', [OfferController::class, 'bulkDelete'])->name('offers.bulk-delete');
    Route::post('offers/delete-all', [OfferController::class, 'deleteAll'])->name('offers.delete-all');
    
    // Offers resource route (excluding destroy to avoid conflicts)
    Route::resource('offers', OfferController::class)->except(['destroy']);
    Route::delete('offers/{offer}', [OfferController::class, 'destroy'])->name('offers.destroy');
    Route::post('offers/{offer}/duplicate', [OfferController::class, 'duplicate'])->name('offers.duplicate');
    Route::post('offers/{offer}/toggle-status', [OfferController::class, 'toggleStatus'])->name('offers.toggle-status');
    Route::post('offers/{offer}/sync', [OfferController::class, 'syncFromNetwork'])->name('offers.sync');
    Route::get('offers/{offer}/creatives', [OfferController::class, 'offerCreatives'])->name('offers.offer-creatives');
    Route::get('offers/{offer}/preview', [OfferController::class, 'preview'])->name('offers.preview');

    // Offer Approval
    Route::get('offers/approval', [OfferApprovalController::class, 'index'])->name('offers.approval.index');
    Route::post('offers/{offer}/approve', [OfferApprovalController::class, 'approve'])->name('offers.approve');
    Route::post('offers/{offer}/reject', [OfferApprovalController::class, 'reject'])->name('offers.reject');
    Route::post('offers/{offer}/request-approval', [OfferApprovalController::class, 'requestApproval'])->name('offers.request-approval');
    Route::post('offers/bulk-approve', [OfferApprovalController::class, 'bulkApprove'])->name('offers.bulk-approve');
    Route::get('offers/approval/statistics', [OfferApprovalController::class, 'statistics'])->name('offers.approval.statistics');

    // Geos
    Route::resource('geos', GeoController::class);
    Route::post('geos/{geo}/toggle-status', [GeoController::class, 'toggleStatus'])->name('geos.toggle-status');

    // ISPs
    Route::resource('isps', IspController::class);
    Route::post('isps/{isp}/toggle-status', [IspController::class, 'toggleStatus'])->name('isps.toggle-status');

    // Queue
    Route::get('queue', [QueueController::class, 'index'])->name('queue.index');
    Route::post('queue/process', [QueueController::class, 'process'])->name('queue.process');
    Route::post('queue/clear', [QueueController::class, 'clear'])->name('queue.clear');

    // AI Analytics
    Route::resource('ai-analytics', AiAnalyticsController::class);
    Route::post('ai-analytics/{ai_analytics}/approve', [AiAnalyticsController::class, 'approve'])->name('ai-analytics.approve');
    Route::post('ai-analytics/{ai_analytics}/reject', [AiAnalyticsController::class, 'reject'])->name('ai-analytics.reject');

    // Blacklist
    Route::resource('blacklist', BlacklistController::class);
    Route::post('blacklist/import', [BlacklistController::class, 'import'])->name('blacklist.import');
    Route::get('blacklist/export', [BlacklistController::class, 'export'])->name('blacklist.export');
    Route::post('blacklist/bulk-remove', [BlacklistController::class, 'bulkRemove'])->name('blacklist.bulk-remove');
    Route::post('blacklist/bulk-activate', [BlacklistController::class, 'bulkActivate'])->name('blacklist.bulk-activate');
    Route::post('blacklist/bulk-deactivate', [BlacklistController::class, 'bulkDeactivate'])->name('blacklist.bulk-deactivate');
    Route::post('blacklist/bulk-extend', [BlacklistController::class, 'bulkExtend'])->name('blacklist.bulk-extend');
    Route::post('blacklist/{blacklist}/toggle-status', [BlacklistController::class, 'toggleStatus'])->name('blacklist.toggle-status');
    Route::post('blacklist/{blacklist}/extend-expiry', [BlacklistController::class, 'extendExpiry'])->name('blacklist.extend-expiry');
    Route::post('blacklist/{blacklist}/remove-expiry', [BlacklistController::class, 'removeExpiry'])->name('blacklist.remove-expiry');
    Route::post('blacklist/check-email', [BlacklistController::class, 'checkEmail'])->name('blacklist.check-email');

    // Hard Bounce
    Route::resource('hardbounce', HardBounceController::class);
    Route::post('hardbounce/import', [HardBounceController::class, 'import'])->name('hardbounce.import');
    Route::get('hardbounce/export', [HardBounceController::class, 'export'])->name('hardbounce.export');
    Route::post('hardbounce/bulk-remove', [HardBounceController::class, 'bulkRemove'])->name('hardbounce.bulk-remove');
    Route::post('hardbounce/bulk-process', [HardBounceController::class, 'bulkProcess'])->name('hardbounce.bulk-process');
    Route::post('hardbounce/auto-process', [HardBounceController::class, 'autoProcess'])->name('hardbounce.auto-process');
    Route::post('hardbounce/{hardbounce}/toggle-processed', [HardBounceController::class, 'toggleProcessed'])->name('hardbounce.toggle-processed');
    Route::post('hardbounce/{hardbounce}/process', [HardBounceController::class, 'processBounce'])->name('hardbounce.process-bounce');

    // Log viewing route for debugging
    Route::get('/logs/latest', function () {
        $logFile = storage_path('logs/laravel.log');
        $logs = [];
        
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $recentLines = array_slice($lines, -100); // Get last 100 lines
            
            foreach ($recentLines as $line) {
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (\w+)\.(\w+): (.+)$/', $line, $matches)) {
                    $logs[] = [
                        'timestamp' => $matches[1],
                        'level' => strtolower($matches[2]),
                        'channel' => $matches[3],
                        'message' => $matches[4]
                    ];
                }
            }
        }
        
        return response()->json(['logs' => $logs]);
    })->name('logs.latest');

    // Test route for Everflow API debugging
    Route::get('/test-everflow-api', function () {
        try {
            $network = \App\Models\Network::find(1); // Sphinx network
            if (!$network) {
                return response()->json(['error' => 'Network not found']);
            }

            $apisController = new \App\Http\Controllers\ApisController();
            $result = $apisController->api_everflow('2856', $network);
            
            return response()->json([
                'network' => [
                    'id' => $network->id,
                    'name' => $network->name,
                    'api_driver' => $network->api_driver,
                    'api_url' => $network->api_url,
                    'api_key_length' => strlen($network->api_key)
                ],
                'result' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    })->name('test-everflow-api');

    // Log viewer page
    Route::get('/logs', function () {
        return view('logs.index');
    })->name('logs.index');

    // Clear logs
    Route::post('/logs/clear', function () {
        $logFile = storage_path('logs/laravel.log');
        
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
        }
        
        return response()->json(['success' => true]);
    })->name('logs.clear');
});

require __DIR__.'/auth.php';
