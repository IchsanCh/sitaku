<?php

namespace App\Services;

use App\Models\ApiKey;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Nembak API eksternal (v3/v4) pakai kredensial satu ApiKey, persis kayak yang
 * dilakuin script sync Python (fetch_pemohon.py): URL, header per versi,
 * dekripsi AES-256-GCM, dan unwrap struktur datanya. Hasilnya diringkas jadi
 * pesan yang bisa dibaca user.
 *
 * Hasilnya ada dua lapis: ringkasan yang gampang dibaca ('message') dan respons
 * mentah dari server API ('raw': alamat yang ditembak, status HTTP, isi respons --
 * dipotong kalau kepanjangan) biar user lihat sendiri apa yang dibalas server.
 * Kredensial (token/apikey/salt key) TIDAK pernah ikut keluar, dan log cuma
 * nyimpen konteks singkat tanpa isi respons.
 *
 * Return: ['ok' => bool, 'state' => 'success'|'warning'|'error',
 *          'message' => string, 'detail' => string, 'latency_ms' => int, 'raw' => string]
 */
class ApiConnectionTester
{
    /** Field yang dibaca script sync dari tiap item (id wajib, sisanya dipakai di pesan WA). */
    public const REQUIRED_FIELDS = [
        'id', 'nama', 'no_hp', 'no_permohonan', 'jenis_izin', 'nama_proses', 'tgl_pengajuan',
    ];

    /** Batas panjang respons mentah yang dikirim ke browser (karakter). */
    private const RAW_LIMIT = 4000;

    public function test(ApiKey $key, ?string $unitId = null): array
    {
        $timeout = max(1, (int) config('exavro.api_test_timeout', 10));
        $started = microtime(true);
        $latency = fn (): int => (int) round((microtime(true) - $started) * 1000);

        // Sama kayak script sync: semua kredensial wajib terisi, kalau gak user di-skip.
        $missing = $key->missingCredentials();
        if ($missing !== []) {
            return $this->result(
                'error',
                'Kredensial belum lengkap: ' . implode(', ', $missing) . '. Isi dulu lalu simpan, baru tes.',
                'Belum dikirim ke server API',
                0
            );
        }

        $url = rtrim((string) $key->api_url, '/') . '/' . $key->key_uuid;
        if ($unitId !== null) {
            $url .= '?unit=' . rawurlencode($unitId);
        }
        $request = "GET {$url}";

        try {
            $response = Http::withHeaders($this->headers($key))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout($timeout)
                ->get($url);
        } catch (ConnectionException $e) {
            $timedOut = (bool) preg_match('/timed out|timeout|cURL error 28/i', $e->getMessage());
            $this->logFailure($key, $timedOut ? 'timeout' : 'koneksi');

            return $this->result('error', $timedOut
                ? "Server API tidak merespons dalam {$timeout} detik."
                : 'Tidak bisa terhubung ke server API. Cek alamat API, atau server tujuan sedang mati.',
                'Tidak ada respons', $latency(), $this->raw($key, $request, null, $e->getMessage()));
        } catch (Throwable $e) {
            $this->logFailure($key, 'error: ' . get_class($e));

            // Exception tak terduga: yang ditampilkan cuma jenisnya, bukan pesannya (bisa memuat data sensitif).
            return $this->result('error', 'Tes gagal dijalankan. Coba lagi sebentar.', 'Kesalahan internal', $latency(),
                $this->raw($key, $request, null, 'Kesalahan internal: ' . get_class($e)));
        }

        $status = $response->status();
        $detail = "HTTP {$status}";
        $rawBody = (string) $response->body();

        if (! $response->successful()) {
            $this->logFailure($key, "http {$status}");

            return $this->result('error', $this->httpErrorMessage($status), $detail, $latency(),
                $this->raw($key, $request, $status, $rawBody));
        }

        $body = $response->json();
        if (! is_array($body)) {
            $this->logFailure($key, 'bukan json');

            return $this->result('error', 'Server API membalas, tapi isinya bukan JSON yang valid.', $detail, $latency(),
                $this->raw($key, $request, $status, $rawBody));
        }

        $hex = $body['data'] ?? null;
        if (! is_string($hex) || $hex === '') {
            $this->logFailure($key, 'tanpa field data');

            return $this->result('error', "Server API membalas, tapi tidak ada field 'data' di responsnya.", $detail, $latency(),
                $this->raw($key, $request, $status, $rawBody));
        }

        $decrypted = self::decrypt($hex, (string) $key->salt_key);
        if ($decrypted === null) {
            $this->logFailure($key, 'dekripsi gagal');

            return $this->result('error', 'Server API membalas, tapi datanya gagal dibuka. Salt key kemungkinan tidak cocok.', $detail, $latency(),
                $this->raw($key, $request, $status, $rawBody));
        }

        // Respons sukses: yang ditampilkan isi SETELAH didekripsi (yang dibaca script sync).
        $decryptedText = (string) json_encode($decrypted, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $raw = $this->raw($key, $request, $status, $decryptedText);

        $items = self::normalizeItems(self::unwrapItems($decrypted));
        $count = count($items);

        $missingFields = $count > 0 ? $this->missingFields($items) : [];
        if ($missingFields !== []) {
            $this->logFailure($key, 'field kurang');

            return $this->result(
                'warning',
                'Terhubung dan data terbaca, tapi formatnya belum sesuai. Field yang tidak ada: ' . implode(', ', $missingFields) . '.',
                "{$detail} · {$count} data",
                $latency(),
                $raw
            );
        }

        return $this->result(
            'success',
            $count > 0
                ? "API aktif. {$count} data pemohon terbaca."
                : 'API aktif, tapi belum ada data pemohon di sana (0 data).',
            "{$detail} · {$count} data",
            $latency(),
            $raw
        );
    }

    /**
     * Header per versi -- sama dengan _build_api_headers() di script Python.
     * v4: Authorization Bearer saja. Selain itu (default v3): header 'auth' + 'apikey'.
     */
    private function headers(ApiKey $key): array
    {
        $bearer = (string) $key->bearer_token;

        if (strtolower(trim((string) $key->version)) === 'v4') {
            return ['Accept' => 'application/json', 'Authorization' => "Bearer {$bearer}"];
        }

        return ['Accept' => 'application/json', 'auth' => "Bearer {$bearer}", 'apikey' => (string) $key->apikey];
    }

    /**
     * Dekripsi response: hex = IV (12 byte) + ciphertext + auth tag (16 byte terakhir),
     * AES-256-GCM, key = SHA-256(salt_key). Skema yang sama dengan decrypt_response() di Python.
     * Return hasil json_decode (array), atau null kalau format/salt key salah.
     */
    public static function decrypt(string $hex, string $saltKey): mixed
    {
        if (strlen($hex) % 2 !== 0 || ! ctype_xdigit($hex)) {
            return null;
        }

        $raw = hex2bin($hex);
        if ($raw === false || strlen($raw) < 12 + 16) {
            return null;
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, -16);
        $ciphertext = substr($raw, 12, -16);
        $key = hash('sha256', $saltKey, true);

        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            return null;
        }

        $data = json_decode($plain, true);

        return json_last_error() === JSON_ERROR_NONE ? ($data ?? []) : null;
    }

