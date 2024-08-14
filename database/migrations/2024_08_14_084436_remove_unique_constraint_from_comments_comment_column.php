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
            $table->dropUnique(['comment']); // Menghapus constraint unique pada kolom comment
            $table->string('comment')->nullable()->change(); // Mengubah kolom comment tanpa unique
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->string('comment')->nullable()->unique()->change(); // Mengembalikan constraint unique pada kolom comment
        });
    }
};
