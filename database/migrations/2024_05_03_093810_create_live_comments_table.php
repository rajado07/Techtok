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
        Schema::create('live_comments', function (Blueprint $table) {
            $table->id();
            $table->string('profile')->nullable();
            $table->string('type')->nullable();
            $table->text('link')->nullable();
            $table->integer('comment')->nullable();
            $table->integer('share')->nullable();
            $table->integer('delay')->nullable();
            $table->integer('status')->nullable();
            $table->integer('live_status')->nullable();
            $table->text('message')->nullable();

            $table->timestamps();

            $table->unsignedBigInteger('comment_category_id')->nullable();
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->unsignedBigInteger('device_group_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();

            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
            $table->foreign('comment_category_id')->references('id')->on('comment_categories')->onDelete('set null');
            $table->foreign('device_group_id')->references('id')->on('device_groups')->onDelete('set null');
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_comments');
    }
};
