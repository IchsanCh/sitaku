<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tingkat prioritas tiket (dipilih user saat bikin tiket): rendah | sedang | tinggi | mendesak
     * (lihat Ticket::PRIORITIES). Tiket yang sudah ada otomatis jadi 'sedang'.
     * Migration terpisah dari create_tickets_tables supaya aman dijalankan baik sudah
     * maupun belum migrate yang sebelumnya.
     */
    public function up(): void
    {
        if (Schema::hasColumn('tickets', 'priority')) {
            return;
        }

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('priority', 10)->default('sedang')->after('status')->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('tickets', 'priority')) {
            return;
        }

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['priority']);
            $table->dropColumn('priority');
        });
    }
};