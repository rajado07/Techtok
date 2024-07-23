<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->text('message')->nullable()->after('status');
            $table->tinyInteger('appium_server_status')->nullable()->comment('1: stopped, 2: running, 3: conflict')->after('total_profile');
            $table->text('appium_server_message')->nullable()->after('appium_server_status');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['appium_server_status', 'appium_server_message' , 'message']);
        });
    }
};
