<?php

namespace App\Http\Controllers;

use App\Models\Network;
use App\Services\NetworkApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class NetworkController extends Controller
{
    public function index()
    {
        $networks = Network::latest()->paginate(10);
        return view('networks.index', compact('networks'));
    }

    public function create()
    {
        return view('networks.create');
    }

    public function store(Request $request)
    {
        // Exact validation logic from reference app
        if($request->api_driver == null) {
            return back()->withErrors(['api_driver' => 'Please select a platform']);
        }
        
        if($request->api_driver == "everflow") {
            if($request->api_key == null || $request->name == null) {
                return back()->withErrors(['api_key' => 'Sponsor name and apikey are required']);
            }
        }
        
        if($request->api_driver == "customoffers") {
            if($request->api_key == null || $request->name == null) {
                return back()->withErrors(['api_key' => 'Fill anything in sponsor name and apikey']);
            }
        }
        
        if($request->api_driver == "cake") {
            if($request->api_key == null || $request->name == null || $request->affiliate_id == null || $request->api_url == null) {
                return back()->withErrors(['api_key' => 'These fields are required [Url Domaine, Sponsor Name, Api Key, Affiliate Number]']);
            }
        }
        
        if($request->api_driver == "hasoffers" || $request->api_driver == "hitpath") {
            if($request->api_key == null || $request->name == null || $request->api_url == null) {
                return back()->withErrors(['api_key' => 'These fields are required [Url Domaine, Sponsor Name, Api Key]']);
            }
        }

        try {
            $network = new Network();
        
            $api_url = $request->api_url;
            if($request->api_driver == "everflow" && $request->api_url == null) {
                $api_url = "api.eflow.team";
            }

            $network->user_id = auth()->id();
            $network->name = $request->name;
            $network->affiliate_id = $request->affiliate_id;
            $network->api_url = $api_url;
            $network->api_key = $request->api_key;
            $network->api_driver = $request->api_driver;
            $network->username = $request->username;
            $network->password = $request->password;
            $network->notes = $request->notes;
            $network->is_active = $request->status == "on" ? true : false;

            $network->save();
        
            Log::info('Network created successfully', ['network_id' => $network->id, 'name' => $network->name]);

            return redirect()->route('networks.index')->with('success', 'Network created successfully');
        } catch (\Exception $e) {
            Log::error('Failed to create network', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Operation failed']);
        }
    }

    public function show(Network $network)
    {
        return view('networks.show', compact('network'));
    }

    public function edit(Network $network)
    {
        return view('networks.edit', compact('network'));
    }

    public function update(Request $request, Network $network)
    {
        // Exact validation logic from reference app
        if($request->api_driver == null) {
            return back()->withErrors(['api_driver' => 'Please select a platform']);
        }
        
        if($request->api_driver == "everflow") {
            if($request->api_key == null || $request->name == null) {
                return back()->withErrors(['api_key' => 'Sponsor name and apikey are required']);
            }
        }
        
        if($request->api_driver == "customoffers") {
            if($request->api_key == null || $request->name == null) {
                return back()->withErrors(['api_key' => 'Fill anything in sponsor name and apikey']);
            }
        }
        
        if($request->api_driver == "cake") {
            if($request->api_key == null || $request->name == null || $request->affiliate_id == null || $request->api_url == null) {
                return back()->withErrors(['api_key' => 'These fields are required [Url Domaine, Sponsor Name, Api Key, Affiliate Number]']);
            }
        }
        
        if($request->api_driver == "hasoffers" || $request->api_driver == "hitpath") {
            if($request->api_key == null || $request->name == null || $request->api_url == null) {
                return back()->withErrors(['api_key' => 'These fields are required [Url Domaine, Sponsor Name, Api Key]']);
            }
        }

        try {
            $api_url = $request->api_url;
            if($request->api_driver == "everflow" && $request->api_url == null) {
                $api_url = "api.eflow.team";
            }

            $network->name = $request->name;
            $network->affiliate_id = $request->affiliate_id;
            $network->api_url = $api_url;
            $network->api_key = $request->api_key;
            $network->api_driver = $request->api_driver;
            $network->username = $request->username;
            $network->password = $request->password;
            $network->notes = $request->notes;
            $network->is_active = $request->status == "on" ? true : false;
            
            $network->save();
            
            Log::info('Network updated successfully', ['network_id' => $network->id, 'name' => $network->name]);

            return redirect()->route('networks.index')->with('success', 'Network updated successfully');
        } catch (\Exception $e) {
            Log::error('Failed to update network', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Operation failed']);
        }
    }

    public function destroy(Network $network)
    {
        try {
        $network->delete();
            Log::info('Network deleted successfully', ['network_id' => $network->id, 'name' => $network->name]);
            return redirect()->route('networks.index')->with('success', 'Network deleted successfully');
        } catch (\Exception $e) {
            Log::error('Failed to delete network', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Failed to delete network']);
        }
    }

    public function sync(Network $network)
    {
        $this->authorize('update', $network);

        try {
            $apiService = new NetworkApiService($network);
            
            // Test connection first
            if (!$apiService->testConnection()) {
                throw new \Exception('Failed to connect to network API');
            }
            
            // Mark as synced
            $network->markAsSynced();
            
            return redirect()->route('networks.show', $network)
                ->with('success', 'Network connection tested and synced successfully.');
        } catch (\Exception $e) {
            return redirect()->route('networks.show', $network)
                ->with('error', 'Failed to sync network: ' . $e->getMessage());
        }
    }

    public function testConnection(Network $network)
    {
        $this->authorize('update', $network);

        try {
            $apiService = new NetworkApiService($network);
            
            // Get debug information
            $debugInfo = $apiService->getConnectionDebugInfo();
            
            Log::info('Network connection test started', $debugInfo);
            
            $isConnected = $apiService->testConnection();
            
            if ($isConnected) {
                Log::info('Network connection test successful', [
                    'network_id' => $network->id,
                    'network_name' => $network->name,
                ]);
                
                return response()->json([
                    'success' => true, 
                    'message' => 'Connection successful',
                    'debug_info' => $debugInfo
                ]);
            } else {
                Log::error('Network connection test failed', [
                    'network_id' => $network->id,
                    'network_name' => $network->name,
                    'debug_info' => $debugInfo
                ]);
                
                return response()->json([
                    'success' => false, 
                    'message' => 'Connection failed',
                    'debug_info' => $debugInfo
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Network connection test exception', [
                'network_id' => $network->id,
                'network_name' => $network->name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Connection test failed: ' . $e->getMessage()
            ]);
        }
    }

    public function debugConnection(Network $network)
    {
        $this->authorize('update', $network);

        try {
            $apiService = new NetworkApiService($network);
            $debugInfo = $apiService->getConnectionDebugInfo();
            
            return response()->json([
                'success' => true,
                'debug_info' => $debugInfo
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get debug info: ' . $e->getMessage()
            ]);
        }
    }

    private function validateNetworkRequirements($data)
    {
        // This method is now handled inline in store() and update() methods
        // following the reference app pattern
    }
} 