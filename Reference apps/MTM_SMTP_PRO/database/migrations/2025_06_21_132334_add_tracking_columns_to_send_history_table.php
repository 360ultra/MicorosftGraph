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
        Schema::table('send_history', function (Blueprint $table) {
            $table->boolean('opened')->default(false)->after('error_message');
            $table->timestamp('opened_at')->nullable()->after('opened');
            $table->boolean('clicked')->default(false)->after('opened_at');
            $table->timestamp('clicked_at')->nullable()->after('clicked');
            $table->boolean('unsubscribed')->default(false)->after('clicked_at');
            $table->timestamp('unsubscribed_at')->nullable()->after('unsubscribed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('send_history', function (Blueprint $table) {
            $table->dropColumn([
                'opened',
                'opened_at',
                'clicked',
                'clicked_at',
                'unsubscribed',
                'unsubscribed_at'
            ]);
        });
    }
};