    /**
     * Sama dengan _unwrap_data() di Python: kalau dict, buka kunci 'data' berulang
     * (maks 3 level) sampai ketemu list; kalau udah list, langsung dipakai.
     */
    public static function unwrapItems(mixed $value): array
    {
        $depth = 0;
        while (is_array($value) && ! array_is_list($value) && $depth < 3) {
            if (! array_key_exists('data', $value)) {
                break;
            }
            $value = $value['data'];
            $depth++;
        }

        return is_array($value) && array_is_list($value) ? $value : [];
    }

    /**
     * Sama dengan _normalize_items() di Python: item yang berupa JSON string
     * (double-encode) di-parse dulu; yang bukan object di-skip.
     */
    public static function normalizeItems(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            if (is_string($item)) {
                $item = json_decode($item, true);
            }
            if (is_array($item) && ! array_is_list($item)) {
                $normalized[] = $item;
            }
        }

        return $normalized;
    }

    /** Field wajib yang gak ada di item pertama (contoh representatif struktur data). */
    private function missingFields(array $items): array
    {
        $first = $items[0];

        return array_values(array_filter(
            self::REQUIRED_FIELDS,
            fn (string $field) => ! array_key_exists($field, $first)
        ));
    }

    private function httpErrorMessage(int $status): string
    {
        return match (true) {
            in_array($status, [401, 403], true) => "Ditolak server API (HTTP {$status}). Cek bearer token dan API key.",
            $status === 404 => 'Alamat API atau Key UUID tidak ditemukan (HTTP 404).',
            $status === 429 => 'Server API membatasi permintaan (HTTP 429). Coba lagi sebentar.',
            $status >= 500 => "Server API sedang bermasalah (HTTP {$status}).",
            default => "Server API membalas HTTP {$status}.",
        };
    }

    private function result(string $state, string $message, string $detail, int $latencyMs, string $raw = ''): array
    {
        return [
            'ok' => $state !== 'error',
            'state' => $state,
            'message' => $message,
            'detail' => $detail,
            'latency_ms' => $latencyMs,
            'raw' => $raw,
        ];
    }

    /**
     * Susun respons mentah buat ditampilin: alamat yang ditembak, status, lalu isinya (dipotong).
     * Nilai kredensial milik key ini disensor dari teks (jaga-jaga server API nge-echo balik).
     */
    private function raw(ApiKey $key, string $request, ?int $status, string $content): string
    {
        $content = trim($this->scrub($content, $key));
        $truncated = mb_strlen($content) > self::RAW_LIMIT;
        if ($truncated) {
            $content = mb_substr($content, 0, self::RAW_LIMIT);
        }

        return $request . "\n" . ($status !== null ? "HTTP {$status}" : 'Tanpa respons')
            . "\n\n" . ($content !== '' ? $content : '(isi respons kosong)')
            . ($truncated ? "\n\n… (dipotong, hanya " . self::RAW_LIMIT . ' karakter pertama)' : '');
    }

    private function scrub(string $text, ApiKey $key): string
    {
        foreach (['bearer_token', 'apikey', 'salt_key'] as $field) {
            $secret = trim((string) $key->{$field});
            if (strlen($secret) >= 4) {
                $text = str_replace($secret, '••••', $text);
            }
        }

        return $text;
    }

    /** Log tanpa kredensial dan tanpa isi response -- cuma konteks buat debug. */
    private function logFailure(ApiKey $key, string $reason): void
    {
        Log::warning('[ApiConnectionTester] tes gagal', [
            'user_id' => $key->user_id,
            'version' => $key->version,
            'host' => parse_url((string) $key->api_url, PHP_URL_HOST),
            'reason' => $reason,
        ]);
    }
}