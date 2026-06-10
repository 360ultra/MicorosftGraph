<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Email;
use App\Models\SendHistory;
use App\Models\SendQueue;
use App\Models\SmtpAccount;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Swift_Mailer;
use Swift_Message;
use Swift_SmtpTransport;

class EmailSendingService
{
    protected $smtpAccount;
    protected $mailer;

    public function __construct(SmtpAccount $smtpAccount = null)
    {
        $this->smtpAccount = $smtpAccount;
        if ($smtpAccount) {
            $this->setupMailer();
        }
    }

    /**
     * Setup Swift Mailer with SMTP configuration
     */
    protected function setupMailer()
    {
        try {
            $transport = new Swift_SmtpTransport(
                $this->smtpAccount->host,
                $this->smtpAccount->port,
                $this->smtpAccount->encryption
            );

            $transport->setUsername($this->smtpAccount->username);
            $transport->setPassword($this->smtpAccount->password);
            $transport->setTimeout(30);

            $this->mailer = new Swift_Mailer($transport);
        } catch (\Exception $e) {
            Log::error('Failed to setup SMTP mailer: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send a single email
     */
    public function sendEmail(SendQueue $queueItem)
    {
        try {
            // Get campaign and email data
            $campaign = $queueItem->campaign;
            $email = $queueItem->email;
            $smtpAccount = $queueItem->smtpAccount;

            // Setup mailer for this specific SMTP account
            $this->smtpAccount = $smtpAccount;
            $this->setupMailer();

            // Create message
            $message = new Swift_Message();
            $message->setSubject($campaign->subject);
            $message->setFrom([
                $campaign->from_email ?? $smtpAccount->username => $campaign->from_name ?? $smtpAccount->name
            ]);
            $message->setTo($email->email);
            
            if ($campaign->reply_to) {
                $message->setReplyTo($campaign->reply_to);
            }

            // Set email content
            $message->setBody($this->processEmailContent($campaign->email_content, $email), 'text/html');
            $message->addPart(strip_tags($campaign->email_content), 'text/plain');

            // Add tracking pixel and links
            $this->addTracking($message, $campaign, $email);

            // Send email
            $result = $this->mailer->send($message);

            if ($result) {
                // Update queue item
                $queueItem->update([
                    'status' => 'completed',
                    'sent_at' => now(),
                    'attempts' => $queueItem->attempts + 1
                ]);

                // Create send history record
                SendHistory::create([
                    'campaign_id' => $campaign->id,
                    'email_id' => $email->id,
                    'smtp_account_id' => $smtpAccount->id,
                    'status' => 'delivered',
                    'sent_at' => now(),
                    'message_id' => $message->getId()
                ]);

                // Update SMTP account counters
                $smtpAccount->increment('emails_sent');
                $smtpAccount->increment('daily_sent');

                // Update campaign counters
                $campaign->increment('sent_emails');

                Log::info("Email sent successfully to {$email->email} via {$smtpAccount->name}");
                return true;
            } else {
                throw new \Exception('Failed to send email');
            }

        } catch (\Exception $e) {
            // Update queue item with error
            $queueItem->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'attempts' => $queueItem->attempts + 1
            ]);

            // Create failed send history record
            SendHistory::create([
                'campaign_id' => $campaign->id,
                'email_id' => $email->id,
                'smtp_account_id' => $smtpAccount->id,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'sent_at' => now()
            ]);

            Log::error("Failed to send email to {$email->email}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Process email content with personalization
     */
    protected function processEmailContent($content, $email)
    {
        // Basic personalization
        $replacements = [
            '{{email}}' => $email->email,
            '{{first_name}}' => $email->first_name ?? 'Subscriber',
            '{{last_name}}' => $email->last_name ?? '',
            '{{full_name}}' => trim(($email->first_name ?? '') . ' ' . ($email->last_name ?? '')),
            '{{unsubscribe_link}}' => route('unsubscribe', ['email' => $email->email, 'token' => $this->generateUnsubscribeToken($email)]),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }

    /**
     * Add tracking pixel and click tracking
     */
    protected function addTracking($message, $campaign, $email)
    {
        $trackingPixel = $this->generateTrackingPixel($campaign, $email);
        $body = $message->getBody();
        
        // Add tracking pixel at the end
        $body .= "\n<img src=\"{$trackingPixel}\" width=\"1\" height=\"1\" style=\"display:none;\">";
        
        // Add click tracking to links
        $body = $this->addClickTracking($body, $campaign, $email);
        
        $message->setBody($body, 'text/html');
    }

    /**
     * Generate tracking pixel URL
     */
    protected function generateTrackingPixel($campaign, $email)
    {
        return route('track.open', [
            'campaign' => $campaign->id,
            'email' => $email->id,
            'token' => $this->generateTrackingToken($campaign, $email)
        ]);
    }

    /**
     * Add click tracking to links
     */
    protected function addClickTracking($content, $campaign, $email)
    {
        return preg_replace_callback(
            '/<a\s+href=["\']([^"\']+)["\'][^>]*>/i',
            function($matches) use ($campaign, $email) {
                $originalUrl = $matches[1];
                $trackingUrl = route('track.click', [
                    'campaign' => $campaign->id,
                    'email' => $email->id,
                    'url' => base64_encode($originalUrl),
                    'token' => $this->generateTrackingToken($campaign, $email)
                ]);
                
                return str_replace($originalUrl, $trackingUrl, $matches[0]);
            },
            $content
        );
    }

    /**
     * Generate tracking token
     */
    protected function generateTrackingToken($campaign, $email)
    {
        return hash('sha256', $campaign->id . $email->id . config('app.key'));
    }

    /**
     * Generate unsubscribe token
     */
    protected function generateUnsubscribeToken($email)
    {
        return hash('sha256', $email->id . config('app.key'));
    }

    /**
     * Test SMTP connection
     */
    public function testConnection(SmtpAccount $smtpAccount)
    {
        try {
            $this->smtpAccount = $smtpAccount;
            $this->setupMailer();

            // Try to connect
            $this->mailer->getTransport()->start();

            return [
                'success' => true,
                'message' => 'SMTP connection successful'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'SMTP connection failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process queue items
     */
    public function processQueue($limit = 50)
    {
        $queueItems = SendQueue::with(['campaign', 'email', 'smtpAccount'])
            ->where('status', 'pending')
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get();

        $processed = 0;
        $successful = 0;

        foreach ($queueItems as $item) {
            $processed++;
            
            // Update status to processing
            $item->update(['status' => 'processing']);

            // Send email
            if ($this->sendEmail($item)) {
                $successful++;
            }

            // Add delay between emails (human-like behavior)
            if ($processed < count($queueItems)) {
                $delay = $item->campaign->send_delay ?? 5;
                sleep($delay);
            }
        }

        return [
            'processed' => $processed,
            'successful' => $successful,
            'failed' => $processed - $successful
        ];
    }
} 