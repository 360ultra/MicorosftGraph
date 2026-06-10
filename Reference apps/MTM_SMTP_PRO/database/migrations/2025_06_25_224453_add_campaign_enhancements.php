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
        Schema::table('campaigns', function (Blueprint $table) {
            // Add multiple email lists support (JSON array)
            $table->json('email_list_ids')->nullable();
            
            // Add description field if not exists
            if (!Schema::hasColumn('campaigns', 'description')) {
                $table->text('description')->nullable();
            }
            
            // Add from_name and from_email if not exists
            if (!Schema::hasColumn('campaigns', 'from_name')) {
                $table->string('from_name')->nullable();
            }
            
            if (!Schema::hasColumn('campaigns', 'from_email')) {
                $table->string('from_email')->nullable();
            }
            
            if (!Schema::hasColumn('campaigns', 'reply_to')) {
                $table->string('reply_to')->nullable();
            }
            
            // Add reply-to toggle
            $table->boolean('use_reply_to')->default(false);
            
            if (!Schema::hasColumn('campaigns', 'offer_id')) {
                $table->foreignId('offer_id')->nullable()->constrained()->onDelete('set null');
            }
            
            // Add network_id for offer selection
            $table->foreignId('network_id')->nullable()->constrained()->onDelete('set null');
            
            if (!Schema::hasColumn('campaigns', 'email_list_id')) {
                $table->foreignId('email_list_id')->nullable()->constrained()->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropForeign(['network_id']);
            $table->dropColumn([
                'email_list_ids',
                'use_reply_to',
                'network_id',
                'description',
                'from_name',
                'from_email',
                'reply_to',
                'offer_id',
                'email_list_id'
            ]);
        });
    }
};
