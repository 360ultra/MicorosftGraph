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
        Schema::create('smtp_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('provider'); // office365, gmail, etc.
            $table->string('email');
            $table->text('password'); // encrypted
            $table->string('smtp_host');
            $table->integer('smtp_port');
            $table->boolean('is_active')->default(true);
            $table->integer('daily_limit')->default(1000);
            $table->integer('hourly_limit')->default(100);
            $table->integer('monthly_limit')->default(25000);
            $table->integer('weekly_limit')->default(5000);
            $table->integer('daily_sent')->default(0);
            $table->integer('hourly_sent')->default(0);
            $table->integer('monthly_sent')->default(0);
            $table->integer('weekly_sent')->default(0);
            $table->decimal('health_score', 3, 2)->default(1.00); // 0.00 to 1.00
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->json('settings')->nullable(); // additional settings
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'is_active']);
            $table->index(['provider', 'health_score']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('smtp_accounts');
    }
};
