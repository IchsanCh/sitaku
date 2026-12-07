<?php

namespace App\Services;

use App\Exceptions\TicketResolvedException;
use App\Models\Ticket;
use App\Models\TicketAttachment;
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

    /**
     * @throws TicketResolvedException kalau tiket sudah Resolved (percakapan terkunci).
     */
    public function addUserReply(Ticket $ticket, User $user, string $body, array $files = []): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $user, $body, $files) {
            $this->lockUnresolved($ticket);

            $message = $this->addMessage($ticket, TicketMessage::SENDER_USER, $user->id, $body, $files);

            $ticket->update([
                'status' => Ticket::statusAfterUserReply((string) $ticket->status),
                'last_activity_at' => now(),
            ]);

            return $message;
        });
    }

    /**
     * @throws TicketResolvedException kalau tiket sudah Resolved (percakapan terkunci).
     */
    public function addAdminReply(Ticket $ticket, int $adminId, string $body, array $files = [], ?string $chosenStatus = null): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $adminId, $body, $files, $chosenStatus) {
            $this->lockUnresolved($ticket);

            $message = $this->addMessage($ticket, TicketMessage::SENDER_ADMIN, $adminId, $body, $files);

            $ticket->update([
                'status' => Ticket::statusAfterAdminReply((string) $ticket->status, $chosenStatus),
                'last_activity_at' => now(),
            ]);

            return $message;
        });
    }

    /**
     * Ubah status tanpa balasan. Tiket Resolved tidak bisa diubah lagi.
     *
     * @throws TicketResolvedException
     */
    public function changeStatus(Ticket $ticket, string $status): Ticket
    {
        abort_unless(array_key_exists($status, Ticket::STATUSES), 422);

        return DB::transaction(function () use ($ticket, $status) {
            $this->lockUnresolved($ticket);

            $ticket->update([
                'status' => $status,
                'last_activity_at' => now(),
            ]);

            return $ticket;
        });
    }

    /**
     * Kunci baris tiket (SELECT ... FOR UPDATE) lalu pastikan belum Resolved. Dicek di sini,
     * bukan cuma di controller: kalau admin menekan Resolved tepat saat user mengirim balasan,
     * salah satunya pasti kalah dan tidak ada pesan yang nyelip ke tiket yang sudah dikunci.
     * HARUS dipanggil di dalam DB::transaction().
     */
    private function lockUnresolved(Ticket $ticket): void
    {
        $status = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->value('status');

        if ($status === null || $status === Ticket::STATUS_DONE) {
            throw new TicketResolvedException();
        }

        $ticket->status = $status;
        $ticket->syncOriginalAttribute('status');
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
     * Tampilkan lampiran di browser (gambar & PDF, untuk pratinjau). Pemanggil WAJIB sudah
     * cek hak akses (user pemilik tiket / admin).
     */
    public function view(TicketAttachment $attachment): StreamedResponse
    {
        return $this->respond($attachment, 'inline');
    }

    /** Unduh lampiran sebagai file. Pemanggil WAJIB sudah cek hak akses. */
    public function download(TicketAttachment $attachment): StreamedResponse
    {
        return $this->respond($attachment, 'attachment');
    }

    /**
     * Content-Type diambil dari daftar putih (bukan dipercaya mentah dari DB), nosniff biar
     * browser tidak menebak tipe sendiri, dan tipe di luar daftar selalu dipaksa diunduh.
     * Lampiran tidak pernah berubah, jadi pratinjau boleh di-cache privat sebentar
     * (thumbnail + lightbox tidak mengunduh file yang sama dua kali).
     */
    private function respond(TicketAttachment $attachment, string $disposition): StreamedResponse
    {
        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($attachment->path), 404);

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $known = in_array($attachment->mime, $allowed, true);
        $mime = $known ? $attachment->mime : 'application/octet-stream';

        if (! $known) {
            $disposition = 'attachment';
        }

        return $disk->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $disposition === 'inline' ? 'private, max-age=3600' : 'private, no-store',
        ], $disposition);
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