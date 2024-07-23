<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            // $table->foreignId('group_id')->constrained()->onDelete('set null');
            $table->string('no_hp', 100)->nullable();
            $table->string('name', 100)->nullable();
            $table->string('type', 100)->nullable();
            $table->string('serial_number', 225)->nullable();
            $table->integer('system_port')->nullable();
            $table->integer('server_port')->nullable();
            $table->tinyInteger('status')->nullable();
            $table->integer('total_profile')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
