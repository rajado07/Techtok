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
        Schema::table('comments', function (Blueprint $table) {
            $table->foreign('comment_category_id')->references('id')->on('comment_categories')->onDelete('set null');
        });

        Schema::table('comment_categories', function (Blueprint $table) {
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['comment_category_id']); 
        });

        Schema::table('comment_categories', function (Blueprint $table) {
            $table->dropForeign(['brand_id']); 
            $table->dropForeign(['channel_id']); 
        });
    }
};
