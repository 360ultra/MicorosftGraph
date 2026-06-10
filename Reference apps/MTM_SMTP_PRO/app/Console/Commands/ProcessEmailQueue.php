<?php

namespace App\Console\Commands;

use App\Services\EmailSendingService;
use App\Models\SendQueue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessEmailQueue extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:process-queue {--limit=50 : Number of emails to process} {--continuous : Run continuously}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process the email sending queue';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limit = $this->option('limit');
        $continuous = $this->option('continuous');
        
        $this->info("Starting email queue processing...");
        $this->info("Processing limit: {$limit} emails per batch");
        
        if ($continuous) {
            $this->info("Running in continuous mode (Ctrl+C to stop)");
        }

        $totalProcessed = 0;
        $totalSuccessful = 0;

        do {
            try {
                // Get pending queue items
                $queueItems = SendQueue::with(['campaign', 'email', 'smtpAccount'])
                    ->where('status', 'pending')
                    ->orderBy('priority', 'desc')
                    ->orderBy('created_at', 'asc')
                    ->limit($limit)
                    ->get();

                if ($queueItems->isEmpty()) {
                    if ($continuous) {
                        $this->info("No pending emails. Waiting 30 seconds...");
                        sleep(30);
                        continue;
                    } else {
                        $this->info("No pending emails to process.");
                        break;
                    }
                }

                $this->info("Processing {$queueItems->count()} emails...");

                $emailService = new EmailSendingService();
                $result = $emailService->processQueue($limit);

                $totalProcessed += $result['processed'];
                $totalSuccessful += $result['successful'];

                $this->info("Batch completed: {$result['processed']} processed, {$result['successful']} successful, {$result['failed']} failed");

                if ($continuous) {
                    sleep(5); // Wait 5 seconds between batches
                }

            } catch (\Exception $e) {
                $this->error("Error processing queue: " . $e->getMessage());
                Log::error("Email queue processing error: " . $e->getMessage());
                
                if ($continuous) {
                    $this->info("Waiting 60 seconds before retrying...");
                    sleep(60);
                } else {
                    break;
                }
            }

        } while ($continuous);

        $this->info("Queue processing completed!");
        $this->info("Total processed: {$totalProcessed}");
        $this->info("Total successful: {$totalSuccessful}");
        $this->info("Total failed: " . ($totalProcessed - $totalSuccessful));

        return 0;
    }
}
