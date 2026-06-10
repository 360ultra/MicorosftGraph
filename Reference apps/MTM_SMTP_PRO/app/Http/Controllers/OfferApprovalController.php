<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Network;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class OfferApprovalController extends Controller
{
    /**
     * Display offers that need approval
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $query = Offer::with(['network', 'user'])
            ->where('approval_status', 'pending');

        // Filter by network if specified
        if ($request->has('network_id')) {
            $query->where('network_id', $request->network_id);
        }

        // Filter by user if specified
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $offers = $query->orderBy('created_at', 'desc')->paginate(20);
        $networks = Network::where('status', true)->get();

        return view('offers.approval.index', compact('offers', 'networks'));
    }

    /**
     * Approve an offer
     */
    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        $offer = Offer::findOrFail($id);
        
        // Check if user has permission to approve offers
        if (!$user->can('approve_offers') && !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to approve offers'
            ], 403);
        }

        try {
            $notes = $request->input('notes');
            $offer->approve($user, $notes);

            Log::info('Offer approved', [
                'offer_id' => $offer->id,
                'network_offer_id' => $offer->network_offer_id,
                'approved_by' => $user->id,
                'notes' => $notes
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Offer approved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to approve offer', [
                'offer_id' => $offer->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to approve offer: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject an offer
     */
    public function reject(Request $request, $id)
    {
        $user = Auth::user();
        $offer = Offer::findOrFail($id);
        
        // Check if user has permission to reject offers
        if (!$user->can('approve_offers') && !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to reject offers'
            ], 403);
        }

        try {
            $notes = $request->input('notes');
            $offer->reject($user, $notes);

            Log::info('Offer rejected', [
                'offer_id' => $offer->id,
                'network_offer_id' => $offer->network_offer_id,
                'rejected_by' => $user->id,
                'notes' => $notes
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Offer rejected successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to reject offer', [
                'offer_id' => $offer->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to reject offer: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request approval for an offer
     */
    public function requestApproval($id)
    {
        $user = Auth::user();
        $offer = Offer::findOrFail($id);
        
        // Check if user owns the offer or has permission
        if ($offer->user_id !== $user->id && !$user->can('approve_offers')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to request approval for this offer'
            ], 403);
        }

        try {
            $offer->requestApproval();

            Log::info('Approval requested for offer', [
                'offer_id' => $offer->id,
                'network_offer_id' => $offer->network_offer_id,
                'requested_by' => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Approval requested successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to request approval for offer', [
                'offer_id' => $offer->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to request approval: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk approve offers
     */
    public function bulkApprove(Request $request)
    {
        $user = Auth::user();
        
        // Check if user has permission to approve offers
        if (!$user->can('approve_offers') && !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to approve offers'
            ], 403);
        }

        $offerIds = $request->input('offer_ids', []);
        $notes = $request->input('notes');

        if (empty($offerIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No offers selected'
            ], 400);
        }

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        foreach ($offerIds as $offerId) {
            try {
                $offer = Offer::find($offerId);
                if ($offer && $offer->approval_status === 'pending') {
                    $offer->approve($user, $notes);
                    $successCount++;
                } else {
                    $errorCount++;
                    $errors[] = "Offer {$offerId} not found or not pending approval";
                }
            } catch (\Exception $e) {
                $errorCount++;
                $errors[] = "Failed to approve offer {$offerId}: " . $e->getMessage();
            }
        }

        Log::info('Bulk offer approval completed', [
            'approved_by' => $user->id,
            'total_selected' => count($offerIds),
            'success_count' => $successCount,
            'error_count' => $errorCount
        ]);

        return response()->json([
            'success' => true,
            'message' => "Successfully approved {$successCount} offers" . ($errorCount > 0 ? ", {$errorCount} failed" : ''),
            'success_count' => $successCount,
            'error_count' => $errorCount,
            'errors' => $errors
        ]);
    }

    /**
     * Get approval statistics
     */
    public function statistics()
    {
        $stats = [
            'pending' => Offer::where('approval_status', 'pending')->count(),
            'approved' => Offer::where('approval_status', 'approved')->count(),
            'rejected' => Offer::where('approval_status', 'rejected')->count(),
            'total' => Offer::count()
        ];

        return response()->json([
            'success' => true,
            'statistics' => $stats
        ]);
    }
}
