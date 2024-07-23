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
        Schema::table('devices', function (Blueprint $table) {
            // Rename column and create foreign key
            $table->renameColumn('device_groups_id', 'device_group_id');
            $table->foreign('device_group_id')->references('id')->on('device_groups')->onDelete('set null');
        });

        Schema::table('engagement_views', function (Blueprint $table) {
            // Rename column and create foreign key
            $table->renameColumn('device_groups_id', 'device_group_id');
            $table->foreign('device_group_id')->references('id')->on('device_groups')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // Drop foreign key and rename column back
            $table->dropForeign(['device_group_id']);
            $table->renameColumn('device_group_id', 'device_groups_id');
        });

        Schema::table('engagement_views', function (Blueprint $table) {
            // Drop foreign key and rename column back
            $table->dropForeign(['device_group_id']);
            $table->renameColumn('device_group_id', 'device_groups_id');
        });
    }
};
