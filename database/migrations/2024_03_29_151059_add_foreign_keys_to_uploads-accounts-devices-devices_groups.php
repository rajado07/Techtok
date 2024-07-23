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
        Schema::table('uploads', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id')->nullable();
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('set null');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('device_id')->nullable(); 
            $table->foreign('device_id')->references('id')->on('devices')->onDelete('set null');
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('device_group_id')->nullable();
            $table->foreign('device_group_id')->references('id')->on('device_groups')->onDelete('set null');
        });

        Schema::table('device_groups', function (Blueprint $table) {
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
        });

        
    }

    public function down(): void
    {
    
    Schema::table('uploads', function (Blueprint $table) {
        $table->dropForeign(['account_id']); 
    });

    Schema::table('accounts', function (Blueprint $table) {
        $table->dropForeign(['device_id']); 
    });

    Schema::table('devices', function (Blueprint $table) {
        $table->dropForeign(['device_group_id']); 
    });

    Schema::table('device_groups', function (Blueprint $table) {
        $table->dropForeign(['brand_id']); 
    });

    
    }

    
};
