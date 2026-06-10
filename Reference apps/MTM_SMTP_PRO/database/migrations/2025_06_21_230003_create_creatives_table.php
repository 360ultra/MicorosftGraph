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
        Schema::create('creatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->onDelete('cascade');
            $table->text('content'); // HTML content of the creative
            $table->string('type')->default('html'); // html, image, etc.
            $table->string('filename')->nullable(); // Original filename if from ZIP
            $table->json('metadata')->nullable(); // Additional creative metadata
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['offer_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creatives');
    }
}; 