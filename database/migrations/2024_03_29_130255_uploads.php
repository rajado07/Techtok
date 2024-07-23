<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            // $table->foreignId('account_id')->constrained();
            $table->string('name', 100)->nullable();
            $table->string('link', 225)->nullable();
            $table->text('description')->nullable();
            $table->text('products')->nullable();
            $table->string('type', 100)->nullable();
            $table->string('sound', 225)->nullable();
            $table->integer('volume')->nullable();
            $table->dateTime('schedule')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
