<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use App\Models\User;
use App\Services\ApiConnectionTester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Halaman Integrasi API (sisi user).
 *
 * - User biasa: ganti versi aktif (v3/v4) dan edit KREDENSIAL v3/v4 miliknya sendiri.
 *   Alamat API tetap (v3 = SPLP, v4 = SICANTIK), gak bisa tambah, gak bisa hapus.
 * - Developer (User::isDev()): alamat API bebas diisi dan boleh hapus integrasi.
 * - Kredensial yang salah = sync gagal; itu tanggung jawab yang ngedit (ada warning di
 *   halaman). Script sync cuma nge-skip user itu, data pemohon gak ikut rusak.
 *
 * Baris v3 & v4 untuk user baru dibikin otomatis pas verifikasi email (HomeController::verifyOtp).
 * User lama sudah dibikinin manual, jadi halaman ini TIDAK bikin baris apa pun.
 *
 * Nilai kredensial TIDAK pernah dikirim balik ke view -- cuma status "sudah diisi / belum".
 */
class IntegrasiApiController extends Controller
{
    /** Petunjuk isi per field. Bearer token & API key: tempel nilainya saja, tanpa kata depan. */
    private const FIELD_HELP = [
        'bearer_token' => 'Tempel tokennya saja, tanpa kata “Bearer”. Exavro menambahkan kata itu sendiri.',
        'apikey' => 'Tempel API key langsung, tanpa tambahan kata di depannya (bukan “apikey: …”).',
        'key_uuid' => 'Format UUID, contoh 9f3a1c7e-1b2d-4c3e-8a9b-0c1d2e3f4a5b.',
        'salt_key' => 'Salin apa adanya dari penyedia API.',
    ];

    private const FIELD_PLACEHOLDERS = [
        'bearer_token' => 'eyJhbGciOiJIUzI1NiIs…',
        'apikey' => 'a1b2c3d4e5f6…',
        'key_uuid' => '9f3a1c7e-1b2d-4c3e-8a9b-0c1d2e3f4a5b',
        'salt_key' => '',
    ];

    public function index()
    {
        /** @var User $user */
        $user = Auth::guard('user')->user();

        $isDev = $user->isDev();

        $keys = $user->apiKeys()->orderBy('version')->get();

        $versions = $keys->map(function (ApiKey $key) use ($user, $isDev) {
            $url = (string) $key->api_url;

            return [
                'version' => $key->version,
                'is_active' => $key->version === $user->active_api_version,
                'host' => parse_url($url, PHP_URL_HOST) ?: $url,
                'api_url' => $url,
                'standard_url' => $key->hasStandardUrl(),
                'editable' => $isDev || $key->isUserEditable(),
                'complete' => $key->isComplete(),
                'missing' => $key->missingCredentials(),
                'fields' => $this->fieldsFor($key),
            ];
        })->values()->all();

        $active = collect($versions)->firstWhere('is_active', true);

        return view('user.integrasi', [
            'user' => $user,
            'isDev' => $isDev,
            'versions' => $versions,
            'activeVersion' => $user->active_api_version,
            // Versi aktif gak punya baris sama sekali -> sync user ini dilewati script.
            'activeMissing' => $active === null,
            // Baris ada tapi kredensial belum lengkap -> script juga nge-skip.
            'activeIncomplete' => $active !== null && ! $active['complete'],
            'activeMissingFields' => $active['missing'] ?? [],
            'activeHost' => $active['host'] ?? null,
            'canTest' => (bool) config('exavro.api_test_enabled'),
            // Link buat bikin tiket; null selama sistem tiket belum ada.
            'ticketUrl' => Route::has('tiket.create') ? route('tiket.create') : null,
        ]);
    }

    /** Ganti versi API yang aktif. */
    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::guard('user')->user();

        // Versi yang dipilih HARUS salah satu baris milik user ini.
        $validated = $request->validate([
            'version' => [
                'required',
                'string',
                'max:255',
                Rule::exists('api_keys', 'version')->where('user_id', $user->id),
            ],
        ], [
            'version.exists' => 'Versi itu belum terpasang di akun Anda.',
            'version.required' => 'Pilih versi API yang ingin dipakai.',
        ]);

        $version = $validated['version'];

        if ($user->active_api_version === $version) {
            return $this->backToVersion($version)->with('info', "Versi {$version} sudah aktif.");
        }

        $user->update(['active_api_version' => $version]);

