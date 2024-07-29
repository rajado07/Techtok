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
        Schema::create('profile_and_comment_usages', function (Blueprint $table) {
            $table->id();
            $table->string('task_type');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('comment_id')->nullable();
            $table->integer('last_used_profile');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_and_comment_usage');
    }
};
