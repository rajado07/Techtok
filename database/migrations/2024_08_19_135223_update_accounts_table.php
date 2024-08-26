<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            // Hilangkan kolom 'name' dan 'is_affiliate'
            $table->dropColumn(['name', 'is_affiliate']);

            // Rubah 'account_type' menjadi 'type'
            $table->renameColumn('account_type', 'type');

            // Tambahkan kolom 'address' sebelum 'description', dan 'description' setelah 'profile'
            $table->text('address')->nullable()->after('profile');
            $table->string('description', 255)->nullable()->after('address');

            // Pindahkan kolom 'device_id' setelah 'description' jika diperlukan
            // $table->foreignId('device_id')->after('description')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            // Kembalikan perubahan
            $table->string('name', 100)->nullable();
            $table->boolean('is_affiliate')->nullable();
            $table->renameColumn('type', 'account_type');
            $table->dropColumn(['description', 'address']);

            // Kembalikan posisi 'device_id' jika diperlukan
            // $table->foreignId('device_id')->after('profile')->constrained();
        });
    }
};