        return $this->backToVersion($version)->with('success', "Versi API sekarang {$version}.");
    }

    /**
     * Simpan kredensial satu versi. Field yang dikosongin = gak diubah (nilai lama gak
     * pernah ditampilin lagi di form). Alamat API cuma diterima dari developer.
     */
    public function updateCredentials(Request $request, string $version)
    {
        /** @var User $user */
        $user = Auth::guard('user')->user();

        $key = $this->findKey($user, $version);
        abort_unless($user->isDev() || $key->isUserEditable(), 403);

        // Aplikasi menambahkan "Bearer " sendiri saat memanggil API, jadi kata itu (dan awalan
        // "apikey:" pada API key) dibuang di sini supaya tidak jadi "Bearer Bearer xxx".
        $stripped = [];
        foreach (['bearer_token', 'apikey'] as $field) {
            $raw = $request->input($field);
            if (is_string($raw)) {
                $clean = $this->normalizeCredential($field, $raw);
                if ($clean !== trim($raw)) {
                    $stripped[] = $field;
                }
                $request->merge([$field => $clean]);
            }
        }

        $rules = [
            'bearer_token' => ['nullable', 'string', 'max:5000', 'regex:/^\S+$/'],
            'apikey' => ['nullable', 'string', 'max:5000', 'regex:/^\S+$/'],
            'key_uuid' => ['nullable', 'uuid'],
            'salt_key' => ['nullable', 'string', 'max:5000'],
        ];
        if ($user->isDev()) {
            $rules['api_url'] = ['nullable', 'url', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'bearer_token.regex' => 'Bearer token tidak boleh mengandung spasi. Tempel tokennya saja.',
            'apikey.regex' => 'API key tidak boleh mengandung spasi. Tempel API key-nya saja.',
            'key_uuid.uuid' => 'Key UUID harus berformat UUID, contoh: 9f3a1c7e-1b2d-4c3e-8a9b-0c1d2e3f4a5b.',
            'api_url.url' => 'Alamat API harus berupa URL yang valid (diawali https://).',
        ]);

        // Hanya field yang diisi. Alamat API milik non-dev gak pernah masuk $rules, jadi
        // apa pun yang dikirim lewat form (misal diakali) otomatis dibuang.
        $data = array_filter($validated, fn ($v) => $v !== null && $v !== '');

        $key->fill($data);

        if (! $key->isDirty()) {
            return $this->backToVersion($key->version)->with('info', "Tidak ada perubahan di {$key->version}.");
        }

        $key->save();

        $message = "Kredensial {$key->version} disimpan. Pakai Tes koneksi untuk memastikan datanya benar.";
        if ($stripped !== []) {
            $message .= ' Kata di depan token/API key (seperti “Bearer”) dihapus otomatis.';
        }

        return $this->backToVersion($key->version)->with('success', $message);
    }

    /** Hapus integrasi -- khusus developer. User biasa harus lewat tiket. */
    public function destroy(string $version)
    {
        /** @var User $user */
        $user = Auth::guard('user')->user();

        abort_unless($user->isDev(), 403);

        $key = $this->findKey($user, $version);
        $label = $key->version;
        $key->delete();

        return redirect()->route('integrasi.user')->with('success', "Integrasi {$label} dihapus.");
    }

    /**
     * Tes koneksi: nembak API eksternal pakai kredensial versi yang dipilih (aktif atau
     * nggak). Balikannya ringkasan + respons mentah dari server API.
     */
    public function test(string $version, ApiConnectionTester $tester)
    {
        abort_unless(config('exavro.api_test_enabled'), 404);

        /** @var User $user */
        $user = Auth::guard('user')->user();

        $key = $user->apiKeys()->where('version', $version)->first();

        if (! $key) {
            return response()->json([
                'ok' => false,
                'state' => 'error',
                'message' => 'Versi itu belum terpasang di akun Anda.',
                'detail' => '',
                'latency_ms' => 0,
                'raw' => '',
            ], 404);
        }

        return response()->json($tester->test($key, $user->unit_id));
    }

    /** Balik ke halaman integrasi dengan tab versi yang sama terbuka (lewat #fragment). */
    private function backToVersion(string $version)
    {
        return redirect()->to(route('integrasi.user') . '#' . rawurlencode($version));
    }

    /**
     * Rapikan kredensial yang ditempel user: buang spasi/kutip pinggir, kata "Bearer" di depan
     * token, dan awalan "apikey:" / "X-API-KEY:" di depan API key. Nilai lain dibiarkan apa adanya.
     */
    private function normalizeCredential(string $field, string $value): string
    {
        $value = trim($value, " \t\n\r\"'");

        if ($field === 'bearer_token') {
            $value = preg_replace('/^bearer\s+/i', '', $value) ?? $value;
        } elseif ($field === 'apikey') {
            $value = preg_replace('/^(?:x-api-key|api[-_ ]?key)(?:\s*[:=]\s*|\s+)/i', '', $value) ?? $value;
        }

        return trim($value, " \t\n\r\"'");
    }

    private function findKey(User $user, string $version): ApiKey
    {
        return $user->apiKeys()->where('version', $version)->firstOrFail();
    }

    /**
     * Daftar field kredensial buat form. Cuma status "sudah diisi" (dan UUID yang disamarkan)
     * -- nilai asli gak pernah dikirim ke view.
     */
    private function fieldsFor(ApiKey $key): array
    {
        $fields = [];

        foreach (ApiKey::CREDENTIAL_FIELDS as $name => $label) {
            $value = trim((string) $key->{$name});
            $set = $value !== '';

            $fields[] = [
                'name' => $name,
                'label' => $label,
                // UUID bukan password tapi tetap dianggap sensitif: tampil samar, input kosong.
                'type' => $name === 'key_uuid' ? 'text' : 'password',
                'set' => $set,
                'status' => $set ? 'Tersimpan' : 'Belum diisi',
                'saved_hint' => $name === 'key_uuid' && $set ? Str::substr($value, 0, 8) . '…' : null,
                'placeholder' => self::FIELD_PLACEHOLDERS[$name] ?? '',
                'help' => self::FIELD_HELP[$name] ?? '',
                'note' => ($name === 'apikey' && strtolower((string) $key->version) === 'v4')
                    ? 'Pada v4 nilai ini tidak dikirim ke server, tetapi tetap harus diisi.'
                    : null,
            ];
        }

        return $fields;
    }
}