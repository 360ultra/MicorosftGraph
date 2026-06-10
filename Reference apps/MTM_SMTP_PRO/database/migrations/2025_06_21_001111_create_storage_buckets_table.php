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
        Schema::create('storage_buckets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('provider'); // aws, gcp, azure
            $table->string('bucket_name');
            $table->string('region')->nullable();
            $table->enum('status', ['active', 'inactive', 'error'])->default('active');
            $table->decimal('monthly_cost', 10, 2)->default(0.00);
            $table->bigInteger('total_size')->default(0); // in bytes
            $table->integer('file_count')->default(0);
            $table->json('settings')->nullable(); // credentials, policies, etc.
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index(['provider', 'region']);
            $table->unique(['provider', 'bucket_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storage_buckets');
    }
};
