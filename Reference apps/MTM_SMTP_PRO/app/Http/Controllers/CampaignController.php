<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\EmailList;
use App\Models\Offer;
use App\Models\SmtpAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CampaignController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        $campaigns = $user ? $user->campaigns()->latest()->paginate(10) : Campaign::latest()->paginate(10);
        
        return view('campaigns.index', compact('campaigns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();
        $emailLists = $user ? $user->emailLists()->get() : EmailList::all();
        $offers = $user ? $user->offers()->get() : Offer::all();
        $smtpAccounts = $user ? $user->smtpAccounts()->where('is_active', true)->get() : SmtpAccount::where('is_active', true)->get();
        $networks = \App\Models\Network::all();
        $geos = \App\Models\Geo::all();
        $isps = \App\Models\Isp::all();
        return view('campaigns.create', compact('emailLists', 'offers', 'smtpAccounts', 'networks', 'geos', 'isps'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'email_content' => 'required|string',
            'from_name' => 'nullable|string|max:255',
            'from_email' => 'nullable|email',
            'reply_to' => 'nullable|email',
            'scheduled_at' => 'nullable|date|after:now',
            'send_delay' => 'nullable|integer|min:1|max:60',
            'action' => 'required|in:draft,schedule,send',
            'email_list_ids' => 'required|array|min:1',
            'email_list_ids.*' => 'exists:email_lists,id',
            'network_id' => 'nullable|exists:networks,id',
            'offer_id' => 'nullable|exists:offers,id',
        ]);

        $user = Auth::user();
        $data = $request->all();
        $data['smtp_accounts'] = $request->input('smtp_accounts', []);
        $data['subject_encoding'] = $request->input('subject_encoding', 'utf8');
        $data['from_name_encoding'] = $request->input('from_name_encoding', 'utf8');
        $data['use_reply_to'] = $request->has('use_reply_to');
        $data['email_list_ids'] = $request->input('email_list_ids', []);
        $data['name'] = $request->input('name', '');
        // Set status based on action
        switch ($request->action) {
            case 'draft':
                $data['status'] = 'draft';
                break;
            case 'schedule':
                $data['status'] = 'scheduled';
                break;
            case 'send':
                $data['status'] = 'running';
                break;
        }
        if ($user) {
            $campaign = $user->campaigns()->create($data);
        } else {
            $campaign = Campaign::create($data);
        }
        // Fallback: if name is blank, set to campaign ID
        if (empty($campaign->name)) {
            $campaign->name = 'Campaign #' . $campaign->id;
            $campaign->save();
        }
        return redirect()->route('campaigns.index')
            ->with('success', 'Campaign created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Campaign $campaign)
    {
        // Get total emails from all email lists
        $totalEmails = 0;
        if ($campaign->email_list_ids && is_array($campaign->email_list_ids)) {
            $emailLists = \App\Models\EmailList::whereIn('id', $campaign->email_list_ids)->get();
            foreach ($emailLists as $emailList) {
                $totalEmails += $emailList->emails()->count();
            }
        }

        $stats = [
            'total_emails' => $totalEmails,
            'sent_emails' => $campaign->sendHistory()->count(),
            'delivered_emails' => $campaign->sendHistory()->where('status', 'delivered')->count(),
            'failed_emails' => $campaign->sendHistory()->where('status', 'failed')->count(),
            'opened_emails' => $campaign->sendHistory()->where('opened', true)->count(),
            'clicked_emails' => $campaign->sendHistory()->where('clicked', true)->count(),
        ];

        $recentActivity = $campaign->sendHistory()
            ->with(['email', 'smtpAccount'])
            ->latest()
            ->take(20)
            ->get();

        return view('campaigns.show', compact('campaign', 'stats', 'recentActivity'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Campaign $campaign)
    {
        $user = Auth::user();
        $emailLists = $user ? $user->emailLists()->get() : EmailList::all();
        $offers = $user ? $user->offers()->get() : Offer::all();
        $smtpAccounts = $user ? $user->smtpAccounts()->where('is_active', true)->get() : SmtpAccount::where('is_active', true)->get();
        $networks = \App\Models\Network::all();
        $geos = \App\Models\Geo::all();
        $isps = \App\Models\Isp::all();
        return view('campaigns.edit', compact('campaign', 'emailLists', 'offers', 'smtpAccounts', 'networks', 'geos', 'isps'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Campaign $campaign)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'email_content' => 'required|string',
            'from_name' => 'nullable|string|max:255',
            'from_email' => 'nullable|email',
            'reply_to' => 'nullable|email',
            'scheduled_at' => 'nullable|date|after:now',
            'send_delay' => 'nullable|integer|min:1|max:60',
            'email_list_ids' => 'required|array|min:1',
            'email_list_ids.*' => 'exists:email_lists,id',
            'network_id' => 'nullable|exists:networks,id',
            'offer_id' => 'nullable|exists:offers,id',
        ]);
        $data = $request->all();
        $data['smtp_accounts'] = $request->input('smtp_accounts', []);
        $data['subject_encoding'] = $request->input('subject_encoding', 'utf8');
        $data['from_name_encoding'] = $request->input('from_name_encoding', 'utf8');
        $data['use_reply_to'] = $request->has('use_reply_to');
        $data['email_list_ids'] = $request->input('email_list_ids', []);
        $data['name'] = $request->input('name', '');
        unset($data['smtp_account_id']);
        $campaign->update($data);
        // Fallback: if name is blank, set to campaign ID
        if (empty($campaign->name)) {
            $campaign->name = 'Campaign #' . $campaign->id;
            $campaign->save();
        }
        return redirect()->route('campaigns.index')
            ->with('success', 'Campaign updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Campaign $campaign)
    {
        $campaign->delete();

        return redirect()->route('campaigns.index')
            ->with('success', 'Campaign deleted successfully!');
    }

    public function start(Campaign $campaign)
    {
        try {
            if ($campaign->status !== 'draft' && $campaign->status !== 'scheduled') {
                return back()->with('error', 'Campaign cannot be started from current status.');
            }

            // Use the queue service to start the campaign
            $queueService = new \App\Services\CampaignQueueService();
            $queuedCount = $queueService->startCampaign($campaign);

            return back()->with('success', "Campaign started successfully! {$queuedCount} emails queued for sending.");
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to start campaign: ' . $e->getMessage());
        }
    }

    public function pause(Campaign $campaign)
    {
        if ($campaign->status !== 'running') {
            return back()->with('error', 'Campaign is not currently running.');
        }

        $campaign->update(['status' => 'paused']);

        return back()->with('success', 'Campaign paused successfully!');
    }

    public function duplicate(Campaign $campaign)
    {
        $user = Auth::user();
        $newCampaign = $campaign->replicate();
        $newCampaign->name = $campaign->name . ' (Copy)';
        $newCampaign->status = 'draft';
        $newCampaign->scheduled_at = null;
        $newCampaign->sent_emails = 0;
        $newCampaign->total_emails = 0;
        $newCampaign->delivery_rate = 0;
        
        if ($user) {
            $newCampaign->user_id = $user->id;
        }
        
        $newCampaign->save();

        return redirect()->route('campaigns.index')
            ->with('success', 'Campaign duplicated successfully!');
    }

    // AJAX endpoint for offers by network
    public function offersByNetwork($networkId)
    {
        $offers = \App\Models\Offer::where('network_id', $networkId)->get(['id', 'name']);
        return response()->json($offers);
    }
}
