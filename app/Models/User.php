<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Package;
use App\Models\Pesan;
use Illuminate\Support\Str;
use App\Models\Subscription;
use App\Notifications\ResetPassword;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    public function pegawais()
    {
        return $this->hasMany(Pegawai::class);
    }
    protected $fillable = [
        'name',
        'email',
        'password',
        'pesan_pemohon',
        'pesan_penyerahan',
        'pesan_pegawai',
        'status',
        'email_verified_at',
        'unit_id',
        'active_api_version',
        'notif_pegawai',
        'notif_pemohon',
        'state_machine_pemohon',
        'state_machine_pegawai',
        'menu_intro_text',
        'menu_footer_text',
        'fonnte',
        'subscription_token',
        'subscription_expires_at',
        'active_package_id',
    ];
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function apiKeys()
    {
        return $this->hasMany(ApiKey::class);
    }

    /**
     * Baris api_keys yang lagi aktif dipakai user ini, ditentukan dari
     * kolom users.active_api_version. Switch versi = ganti kolom ini aja,
     * gak perlu utak-atik data credential-nya.
     *
     * SENGAJA method biasa (bukan relasi Eloquent hasOne) -- relasi yang
     * constraint-nya bergantung ke $this->active_api_version TIDAK aman
     * di-eager-load (->with('activeApiKey')): Eloquent nyusun query eager
     * load-nya pake instance User KOSONG, jadi $this->active_api_version
     * selalu null di titik itu, hasilnya query "WHERE version = NULL" yg
     * sama buat semua user, bukan per-user. Cara amannya: eager-load
     * apiKeys() (hasMany biasa, gak ada dynamic constraint) terus filter
     * di PHP dari collection yang udah ke-load.
     */
    public function activeApiKey(): ?ApiKey
    {
        return $this->apiKeys->firstWhere('version', $this->active_api_version);
    }

    /**
     * Akun developer: email-nya ada di config exavro.dev_emails (env EXAVRO_DEV_EMAILS)
     * DAN email-nya sudah terverifikasi (biar gak bisa diakali daftar pakai email itu).
     * Dev bebas isi/ubah alamat API dan hapus integrasi di halaman user.
     */
    public function isDev(): bool
    {
        if (! $this->email_verified_at || ! $this->email) {
            return false;
        }

        return in_array(strtolower($this->email), (array) config('exavro.dev_emails', []), true);
    }

    /**
     * Pastikan baris v3 & v4 ada (alamat standar + kredensial kosong sebagai placeholder).
     * Idempotent, aman dipanggil berkali-kali. Cuma buat user yang emailnya sudah
     * terverifikasi. Kredensial kosong bikin script sync nge-skip user itu
     * ("kredensial belum lengkap") sampai user ngisi sendiri.
     */
    public function ensureDefaultApiKeys(): void
    {
        if (! $this->email_verified_at) {
            return;
        }

        foreach (ApiKey::DEFAULT_URLS as $version => $url) {
            $this->apiKeys()->firstOrCreate(
                ['version' => $version],
                ['api_url' => $url, 'bearer_token' => '', 'apikey' => '', 'key_uuid' => '', 'salt_key' => '']
            );
        }
    }

    public function activePackage()
    {
        return $this->belongsTo(Package::class, 'active_package_id');
    }

    public function pesan()
    {
        return $this->hasMany(Pesan::class);
    }

    /**
     * Apakah masa langganan user masih aktif (belum expired).
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscription_expires_at !== null
            && $this->subscription_expires_at->isFuture();
    }

    /**
     * Tier yang lagi aktif buat user ini, null kalau langganan udah expired
     * atau belum pernah punya active package.
     */
    public function currentTier(): ?Tier
    {
        if (! $this->hasActiveSubscription()) {
            return null;
        }

        return $this->activePackage?->tier;
    }

    /**
     * Cek apakah user (lewat tier aktifnya) punya akses ke suatu fitur.
     */
    public function hasFeature(string $slug): bool
    {
        return $this->currentTier()?->hasFeature($slug) ?? false;
    }

    /**
     * Ambil limit angka fitur bertipe `limit` dari tier aktif user.
     * Null = unlimited ATAU tier-nya emang gak ada (cek hasFeature dulu buat mastiin).
     */
    public function featureLimit(string $slug): ?int
    {
        return $this->currentTier()?->featureLimit($slug);
    }

    /**
     * Daftar action_type yang boleh dipake user ini buat custom menu WA-nya.
     * Base actions (cek_status, riwayat_tahapan, exit) SELALU kebuka buat semua
     * tier -- semua user (termasuk Basic) otomatis punya 3 menu default ini
     * (lihat User::seedDefaultMenuItems()), jadi minimal bisa di-edit isinya.
     * Yang di-gate ke tier atas itu kemampuan NAMBAH/HAPUS slot (lihat
     * middleware 'feature:state_machine' khusus di route create/store/destroy),
     * bukan kemampuan edit base action-nya.
     * Premium actions (pesan_custom, submenu) tetep butuh feature spesifik.
     */
    public function allowedMenuActionTypes(): array
    {
        $allowed = \App\Models\MenuItem::BASE_ACTIONS;

        foreach (\App\Models\MenuItem::PREMIUM_ACTIONS as $actionType => $featureSlug) {
            if ($this->hasFeature($featureSlug)) {
                $allowed[] = $actionType;
            }
        }

        return $allowed;
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPassword($token));
    }
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'timestamp',
        'password' => 'hashed',
        'subscription_expires_at' => 'datetime',
    ];
    protected static function booted()
    {
        static::creating(function ($user) {
            $user->subscription_token = Str::random(20);
            $user->webhook_token = Str::random(32);
        });

        static::created(function ($user) {
            $user->seedDefaultMenuItems();
        });
    }

    /**
     * 3 menu bawaan (cek status, riwayat tahapan, keluar) buat SEMUA user baru,
     * gak peduli tier. Ini yang bikin Basic tetep punya bot yang jalan walau
     * gak bisa custom -- yang di-gate ke tier atas cuma akses EDIT-nya
     * (lihat middleware 'feature:state_machine' di routes/web.php buat /user/menu),
     * bukan ada/gaknya menu itu sendiri.
     */
    public function seedDefaultMenuItems(): void
    {
        if ($this->menuItems()->exists()) {
            return; // udah pernah di-seed, jangan dobel
        }

        \App\Models\MenuItem::insert([
            [
                'user_id' => $this->id,
                'audience' => 'both',
                'parent_id' => null,
                'trigger' => '1',
                'label' => 'Cek Status Permohonan',
                'action_type' => 'cek_status',
                'action_config' => null,
                'sort_order' => 1,
                'is_active' => true,
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $this->id,
                'audience' => 'both',
                'parent_id' => null,
                'trigger' => '2',
                'label' => 'Riwayat Tahapan',
                'action_type' => 'riwayat_tahapan',
                'action_config' => null,
                'sort_order' => 2,
                'is_active' => true,
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $this->id,
                'audience' => 'both',
                'parent_id' => null,
                'trigger' => '3',
                'label' => 'Keluar',
                'action_type' => 'exit',
                'action_config' => null,
                'sort_order' => 3,
                'is_active' => true,
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function menuItems()
    {
        return $this->hasMany(\App\Models\MenuItem::class);
    }

    public function quickReplies()
    {
        return $this->hasMany(\App\Models\QuickReply::class);
    }
}