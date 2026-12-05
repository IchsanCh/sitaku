<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UserTokenDataController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->get('authenticated_user');

        $formattedDate = $user->subscription_expires_at
            ? $user->subscription_expires_at->locale('id')->translatedFormat('d F Y H:i')
            : null;

        $pegawais = $user->pegawais()->get(['id', 'nama', 'no_hp', 'posisi']);

        // Paket langganan + tier-nya (cuma nama/slug, gak ada harga atau detail internal).
        $package = $user->activePackage()->with('tier:id,name,slug')->first();

        // Cuma info "base" API yang lagi aktif (versi + alamat + udah lengkap/belum).
        // Kredensial (bearer_token, apikey, key_uuid, salt_key) SENGAJA gak ikut
        // dikirim biar kalau token Exavro bocor, kunci Avera/SICANTIK tetap aman.
        $apiKey = $user->activeApiKey();

        // Template pesan disimpan dengan literal "\\n"; diubah jadi newline asli.
        $fixNewline = fn ($text) => $text === null ? null : str_replace('\\n', "\n", $text);

        return response()->json([
            'status' => 'success',
            'message' => 'Data user berhasil diambil.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'unit_id' => $user->unit_id,
                'status' => $user->status,
                'subscription_expires_at' => $formattedDate,
                'subscription' => [
                    'name' => $package?->name,
                    'tier' => $package?->tier?->name,
                    'tier_slug' => $package?->tier?->slug,
                    'is_active' => $user->hasActiveSubscription(),
                ],
                'api_version' => $apiKey?->version ?? $user->active_api_version,
                'api_url' => $apiKey?->api_url,
                'api_configured' => $apiKey?->isComplete() ?? false,
                'notif' => [
                    'pegawai' => $user->notif_pegawai,
                    'pemohon' => $user->notif_pemohon,
                ],
                'pesan' => [
                    'pemohon' => $fixNewline($user->pesan_pemohon),
                    'penyerahan' => $fixNewline($user->pesan_penyerahan),
                    'pegawai' => $fixNewline($user->pesan_pegawai),
                ],
                'state_machine' => [
                    'pemohon' => $user->state_machine_pemohon,
                    'pegawai' => $user->state_machine_pegawai,
                ],
                'menu' => [
                    'intro' => $user->menu_intro_text,
                    'footer' => $user->menu_footer_text,
                ],
                'pegawais' => $pegawais,
            ],
        ]);
    }
}