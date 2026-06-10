<?php

namespace App\Http\Controllers;

use App\Models\Isp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class IspController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Isp::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%")
                  ->orWhere('country_code', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->inactive();
            }
        }

        // Filter by health
        if ($request->filled('health')) {
            switch ($request->health) {
                case 'healthy':
                    $query->highDeliverability()->lowBounceRate();
                    break;
                case 'at_risk':
                    $query->where(function($q) {
                        $q->where('deliverability_score', '<', 0.5)
                          ->orWhere('bounce_rate', '>', 0.2);
                    });
                    break;
            }
        }

        // Filter by domain type
        if ($request->filled('domain_type')) {
            if ($request->domain_type === 'specific') {
                $query->withDomain();
            } elseif ($request->domain_type === 'all') {
                $query->withoutDomain();
            }
        }

        // Sort
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $isps = $query->paginate(15);

        // Get statistics
        $stats = [
            'total' => Isp::count(),
            'active' => Isp::active()->count(),
            'inactive' => Isp::inactive()->count(),
            'healthy' => Isp::highDeliverability()->lowBounceRate()->count(),
            'at_risk' => Isp::where(function($q) {
                $q->where('deliverability_score', '<', 0.5)
                  ->orWhere('bounce_rate', '>', 0.2);
            })->count(),
            'with_domain' => Isp::withDomain()->count(),
            'without_domain' => Isp::withoutDomain()->count(),
        ];

        return view('isps.index', compact('isps', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $countries = $this->getCountriesList();
        return view('isps.create', compact('countries'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:isps,name',
            'domain' => 'nullable|string|max:255|unique:isps,domain',
            'country_code' => 'required|string|size:2',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'deliverability_score' => 'nullable|numeric|between:0,1',
            'daily_limit' => 'nullable|integer|min:0',
            'monthly_limit' => 'nullable|integer|min:0',
            'bounce_rate' => 'nullable|numeric|between:0,1',
            'spam_score' => 'nullable|numeric|between:0,1',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $data = $validator->validated();
            
            // Handle empty domain - convert to null
            if (empty(trim($data['domain'] ?? ''))) {
                $data['domain'] = null;
            }

            $isp = Isp::create($data);

            DB::commit();

            return redirect()->route('isps.index')
                ->with('success', 'ISP created successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create ISP. Please try again.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Isp $isp)
    {
        $isp->load(['emailLists', 'emails', 'sendHistory']);
        
        // Get related statistics
        $stats = [
            'email_lists_count' => $isp->emailLists()->count(),
            'emails_count' => $isp->emails()->count(),
            'total_sent' => $isp->sendHistory()->sum('sent_count'),
            'total_bounced' => $isp->sendHistory()->sum('bounce_count'),
            'total_opened' => $isp->sendHistory()->sum('open_count'),
            'total_clicked' => $isp->sendHistory()->sum('click_count'),
        ];

        return view('isps.show', compact('isp', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Isp $isp)
    {
        $countries = $this->getCountriesList();
        return view('isps.edit', compact('isp', 'countries'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Isp $isp)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:isps,name,' . $isp->id,
            'domain' => 'nullable|string|max:255|unique:isps,domain,' . $isp->id,
            'country_code' => 'required|string|size:2',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'deliverability_score' => 'nullable|numeric|between:0,1',
            'daily_limit' => 'nullable|integer|min:0',
            'monthly_limit' => 'nullable|integer|min:0',
            'bounce_rate' => 'nullable|numeric|between:0,1',
            'spam_score' => 'nullable|numeric|between:0,1',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $data = $validator->validated();
            
            // Handle empty domain - convert to null
            if (empty(trim($data['domain'] ?? ''))) {
                $data['domain'] = null;
            }

            $isp->update($data);

            DB::commit();

            return redirect()->route('isps.index')
                ->with('success', 'ISP updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update ISP. Please try again.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Isp $isp)
    {
        try {
            DB::beginTransaction();

            // Check if ISP has related data
            if ($isp->emailLists()->count() > 0 || $isp->emails()->count() > 0) {
                return redirect()->back()
                    ->with('error', 'Cannot delete ISP with associated email lists or emails.');
            }

            $isp->delete();

            DB::commit();

            return redirect()->route('isps.index')
                ->with('success', 'ISP deleted successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete ISP. Please try again.');
        }
    }

    /**
     * Toggle ISP status
     */
    public function toggleStatus(Isp $isp)
    {
        try {
            $isp->update(['is_active' => !$isp->is_active]);
            
            $status = $isp->is_active ? 'activated' : 'deactivated';
            
            return response()->json([
                'success' => true,
                'message' => "ISP {$status} successfully!",
                'is_active' => $isp->is_active
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle ISP status.'
            ], 500);
        }
    }

    /**
     * Get ISP statistics
     */
    public function stats()
    {
        $stats = [
            'total' => Isp::count(),
            'active' => Isp::active()->count(),
            'inactive' => Isp::inactive()->count(),
            'healthy' => Isp::highDeliverability()->lowBounceRate()->count(),
            'at_risk' => Isp::where(function($q) {
                $q->where('deliverability_score', '<', 0.5)
                  ->orWhere('bounce_rate', '>', 0.2);
            })->count(),
            'avg_deliverability' => round(Isp::avg('deliverability_score') * 100, 1),
            'avg_bounce_rate' => round(Isp::avg('bounce_rate') * 100, 2),
            'with_domain' => Isp::withDomain()->count(),
            'without_domain' => Isp::withoutDomain()->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Get countries list for dropdown
     */
    private function getCountriesList()
    {
        return [
            'US' => 'United States',
            'CA' => 'Canada',
            'GB' => 'United Kingdom',
            'DE' => 'Germany',
            'FR' => 'France',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'NL' => 'Netherlands',
            'BE' => 'Belgium',
            'CH' => 'Switzerland',
            'AT' => 'Austria',
            'SE' => 'Sweden',
            'NO' => 'Norway',
            'DK' => 'Denmark',
            'FI' => 'Finland',
            'PL' => 'Poland',
            'CZ' => 'Czech Republic',
            'HU' => 'Hungary',
            'RO' => 'Romania',
            'BG' => 'Bulgaria',
            'HR' => 'Croatia',
            'SI' => 'Slovenia',
            'SK' => 'Slovakia',
            'LT' => 'Lithuania',
            'LV' => 'Latvia',
            'EE' => 'Estonia',
            'IE' => 'Ireland',
            'PT' => 'Portugal',
            'GR' => 'Greece',
            'CY' => 'Cyprus',
            'MT' => 'Malta',
            'LU' => 'Luxembourg',
            'IS' => 'Iceland',
            'LI' => 'Liechtenstein',
            'MC' => 'Monaco',
            'SM' => 'San Marino',
            'VA' => 'Vatican City',
            'AD' => 'Andorra',
        ];
    }
} 