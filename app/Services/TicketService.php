<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Logika tiket yang dipakai bareng sisi user & sisi admin: bikin tiket, nambah
 * pesan + lampiran, dan transisi status.
 *
 * Lampiran disimpan di disk 'local' (storage/app/private, gak bisa diakses langsung
 * dari web) dengan nama acak -- nama asli cuma disimpan di DB buat ditampilkan.
 * Upload diproses dari request biasa (multipart), tanpa Livewire.
 */
class TicketService
{
    public const DISK = 'local';

    public function createTicket(User $user, array $data, array $files = []): Ticket
    {
        return DB::transaction(function () use ($user, $data, $files) {
            $ticket = Ticket::create([
                'user_id' => $user->id,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'priority' => $data['priority'] ?? Ticket::DEFAULT_PRIORITY,
                'status' => Ticket::STATUS_OPEN,
                'last_activity_at' => now(),
            ]);

            $this->addMessage($ticket, TicketMessage::SENDER_USER, $user->id, $data['body'], $files);

            return $ticket;
        });
    }

    public function addUserReply(Ticket $ticket, User $user, string $body, array $files = []): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $user, $body, $files) {
            $message = $this->addMessage($ticket, TicketMessage::SENDER_USER, $user->id, $body, $files);

            $ticket->update([
                'status' => Ticket::statusAfterUserReply((string) $ticket->status),
                'last_activity_at' => now(),
            ]);

            return $message;
        });
    }

    public function addAdminReply(Ticket $ticket, int $adminId, string $body, array $files = [], ?string $chosenStatus = null): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $adminId, $body, $files, $chosenStatus) {
            $message = $this->addMessage($ticket, TicketMessage::SENDER_ADMIN, $adminId, $body, $files);

            $ticket->update([
                'status' => Ticket::statusAfterAdminReply((string) $ticket->status, $chosenStatus),
                'last_activity_at' => now(),
            ]);

            return $message;
        });
    }

    /**
     * Simpan satu pesan + lampirannya. Kalau ada yang gagal (DB / disk), file yang sempat
     * ke-upload dihapus lagi, jadi gak ada file yatim di storage.
     */
    public function addMessage(Ticket $ticket, string $senderType, ?int $senderId, string $body, array $files = []): TicketMessage
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($ticket, $senderType, $senderId, $body, $files, &$stored) {
                $message = $ticket->messages()->create([
                    'sender_type' => $senderType,
                    'sender_id' => $senderId,
                    'body' => $body,
                ]);

                foreach ($files as $file) {
                    if (! $file instanceof UploadedFile || ! $file->isValid()) {
                        continue;
                    }

                    $path = $file->store("tickets/{$ticket->id}", self::DISK);
                    if ($path === false) {
                        throw new RuntimeException('Gagal menyimpan lampiran.');
                    }
                    $stored[] = $path;

                    $message->attachments()->create([
                        'path' => $path,
                        'original_name' => self::cleanFilename((string) $file->getClientOriginalName()),
                        'mime' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => (int) $file->getSize(),
                    ]);
                }

                return $message;
            });
        } catch (Throwable $e) {
            foreach ($stored as $path) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $e;
        }
    }

    /**
     * Kirim file lampiran ke browser. Gambar ditampilkan langsung (inline), selain itu
     * (PDF) selalu diunduh. nosniff biar browser gak menebak tipe file sendiri.
     * Pemanggil WAJIB sudah cek hak akses (user pemilik tiket / admin).
     */
    public function download(\App\Models\TicketAttachment $attachment): StreamedResponse
    {
        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($attachment->path), 404);

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $mime = in_array($attachment->mime, $allowed, true) ? $attachment->mime : 'application/octet-stream';
        $inline = $attachment->isImage() && $mime !== 'application/octet-stream';

        return $disk->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * Nama file dari browser dibersihkan: buang path, karakter kontrol, dan karakter yang
     * bermasalah di header Content-Disposition; dipotong maksimal 150 karakter (ekstensi
     * dipertahankan).
     */
    public static function cleanFilename(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?]+/u', '', $name) ?? '';
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        if ($name === '' || $name === '.' || $name === '..') {
            return 'lampiran';
        }

        if (mb_strlen($name) > 150) {
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $ext = $ext !== '' ? '.' . mb_substr($ext, 0, 10) : '';
            $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 150 - mb_strlen($ext)) . $ext;
        }

        return $name;
    }
}