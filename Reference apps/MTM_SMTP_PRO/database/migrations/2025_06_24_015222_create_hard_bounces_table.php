<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hard_bounces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('email')->index();
            $table->string('domain')->index();
            $table->enum('bounce_type', ['hard', 'soft', 'blocked', 'spam', 'complaint', 'unsubscribed'])->default('hard');
            $table->string('bounce_code')->nullable();
            $table->text('bounce_message')->nullable();
            $table->enum('bounce_category', [
                'invalid_email',
                'mailbox_full',
                'domain_not_found',
                'user_not_found',
                'quota_exceeded',
                'spam_detected',
                'policy_violation',
                'temporary_failure',
                'unknown'
            ])->default('unknown');
            $table->text('smtp_response')->nullable();
            $table->foreignId('campaign_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('email_list_id')->nullable()->constrained()->onDelete('set null');
            $table->boolean('is_processed')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['user_id', 'email']);
            $table->index(['user_id', 'domain']);
            $table->index(['user_id', 'bounce_type']);
            $table->index(['user_id', 'bounce_category']);
            $table->index(['user_id', 'is_processed']);
            $table->index(['user_id', 'campaign_id']);
            $table->index(['user_id', 'email_list_id']);
            $table->index(['user_id', 'bounced_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hard_bounces');
    }
};
