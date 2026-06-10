<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\SendQueue;
use App\Models\SmtpAccount;
use Illuminate\Support\Facades\Log;

class CampaignQueueService
{
    /**
     * Queue all emails for a campaign
     */
    public function queueCampaign(Campaign $campaign)
    {
        try {
            Log::info("Starting to queue campaign: {$campaign->name}");

            // Get all email lists for the campaign
            $emailLists = [];
            if ($campaign->email_list_ids && is_array($campaign->email_list_ids)) {
                $emailLists = \App\Models\EmailList::whereIn('id', $campaign->email_list_ids)->get();
            }

            if ($emailLists->isEmpty()) {
                throw new \Exception("Campaign has no email lists");
            }

            // Get valid emails from all lists
            $allEmails = collect();
            foreach ($emailLists as $emailList) {
                $emails = $emailList->emails()
                    ->where('is_valid', true)
                    ->where('unsubscribed', false)
                    ->get();
                $allEmails = $allEmails->merge($emails);
            }

            if ($allEmails->isEmpty()) {
                throw new \Exception("No valid emails found in any of the lists");
            }

            // Get SMTP account
            $smtpAccount = $this->getSmtpAccount($campaign);

            // Queue emails
            $queued = 0;
            foreach ($allEmails as $email) {
                $this->queueEmail($campaign, $email, $smtpAccount);
                $queued++;
            }

            // Update campaign
            $campaign->update([
                'status' => 'queued',
                'total_emails' => $queued,
                'queued_at' => now()
            ]);

            Log::info("Campaign {$campaign->name} queued successfully. {$queued} emails queued.");
            return $queued;

        } catch (\Exception $e) {
            Log::error("Failed to queue campaign {$campaign->name}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Queue a single email
     */
    protected function queueEmail($campaign, $email, $smtpAccount)
    {
        // Check if already queued
        $existing = SendQueue::where('campaign_id', $campaign->id)
            ->where('email_id', $email->id)
            ->exists();

        if ($existing) {
            return false;
        }

        // Calculate priority (VIP emails get higher priority)
        $priority = $this->calculatePriority($email);

        // Calculate send time (respect scheduled time and delays)
        $sendTime = $this->calculateSendTime($campaign);

        // Create queue item
        SendQueue::create([
            'campaign_id' => $campaign->id,
            'email_id' => $email->id,
            'smtp_account_id' => $smtpAccount->id,
            'status' => 'pending',
            'priority' => $priority,
            'scheduled_at' => $sendTime,
            'attempts' => 0
        ]);

        return true;
    }

    /**
     * Get SMTP account for campaign
     */
    protected function getSmtpAccount($campaign)
    {
        // Use campaign-specific SMTP account if set
        if ($campaign->smtp_account_id) {
            $smtpAccount = SmtpAccount::find($campaign->smtp_account_id);
            if ($smtpAccount && $smtpAccount->is_active) {
                return $smtpAccount;
            }
        }

        // Get user's active SMTP accounts
        $user = $campaign->user;
        if ($user) {
            $smtpAccount = $user->smtpAccounts()
                ->where('is_active', true)
                ->where('daily_sent', '<', 'daily_limit')
                ->orderBy('daily_sent', 'asc')
                ->first();

            if ($smtpAccount) {
                return $smtpAccount;
            }
        }

        // Fallback to any active SMTP account
        $smtpAccount = SmtpAccount::where('is_active', true)
            ->where('daily_sent', '<', 'daily_limit')
            ->orderBy('daily_sent', 'asc')
            ->first();

        if (!$smtpAccount) {
            throw new \Exception("No available SMTP accounts found");
        }

        return $smtpAccount;
    }

    /**
     * Calculate email priority
     */
    protected function calculatePriority($email)
    {
        $priority = 5; // Default priority

        // VIP emails get higher priority
        if ($email->is_vip) {
            $priority = 10;
        }

        // New subscribers get higher priority
        if ($email->created_at->diffInDays(now()) < 7) {
            $priority += 2;
        }

        // Engaged subscribers get higher priority
        if ($email->open_rate > 0.5) {
            $priority += 1;
        }

        return $priority;
    }

    /**
     * Calculate send time for email
     */
    protected function calculateSendTime($campaign)
    {
        $baseTime = now();

        // If campaign is scheduled, use scheduled time
        if ($campaign->scheduled_at && $campaign->scheduled_at->isFuture()) {
            $baseTime = $campaign->scheduled_at;
        }

        // Add random delay to simulate human behavior
        $delay = $campaign->send_delay ?? 5;
        $randomDelay = rand(0, $delay * 2); // Random delay up to 2x the base delay

        return $baseTime->addSeconds($randomDelay);
    }

    /**
     * Start a campaign (queue all emails)
     */
    public function startCampaign(Campaign $campaign)
    {
        try {
            // Validate campaign can be started
            if (!in_array($campaign->status, ['draft', 'scheduled'])) {
                throw new \Exception("Campaign cannot be started from current status: {$campaign->status}");
            }

            // Queue all emails
            $queuedCount = $this->queueCampaign($campaign);

            // Update campaign status
            $campaign->update([
                'status' => 'running',
                'started_at' => now()
            ]);

            Log::info("Campaign {$campaign->name} started successfully. {$queuedCount} emails queued.");
            return $queuedCount;

        } catch (\Exception $e) {
            Log::error("Failed to start campaign {$campaign->name}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Pause a campaign
     */
    public function pauseCampaign(Campaign $campaign)
    {
        try {
            if ($campaign->status !== 'running') {
                throw new \Exception("Campaign is not currently running");
            }

            // Update campaign status
            $campaign->update([
                'status' => 'paused',
                'paused_at' => now()
            ]);

            // Mark pending queue items as paused
            SendQueue::where('campaign_id', $campaign->id)
                ->where('status', 'pending')
                ->update(['status' => 'paused']);

            Log::info("Campaign {$campaign->name} paused successfully.");
            return true;

        } catch (\Exception $e) {
            Log::error("Failed to pause campaign {$campaign->name}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Resume a paused campaign
     */
    public function resumeCampaign(Campaign $campaign)
    {
        try {
            if ($campaign->status !== 'paused') {
                throw new \Exception("Campaign is not currently paused");
            }

            // Update campaign status
            $campaign->update([
                'status' => 'running',
                'resumed_at' => now()
            ]);

            // Resume paused queue items
            SendQueue::where('campaign_id', $campaign->id)
                ->where('status', 'paused')
                ->update(['status' => 'pending']);

            Log::info("Campaign {$campaign->name} resumed successfully.");
            return true;

        } catch (\Exception $e) {
            Log::error("Failed to resume campaign {$campaign->name}: " . $e->getMessage());
            throw $e;
        }
    }
} 