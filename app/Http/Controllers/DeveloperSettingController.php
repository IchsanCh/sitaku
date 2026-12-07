<?php

namespace App\Http\Controllers;

use App\Filament\Pages\DeveloperSettings;
use App\Models\AppSetting;
use App\Services\DevWhatsappNotifier;
use Illuminate\Http\Request;

/**
 * Simpan pengaturan notifikasi tiket (nomor WA developer + token Fonnte) di tabel
 * app_settings. Token disimpan terenkripsi dan tidak pernah ditampilkan balik.
 */
class DeveloperSettingController extends Controller
{
    public function save(Request $request)
    {
        $data = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && DevWhatsappNotifier::normalizeNumber($value) === null) {
                    $fail('Nomor WA harus berformat 08xxxxxxxxxx atau 628xxxxxxxxxx.');
                }
            }],
            // Token tidak boleh mengandung spasi / baris baru (biasanya salah tempel).
            'fonnte_token' => ['nullable', 'string', 'max:500', 'regex:/^\S+$/'],
            'clear_token' => ['nullable', 'boolean'],
        ], [
            'whatsapp_number.max' => 'Nomor WA terlalu panjang.',
            'fonnte_token.max' => 'Token terlalu panjang.',
            'fonnte_token.regex' => 'Token tidak boleh mengandung spasi atau baris baru. Salin ulang dari dashboard Fonnte.',
        ]);

        // Nomor dikosongkan = notifikasi tiket dimatikan.
        AppSetting::put(
            AppSetting::DEV_WHATSAPP_NUMBER,
            filled($data['whatsapp_number'] ?? null) ? DevWhatsappNotifier::normalizeNumber($data['whatsapp_number']) : null
        );

        if (filled($data['fonnte_token'] ?? null)) {
            // Token baru menang atas "hapus token".
            AppSetting::putSecret(AppSetting::DEV_FONNTE_TOKEN, trim($data['fonnte_token']));
        } elseif ($request->boolean('clear_token')) {
            AppSetting::putSecret(AppSetting::DEV_FONNTE_TOKEN, null);
        }
        // Token kosong & tidak ada centang hapus = nilai lama dipertahankan (token tidak pernah ditampilkan balik).

        return redirect()->to(DeveloperSettings::getUrl())->with('success', 'Pengaturan disimpan.');
    }

    public function test(DevWhatsappNotifier $notifier)
    {
        $result = $notifier->sendTest();

        return redirect()->to(DeveloperSettings::getUrl())->with(
            $result['ok'] ? 'success' : 'error',
            $result['ok'] ? 'WA tes terkirim. Cek HP Anda.' : 'WA tes gagal: ' . $result['reason']
        );
    }
}