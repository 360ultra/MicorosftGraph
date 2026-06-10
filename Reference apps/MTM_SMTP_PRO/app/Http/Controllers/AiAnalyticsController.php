<?php

namespace App\Http\Controllers;

use App\Models\AiAnalytics;
use App\Models\Campaign;
use App\Models\SendHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AiAnalyticsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get overall statistics
        $stats = [
            'total_campaigns' => $user ? $user->campaigns()->count() : Campaign::count(),
            'total_emails_sent' => SendHistory::count(),
            'total_opens' => SendHistory::where('opened', true)->count(),
            'total_clicks' => SendHistory::where('clicked', true)->count(),
            'avg_open_rate' => SendHistory::count() > 0 
                ? round((SendHistory::where('opened', true)->count() / SendHistory::count()) * 100, 2)
                : 0,
            'avg_click_rate' => SendHistory::count() > 0 
                ? round((SendHistory::where('clicked', true)->count() / SendHistory::count()) * 100, 2)
                : 0,
        ];

        // Get recent AI insights
        $recentInsights = $user 
            ? $user->aiAnalytics()->latest()->take(5)->get()
            : AiAnalytics::latest()->take(5)->get();

        // Get performance trends
        $performanceTrends = $this->getPerformanceTrends($user);

        return view('ai-analytics.index', compact('stats', 'recentInsights', 'performanceTrends'));
    }

    public function insights()
    {
        $user = Auth::user();
        
        // Generate AI insights
        $insights = $this->generateInsights($user);
        
        // Get campaign performance analysis
        $campaignAnalysis = $this->getCampaignAnalysis($user);
        
        // Get audience insights
        $audienceInsights = $this->getAudienceInsights($user);

        return view('ai-analytics.insights', compact('insights', 'campaignAnalysis', 'audienceInsights'));
    }

    public function reports()
    {
        $user = Auth::user();
        
        // Get detailed reports
        $reports = [
            'campaign_performance' => $this->getCampaignPerformanceReport($user),
            'smtp_performance' => $this->getSmtpPerformanceReport($user),
            'time_analysis' => $this->getTimeAnalysisReport($user),
            'geographic_analysis' => $this->getGeographicAnalysisReport($user),
        ];

        return view('ai-analytics.reports', compact('reports'));
    }

    private function getPerformanceTrends($user)
    {
        $query = SendHistory::query();
        
        if ($user) {
            $query->whereHas('campaign', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        return $query->selectRaw('DATE(created_at) as date, COUNT(*) as sent, SUM(opened) as opened, SUM(clicked) as clicked')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->take(30)
            ->get();
    }

    private function generateInsights($user)
    {
        $insights = [];

        // Best performing time
        $bestTime = SendHistory::query()
            ->when($user, function($query) use ($user) {
                $query->whereHas('campaign', function($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            })
            ->selectRaw('HOUR(created_at) as hour, AVG(CASE WHEN opened = 1 THEN 1 ELSE 0 END) as open_rate')
            ->groupBy('hour')
            ->orderBy('open_rate', 'desc')
            ->first();

        if ($bestTime) {
            $insights[] = [
                'type' => 'best_time',
                'title' => 'Best Sending Time',
                'description' => "Your emails perform best when sent at {$bestTime->hour}:00",
                'value' => round($bestTime->open_rate * 100, 1) . '%',
                'icon' => 'clock'
            ];
        }

        // Subject line analysis
        $subjectAnalysis = Campaign::query()
            ->when($user, function($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->withCount(['sendHistory as total_sent', 'sendHistory as total_opened' => function($query) {
                $query->where('opened', true);
            }])
            ->having('total_sent', '>', 0)
            ->orderByRaw('total_opened / total_sent DESC')
            ->take(3)
            ->get();

        if ($subjectAnalysis->isNotEmpty()) {
            $insights[] = [
                'type' => 'subject_lines',
                'title' => 'Top Performing Subject Lines',
                'description' => 'These subject lines have the highest open rates',
                'campaigns' => $subjectAnalysis,
                'icon' => 'envelope'
            ];
        }

        return $insights;
    }

    private function getCampaignAnalysis($user)
    {
        return Campaign::query()
            ->when($user, function($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->withCount(['sendHistory as total_sent', 'sendHistory as total_opened' => function($query) {
                $query->where('opened', true);
            }, 'sendHistory as total_clicked' => function($query) {
                $query->where('clicked', true);
            }])
            ->orderBy('total_sent', 'desc')
            ->take(10)
            ->get();
    }

    private function getAudienceInsights($user)
    {
        // This would typically analyze email patterns, engagement, etc.
        return [
            'most_engaged' => 'Subscribers who open 80%+ of emails',
            'least_engaged' => 'Subscribers who open less than 20% of emails',
            'new_subscribers' => 'Subscribers added in the last 30 days',
            'at_risk' => 'Subscribers who haven\'t opened emails in 60+ days'
        ];
    }

    private function getCampaignPerformanceReport($user)
    {
        return Campaign::query()
            ->when($user, function($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->withCount(['sendHistory as total_sent', 'sendHistory as total_opened' => function($query) {
                $query->where('opened', true);
            }, 'sendHistory as total_clicked' => function($query) {
                $query->where('clicked', true);
            }])
            ->get()
            ->map(function($campaign) {
                $campaign->open_rate = $campaign->total_sent > 0 
                    ? round(($campaign->total_opened / $campaign->total_sent) * 100, 2)
                    : 0;
                $campaign->click_rate = $campaign->total_sent > 0 
                    ? round(($campaign->total_clicked / $campaign->total_sent) * 100, 2)
                    : 0;
                return $campaign;
            });
    }

    private function getSmtpPerformanceReport($user)
    {
        // This would analyze SMTP account performance
        return [];
    }

    private function getTimeAnalysisReport($user)
    {
        // This would analyze sending time patterns
        return [];
    }

    private function getGeographicAnalysisReport($user)
    {
        // This would analyze geographic patterns if IP data is available
        return [];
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
