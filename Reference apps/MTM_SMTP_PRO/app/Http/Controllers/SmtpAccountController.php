<?php

namespace App\Http\Controllers;

use App\Models\SmtpAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class SmtpAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $smtpAccounts = SmtpAccount::orderBy('is_active', 'desc')
            ->orderBy('health_score', 'desc')
            ->paginate(10);
        
        return view('smtp-accounts.index', compact('smtpAccounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $providers = [
            'office365' => 'Office 365',
            'gmail' => 'Gmail',
            'outlook' => 'Outlook',
            'yahoo' => 'Yahoo',
            'custom' => 'Custom SMTP'
        ];
        
        return view('smtp-accounts.create', compact('providers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'smtp_host' => 'required|string',
            'smtp_port' => 'required|integer|min:1|max:65535',
            'daily_limit' => 'nullable|integer|min:1',
            'hourly_limit' => 'nullable|integer|min:1',
            'monthly_limit' => 'nullable|integer|min:1',
            'weekly_limit' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
        
        $smtpAccount = SmtpAccount::create([
            'provider' => $request->provider,
            'email' => $request->email,
            'password' => Crypt::encryptString($request->password),
            'smtp_host' => $request->smtp_host,
            'smtp_port' => $request->smtp_port,
            'daily_limit' => $request->daily_limit ?? 1000,
            'hourly_limit' => $request->hourly_limit ?? 100,
            'monthly_limit' => $request->monthly_limit ?? 25000,
            'weekly_limit' => $request->weekly_limit ?? 5000,
            'is_active' => true,
            'health_score' => 1.00,
            'notes' => $request->notes,
        ]);

        return redirect()->route('smtp-accounts.index')
            ->with('success', 'SMTP account created successfully!');
    }

    /**
     * Download CSV template for bulk import
     */
    public function template(Request $request)
    {
        $preset = $request->get('preset', 'gmail');
        $delimiter = $request->get('delimiter', ',');
        
        // Determine delimiter
        if ($delimiter === 'custom') {
            $delimiter = $request->get('custom_delimiter', ',');
        } elseif ($delimiter === '\t') {
            $delimiter = "\t";
        }
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="smtp_accounts_template_' . $preset . '.csv"',
        ];

        $callback = function() use ($preset, $delimiter) {
            $file = fopen('php://output', 'w');
            
            // Define headers based on preset
            $requiredHeaders = ['email', 'password'];
            $optionalHeaders = ['daily_limit', 'hourly_limit', 'weekly_limit', 'monthly_limit', 'notes'];
            
            if ($preset === 'custom') {
                $requiredHeaders = array_merge($requiredHeaders, ['smtp_host', 'smtp_port']);
            }
            
            $allHeaders = array_merge($requiredHeaders, $optionalHeaders);
            
            // Add headers
            fputcsv($file, $allHeaders, $delimiter);
            
            // Add example rows based on preset
            $examples = $this->getTemplateExamples($preset);
            
            foreach ($examples as $example) {
                fputcsv($file, $example, $delimiter);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get template examples for different presets
     */
    private function getTemplateExamples($preset)
    {
        $examples = [
            'gmail' => [
                [
                    'example1@gmail.com',
                    'your-app-password',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Gmail account example 1'
                ],
                [
                    'example2@gmail.com',
                    'another-app-password',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Gmail account example 2'
                ]
            ],
            'office365' => [
                [
                    'user1@company.com',
                    'regular-password',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Office 365 account example 1'
                ],
                [
                    'user2@company.com',
                    'another-password',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Office 365 account example 2'
                ]
            ],
            'outlook' => [
                [
                    'user1@outlook.com',
                    'outlook-password',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Outlook account example 1'
                ],
                [
                    'user2@outlook.com',
                    'another-outlook-password',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Outlook account example 2'
                ]
            ],
            'custom' => [
                [
                    'user1@custom.com',
                    'custom-password',
                    'smtp.custom.com',
                    '587',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Custom SMTP account example 1'
                ],
                [
                    'user2@custom.com',
                    'another-custom-password',
                    'mail.customserver.com',
                    '465',
                    '1000',
                    '100',
                    '5000',
                    '25000',
                    'Custom SMTP account example 2'
                ]
            ]
        ];
        
        return $examples[$preset] ?? $examples['gmail'];
    }

    /**
     * Store multiple SMTP accounts from CSV file
     */
    public function bulkStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
            'provider_preset' => 'required|string|in:gmail,office365,outlook,custom',
            'file_format' => 'required|string|in:csv,txt',
            'delimiter' => 'required|string',
            'custom_delimiter' => 'nullable|string|required_if:delimiter,custom',
            'default_daily_limit' => 'nullable|integer|min:1',
            'default_hourly_limit' => 'nullable|integer|min:1',
            'default_weekly_limit' => 'nullable|integer|min:1',
            'default_monthly_limit' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        try {
            $file = $request->file('csv_file');
            $path = $file->getRealPath();
            
            // Determine delimiter
            $delimiter = $request->delimiter;
            if ($delimiter === 'custom') {
                $delimiter = $request->custom_delimiter;
            } elseif ($delimiter === '\t') {
                $delimiter = "\t";
            }
            
            // Get preset settings
            $presetSettings = $this->getPresetSettings($request->provider_preset);
            
            // Read file content
            $content = file_get_contents($path);
            $lines = explode("\n", $content);
            
            // Remove empty lines
            $lines = array_filter($lines, function($line) {
                return trim($line) !== '';
            });
            
            $headers = str_getcsv(array_shift($lines), $delimiter); // Remove header row
            
            $errors = [];
            $successCount = 0;
            $errorCount = 0;
            
            // Validate headers based on preset
            $requiredHeaders = ['email', 'password'];
            if ($request->provider_preset === 'custom') {
                $requiredHeaders = array_merge($requiredHeaders, ['smtp_host', 'smtp_port']);
            }
            
            $optionalHeaders = ['daily_limit', 'hourly_limit', 'weekly_limit', 'monthly_limit', 'notes'];
            $allHeaders = array_merge($requiredHeaders, $optionalHeaders);
            
            $missingHeaders = array_diff($requiredHeaders, $headers);
            if (!empty($missingHeaders)) {
                return back()->with('bulk_errors', ['Missing required headers: ' . implode(', ', $missingHeaders)]);
            }
            
            foreach ($lines as $rowIndex => $line) {
                $rowNumber = $rowIndex + 2; // +2 because we removed header and arrays are 0-indexed
                
                // Parse row using the specified delimiter
                $row = str_getcsv($line, $delimiter);
                
                // Create associative array from row data
                $rowData = array_combine($headers, $row);
                
                // Add preset data
                $rowData['provider'] = $request->provider_preset;
                $rowData['smtp_host'] = $presetSettings['smtp_host'];
                $rowData['smtp_port'] = $presetSettings['smtp_port'];
                
                // Validate required fields
                $rowValidator = Validator::make($rowData, [
                    'provider' => 'required|string|in:gmail,office365,outlook,custom',
                    'email' => 'required|email',
                    'password' => 'required|string|min:6',
                    'smtp_host' => 'required|string',
                    'smtp_port' => 'required|integer|min:1|max:65535',
                    'daily_limit' => 'nullable|integer|min:1',
                    'hourly_limit' => 'nullable|integer|min:1',
                    'weekly_limit' => 'nullable|integer|min:1',
                    'monthly_limit' => 'nullable|integer|min:1',
                    'notes' => 'nullable|string',
                ]);
                
                if ($rowValidator->fails()) {
                    $errors[] = "Row {$rowNumber}: " . implode(', ', $rowValidator->errors()->all());
                    $errorCount++;
                    continue;
                }
                
                // Check if email already exists
                if (SmtpAccount::where('email', $rowData['email'])->exists()) {
                    $errors[] = "Row {$rowNumber}: Email '{$rowData['email']}' already exists";
                    $errorCount++;
                    continue;
                }
                
                try {
                    // Create SMTP account
                    SmtpAccount::create([
                        'provider' => $rowData['provider'],
                        'email' => $rowData['email'],
                        'password' => Crypt::encryptString($rowData['password']),
                        'smtp_host' => $rowData['smtp_host'],
                        'smtp_port' => $rowData['smtp_port'],
                        'daily_limit' => $rowData['daily_limit'] ?? $request->default_daily_limit ?? 1000,
                        'hourly_limit' => $rowData['hourly_limit'] ?? $request->default_hourly_limit ?? 100,
                        'weekly_limit' => $rowData['weekly_limit'] ?? $request->default_weekly_limit ?? 5000,
                        'monthly_limit' => $rowData['monthly_limit'] ?? $request->default_monthly_limit ?? 25000,
                        'is_active' => true,
                        'health_score' => 1.00,
                        'notes' => $rowData['notes'] ?? null,
                    ]);
                    
                    $successCount++;
                } catch (\Exception $e) {
                    $errors[] = "Row {$rowNumber}: " . $e->getMessage();
                    $errorCount++;
                }
            }
            
            $message = "Import completed: {$successCount} accounts created successfully";
            if ($errorCount > 0) {
                $message .= ", {$errorCount} errors encountered";
            }
            
            if (!empty($errors)) {
                return back()->with('bulk_errors', $errors)->with('bulk_success', $message);
            }
            
            return redirect()->route('smtp-accounts.index')
                ->with('success', $message);
                
        } catch (\Exception $e) {
            return back()->with('bulk_errors', ['File processing error: ' . $e->getMessage()]);
        }
    }

    /**
     * Get preset settings for different providers
     */
    private function getPresetSettings($preset)
    {
        $settings = [
            'gmail' => [
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
            ],
            'office365' => [
                'smtp_host' => 'smtp.office365.com',
                'smtp_port' => 587,
            ],
            'outlook' => [
                'smtp_host' => 'smtp-mail.outlook.com',
                'smtp_port' => 587,
            ],
            'custom' => [
                'smtp_host' => '', // Will be filled from file
                'smtp_port' => '', // Will be filled from file
            ],
        ];
        
        return $settings[$preset] ?? $settings['custom'];
    }

    /**
     * Display the specified resource.
     */
    public function show(SmtpAccount $smtpAccount)
    {
        $stats = [
            'total_sent' => $smtpAccount->sendHistory()->count(),
            'successful_sent' => $smtpAccount->sendHistory()->where('status', 'sent')->count(),
            'delivered' => $smtpAccount->sendHistory()->where('status', 'delivered')->count(),
            'failed' => $smtpAccount->sendHistory()->where('status', 'failed')->count(),
            'bounced' => $smtpAccount->sendHistory()->where('status', 'bounced')->count(),
        ];
        
        $recentActivity = $smtpAccount->sendHistory()
            ->with(['campaign', 'email'])
            ->latest()
            ->take(10)
            ->get();
        
        return view('smtp-accounts.show', compact('smtpAccount', 'stats', 'recentActivity'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SmtpAccount $smtpAccount)
    {
        $providers = [
            'office365' => 'Office 365',
            'gmail' => 'Gmail',
            'outlook' => 'Outlook',
            'yahoo' => 'Yahoo',
            'custom' => 'Custom SMTP'
        ];
        
        return view('smtp-accounts.edit', compact('smtpAccount', 'providers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SmtpAccount $smtpAccount)
    {
        $validator = Validator::make($request->all(), [
            'provider' => 'required|string',
            'email' => 'required|email',
            'password' => 'nullable|string|min:6',
            'smtp_host' => 'required|string',
            'smtp_port' => 'required|integer|min:1|max:65535',
            'daily_limit' => 'nullable|integer|min:1',
            'hourly_limit' => 'nullable|integer|min:1',
            'monthly_limit' => 'nullable|integer|min:1',
            'weekly_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = [
            'provider' => $request->provider,
            'email' => $request->email,
            'smtp_host' => $request->smtp_host,
            'smtp_port' => $request->smtp_port,
            'daily_limit' => $request->daily_limit ?? 1000,
            'hourly_limit' => $request->hourly_limit ?? 100,
            'monthly_limit' => $request->monthly_limit ?? 25000,
            'weekly_limit' => $request->weekly_limit ?? 5000,
            'is_active' => $request->has('is_active'),
            'notes' => $request->notes,
        ];

        if ($request->filled('password')) {
            $data['password'] = Crypt::encryptString($request->password);
        }

        $smtpAccount->update($data);

        return redirect()->route('smtp-accounts.index')
            ->with('success', 'SMTP account updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SmtpAccount $smtpAccount)
    {
        $smtpAccount->delete();

        return redirect()->route('smtp-accounts.index')
            ->with('success', 'SMTP account deleted successfully!');
    }

    /**
     * Test SMTP account connection
     */
    public function test(SmtpAccount $smtpAccount)
    {
        try {
            $password = Crypt::decryptString($smtpAccount->password);
            
            // Test SMTP connection using Laravel's mail system
            $config = [
                'transport' => 'smtp',
                'host' => $smtpAccount->smtp_host,
                'port' => $smtpAccount->smtp_port,
                'encryption' => 'tls',
                'username' => $smtpAccount->email,
                'password' => $password,
                'timeout' => 30,
            ];
            
            // Create a temporary mailer instance
            $mailer = app('mail.manager')->mailer($config);
            
            // Test connection by trying to send a test email
            $mailer->raw('Test email from MTM_SMTP_PRO', function($message) use ($smtpAccount) {
                $message->to($smtpAccount->email)
                        ->subject('SMTP Test - MTM_SMTP_PRO');
            });
            
            // Update health score on successful test
            $smtpAccount->update(['health_score' => 1.00]);
            
            return back()->with('success', 'SMTP connection test successful! Test email sent.');
            
        } catch (\Exception $e) {
            // Update health score on failed test
            $smtpAccount->update(['health_score' => max(0, $smtpAccount->health_score - 0.1)]);
            
            return back()->with('error', 'SMTP connection test failed: ' . $e->getMessage());
        }
    }

    /**
     * Toggle SMTP account status
     */
    public function toggleStatus(SmtpAccount $smtpAccount)
    {
        $smtpAccount->update(['is_active' => !$smtpAccount->is_active]);
        
        $status = $smtpAccount->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "SMTP account {$status} successfully!");
    }

    /**
     * Reset SMTP account counters
     */
    public function resetCounters(SmtpAccount $smtpAccount)
    {
        $smtpAccount->update([
            'daily_sent' => 0,
            'hourly_sent' => 0,
            'weekly_sent' => 0,
            'monthly_sent' => 0,
        ]);
        
        return back()->with('success', 'SMTP account counters reset successfully!');
    }
}
