<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Network;
use App\Models\Creative;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Jobs\BulkImportOffersJob;
use App\Http\Controllers\ApisController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class OfferController extends Controller
{
    public function index()
    {
        $networks = Network::where('is_active', true)->get();
        $offers = Offer::with('network')->paginate(15);
        return view('offers.index', compact('networks', 'offers'));
    }

    public function create()
    {
        $networks = Network::where('is_active', true)->get();
        return view('offers.create', compact('networks'));
    }

    public function store(Request $request)
    {
        try {
            Log::info('Starting offer import process', ['network_id' => $request->network_id]);
            
            if (!$request->network_id) {
                Log::error('No network selected for offer import');
                return response()->json(['success' => false, 'msg' => 'Please select a network!']);
            }

            // Dispatch the job asynchronously instead of sync
            BulkImportOffersJob::dispatch($request->network_id, $request->all());
            
            Log::info('Offer import job dispatched', ['network_id' => $request->network_id]);

            return response()->json([
                'success' => true, 
                'msg' => 'Import job has been queued. You will receive updates in real-time.',
                'job_id' => uniqid()
            ]);
        } catch (\Exception $ex) {
            Log::error('Insert offers error', ['error' => $ex->getMessage(), 'trace' => $ex->getTraceAsString()]);
            return response()->json(['success' => false, 'msg' => 'An error occurred during import: ' . $ex->getMessage()]);
        }
    }

    public function list(Request $request)
    {
        try {
            $offers = Offer::join('networks', 'networks.id', 'offers.network_id')
                ->select(
                    'offers.id as ID',
                    'offers.redownload_suppfile as Redownload suppfile',
                    'offers.name as Offer Name',
                    'offers.reference as Reference',
                    'offers.unit_of_measure as Unit Of Measure',
                    'offers.payout as Payout',
                    'offers.vertical as Vertical',
                    'offers.status as Status',
                    'networks.name as Network',
                    'offers.created_at'
                )
                ->where('networks.is_active', true)
                ->get();

            return response()->json(['success' => true, 'offers' => $offers]);
        } catch (\Exception $ex) {
            Log::error('Error fetching offers list', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error fetching offers']);
        }
    }

    public function getById($id)
    {
        try {
            $offer = Offer::with('creative')->find($id);
            return response()->json(['success' => true, 'offer' => $offer]);
        } catch (\Exception $ex) {
            Log::error('Error fetching offer by ID', ['id' => $id, 'error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error fetching offer']);
        }
    }

    public function getVertical(Request $request)
    {
        try {
            $offers = Offer::select('vertical')
                ->where('network_id', $request->id)
                ->distinct('vertical')
                ->get();
            return response()->json(['success' => true, 'offers' => $offers]);
        } catch (\Exception $ex) {
            Log::error('Error fetching verticals', ['network_id' => $request->id, 'error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error fetching verticals']);
        }
    }

    public function getNetworkName()
    {
        try {
            $networks = Network::where('is_active', true)->get();
            return response()->json($networks);
        } catch (\Exception $ex) {
            Log::error('Error fetching networks', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error fetching networks']);
        }
    }

    public function searchByNetworkVertical(Request $request)
    {
        try {
            $networkId = $request->network;
            $vertical = $request->vertical;
            $vertical = str_replace('_', ' ', $vertical);

            $offers = Offer::join('networks', 'networks.id', 'offers.network_id')
                ->where('networks.is_active', true)
                ->where('offers.status', true)
                ->select(
                    'offers.id as ID',
                    'offers.name as Offer Name',
                    'offers.reference as Reference',
                    'offers.unit_of_measure as Unit Of Measure',
                    'offers.payout as Payout',
                    'offers.vertical as Vertical',
                    'offers.status as Status',
                    'networks.name as Network',
                    'offers.created_at'
                );

            if ($vertical != null) {
                $offers = $offers->where('offers.vertical', $vertical);
            }
            if ($networkId != 0) {
                $offers = $offers->where('offers.network_id', $networkId);
            }

            $geo = strtoupper($request->geo);
            if ($geo != null) {
                $offers = $offers->where('offers.name', 'like', '%' . $geo . '%');
            }

            if ($request->search_like != null) {
                $offers = $offers->where('offers.name', 'like', '%' . $request->search_like . '%');
            }

            $offers = $offers->get();

            return response()->json(['success' => true, 'offers' => $offers]);
        } catch (\Exception $ex) {
            Log::error('Error searching offers', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error searching offers']);
        }
    }

    public function addOffer(Request $request)
    {
        try {
            Log::info('Adding individual offer', ['reference' => $request->reference, 'network_id' => $request->network]);

            if (!$request->reference || !$request->network) {
                Log::error('Missing required parameters for offer addition');
                return response()->json(['success' => false, 'msg' => 'Reference and network are required']);
            }

            $network = Network::find($request->network);
            if (!$network) {
                Log::error('Network not found', ['network_id' => $request->network]);
                return response()->json(['success' => false, 'msg' => 'Network not found']);
            }

            $apisController = new ApisController();
            $result = null;

            switch ($network->api_driver) {
                case 'hitpath':
                    $result = $apisController->apiHitpath($request->reference, $network, auth()->user());
                    break;
                case 'cake':
                    $result = $apisController->apiCake($request->reference, $network, auth()->user());
                    break;
                case 'everflow':
                    $result = $apisController->apiEverflow($request->reference, $network, auth()->user());
                    break;
                case 'hasoffers':
                    $result = $apisController->apiHasOffers($request->reference, $network, auth()->user());
                    break;
                case 'gasmobi':
                    $result = $apisController->apiGasmobi($request->reference, $network, auth()->user());
                    break;
                case 'offershub':
                    $result = $apisController->apiOffersHub($request->reference, $network, auth()->user());
                    break;
                default:
                    Log::error('Unsupported API driver', ['driver' => $network->api_driver]);
                    return response()->json(['success' => false, 'msg' => 'Unsupported API driver']);
            }

            Log::info('API call result', ['result' => $result]);

            if (is_array($result) && isset($result['success'])) {
                return response()->json($result);
            } else {
                return response()->json(['success' => false, 'msg' => $result]);
            }
        } catch (\Exception $ex) {
            Log::error('Error adding offer', ['error' => $ex->getMessage(), 'trace' => $ex->getTraceAsString()]);
            return response()->json(['success' => false, 'msg' => 'Error adding offer: ' . $ex->getMessage()]);
        }
    }

    public function updateOffer(Request $request)
    {
        try {
            Log::info('Updating offer', ['offer_id' => $request->id]);

            $offer = Offer::find($request->id);
            if (!$offer) {
                Log::error('Offer not found', ['offer_id' => $request->id]);
                return response()->json(['success' => false, 'msg' => 'Offer not found']);
            }

            $offer->name = $request->name;
            $offer->description = $request->description;
            $offer->restriction = $request->restriction;
            $offer->currency = $request->currency;
            $offer->unit_of_measure = $request->unit_of_measure;
            $offer->payout = $request->payout;
            $offer->lead_link = $request->lead_link;
            $offer->vertical = $request->vertical;
            $offer->unsub_link = $request->unsub_link;
            $offer->supression_link = $request->supp_link;
            $offer->from_lines = $request->from_lines;
            $offer->subject_lines = $request->subject_lines;

            $offer->save();

            Log::info('Offer updated successfully', ['offer_id' => $offer->id]);

            return response()->json(['success' => true, 'msg' => 'Offer updated successfully']);
        } catch (\Exception $ex) {
            Log::error('Error updating offer', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error updating offer']);
        }
    }

    public function deleteOffer(Request $request)
    {
        try {
            Log::info('Deleting offer', ['offer_id' => $request->id]);

            $offer = Offer::find($request->id);
            if (!$offer) {
                Log::error('Offer not found for deletion', ['offer_id' => $request->id]);
                return response()->json(['success' => false, 'msg' => 'Offer not found']);
            }

            // Delete related creatives
            Creative::where('offer_id', $request->id)->delete();
            
            // Delete the offer
            $offer->delete();

            Log::info('Offer deleted successfully', ['offer_id' => $request->id]);

            return response()->json(['success' => true, 'msg' => 'Offer deleted successfully']);
        } catch (\Exception $ex) {
            Log::error('Error deleting offer', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error deleting offer']);
        }
    }

    public function updateOffers(Request $request)
    {
        try {
            Log::info('Updating offers from networks', ['networks' => $request->networks]);

            if (!$request->networks) {
                return response()->json(['success' => false, 'msg' => 'Please select one or multiple networks!']);
            }

            $networks = implode(",", $request->networks);
            $offers = Offer::select('offers.*');
            $apisController = new ApisController();
            $msgs = [];

            $ids = explode(",", $networks);

            if ($networks == '') {
                $offers = $offers->get();
            } else {
                $offers = $offers->whereIn('network_id', $ids)->get();
            }

            $is_request = false;

            foreach ($offers as $offer) {
                $msg = null;
                
                switch ($offer->network->api_driver) {
                    case 'hitpath':
                        $msg = $apisController->updateOfferHitpath($offer->id, $is_request);
                        break;
                    case 'cake':
                        $msg = $apisController->updateOfferCake($offer->id, $is_request);
                        break;
                    case 'everflow':
                        $msg = $apisController->updateOfferEverflow($offer->id, $is_request);
                        break;
                    case 'hasoffers':
                        $msg = $apisController->updateOfferHasOffers($offer->id, $is_request);
                        break;
                    case 'gasmobi':
                        $msg = $apisController->updateOfferGasmobi($offer->id, $is_request);
                        break;
                    case 'offershub':
                        $msg = $apisController->updateOfferoffershub($offer->id, $is_request);
                        break;
                }

                if ($msg != 'true') {
                    $msg = "Offer was not updated Successfully";
                } else {
                    $msg = "Offer updated Successfully";
                }

                array_push($msgs, [
                    'network' => $offer->network->name,
                    'reference' => $offer->reference,
                    'name' => $offer->name,
                    'msg' => $msg
                ]);
            }

            Log::info('Offers update completed', ['results' => $msgs]);

            return response()->json(['success' => true, 'stats' => $msgs]);
        } catch (\Exception $ex) {
            Log::error('Error updating offers', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => $ex->getMessage()]);
        }
    }

    public function addCustomOffer(Request $request)
    {
        try {
            Log::info('Adding custom offer', ['network_id' => $request->network_id]);

            if (!$request->network_id) {
                return response()->json(['success' => false, 'msg' => 'Please select a network!']);
            }
            if (!$request->reference) {
                return response()->json(['success' => false, 'msg' => 'Please fill the reference input!']);
            }
            if (!$request->name) {
                return response()->json(['success' => false, 'msg' => 'Please fill the name input!']);
            }
            if (!$request->currency || !$request->payout || !$request->unit_of_measure) {
                return response()->json(['success' => false, 'msg' => 'Currency, payout and unit of measure are required!']);
            }

            $offer = new Offer;
            $offer->name = $request->name;
            $offer->reference = $request->reference;
            $offer->currency = $request->currency;
            $offer->unit_of_measure = $request->unit_of_measure;
            $offer->payout = $request->payout;
            $offer->lead_link = $request->lead_link;
            $offer->vertical = $request->vertical;
            $offer->unsub_link = $request->unsub_link;
            $offer->supression_link = $request->supp_link;
            $offer->description = $request->description;
            $offer->restriction = $request->restriction;
            $offer->from_lines = $request->from_lines ?? 'Use Approved From Lines';
            $offer->subject_lines = $request->subject_lines ?? 'Use Approved Subject Lines';
            $offer->network_id = $request->network_id;

            $offer->save();

            if (!empty($request->creatives)) {
                foreach ($request->creatives as $cr) {
                    $creative = new Creative;
                    $creative->offer_id = $offer->id;
                    $creative->content = $cr;
                    $creative->save();
                }
            }

            Log::info('Custom offer created successfully', ['offer_id' => $offer->id]);

            return response()->json(['success' => true, 'msg' => 'Offer created successfully']);
        } catch (\Exception $ex) {
            Log::error('Error creating custom offer', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error creating offer']);
        }
    }

    public function updateLinks(Request $request)
    {
        try {
            Log::info('Updating offer links', ['offer_id' => $request->offer_id]);

            $offer = Offer::find($request->offer_id);
            if (!$offer) {
                return response()->json(['success' => false, 'msg' => 'Offer not found']);
            }

            $offer->lead_link = $request->lead_link;
            $offer->unsub_link = $request->unsub_link;
            $offer->supression_link = $request->supp_link;

            $offer->save();

            Log::info('Offer links updated successfully', ['offer_id' => $offer->id]);

            return response()->json(['success' => true, 'msg' => 'Offer links updated successfully']);
        } catch (\Exception $ex) {
            Log::error('Error updating offer links', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error updating links']);
        }
    }

    public function updateOffersStatus(Request $request)
    {
        try {
            Log::info('Updating offers status', ['networks' => $request->networks]);

            if (!$request->networks) {
                return response()->json(['success' => false, 'msg' => 'Please select one or multiple networks!']);
            }

            Offer::select('offers.*')
                ->whereIn('network_id', $request->networks)
                ->update(['status' => false]);

            Log::info('Offers status updated successfully');

            return response()->json(['success' => true, 'msg' => 'Offers updated successfully']);
        } catch (\Exception $ex) {
            Log::error('Error updating offers status', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => $ex->getMessage()]);
        }
    }

    public function filterOffersAndChangeStatus(Request $request)
    {
        try {
            Log::info('Filtering and changing offers status', ['search' => $request->search_like]);

            if (!$request->search_like) {
                return response()->json(['success' => true, 'msg' => 'Enter a word to search']);
            }

            $offers = Offer::join('networks', 'networks.id', 'offers.network_id')
                ->where('networks.is_active', true)
                ->where('offers.status', 1)
                ->where('offers.network_id', $request->network)
                ->where('offers.name', 'LIKE', '%' . $request->search_like . '%')
                ->update(['offers.status' => 0]);

            if (!$offers) {
                return response()->json(['success' => true, 'msg' => 'No offer found with name containing ' . $request->search_like]);
            }

            Log::info('Offers status changed successfully', ['count' => $offers]);

            return response()->json(['success' => true, 'msg' => 'Status updated successfully for offers with name containing ' . $request->search_like]);
        } catch (\Exception $ex) {
            Log::error('Error filtering and changing offers status', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error updating offers']);
        }
    }

    public function redownloadSuppFile(Request $request)
    {
        try {
            Log::info('Updating redownload suppfile column', ['offers' => $request->offers, 'value' => $request->value]);

            Offer::whereIn('id', $request->offers)
                ->update(['redownload_suppfile' => $request->value]);

            Log::info('Redownload suppfile column updated successfully');

            return response()->json(['success' => true, 'msg' => 'Column updated successfully']);
        } catch (\Exception $ex) {
            Log::error('Error updating redownload suppfile column', ['error' => $ex->getMessage()]);
            return response()->json(['success' => false, 'msg' => 'Error updating column']);
        }
    }

    public function show($id)
    {
        $offer = Offer::with('network')->findOrFail($id);
        return view('offers.show', compact('offer'));
    }

    public function edit($id)
    {
        $offer = Offer::findOrFail($id);
        $networks = Network::where('is_active', true)->get();
        return view('offers.edit', compact('offer', 'networks'));
    }

    public function update(Request $request, $id)
    {
        try {
            $offer = Offer::findOrFail($id);
            
            $offer->update($request->all());
            
            Log::info('Offer updated successfully', ['offer_id' => $offer->id]);
            
            return redirect()->route('offers.index')->with('success', 'Offer updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating offer', ['error' => $e->getMessage()]);
            return back()->with('error', 'Error updating offer');
        }
    }

    public function destroy($id)
    {
        try {
            $offer = Offer::findOrFail($id);
            $offer->delete();
            
            Log::info('Offer deleted successfully', ['offer_id' => $id]);
            
            return redirect()->route('offers.index')->with('success', 'Offer deleted successfully');
        } catch (\Exception $e) {
            Log::error('Error deleting offer', ['error' => $e->getMessage()]);
            return back()->with('error', 'Error deleting offer');
        }
    }

    public function duplicate($id)
    {
        try {
            $originalOffer = Offer::findOrFail($id);
            $newOffer = $originalOffer->replicate();
            $newOffer->name = $originalOffer->name . ' (Copy)';
            $newOffer->save();
            
            Log::info('Offer duplicated successfully', ['original_id' => $id, 'new_id' => $newOffer->id]);
            
            return redirect()->route('offers.index')->with('success', 'Offer duplicated successfully');
        } catch (\Exception $e) {
            Log::error('Error duplicating offer', ['error' => $e->getMessage()]);
            return back()->with('error', 'Error duplicating offer');
        }
    }

    public function toggleStatus($id)
    {
        try {
            $offer = Offer::findOrFail($id);
            $offer->status = $offer->status === 'active' ? 'paused' : 'active';
            $offer->save();
            
            Log::info('Offer status toggled', ['offer_id' => $id, 'new_status' => $offer->status]);
            
            return redirect()->route('offers.index')->with('success', 'Offer status updated successfully');
        } catch (\Exception $e) {
            Log::error('Error toggling offer status', ['error' => $e->getMessage()]);
            return back()->with('error', 'Error updating offer status');
        }
    }

    public function syncFromNetwork($id)
    {
        try {
            $offer = Offer::findOrFail($id);
            
            if (!$offer->network) {
                return back()->with('error', 'Offer is not associated with a network');
            }
            
            // Create request data with the specific offer ID
            $requestData = [
                'offer_ids' => $offer->reference,
                'update_existing' => true
            ];
            
            // Run sync job synchronously
            $job = new \App\Jobs\BulkImportOffersJob($offer->network->id, auth()->id());
            $job->handle();
            
            Log::info('Offer sync completed', ['offer_id' => $id]);
            
            return redirect()->route('offers.index')->with('success', 'Offer sync completed successfully');
        } catch (\Exception $e) {
            Log::error('Error syncing offer', ['error' => $e->getMessage()]);
            return back()->with('error', 'Error syncing offer: ' . $e->getMessage());
        }
    }

    public function creatives()
    {
        $creatives = Creative::with('offer')->paginate(15);
        return view('offers.creatives', compact('creatives'));
    }

    public function offerCreatives($id)
    {
        $offer = Offer::with('creatives')->findOrFail($id);
        return view('offers.offer-creatives', compact('offer'));
    }

    public function importFromNetwork(Request $request)
    {
        try {
            if (!$request->network_id) {
                return response()->json(['success' => false, 'message' => 'Please select a network']);
            }

            $network = Network::find($request->network_id);
            if (!$network) {
                return response()->json(['success' => false, 'message' => 'Network not found']);
            }

            // Run import job synchronously instead of queuing
            $job = new \App\Jobs\BulkImportOffersJob($network->id, auth()->id());
            $job->handle();
            
            return response()->json(['success' => true, 'message' => 'Import completed successfully']);
        } catch (\Exception $e) {
            Log::error('Error importing from network', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Error importing offers: ' . $e->getMessage()]);
        }
    }

    public function importSingleOffer(Request $request)
    {
        try {
            Log::info('importSingleOffer method called', [
                'request_data' => $request->all(),
                'network_id' => $request->network_id,
                'offer_id' => $request->offer_id,
                'user_id' => auth()->id()
            ]);

            if (!$request->network_id || !$request->offer_id) {
                Log::warning('Missing required parameters for single offer import', [
                    'network_id' => $request->network_id,
                    'offer_id' => $request->offer_id
                ]);
                return response()->json(['success' => false, 'message' => 'Network and offer ID are required']);
            }

            $network = Network::find($request->network_id);
            if (!$network) {
                Log::error('Network not found for single offer import', ['network_id' => $request->network_id]);
                return response()->json(['success' => false, 'message' => 'Network not found']);
            }

            Log::info('Starting single offer import', [
                'network_id' => $network->id,
                'network_name' => $network->name,
                'network_api_driver' => $network->api_driver,
                'offer_id' => $request->offer_id
            ]);

            $user = auth()->user();
            $apisController = new ApisController();
            $result = null;

            // Import the single offer using the appropriate API method
            switch (strtolower($network->api_driver)) {
                case 'everflow':
                    Log::info('Calling apiEverflow for single offer', ['offer_id' => $request->offer_id]);
                    $result = $apisController->apiEverflow($request->offer_id, $network, $user);
                    break;
                case 'hitpath':
                    Log::info('Calling apiHitpath for single offer', ['offer_id' => $request->offer_id]);
                    $result = $apisController->apiHitpath($request->offer_id, $network, $user);
                    break;
                case 'cake':
                    Log::info('Calling apiCake for single offer', ['offer_id' => $request->offer_id]);
                    $result = $apisController->apiCake($request->offer_id, $network, $user);
                    break;
                case 'hasoffers':
                    Log::info('Calling apiHasOffers for single offer', ['offer_id' => $request->offer_id]);
                    $result = $apisController->apiHasOffers($request->offer_id, $network, $user);
                    break;
                case 'gasmobi':
                    Log::info('Calling apiGasmobi for single offer', ['offer_id' => $request->offer_id]);
                    $result = $apisController->apiGasmobi($request->offer_id, $network, $user);
                    break;
                case 'offershub':
                    Log::info('Calling apiOffersHub for single offer', ['offer_id' => $request->offer_id]);
                    $result = $apisController->apiOffersHub($request->offer_id, $network, $user);
                    break;
                default:
                    Log::error('Unsupported network type for single offer import', ['api_driver' => $network->api_driver]);
                    return response()->json(['success' => false, 'message' => 'Unsupported network type']);
            }
            
            Log::info('Single offer import completed', [
                'offer_id' => $request->offer_id,
                'result' => $result
            ]);
            
            return response()->json(['success' => true, 'message' => $result]);
        } catch (\Exception $e) {
            Log::error('Error importing single offer', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json(['success' => false, 'message' => 'Error importing offer: ' . $e->getMessage()]);
        }
    }

    public function importAllOffers(Request $request)
    {
        try {
            Log::info('importAllOffers method called', [
                'request_data' => $request->all(),
                'network_id' => $request->network_id,
                'user_id' => auth()->id()
            ]);

            if (!$request->network_id) {
                Log::warning('Missing network_id for all offers import');
                return response()->json(['success' => false, 'message' => 'Please select a network']);
            }

            $network = Network::find($request->network_id);
            if (!$network) {
                Log::error('Network not found for all offers import', ['network_id' => $request->network_id]);
                return response()->json(['success' => false, 'message' => 'Network not found']);
            }

            // Check if specific offer IDs are provided (Multiple Offers tab)
            if ($request->has('offer_ids') && !empty($request->offer_ids)) {
                return $this->importSpecificOffers($request, $network);
            }

            Log::info('Starting all offers import', [
                'network_id' => $network->id,
                'network_name' => $network->name,
                'network_api_driver' => $network->api_driver
            ]);

            // Run import job synchronously for all offers
            $job = new \App\Jobs\BulkImportOffersJob($network->id, auth()->id());
            $job->handle();
            
            Log::info('All offers import completed', ['network_id' => $network->id]);
            
            return response()->json(['success' => true, 'message' => 'All offers import completed successfully']);
        } catch (\Exception $e) {
            Log::error('Error importing all offers', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json(['success' => false, 'message' => 'Error importing offers: ' . $e->getMessage()]);
        }
    }

    /**
     * Import specific offers by their IDs
     */
    private function importSpecificOffers(Request $request, Network $network)
    {
        try {
            $offerIds = array_filter(array_map('trim', explode("\n", $request->offer_ids)));
            
            if (empty($offerIds)) {
                return response()->json(['success' => false, 'message' => 'No valid offer IDs provided']);
            }

            Log::info('Starting specific offers import', [
                'network_id' => $network->id,
                'network_name' => $network->name,
                'offer_ids' => $offerIds,
                'user_id' => auth()->id()
            ]);

            $apisController = new \App\Http\Controllers\ApisController();
            $user = auth()->user();
            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            foreach ($offerIds as $offerId) {
                try {
                    Log::info("Importing specific offer", [
                        'network_offer_id' => $offerId,
                        'network' => $network->name
                    ]);

                    $result = $apisController->importOfferFromNetwork($network, $offerId, $user);
                    $successCount++;
                    
                    Log::info("Successfully imported offer", [
                        'network_offer_id' => $offerId,
                        'result' => $result
                    ]);

                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "Offer {$offerId}: " . $e->getMessage();
                    
                    Log::warning("Failed to import specific offer", [
                        'network_offer_id' => $offerId,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $message = "Import completed. Success: {$successCount}, Errors: {$errorCount}";
            if (!empty($errors)) {
                $message .= ". Errors: " . implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= " and " . (count($errors) - 5) . " more...";
                }
            }

            Log::info('Specific offers import completed', [
                'network_id' => $network->id,
                'success_count' => $successCount,
                'error_count' => $errorCount
            ]);

            return response()->json([
                'success' => true, 
                'message' => $message,
                'success_count' => $successCount,
                'error_count' => $errorCount
            ]);

        } catch (\Exception $e) {
            Log::error('Error importing specific offers', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json(['success' => false, 'message' => 'Error importing specific offers: ' . $e->getMessage()]);
        }
    }

    public function getImportProgress(Request $request)
    {
        try {
            $jobId = $request->job_id;
            if (!$jobId) {
                return response()->json(['success' => false, 'message' => 'Job ID required']);
            }

            $progress = Cache::get("import_progress_{$jobId}");
            if (!$progress) {
                return response()->json(['success' => false, 'message' => 'Job not found or expired']);
            }

            return response()->json(['success' => true, 'progress' => $progress]);
        } catch (\Exception $e) {
            Log::error('Error getting import progress', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Error getting progress']);
        }
    }

    public function debugApiResponse(Request $request)
    {
        try {
            if (!$request->network_id || !$request->offer_id) {
                return response()->json(['success' => false, 'message' => 'Network ID and Offer ID required']);
            }

            $network = Network::find($request->network_id);
            if (!$network) {
                return response()->json(['success' => false, 'message' => 'Network not found']);
            }

            $apisController = new ApisController();
            $result = null;

            switch ($network->api_driver) {
                case 'everflow':
                    $result = $apisController->api_everflow($request->offer_id, $network);
                    break;
                case 'hitpath':
                    $result = $apisController->api_hitpath($request->offer_id, $network);
                    break;
                case 'cake':
                    $result = $apisController->api_cake($network->id, $network->api_url, $request->offer_id, $network->api_key, $network->affiliate_id, $network);
                    break;
                default:
                    return response()->json(['success' => false, 'message' => 'Unsupported API driver']);
            }

            return response()->json([
                'success' => true,
                'result' => $result,
                'result_type' => gettype($result),
                'is_string' => is_string($result),
                'is_array' => is_array($result)
            ]);
        } catch (\Exception $e) {
            Log::error('Debug API error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Process bulk import of offers from network
     */
    public function processBulkImport(Request $request)
    {
        try {
            Log::info('processBulkImport method called', [
                'request_data' => $request->all(),
                'network_id' => $request->network_id,
                'user_id' => auth()->id()
            ]);

            $request->validate([
                'network_id' => 'required|exists:networks,id',
            ]);

            $network = Network::findOrFail($request->network_id);
            $user = auth()->user();

            // Generate unique job ID
            $jobId = uniqid('bulk_import_');

            Log::info("Starting bulk import process", [
                'job_id' => $jobId,
                'network_id' => $network->id,
                'network_name' => $network->name,
                'user_id' => $user->id
            ]);

            // Dispatch the job
            BulkImportOffersJob::dispatch($network->id, $user->id, $jobId);

            return response()->json([
                'success' => true,
                'message' => 'Bulk import started successfully',
                'job_id' => $jobId
            ]);

        } catch (\Exception $e) {
            Log::error("Bulk import process failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Bulk import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get bulk import progress
     */
    public function getBulkImportProgress(Request $request)
    {
        try {
            $request->validate([
                'job_id' => 'required|string',
            ]);

            $progress = BulkImportOffersJob::getProgress($request->job_id);

            if (!$progress) {
                return response()->json([
                    'success' => false,
                    'message' => 'Job not found or expired'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'progress' => $progress
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get progress: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Preview offer details and creatives for modal
     */
    public function preview($id)
    {
        $offer = Offer::with(['creatives'])->findOrFail($id);
        $creatives = $offer->creatives;

        // Prepare details
        $details = [
            'Name' => $offer->name,
            'Network' => $offer->network->name ?? 'N/A',
            'Reference' => $offer->network_offer_id ?? $offer->reference,
            'Status' => $offer->status,
            'Payout' => $offer->payout,
            'Currency' => $offer->currency,
            'Type' => $offer->unit_of_measure,
            'Subject Lines' => $offer->subject_lines,
            'From Lines' => $offer->from_lines,
            'Suppression Link' => $offer->supression_link,
            'Preview Link' => $offer->preview_url,
            'Lead Link' => $offer->lead_link,
            'Unsub Link' => $offer->unsub_link,
            'Created' => $offer->created_at->format('M d, Y H:i'),
        ];

        // Render details as HTML
        $html = view('offers.partials.preview', compact('offer', 'details', 'creatives'))->render();
        return response()->json(['success' => true, 'html' => $html]);
    }

    /**
     * Get creative content for preview
     */
    public function getCreativeContent($id)
    {
        try {
            $creative = Creative::findOrFail($id);
            return response()->json([
                'success' => true,
                'content' => $creative->content
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Creative not found'
            ]);
        }
    }

    /**
     * Bulk delete selected offers
     */
    public function bulkDelete(Request $request)
    {
        try {
            $offerIdsInput = $request->input('offer_ids', []);
            
            // Handle both JSON string and array formats
            if (is_string($offerIdsInput)) {
                $offerIds = json_decode($offerIdsInput, true) ?: [];
            } else {
                $offerIds = $offerIdsInput;
            }
            
            Log::info('Bulk delete request received', [
                'user_id' => auth()->id(),
                'raw_input' => $offerIdsInput,
                'parsed_offer_ids' => $offerIds,
                'count' => count($offerIds)
            ]);
            
            if (empty($offerIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No offers selected for deletion'
                ]);
            }

            $deletedCount = 0;
            $errors = [];

            foreach ($offerIds as $offerId) {
                try {
                    $offer = Offer::find($offerId);
                    if ($offer) {
                        // Delete associated creatives
                        $offer->creatives()->delete();
                        
                        // Delete the offer
                        $offer->delete();
                        $deletedCount++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Failed to delete offer {$offerId}: " . $e->getMessage();
                }
            }

            Log::info('Bulk offer deletion completed', [
                'user_id' => auth()->id(),
                'total_selected' => count($offerIds),
                'deleted_count' => $deletedCount,
                'errors' => $errors
            ]);

            return response()->json([
                'success' => true,
                'deleted_count' => $deletedCount,
                'message' => "Successfully deleted {$deletedCount} offer" . ($deletedCount === 1 ? '' : 's'),
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            Log::error('Bulk offer deletion failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete offers: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete all offers
     */
    public function deleteAll(Request $request)
    {
        try {
            // Get total count for confirmation
            $totalOffers = Offer::count();
            
            if ($totalOffers === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No offers to delete'
                ]);
            }

            // Delete all creatives first
            Creative::query()->delete();
            
            // Delete all offers
            $deletedCount = Offer::query()->delete();

            Log::info('All offers deleted', [
                'user_id' => auth()->id(),
                'deleted_count' => $deletedCount
            ]);

            return response()->json([
                'success' => true,
                'deleted_count' => $deletedCount,
                'message' => "Successfully deleted all {$deletedCount} offers"
            ]);

        } catch (\Exception $e) {
            Log::error('Delete all offers failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete all offers: ' . $e->getMessage()
            ]);
        }
    }
} 
