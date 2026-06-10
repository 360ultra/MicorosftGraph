<?php

namespace App\Http\Controllers;

use App\Models\HardBounce;
use App\Models\Blacklist;
use App\Models\Email;
use App\Models\Campaign;
use App\Models\EmailList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HardBounceController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $query = $user->hardBounces()->with(['user', 'campaign', 'emailList']);
        
        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%")
                  ->orWhere('bounce_message', 'like', "%{$search}%");
            });
        }
        
        if ($request->filled('bounce_type')) {
            $query->byBounceType($request->bounce_type);
        }
        
        if ($request->filled('bounce_category')) {
            $query->byBounceCategory($request->bounce_category);
        }
        
        if ($request->filled('status')) {
            if ($request->status === 'processed') {
                $query->processed();
            } elseif ($request->status === 'unprocessed') {
                $query->unprocessed();
            }
        }
        
        if ($request->filled('campaign_id')) {
            $query->byCampaign($request->campaign_id);
        }
        
        if ($request->filled('email_list_id')) {
            $query->byEmailList($request->email_list_id);
        }
        
        if ($request->filled('domain')) {
            $query->byDomain($request->domain);
        }
        
        // Apply sorting
        $sortBy = $request->get('sort_by', 'bounced_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        $hardBounces = $query->paginate(20)->withQueryString();
        
        // Get statistics
        $stats = [
            'total' => $user->hardBounces()->count(),
            'processed' => $user->hardBounces()->processed()->count(),
            'unprocessed' => $user->hardBounces()->unprocessed()->count(),
            'hard' => $user->hardBounces()->byBounceType('hard')->count(),
            'soft' => $user->hardBounces()->byBounceType('soft')->count(),
            'blocked' => $user->hardBounces()->byBounceType('blocked')->count(),
            'spam' => $user->hardBounces()->byBounceType('spam')->count(),
            'complaint' => $user->hardBounces()->byBounceType('complaint')->count(),
            'unsubscribed' => $user->hardBounces()->byBounceType('unsubscribed')->count(),
        ];
        
        // Get filter options
        $campaigns = $user->campaigns()->pluck('name', 'id');
        $emailLists = $user->emailLists()->pluck('name', 'id');
        $domains = $user->hardBounces()->distinct()->pluck('domain')->sort();
        
        return view('hardbounce.index', compact('hardBounces', 'stats', 'campaigns', 'emailLists', 'domains'));
    }

    public function create()
    {
        $user = Auth::user();
        $campaigns = $user->campaigns()->pluck('name', 'id');
        $emailLists = $user->emailLists()->pluck('name', 'id');
        
        return view('hardbounce.create', compact('campaigns', 'emailLists'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'import_method' => 'required|in:bulk_paste,bulk_file',
            'bulk_emails' => 'required_if:import_method,bulk_paste|string',
            'bounce_file' => 'required_if:import_method,bulk_file|file|mimes:csv,txt,xlsx,xls|max:10240',
            'file_format' => 'required_if:import_method,bulk_file|in:auto,csv,txt,excel',
            'action' => 'required|in:add_only,process_and_remove',
        ]);

        $user = Auth::user();
        $emails = [];
        
        // Process emails based on import method
        if ($request->import_method === 'bulk_paste') {
            $emails = array_filter(array_map('trim', explode("\n", $request->bulk_emails)));
        } elseif ($request->import_method === 'bulk_file') {
            $emails = $this->processFileUpload($request->file('bounce_file'), $request->file_format);
        }

        $addedCount = 0;
        $alreadyBounced = 0;
        $invalidEmails = 0;
        $removedFromLists = 0;
        $errors = [];

        foreach ($emails as $email) {
            $email = trim($email);
            
            if (empty($email)) {
                continue;
            }
            
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $existing = $user->hardBounces()->where('email', $email)->first();
                
                if (!$existing) {
                    try {
                        $user->hardBounces()->create([
                            'email' => $email,
                            'domain' => substr(strrchr($email, "@"), 1),
                            'bounce_type' => 'hard',
                            'bounce_category' => 'unknown',
                            'bounced_at' => now(),
                            'is_processed' => $request->action === 'process_and_remove',
                        ]);
                        $addedCount++;
                    } catch (\Exception $e) {
                        $errors[] = "Failed to add {$email}: " . $e->getMessage();
                    }
                } else {
                    $alreadyBounced++;
                }

                // If processing and removing from lists
                if ($request->action === 'process_and_remove') {
                    try {
                        // Remove from all email lists
                        $emailModel = \App\Models\Email::where('email', $email)->first();
                        if ($emailModel) {
                            $emailModel->delete();
                            $removedFromLists++;
                        }
                    } catch (\Exception $e) {
                        $errors[] = "Failed to remove {$email} from lists: " . $e->getMessage();
                    }
                }
            } else {
                $invalidEmails++;
            }
        }

        // Update email list counts if emails were removed
        if ($request->action === 'process_and_remove' && $removedFromLists > 0) {
            $this->updateEmailListCounts($user);
        }

        $message = "Successfully added {$addedCount} bounce records.";
        if ($alreadyBounced > 0) {
            $message .= " {$alreadyBounced} emails already had bounce records.";
        }
        if ($invalidEmails > 0) {
            $message .= " {$invalidEmails} invalid emails were skipped.";
        }
        if ($request->action === 'process_and_remove' && $removedFromLists > 0) {
            $message .= " {$removedFromLists} emails were removed from email lists.";
        }
        if (!empty($errors)) {
            $message .= " " . count($errors) . " errors occurred during import.";
        }

        $redirect = redirect()->route('hardbounce.index');
        
        if (!empty($errors)) {
            $redirect->with('error', $message)->with('import_errors', $errors);
        } else {
            $redirect->with('success', $message);
        }

        return $redirect;
    }

    /**
     * Update email list counts after removing emails
     */
    private function updateEmailListCounts($user)
    {
        $emailLists = $user->emailLists;
        
        foreach ($emailLists as $emailList) {
            $count = $emailList->emails()->count();
            $emailList->update(['email_count' => $count]);
        }
    }

    /**
     * Process uploaded file and extract emails
     */
    private function processFileUpload($file, $format)
    {
        $emails = [];
        $content = file_get_contents($file->getPathname());
        
        if ($format === 'auto') {
            $format = $this->detectFileFormat($file->getClientOriginalExtension(), $content);
        }
        
        switch ($format) {
            case 'csv':
                $emails = $this->parseCsvFile($content);
                break;
            case 'txt':
                $emails = $this->parseTxtFile($content);
                break;
            case 'excel':
                $emails = $this->parseExcelFile($file);
                break;
            default:
                $emails = $this->parseTxtFile($content);
        }
        
        return $emails;
    }

    /**
     * Detect file format based on extension and content
     */
    private function detectFileFormat($extension, $content)
    {
        switch (strtolower($extension)) {
            case 'csv':
                return 'csv';
            case 'xlsx':
            case 'xls':
                return 'excel';
            case 'txt':
            default:
                // Check if content contains commas to determine if it's CSV
                if (strpos($content, ',') !== false && strpos($content, "\n") !== false) {
                    return 'csv';
                }
                return 'txt';
        }
    }

    /**
     * Parse CSV file content
     */
    private function parseCsvFile($content)
    {
        $emails = [];
        $lines = explode("\n", $content);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $columns = str_getcsv($line);
            if (!empty($columns[0])) {
                $emails[] = trim($columns[0]);
            }
        }
        
        return $emails;
    }

    /**
     * Parse TXT file content (one email per line)
     */
    private function parseTxtFile($content)
    {
        $emails = [];
        $lines = explode("\n", $content);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $emails[] = $line;
            }
        }
        
        return $emails;
    }

    /**
     * Parse Excel file
     */
    private function parseExcelFile($file)
    {
        $emails = [];
        
        // For now, we'll use a simple approach
        // In a production environment, you might want to use a library like PhpSpreadsheet
        $content = file_get_contents($file->getPathname());
        $lines = explode("\n", $content);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Extract first column (before any tab or comma)
                $firstColumn = preg_split('/[\t,]/', $line)[0];
                if (!empty($firstColumn)) {
                    $emails[] = trim($firstColumn);
                }
            }
        }
        
        return $emails;
    }

    public function show(HardBounce $hardBounce)
    {
        $this->authorize('view', $hardBounce);
        
        return view('hardbounce.show', compact('hardBounce'));
    }

    public function edit(HardBounce $hardBounce)
    {
        $this->authorize('update', $hardBounce);
        
        $user = Auth::user();
        $campaigns = $user->campaigns()->pluck('name', 'id');
        $emailLists = $user->emailLists()->pluck('name', 'id');
        
        return view('hardbounce.edit', compact('hardBounce', 'campaigns', 'emailLists'));
    }

    public function update(Request $request, HardBounce $hardBounce)
    {
        $this->authorize('update', $hardBounce);
        
        $request->validate([
            'bounce_type' => 'required|in:hard,soft,blocked,spam,complaint,unsubscribed',
            'bounce_category' => 'nullable|in:invalid_email,mailbox_full,domain_not_found,user_not_found,quota_exceeded,spam_detected,policy_violation,temporary_failure,unknown',
            'bounce_message' => 'nullable|string',
            'smtp_response' => 'nullable|string',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'email_list_id' => 'nullable|exists:email_lists,id',
            'is_processed' => 'boolean',
        ]);

        $hardBounce->update($request->all());

        return redirect()->route('hardbounce.index')->with('success', 'Bounce record updated successfully!');
    }

    public function destroy(HardBounce $hardBounce)
    {
        $this->authorize('delete', $hardBounce);
        
        $hardBounce->delete();

        return redirect()->route('hardbounce.index')->with('success', 'Bounce record deleted successfully.');
    }

    public function bulkRemove(Request $request)
    {
        $request->validate([
            'bounce_ids' => 'required|array',
            'bounce_ids.*' => 'exists:hard_bounces,id'
        ]);

        $user = Auth::user();
        $bounceEntries = $user->hardBounces()->whereIn('id', $request->bounce_ids)->get();
        
        foreach ($bounceEntries as $entry) {
            $this->authorize('delete', $entry);
        }

        $user->hardBounces()->whereIn('id', $request->bounce_ids)->delete();

        return redirect()->route('hardbounce.index')->with('success', count($request->bounce_ids) . ' bounce records deleted.');
    }

    public function bulkProcess(Request $request)
    {
        $request->validate([
            'bounce_ids' => 'required|array',
            'bounce_ids.*' => 'exists:hard_bounces,id',
            'action' => 'required|in:mark_processed,blacklist,unsubscribe,remove_from_list'
        ]);

        $user = Auth::user();
        $bounceEntries = $user->hardBounces()->whereIn('id', $request->bounce_ids)->get();
        
        $processedCount = 0;
        $blacklistedCount = 0;
        $unsubscribedCount = 0;
        $removedCount = 0;

        foreach ($bounceEntries as $bounce) {
            $this->authorize('update', $bounce);
            
            switch ($request->action) {
                case 'mark_processed':
                    $bounce->markAsProcessed();
                    $processedCount++;
                    break;
                    
                case 'blacklist':
                    if ($bounce->shouldBlacklist()) {
                        // Add to blacklist
                        $user->blacklist()->firstOrCreate(
                            ['email' => $bounce->email],
                            [
                                'reason' => 'Bounce: ' . $bounce->bounce_type,
                                'source' => 'bounce',
                                'bounce_type' => $bounce->bounce_type,
                                'bounce_message' => $bounce->bounce_message,
                                'blacklisted_at' => now(),
                            ]
                        );
                        $bounce->markAsProcessed();
                        $blacklistedCount++;
                    }
                    break;
                    
                case 'unsubscribe':
                    // Mark email as unsubscribed
                    $email = Email::where('email', $bounce->email)->first();
                    if ($email) {
                        $email->update(['unsubscribed' => true]);
                    }
                    $bounce->markAsProcessed();
                    $unsubscribedCount++;
                    break;
                    
                case 'remove_from_list':
                    if ($bounce->email_list_id) {
                        // Remove from specific email list
                        $email = Email::where('email', $bounce->email)
                                    ->where('email_list_id', $bounce->email_list_id)
                                    ->first();
                        if ($email) {
                            $email->delete();
                        }
                    }
                    $bounce->markAsProcessed();
                    $removedCount++;
                    break;
            }
        }

        $message = "Processed " . count($request->bounce_ids) . " bounce records.";
        if ($processedCount > 0) $message .= " {$processedCount} marked as processed.";
        if ($blacklistedCount > 0) $message .= " {$blacklistedCount} added to blacklist.";
        if ($unsubscribedCount > 0) $message .= " {$unsubscribedCount} marked as unsubscribed.";
        if ($removedCount > 0) $message .= " {$removedCount} removed from lists.";

        return redirect()->route('hardbounce.index')->with('success', $message);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:txt,csv|max:10240',
            'bounce_type' => 'required|in:hard,soft,blocked,spam,complaint,unsubscribed',
            'bounce_category' => 'nullable|in:invalid_email,mailbox_full,domain_not_found,user_not_found,quota_exceeded,spam_detected,policy_violation,temporary_failure,unknown',
            'bounce_message' => 'nullable|string',
            'smtp_response' => 'nullable|string',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'email_list_id' => 'nullable|exists:email_lists,id',
        ]);

        $user = Auth::user();
        $file = $request->file('file');
        $content = file_get_contents($file->getPathname());
        $emails = array_filter(array_map('trim', explode("\n", $content)));
        
        $addedCount = 0;
        $alreadyBounced = 0;
        $invalidEmails = 0;

        foreach ($emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $existing = $user->hardBounces()->where('email', $email)->first();
                
                if (!$existing) {
                    $user->hardBounces()->create([
                        'email' => $email,
                        'bounce_type' => $request->bounce_type,
                        'bounce_category' => $request->bounce_category ?? 'unknown',
                        'bounce_message' => $request->bounce_message,
                        'smtp_response' => $request->smtp_response,
                        'campaign_id' => $request->campaign_id,
                        'email_list_id' => $request->email_list_id,
                        'bounced_at' => now(),
                    ]);
                    $addedCount++;
                } else {
                    $alreadyBounced++;
                }
            } else {
                $invalidEmails++;
            }
        }

        $message = "Imported {$addedCount} bounce records.";
        if ($alreadyBounced > 0) {
            $message .= " {$alreadyBounced} emails already had bounce records.";
        }
        if ($invalidEmails > 0) {
            $message .= " {$invalidEmails} invalid emails were skipped.";
        }

        return redirect()->route('hardbounce.index')->with('success', $message);
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        $query = $user->hardBounces()->with(['campaign', 'emailList']);
        
        // Apply filters
        if ($request->filled('bounce_type')) {
            $query->byBounceType($request->bounce_type);
        }
        
        if ($request->filled('bounce_category')) {
            $query->byBounceCategory($request->bounce_category);
        }
        
        if ($request->filled('status')) {
            if ($request->status === 'processed') {
                $query->processed();
            } elseif ($request->status === 'unprocessed') {
                $query->unprocessed();
            }
        }
        
        $hardBounces = $query->get();

        $filename = 'hard_bounces_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($hardBounces) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Domain', 'Bounce Type', 'Bounce Category', 'Bounce Message', 'SMTP Response', 'Campaign', 'Email List', 'Status', 'Bounced At']);
            
            foreach ($hardBounces as $bounce) {
                fputcsv($file, [
                    $bounce->email,
                    $bounce->domain,
                    $bounce->bounce_type_label,
                    $bounce->bounce_category_label,
                    $bounce->bounce_message,
                    $bounce->smtp_response,
                    $bounce->campaign ? $bounce->campaign->name : '',
                    $bounce->emailList ? $bounce->emailList->name : '',
                    $bounce->status_badge,
                    $bounce->bounced_at ? $bounce->bounced_at->format('Y-m-d H:i:s') : ''
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function toggleProcessed(HardBounce $hardBounce)
    {
        $this->authorize('update', $hardBounce);
        
        if ($hardBounce->is_processed) {
            $hardBounce->markAsUnprocessed();
            $message = 'Bounce record marked as unprocessed.';
        } else {
            $hardBounce->markAsProcessed();
            $message = 'Bounce record marked as processed.';
        }
        
        return redirect()->route('hardbounce.index')->with('success', $message);
    }

    public function processBounce(HardBounce $hardBounce, Request $request)
    {
        $this->authorize('update', $hardBounce);
        
        $request->validate([
            'action' => 'required|in:blacklist,unsubscribe,remove_from_list,mark_processed'
        ]);

        $user = Auth::user();
        
        switch ($request->action) {
            case 'blacklist':
                if ($hardBounce->shouldBlacklist()) {
                    $user->blacklist()->firstOrCreate(
                        ['email' => $hardBounce->email],
                        [
                            'reason' => 'Bounce: ' . $hardBounce->bounce_type,
                            'source' => 'bounce',
                            'bounce_type' => $hardBounce->bounce_type,
                            'bounce_message' => $hardBounce->bounce_message,
                            'blacklisted_at' => now(),
                        ]
                    );
                    $hardBounce->markAsProcessed();
                    $message = 'Email added to blacklist and bounce marked as processed.';
                } else {
                    $message = 'This bounce type does not require blacklisting.';
                }
                break;
                
            case 'unsubscribe':
                $email = Email::where('email', $hardBounce->email)->first();
                if ($email) {
                    $email->update(['unsubscribed' => true]);
                }
                $hardBounce->markAsProcessed();
                $message = 'Email marked as unsubscribed and bounce marked as processed.';
                break;
                
            case 'remove_from_list':
                if ($hardBounce->email_list_id) {
                    $email = Email::where('email', $hardBounce->email)
                                ->where('email_list_id', $hardBounce->email_list_id)
                                ->first();
                    if ($email) {
                        $email->delete();
                    }
                }
                $hardBounce->markAsProcessed();
                $message = 'Email removed from list and bounce marked as processed.';
                break;
                
            case 'mark_processed':
                $hardBounce->markAsProcessed();
                $message = 'Bounce record marked as processed.';
                break;
        }

        return redirect()->route('hardbounce.index')->with('success', $message);
    }

    public function autoProcess()
    {
        $user = Auth::user();
        $unprocessedBounces = $user->hardBounces()->unprocessed()->get();
        
        $processedCount = 0;
        $blacklistedCount = 0;
        $unsubscribedCount = 0;
        $removedCount = 0;

        foreach ($unprocessedBounces as $bounce) {
            if ($bounce->shouldBlacklist()) {
                $user->blacklist()->firstOrCreate(
                    ['email' => $bounce->email],
                    [
                        'reason' => 'Auto-processed bounce: ' . $bounce->bounce_type,
                        'source' => 'bounce',
                        'bounce_type' => $bounce->bounce_type,
                        'bounce_message' => $bounce->bounce_message,
                        'blacklisted_at' => now(),
                    ]
                );
                $blacklistedCount++;
            } elseif ($bounce->bounce_type === 'unsubscribed') {
                $email = Email::where('email', $bounce->email)->first();
                if ($email) {
                    $email->update(['unsubscribed' => true]);
                }
                $unsubscribedCount++;
            } elseif ($bounce->shouldRemoveFromList()) {
                if ($bounce->email_list_id) {
                    $email = Email::where('email', $bounce->email)
                                ->where('email_list_id', $bounce->email_list_id)
                                ->first();
                    if ($email) {
                        $email->delete();
                    }
                }
                $removedCount++;
            }
            
            $bounce->markAsProcessed();
            $processedCount++;
        }

        $message = "Auto-processed {$processedCount} bounce records.";
        if ($blacklistedCount > 0) $message .= " {$blacklistedCount} added to blacklist.";
        if ($unsubscribedCount > 0) $message .= " {$unsubscribedCount} marked as unsubscribed.";
        if ($removedCount > 0) $message .= " {$removedCount} removed from lists.";

        return redirect()->route('hardbounce.index')->with('success', $message);
    }
} 