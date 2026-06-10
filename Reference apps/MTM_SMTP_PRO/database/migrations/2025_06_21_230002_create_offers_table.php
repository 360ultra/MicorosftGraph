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
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('network_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('network_offer_id')->nullable(); // Reference ID from network
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('restriction')->nullable(); // Offer restrictions
            $table->string('category')->nullable();
            $table->string('vertical')->nullable();
            $table->decimal('payout', 10, 2)->default(0.00);
            $table->string('payout_type')->default('cpa'); // cpa, cpc, cpl, etc.
            $table->string('currency')->nullable(); // Currency from network
            $table->string('unit_of_measure')->nullable(); // Unit type from network
            $table->json('geo_targeting')->nullable();
            $table->integer('daily_cap')->nullable();
            $table->integer('total_cap')->nullable();
            $table->integer('daily_clicks')->default(0);
            $table->integer('total_clicks')->default(0);
            $table->integer('daily_conversions')->default(0);
            $table->integer('total_conversions')->default(0);
            $table->decimal('conversion_rate', 5, 2)->default(0.00);
            $table->enum('status', ['active', 'paused', 'expired', 'inactive'])->default('active');
            $table->boolean('is_active')->default(true);
            
            // Tracking and links
            $table->text('lead_link')->nullable(); // Tracking URL
            $table->text('unsub_link')->nullable(); // Unsubscribe URL
            $table->text('supression_link')->nullable(); // Suppression list URL
            $table->text('preview_url')->nullable(); // Offer preview URL
            
            // Email content
            $table->text('subject_lines')->nullable(); // Email subject lines
            $table->text('from_lines')->nullable(); // Email from lines
            
            // Network data and settings
            $table->json('network_data')->nullable(); // Raw network response data
            $table->json('settings')->nullable(); // tracking links, creatives, etc.
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index(['network_id', 'network_offer_id']);
            $table->index(['category', 'vertical']);
            $table->index(['network_offer_id']); // For quick lookups
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
