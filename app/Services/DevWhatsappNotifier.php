<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim WA ke nomor developer tiap ada tiket baru / balasan user.
 * Nomor + token Fonnte diambil dari tabel app_settings (diubah di panel admin,
 * token tersimpan terenkripsi) -- bukan dari .env, jadi gak perlu SSH buat gantinya.
 *
 * Gagal kirim TIDAK pernah melempar exception: tiket tetap tersimpan, cuma
 * notifikasinya yang gak nyampe (dicatat di log). Dipanggil lewat defer() jadi
 * gak bikin user nunggu.
 */
class DevWhatsappNotifier
{
    private const SEND_URL = 'https://api.fonnte.com/send';
    private const EXCERPT_LENGTH = 200;

    /** Nomor WA Indonesia: 08xxxxxxxx atau 628xxxxxxxx (spasi, +, - boleh, dibuang dulu). */
    public static function normalizeNumber(?string $raw): ?string
    {
        $number = str_replace([' ', '+', '-'], '', trim((string) $raw));

        return preg_match('/^(?:08|628)\d{8,13}$/', $number) === 1 ? $number : null;
    }

    public function notifyNewTicket(int $ticketId): void
    {
        $this->notifyTicket($ticketId, true);
    }

    public function notifyUserReply(int $ticketId): void
    {
        $this->notifyTicket($ticketId, false);
    }

    /** Dipakai tombol "Kirim tes WA" di pengaturan developer. */
    public function sendTest(): array
    {
        [$number, $token] = $this->credentials();
        if ($number === null || $token === null) {
            return ['ok' => false, 'reason' => 'Nomor WA atau token Fonnte belum diisi.'];
        }

        return $this->send($token, $number, 'Tes notifikasi tiket dari Exavro. Kalau pesan ini masuk, pengaturan sudah benar.');
    }

    private function notifyTicket(int $ticketId, bool $isNew): void
    {
        try {
            [$number, $token] = $this->credentials();
            if ($number === null || $token === null) {
                Log::info('[DevWhatsappNotifier] nomor/token dev belum diisi, notifikasi tiket dilewati.');

                return;
            }

            $ticket = Ticket::with('user')->find($ticketId);
            if (! $ticket) {
                return;
            }

            $message = $isNew
                ? $ticket->messages()->orderBy('id')->first()
                : $ticket->messages()->where('sender_type', TicketMessage::SENDER_USER)->orderByDesc('id')->first();

            $text = self::formatMessage(
                $isNew,
                $ticket->number,
                (string) ($ticket->user->name ?? '-'),
                (string) ($ticket->user->email ?? '-'),
                $ticket->category_label,
                $ticket->priority_label,
                (string) $ticket->subject,
                (string) ($message->body ?? ''),
                $this->adminUrl($ticket)
            );

            $result = $this->send($token, $number, $text);

            if (! $result['ok']) {
                Log::warning("[DevWhatsappNotifier] gagal kirim notifikasi {$ticket->number}: " . $result['reason']);
            }
        } catch (Throwable $e) {
            Log::error('[DevWhatsappNotifier] exception: ' . $e->getMessage());
        }
    }

    /** Teks WA. Murni (tanpa DB/HTTP) biar gampang dites. */
    public static function formatMessage(
        bool $isNew,
        string $number,
        string $userName,
        string $userEmail,
        string $category,
        string $priority,
        string $subject,
        string $body,
        ?string $url
    ): string {
        $excerpt = trim((string) preg_replace('/\s+/u', ' ', $body));
        if (mb_strlen($excerpt) > self::EXCERPT_LENGTH) {
            $excerpt = rtrim(mb_substr($excerpt, 0, self::EXCERPT_LENGTH)) . '…';
        }

        $lines = [
            ($isNew ? '*Tiket baru* ' : '*Balasan user* ') . $number,
            "Dari: {$userName} ({$userEmail})",
            "Kategori: {$category}",
            "Prioritas: {$priority}",
            "Judul: {$subject}",
            '',
            $excerpt,
        ];

        if ($url) {
            $lines[] = '';
            $lines[] = $url;
        }

        return implode("\n", $lines);
    }

    /** @return array{0: ?string, 1: ?string} [nomor ternormalisasi, token] */
    private function credentials(): array
    {
        $number = self::normalizeNumber(AppSetting::get(AppSetting::DEV_WHATSAPP_NUMBER));
        $token = AppSetting::getSecret(AppSetting::DEV_FONNTE_TOKEN);

        return [$number, $token];
    }

    /** @return array{ok: bool, reason: string} */
    private function send(string $token, string $number, string $message): array
    {
        try {
            $response = Http::withHeaders(['Authorization' => $token])
                ->timeout(10)
                ->asForm()
                ->post(self::SEND_URL, [
                    'target' => $number,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            $ok = $response->successful() && data_get($response->json(), 'status') == true;

            if ($ok) {
                return ['ok' => true, 'reason' => ''];
            }

            $reason = data_get($response->json(), 'reason');

            return ['ok' => false, 'reason' => is_string($reason) && $reason !== '' ? $reason : 'Fonnte membalas HTTP ' . $response->status()];
        } catch (Throwable $e) {
            return ['ok' => false, 'reason' => 'Tidak bisa menghubungi Fonnte.'];
        }
    }

    private function adminUrl(Ticket $ticket): ?string
    {
        try {
            return route('filament.admins.resources.tickets.view', ['record' => $ticket->id]);
        } catch (Throwable) {
            return null;
        }
    }
}