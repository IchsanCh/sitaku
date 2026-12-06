<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan key-value yang bisa diubah dari panel admin tanpa SSH/edit .env
     * (sekarang: nomor WA developer + token Fonnte buat notifikasi tiket).
     * Nilai rahasia disimpan terenkripsi oleh AppSetting::putSecret().
     */
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};