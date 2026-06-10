<?php

namespace App\Http\Controllers;

use App\Models\EmailList;
use App\Models\Email;
use App\Models\Isp;
use App\Models\Geo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EmailListController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        $emailLists = $user ? $user->emailLists()->latest()->paginate(10) : EmailList::latest()->paginate(10);
        
        return view('email-lists.index', compact('emailLists'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $isps = Isp::active()->orderBy('name')->get();
        $geos = Geo::orderBy('name')->get();
        
        return view('email-lists.create', compact('isps', 'geos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|in:fresh,clean,openers,clickers,unsubscribers,leads',
            'isp_id' => 'required|exists:isps,id',
            'geo_id' => 'required|exists:geos,id',
            'emails_text' => 'required_without:email_file|string',
            'email_file' => 'nullable|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

        $user = Auth::user();
        $data = $request->only(['name', 'description', 'category', 'isp_id', 'geo_id']);
        
        if ($user) {
            $emailList = $user->emailLists()->create($data);
        } else {
            $emailList = EmailList::create($data);
        }

        // Get the selected ISP for domain validation
        $isp = Isp::find($request->isp_id);
        
        // Process emails
        $emails = [];
        if ($request->hasFile('email_file')) {
            $emails = $this->processCsvFile($request->file('email_file'));
        } else {
            $emails = $this->processEmailString($request->emails_text);
        }

        // Validate emails against ISP domain restrictions
        $validEmails = [];
        $invalidEmails = [];
        $domainViolations = [];

        foreach ($emails as $email) {
            $emailDomain = strtolower(substr(strrchr($email, "@"), 1));
            
            if ($isp->acceptsDomain($emailDomain)) {
                $validEmails[] = $email;
            } else {
                $invalidEmails[] = $email;
                $domainViolations[] = $emailDomain;
            }
        }

        // Add valid emails to the list
        foreach ($validEmails as $email) {
            $emailList->emails()->create(['email' => $email]);
        }

        // Prepare success/error messages
        $messages = [];
        $messages[] = "Email list created successfully with " . count($validEmails) . " valid emails!";
        
        if (count($invalidEmails) > 0) {
            $messages[] = count($invalidEmails) . " emails were rejected due to domain restrictions for ISP: " . $isp->name;
            $messages[] = "Rejected domains: " . implode(', ', array_unique($domainViolations));
        }

        return redirect()->route('email-lists.index')
            ->with('success', implode(' ', $messages));
    }

    /**
     * Display the specified resource.
     */
    public function show(EmailList $emailList)
    {
        $emails = $emailList->emails()->paginate(50);
        $stats = [
            'total_emails' => $emailList->emails()->count(),
            'valid_emails' => $emailList->emails()->where('is_valid', true)->count(),
            'invalid_emails' => $emailList->emails()->where('is_valid', false)->count(),
            'unsubscribed' => $emailList->emails()->where('unsubscribed', true)->count(),
        ];

        return view('email-lists.show', compact('emailList', 'emails', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(EmailList $emailList)
    {
        $isps = Isp::active()->orderBy('name')->get();
        $geos = Geo::orderBy('name')->get();
        
        return view('email-lists.edit', compact('emailList', 'isps', 'geos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, EmailList $emailList)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|in:fresh,clean,openers,clickers,unsubscribers,leads',
            'isp_id' => 'required|exists:isps,id',
            'geo_id' => 'required|exists:geos,id',
        ]);

        $emailList->update($request->all());

        return redirect()->route('email-lists.index')
            ->with('success', 'Email list updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(EmailList $emailList)
    {
        $emailList->delete();

        return redirect()->route('email-lists.index')
            ->with('success', 'Email list deleted successfully!');
    }

    /**
     * Duplicate the specified email list.
     */
    public function duplicate(EmailList $emailList)
    {
        $newEmailList = $emailList->replicate();
        $newEmailList->name = $emailList->name . ' (Copy)';
        $newEmailList->save();

        // Copy emails to the new list
        foreach ($emailList->emails as $email) {
            $newEmailList->emails()->create([
                'email' => $email->email,
                'name' => $email->name,
                'is_valid' => $email->is_valid,
                'unsubscribed' => $email->unsubscribed,
            ]);
        }

        return redirect()->route('email-lists.index')
            ->with('success', 'Email list duplicated successfully!');
    }

    /**
     * Toggle the status of the email list.
     */
    public function toggleStatus(EmailList $emailList)
    {
        $emailList->update(['is_active' => !$emailList->is_active]);

        $status = $emailList->is_active ? 'activated' : 'deactivated';
        return redirect()->route('email-lists.index')
            ->with('success', "Email list {$status} successfully!");
    }

    /**
     * Display emails for the specified email list.
     */
    public function emails(EmailList $emailList)
    {
        $emails = $emailList->emails()->paginate(50);
        return view('email-lists.emails', compact('emailList', 'emails'));
    }

    /**
     * Store emails for the specified email list.
     */
    public function storeEmails(Request $request, EmailList $emailList)
    {
        $request->validate([
            'emails' => 'required|string',
        ]);

        $emails = $this->processEmailString($request->emails);
        
        foreach ($emails as $email) {
            $emailList->emails()->create(['email' => $email]);
        }

        return redirect()->route('email-lists.emails', $emailList)
            ->with('success', count($emails) . ' emails added successfully!');
    }

    /**
     * Remove an email from the email list.
     */
    public function destroyEmail(EmailList $emailList, Email $email)
    {
        $email->delete();
        return redirect()->route('email-lists.emails', $emailList)
            ->with('success', 'Email removed successfully!');
    }

    public function validateEmails(EmailList $emailList)
    {
        // This would typically integrate with an email validation service
        $emails = $emailList->emails()->where('is_valid', null)->get();
        
        foreach ($emails as $email) {
            // Simple validation for now - in production, use a proper email validation service
            $isValid = filter_var($email->email, FILTER_VALIDATE_EMAIL) !== false;
            $email->update(['is_valid' => $isValid]);
        }

        return back()->with('success', 'Email validation completed!');
    }

    public function export(EmailList $emailList)
    {
        $emails = $emailList->emails()->where('is_valid', true)->pluck('email')->toArray();
        
        $filename = 'email_list_' . $emailList->id . '_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = storage_path('app/public/exports/' . $filename);
        
        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $handle = fopen($filepath, 'w');
        fputcsv($handle, ['email']);
        foreach ($emails as $email) {
            fputcsv($handle, [$email]);
        }
        fclose($handle);

        return response()->download($filepath)->deleteFileAfterSend();
    }

    private function processEmailString($emailString)
    {
        $emails = [];
        $lines = explode("\n", $emailString);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Split by common delimiters
                $lineEmails = preg_split('/[,;\s]+/', $line);
                foreach ($lineEmails as $email) {
                    $email = trim($email);
                    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $emails[] = $email;
                    }
                }
            }
        }
        
        return array_unique($emails);
    }

    private function processCsvFile($file)
    {
        $emails = [];
        $handle = fopen($file->getPathname(), 'r');
        
        while (($data = fgetcsv($handle)) !== false) {
            foreach ($data as $cell) {
                $cell = trim($cell);
                if (filter_var($cell, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = $cell;
                }
            }
        }
        
        fclose($handle);
        return array_unique($emails);
    }
}
