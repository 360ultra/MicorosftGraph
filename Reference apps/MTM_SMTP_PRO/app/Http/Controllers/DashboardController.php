<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\EmailList;
use App\Models\Offer;
use App\Models\SmtpAccount;
use App\Models\SendHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Get statistics
        $stats = [
            'total_campaigns' => $user ? $user->campaigns()->count() : Campaign::count(),
            'total_emails_sent' => SendHistory::count(),
            'total_opens' => SendHistory::where('opened', true)->count(),
            'total_clicks' => SendHistory::where('clicked', true)->count(),
            'avg_open_rate' => SendHistory::count() > 0 
                ? round((SendHistory::where('opened', true)->count() / SendHistory::count()) * 100, 1)
                : 0,
            'avg_click_rate' => SendHistory::count() > 0 
                ? round((SendHistory::where('clicked', true)->count() / SendHistory::count()) * 100, 1)
                : 0,
        ];

        // Get recent activity
        $recentActivity = SendHistory::with(['email', 'campaign', 'smtpAccount'])
            ->latest()
            ->take(10)
            ->get();

        // Get quick stats for other modules
        $quickStats = [
            'email_lists' => $user ? $user->emailLists()->count() : EmailList::count(),
            'smtp_accounts' => $user ? $user->smtpAccounts()->count() : SmtpAccount::count(),
            'offers' => $user ? $user->offers()->count() : Offer::count(),
            'active_campaigns' => $user ? $user->campaigns()->whereIn('status', ['running', 'scheduled'])->count() : Campaign::whereIn('status', ['running', 'scheduled'])->count(),
        ];

        return view('dashboard', compact('stats', 'recentActivity', 'quickStats'));
    }

    public function smtpAccounts()
    {
        $user = Auth::user();
        $smtpAccounts = $user ? $user->smtpAccounts()->latest()->paginate(10) : SmtpAccount::latest()->paginate(10);
        
        return view('smtp-accounts.index', compact('smtpAccounts'));
    }

    public function campaigns()
    {
        $user = Auth::user();
        $campaigns = $user ? $user->campaigns()->latest()->paginate(10) : Campaign::latest()->paginate(10);
        
        return view('campaigns.index', compact('campaigns'));
    }

    public function emailLists()
    {
        $user = Auth::user();
        $emailLists = $user ? $user->emailLists()->withCount('emails')->latest()->paginate(10) : EmailList::withCount('emails')->latest()->paginate(10);
        
        return view('email-lists.index', compact('emailLists'));
    }

    public function offers()
    {
        $user = Auth::user();
        $offers = $user ? $user->offers()->latest()->paginate(10) : Offer::latest()->paginate(10);
        
        return view('offers.index', compact('offers'));
    }

    public function analytics()
    {
        $user = Auth::user();
        
        if ($user) {
            $analytics = [
                'total_sent' => SendHistory::whereHas('smtpAccount', function($query) use ($user) {
                    $query->where('user_id', $user->id);
                })->where('status', 'sent')->count(),
                
                'total_delivered' => SendHistory::whereHas('smtpAccount', function($query) use ($user) {
                    $query->where('user_id', $user->id);
                })->where('status', 'delivered')->count(),
                
                'total_failed' => SendHistory::whereHas('smtpAccount', function($query) use ($user) {
                    $query->where('user_id', $user->id);
                })->where('status', 'failed')->count(),
                
                'delivery_rate' => $this->calculateDeliveryRate($user),
            ];
        } else {
            $analytics = [
                'total_sent' => SendHistory::where('status', 'sent')->count(),
                'total_delivered' => SendHistory::where('status', 'delivered')->count(),
                'total_failed' => SendHistory::where('status', 'failed')->count(),
                'delivery_rate' => $this->calculateDeliveryRate(),
            ];
        }
        
        return view('analytics.index', compact('analytics'));
    }

    private function calculateDeliveryRate($user = null)
    {
        if ($user) {
            $total = SendHistory::whereHas('smtpAccount', function($query) use ($user) {
                $query->where('user_id', $user->id);
            })->count();
            
            $delivered = SendHistory::whereHas('smtpAccount', function($query) use ($user) {
                $query->where('user_id', $user->id);
            })->where('status', 'delivered')->count();
        } else {
            $total = SendHistory::count();
            $delivered = SendHistory::where('status', 'delivered')->count();
        }
        
        return $total > 0 ? round(($delivered / $total) * 100, 2) : 0;
    }
}
