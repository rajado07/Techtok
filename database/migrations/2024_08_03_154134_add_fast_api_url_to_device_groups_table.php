<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up()
    {
        Schema::table('device_groups', function (Blueprint $table) {
            $table->string('fast_api_url')->default('http://127.0.0.1:8000')->after('name');
        });
    }

    public function down()
    {
        Schema::table('device_groups', function (Blueprint $table) {
            $table->dropColumn('fast_api_url');
        });
    }
};
