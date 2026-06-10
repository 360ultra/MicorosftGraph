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
        Schema::create('ai_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('type'); // performance_prediction, subject_optimization, content_generation
            $table->string('target_type'); // campaign, smtp_account, email_list
            $table->unsignedBigInteger('target_id');
            $table->decimal('confidence_score', 3, 2)->default(0.00);
            $table->json('predictions')->nullable();
            $table->json('recommendations')->nullable();
            $table->json('generated_content')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'type']);
            $table->index(['target_type', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_analytics');
    }
};
