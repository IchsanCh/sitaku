<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiKey extends Model
{
    /**
     * Alamat API standar per versi. Aturan mainnya: v3 HARUS lewat SPLP, v4 HARUS
     * lewat SICANTIK -- gak boleh ditukar. User biasa gak bisa ngubah alamat
     * (cuma developer), jadi aturan ini dijaga di server, bukan cuma di form.
     */
    public const DEFAULT_URLS = [
        'v3' => 'https://api-splp.layanan.go.id/api/sicantik/1/interop/',
        'v4' => 'https://sicantik.go.id/api/interop/',
    ];

    /** Versi yang boleh diedit kredensialnya oleh user biasa. */
    public const USER_EDITABLE_VERSIONS = ['v3', 'v4'];

    /** Kolom kredensial + label tampilan. Semuanya wajib terisi biar script sync mau jalan. */
    public const CREDENTIAL_FIELDS = [
        'bearer_token' => 'Bearer token',
        'apikey' => 'API key',
        'key_uuid' => 'Key UUID',
        'salt_key' => 'Salt key',
    ];

    protected $fillable = [
        'user_id',
        'version',
        'api_url',
        'bearer_token',
        'apikey',
        'key_uuid',
        'salt_key',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Label kredensial yang masih kosong. Kosong = baru dibuat otomatis (placeholder). */
    public function missingCredentials(): array
    {
        $missing = [];
        foreach (self::CREDENTIAL_FIELDS as $field => $label) {
            if (trim((string) $this->{$field}) === '') {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function isComplete(): bool
    {
        return $this->missingCredentials() === [];
    }

    /** Alamat baris ini sama dengan alamat standar versinya? (baris lama bisa beda, diatur admin) */
    public function hasStandardUrl(): bool
    {
        $standard = self::DEFAULT_URLS[strtolower((string) $this->version)] ?? null;

        return $standard !== null && rtrim((string) $this->api_url, '/') === rtrim($standard, '/');
    }

    public function isUserEditable(): bool
    {
        return in_array(strtolower((string) $this->version), self::USER_EDITABLE_VERSIONS, true);
    }
}