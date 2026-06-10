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
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_list_id')->constrained()->onDelete('cascade');
            $table->string('email');
            $table->string('isp')->nullable(); // gmail, outlook, yahoo, etc.
            $table->string('geo')->nullable(); // country/region
            $table->json('tags')->nullable(); // custom tags
            $table->boolean('is_valid')->default(true);
            $table->timestamp('validated_at')->nullable();
            $table->json('metadata')->nullable(); // additional email info
            $table->timestamps();
            
            $table->index(['email_list_id', 'is_valid']);
            $table->index(['isp', 'geo']);
            $table->unique(['email_list_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emails');
    }
};
