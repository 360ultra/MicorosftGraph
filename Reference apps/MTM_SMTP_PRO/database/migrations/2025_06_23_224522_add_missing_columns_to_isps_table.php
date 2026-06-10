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
        Schema::table('isps', function (Blueprint $table) {
            $table->string('domain')->nullable()->after('name');
            $table->decimal('deliverability_score', 3, 2)->default(0.00)->after('is_active');
            $table->integer('daily_limit')->default(0)->after('deliverability_score');
            $table->integer('monthly_limit')->default(0)->after('daily_limit');
            $table->decimal('bounce_rate', 3, 2)->default(0.00)->after('monthly_limit');
            $table->decimal('spam_score', 3, 2)->default(0.00)->after('bounce_rate');
            $table->text('notes')->nullable()->after('spam_score');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('isps', function (Blueprint $table) {
            $table->dropColumn([
                'domain',
                'deliverability_score',
                'daily_limit',
                'monthly_limit',
                'bounce_rate',
                'spam_score',
                'notes',
                'deleted_at'
            ]);
        });
    }
};
