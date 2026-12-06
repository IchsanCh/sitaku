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
            'fonnte_token' => ['nullable', 'string', 'max:500'],
        ]);

        // Nomor dikosongkan = notifikasi tiket dimatikan.
        AppSetting::put(
            AppSetting::DEV_WHATSAPP_NUMBER,
            filled($data['whatsapp_number'] ?? null) ? DevWhatsappNotifier::normalizeNumber($data['whatsapp_number']) : null
        );

        // Token kosong = nilai lama dipertahankan (token gak pernah ditampilkan balik).
        if (filled($data['fonnte_token'] ?? null)) {
            AppSetting::putSecret(AppSetting::DEV_FONNTE_TOKEN, trim($data['fonnte_token']));
        }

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