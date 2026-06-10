<?php

namespace App\Http\Controllers;

use App\Models\SendQueue;
use App\Models\SendHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $queueStats = [
            'pending' => SendQueue::where('status', 'pending')->count(),
            'processing' => SendQueue::where('status', 'processing')->count(),
            'completed' => SendQueue::where('status', 'completed')->count(),
            'failed' => SendQueue::where('status', 'failed')->count(),
        ];

        $pendingItems = SendQueue::with(['email', 'campaign', 'smtpAccount'])
            ->where('status', 'pending')
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'asc')
            ->paginate(20);

        $failedItems = SendQueue::with(['email', 'campaign', 'smtpAccount'])
            ->where('status', 'failed')
            ->latest()
            ->take(10)
            ->get();

        $recentActivity = SendHistory::with(['email', 'campaign', 'smtpAccount'])
            ->latest()
            ->take(20)
            ->get();

        return view('queue.index', compact('queueStats', 'pendingItems', 'failedItems', 'recentActivity'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    public function start()
    {
        try {
            // Start processing emails
            $emailService = new \App\Services\EmailSendingService();
            $result = $emailService->processQueue(50);

            return back()->with('success', "Queue processing started! Processed {$result['processed']} emails ({$result['successful']} successful, {$result['failed']} failed)");
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to start queue processing: ' . $e->getMessage());
        }
    }

    public function pause()
    {
        // This would typically pause the queue worker
        SendQueue::where('status', 'processing')
            ->update(['status' => 'pending']);

        return back()->with('success', 'Queue processing paused!');
    }

    public function clearFailed()
    {
        $count = SendQueue::where('status', 'failed')->count();
        SendQueue::where('status', 'failed')->delete();

        return back()->with('success', "Cleared {$count} failed items!");
    }

    public function retryFailed()
    {
        $count = SendQueue::where('status', 'failed')->count();
        SendQueue::where('status', 'failed')
            ->update(['status' => 'pending', 'attempts' => 0]);

        return back()->with('success', "Retrying {$count} failed items!");
    }

    public function retryItem(SendQueue $item)
    {
        $item->update(['status' => 'pending', 'attempts' => 0]);

        return back()->with('success', 'Item queued for retry!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SendQueue $item)
    {
        $item->delete();

        return back()->with('success', 'Item removed from queue!');
    }
}
