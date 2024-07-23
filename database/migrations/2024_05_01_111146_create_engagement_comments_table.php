<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('engagement_comments', function (Blueprint $table) {
            $table->id();
            $table->string('type')->nullable();
            $table->text('link');
            $table->integer('limit')->nullable();
            $table->integer('status')->nullable();
            $table->text('message')->nullable();
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->unsignedBigInteger('comment_category_id')->nullable();
            $table->unsignedBigInteger('device_group_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->timestamps();

            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
            $table->foreign('comment_category_id')->references('id')->on('comment_categories')->onDelete('set null');
            $table->foreign('device_group_id')->references('id')->on('device_groups')->onDelete('set null');
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_comments');
    }
};
