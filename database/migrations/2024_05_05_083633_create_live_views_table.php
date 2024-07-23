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
        Schema::create('live_views', function (Blueprint $table) {
            $table->id();
            $table->string('profile')->nullable();
            $table->string('type')->nullable();
            $table->string('links')->nullable();
            $table->integer('like_count')->nullable();
            $table->integer('like_speed')->nullable();
            $table->integer('status')->nullable();

            $table->text('message')->nullable();
            $table->timestamps();

            $table->unsignedBigInteger('channel_id')->nullable();
            $table->unsignedBigInteger('device_group_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();

            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
            $table->foreign('device_group_id')->references('id')->on('device_groups')->onDelete('set null');
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_views');
    }
};
