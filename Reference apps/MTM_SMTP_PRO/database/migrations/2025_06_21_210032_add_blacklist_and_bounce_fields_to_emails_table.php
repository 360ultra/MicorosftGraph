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
        Schema::table('emails', function (Blueprint $table) {
            $table->boolean('unsubscribed')->default(false)->after('metadata');
            $table->boolean('is_blacklisted')->default(false)->after('unsubscribed');
            $table->string('blacklist_reason')->nullable()->after('is_blacklisted');
            $table->timestamp('blacklisted_at')->nullable()->after('blacklist_reason');
            $table->boolean('is_hard_bounced')->default(false)->after('blacklisted_at');
            $table->string('bounce_reason')->nullable()->after('is_hard_bounced');
            $table->timestamp('bounced_at')->nullable()->after('bounce_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $table->dropColumn([
                'unsubscribed',
                'is_blacklisted',
                'blacklist_reason', 
                'blacklisted_at',
                'is_hard_bounced',
                'bounce_reason',
                'bounced_at'
            ]);
        });
    }
};
