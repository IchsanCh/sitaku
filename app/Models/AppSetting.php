<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Pengaturan key-value yang diubah dari panel admin (tanpa SSH/edit .env).
 * Nilai rahasia (token) lewat putSecret()/getSecret() -> disimpan terenkripsi (APP_KEY).
 */
class AppSetting extends Model
{
    public const DEV_WHATSAPP_NUMBER = 'dev_whatsapp_number';
    public const DEV_FONNTE_TOKEN = 'dev_fonnte_token';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null || $value === '' ? $default : $value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function getSecret(string $key): ?string
    {
        $stored = static::get($key);
        if ($stored === null) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            // APP_KEY berubah / data rusak -> anggap belum diisi, admin tinggal isi ulang.
            return null;
        }
    }

    public static function putSecret(string $key, ?string $plain): void
    {
        static::put($key, ($plain === null || $plain === '') ? null : Crypt::encryptString($plain));
    }
}