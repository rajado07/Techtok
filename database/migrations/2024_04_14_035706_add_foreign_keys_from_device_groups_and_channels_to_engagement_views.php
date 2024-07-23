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
        Schema::table('engagement_views', function (Blueprint $table) {
            // Define foreign keys
            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
            $table->foreign('device_groups_id')->references('id')->on('device_groups')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('engagement_views', function (Blueprint $table) {
            $table->dropForeign(['channel_id']);
            $table->dropForeign(['device_groups_id']);
        });
    }
};
