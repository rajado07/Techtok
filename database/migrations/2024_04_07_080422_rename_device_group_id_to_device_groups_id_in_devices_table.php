<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['device_group_id']);
            $table->renameColumn('device_group_id', 'device_groups_id');
            $table->foreign('device_groups_id')->references('id')->on('device_groups');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['device_groups_id']);
            $table->renameColumn('device_groups_id', 'device_group_id');
            $table->foreign('device_group_id')->references('id')->on('device_groups');
        });
    }
};
