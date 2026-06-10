<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify the enum to include 'inactive'
        DB::statement("ALTER TABLE offers MODIFY COLUMN status ENUM('active', 'paused', 'expired', 'inactive') DEFAULT 'active'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'inactive' from the enum
        DB::statement("ALTER TABLE offers MODIFY COLUMN status ENUM('active', 'paused', 'expired') DEFAULT 'active'");
    }
};
