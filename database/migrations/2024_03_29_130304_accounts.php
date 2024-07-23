<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('account_type', 100)->nullable();
            $table->string('profile', 100)->nullable();;
            // $table->foreignId('device_id')->constrained();
            $table->boolean('is_affiliate')->nullable();;
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
