<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sistem tiket user -> developer. Satu tiket = satu percakapan (thread):
     * tickets -> ticket_messages -> ticket_attachments. Semuanya tabel baru,
     * gak ada tabel lama yang disentuh.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('subject', 150);
            // terbuka | diproses | menunggu_user | selesai (lihat Ticket::STATUSES)
            $table->string('status', 20)->default('terbuka')->index();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'last_activity_at']);
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            // 'user' atau 'admin'; sender_id = users.id / admins.id sesuai sender_type
            $table->string('sender_type', 10);
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->text('body');
            $table->timestamps();

            $table->index(['ticket_id', 'id']);
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_message_id')->constrained('ticket_messages')->cascadeOnDelete();
            // path relatif di disk 'local' (private, gak bisa diakses langsung dari web)
            $table->string('path');
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};