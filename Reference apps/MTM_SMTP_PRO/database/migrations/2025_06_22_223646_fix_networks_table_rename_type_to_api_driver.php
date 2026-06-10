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
        Schema::table('networks', function (Blueprint $table) {
            $table->string('api_driver')->after('name');
        });
        
        // Copy data from type to api_driver
        DB::statement('UPDATE networks SET api_driver = type');
        
        // Drop the old column
        Schema::table('networks', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('networks', function (Blueprint $table) {
            $table->string('type')->after('name');
        });
        
        // Copy data back from api_driver to type
        DB::statement('UPDATE networks SET type = api_driver');
        
        // Drop the new column
        Schema::table('networks', function (Blueprint $table) {
            $table->dropColumn('api_driver');
        });
    }
};
