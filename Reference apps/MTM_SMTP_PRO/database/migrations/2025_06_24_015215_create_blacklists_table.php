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
        Schema::create('blacklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('email')->index();
            $table->string('domain')->index();
            $table->string('reason')->nullable();
            $table->enum('source', ['manual', 'bounce', 'complaint', 'unsubscribe', 'spam', 'api', 'import'])->default('manual');
            $table->enum('bounce_type', ['hard', 'soft', 'blocked', 'spam', 'complaint', 'unsubscribed'])->nullable();
            $table->text('bounce_message')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('blacklisted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->unique(['user_id', 'email']);
            $table->index(['user_id', 'domain']);
            $table->index(['user_id', 'is_active']);
            $table->index(['user_id', 'source']);
            $table->index(['user_id', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blacklists');
    }
};
