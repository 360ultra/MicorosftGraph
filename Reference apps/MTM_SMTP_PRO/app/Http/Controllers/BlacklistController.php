<?php

namespace App\Http\Controllers;

use App\Models\Blacklist;
use App\Models\Email;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BlacklistController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $query = $user->blacklist()->with(['user']);
        
        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }
        
        if ($request->filled('source')) {
            $query->bySource($request->source);
        }
        
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->inactive();
            } elseif ($request->status === 'expired') {
                $query->expired();
            }
        }
        
        if ($request->filled('domain')) {
            $query->byDomain($request->domain);
        }
        
        // Apply sorting
        $sortBy = $request->get('sort_by', 'blacklisted_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        $blacklistedEmails = $query->paginate(20)->withQueryString();
        
        // Get statistics
        $stats = [
            'total' => $user->blacklist()->count(),
            'active' => $user->blacklist()->active()->count(),
            'inactive' => $user->blacklist()->inactive()->count(),
            'expired' => $user->blacklist()->expired()->count(),
            'permanent' => $user->blacklist()->whereNull('expires_at')->count(),
            'temporary' => $user->blacklist()->whereNotNull('expires_at')->count(),
        ];
        
        // Get unique domains for filter
        $domains = $user->blacklist()->distinct()->pluck('domain')->sort();
        
        return view('blacklist.index', compact('blacklistedEmails', 'stats', 'domains'));
    }

    public function create()
    {
        $domains = Auth::user()->blacklist()->distinct()->pluck('domain')->sort();
        return view('blacklist.create', compact('domains'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'import_method' => 'required|in:manual,file,domain',
            'emails' => 'required_if:import_method,manual|string',
            'file' => 'required_if:import_method,file|file|mimes:txt,csv|max:10240',
            'domain' => 'required_if:import_method,domain|string',
            'reason' => 'nullable|string|max:255',
            'source' => 'nullable|in:manual,bounce,complaint,unsubscribe,spam,api,import',
            'expiry_type' => 'nullable|in:permanent,temporary',
            'expiry_days' => 'nullable|integer|min:1|max:3650',
        ]);

        $user = Auth::user();
        $emails = [];
        
        if ($request->import_method === 'manual') {
            $emails = array_filter(array_map('trim', explode("\n", $request->emails)));
        } elseif ($request->import_method === 'file') {
            $file = $request->file('file');
            $content = file_get_contents($file->getPathname());
            $emails = array_filter(array_map('trim', explode("\n", $content)));
        } elseif ($request->import_method === 'domain') {
            // Get all emails from email lists that match the domain
            $domainEmails = Email::whereHas('emailList', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->where('email', 'like', '%@' . $request->domain)->pluck('email');
            $emails = $domainEmails->toArray();
        }

        $addedCount = 0;
        $alreadyBlacklisted = 0;
        $invalidEmails = 0;
        $expiresAt = null;

        if ($request->expiry_type === 'temporary' && $request->expiry_days) {
            $expiresAt = now()->addDays($request->expiry_days);
        }

        foreach ($emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $existing = $user->blacklist()->where('email', $email)->first();
                
                if (!$existing) {
                    $user->blacklist()->create([
                        'email' => $email,
                        'reason' => $request->reason,
                        'source' => $request->source ?? 'manual',
                        'blacklisted_at' => now(),
                        'expires_at' => $expiresAt,
                    ]);
                    $addedCount++;
                } else {
                    $alreadyBlacklisted++;
                }
            } else {
                $invalidEmails++;
            }
        }

        $message = "Added {$addedCount} emails to blacklist.";
        if ($alreadyBlacklisted > 0) {
            $message .= " {$alreadyBlacklisted} emails were already blacklisted.";
        }
        if ($invalidEmails > 0) {
            $message .= " {$invalidEmails} invalid emails were skipped.";
        }

        return redirect()->route('blacklist.index')->with('success', $message);
    }

    public function show(Blacklist $blacklist)
    {
        $this->authorize('view', $blacklist);
        
        return view('blacklist.show', compact('blacklist'));
    }

    public function edit(Blacklist $blacklist)
    {
        $this->authorize('update', $blacklist);
        
        return view('blacklist.edit', compact('blacklist'));
    }

    public function update(Request $request, Blacklist $blacklist)
    {
        $this->authorize('update', $blacklist);
        
        $request->validate([
            'reason' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'expiry_type' => 'nullable|in:permanent,temporary',
            'expiry_days' => 'nullable|integer|min:1|max:3650',
        ]);

        $data = [
            'reason' => $request->reason,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->expiry_type === 'permanent') {
            $data['expires_at'] = null;
        } elseif ($request->expiry_type === 'temporary' && $request->expiry_days) {
            $data['expires_at'] = now()->addDays($request->expiry_days);
        }

        $blacklist->update($data);

        return redirect()->route('blacklist.index')->with('success', 'Blacklist entry updated successfully!');
    }

    public function destroy(Blacklist $blacklist)
    {
        $this->authorize('delete', $blacklist);
        
        $blacklist->delete();

        return redirect()->route('blacklist.index')->with('success', 'Email removed from blacklist.');
    }

    public function bulkRemove(Request $request)
    {
        $request->validate([
            'email_ids' => 'required|array',
            'email_ids.*' => 'exists:blacklists,id'
        ]);

        $user = Auth::user();
        $blacklistEntries = $user->blacklist()->whereIn('id', $request->email_ids)->get();
        
        foreach ($blacklistEntries as $entry) {
            $this->authorize('delete', $entry);
        }

        $user->blacklist()->whereIn('id', $request->email_ids)->delete();

        return redirect()->route('blacklist.index')->with('success', count($request->email_ids) . ' emails removed from blacklist.');
    }

    public function bulkActivate(Request $request)
    {
        $request->validate([
            'email_ids' => 'required|array',
            'email_ids.*' => 'exists:blacklists,id'
        ]);

        $user = Auth::user();
        $user->blacklist()->whereIn('id', $request->email_ids)->update(['is_active' => true]);

        return redirect()->route('blacklist.index')->with('success', count($request->email_ids) . ' blacklist entries activated.');
    }

    public function bulkDeactivate(Request $request)
    {
        $request->validate([
            'email_ids' => 'required|array',
            'email_ids.*' => 'exists:blacklists,id'
        ]);

        $user = Auth::user();
        $user->blacklist()->whereIn('id', $request->email_ids)->update(['is_active' => false]);

        return redirect()->route('blacklist.index')->with('success', count($request->email_ids) . ' blacklist entries deactivated.');
    }

    public function bulkExtend(Request $request)
    {
        $request->validate([
            'email_ids' => 'required|array',
            'email_ids.*' => 'exists:blacklists,id',
            'days' => 'required|integer|min:1|max:3650'
        ]);

        $user = Auth::user();
        $blacklistEntries = $user->blacklist()->whereIn('id', $request->email_ids)->get();
        
        foreach ($blacklistEntries as $entry) {
            $entry->extendExpiry($request->days);
        }

        return redirect()->route('blacklist.index')->with('success', count($request->email_ids) . ' blacklist entries extended by ' . $request->days . ' days.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:txt,csv|max:10240',
            'reason' => 'nullable|string|max:255',
            'source' => 'nullable|in:manual,bounce,complaint,unsubscribe,spam,api,import',
            'expiry_type' => 'nullable|in:permanent,temporary',
            'expiry_days' => 'nullable|integer|min:1|max:3650',
        ]);

        $user = Auth::user();
        $file = $request->file('file');
        $content = file_get_contents($file->getPathname());
        $emails = array_filter(array_map('trim', explode("\n", $content)));
        
        $addedCount = 0;
        $alreadyBlacklisted = 0;
        $invalidEmails = 0;
        $expiresAt = null;

        if ($request->expiry_type === 'temporary' && $request->expiry_days) {
            $expiresAt = now()->addDays($request->expiry_days);
        }

        foreach ($emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $existing = $user->blacklist()->where('email', $email)->first();
                
                if (!$existing) {
                    $user->blacklist()->create([
                        'email' => $email,
                        'reason' => $request->reason,
                        'source' => $request->source ?? 'import',
                        'blacklisted_at' => now(),
                        'expires_at' => $expiresAt,
                    ]);
                    $addedCount++;
                } else {
                    $alreadyBlacklisted++;
                }
            } else {
                $invalidEmails++;
            }
        }

        $message = "Imported {$addedCount} emails to blacklist.";
        if ($alreadyBlacklisted > 0) {
            $message .= " {$alreadyBlacklisted} emails were already blacklisted.";
        }
        if ($invalidEmails > 0) {
            $message .= " {$invalidEmails} invalid emails were skipped.";
        }

        return redirect()->route('blacklist.index')->with('success', $message);
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        $query = $user->blacklist();
        
        // Apply filters
        if ($request->filled('source')) {
            $query->bySource($request->source);
        }
        
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->inactive();
            } elseif ($request->status === 'expired') {
                $query->expired();
            }
        }
        
        $blacklistedEmails = $query->get();

        $filename = 'blacklist_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($blacklistedEmails) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Domain', 'Reason', 'Source', 'Status', 'Blacklisted At', 'Expires At']);
            
            foreach ($blacklistedEmails as $email) {
                fputcsv($file, [
                    $email->email,
                    $email->domain,
                    $email->reason,
                    $email->source,
                    $email->status_badge,
                    $email->blacklisted_at ? $email->blacklisted_at->format('Y-m-d H:i:s') : '',
                    $email->expires_at ? $email->expires_at->format('Y-m-d H:i:s') : 'Never'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function toggleStatus(Blacklist $blacklist)
    {
        $this->authorize('update', $blacklist);
        
        $blacklist->update(['is_active' => !$blacklist->is_active]);
        
        $status = $blacklist->is_active ? 'activated' : 'deactivated';
        return redirect()->route('blacklist.index')->with('success', "Blacklist entry {$status} successfully!");
    }

    public function extendExpiry(Blacklist $blacklist, Request $request)
    {
        $this->authorize('update', $blacklist);
        
        $request->validate([
            'days' => 'required|integer|min:1|max:3650'
        ]);

        $blacklist->extendExpiry($request->days);

        return redirect()->route('blacklist.index')->with('success', "Blacklist entry extended by {$request->days} days.");
    }

    public function removeExpiry(Blacklist $blacklist)
    {
        $this->authorize('update', $blacklist);
        
        $blacklist->removeExpiry();

        return redirect()->route('blacklist.index')->with('success', 'Blacklist entry set to permanent.');
    }

    public function checkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = Auth::user();
        $blacklistEntry = $user->blacklist()->where('email', $request->email)->first();

        return response()->json([
            'is_blacklisted' => $blacklistEntry ? $blacklistEntry->is_active : false,
            'entry' => $blacklistEntry ? [
                'reason' => $blacklistEntry->reason,
                'source' => $blacklistEntry->source,
                'blacklisted_at' => $blacklistEntry->blacklisted_at,
                'expires_at' => $blacklistEntry->expires_at,
                'status' => $blacklistEntry->status_badge,
            ] : null
        ]);
    }
} 