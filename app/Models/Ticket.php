<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public const STATUS_OPEN = 'terbuka';
    public const STATUS_IN_PROGRESS = 'diproses';
    public const STATUS_WAITING_USER = 'menunggu_user';
    public const STATUS_DONE = 'selesai';

    /**
     * Label status. Nilai di DB tetap kode lama (terbuka/diproses/menunggu_user/selesai)
     * supaya tidak perlu migrasi data; yang berubah cuma label yang dilihat orang.
     *
     * Resolved = final: percakapan dikunci dan tiket tidak bisa dibuka lagi (lihat
     * isResolved() + TicketService). Sengaja tidak ada status "Closed" terpisah -- untuk
     * sistem sederhana, dua status akhir cuma bikin bingung.
     */
    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_WAITING_USER => 'Pending',
        self::STATUS_DONE => 'Resolved',
    ];

    /** Urutan alur yang ditampilkan di indikator "Anda di sini". */
    public const FLOW = [
        self::STATUS_OPEN,
        self::STATUS_IN_PROGRESS,
        self::STATUS_WAITING_USER,
        self::STATUS_DONE,
    ];

    /** Penjelasan status untuk user (dipakai di halaman tiket + legenda status). */
    public const STATUS_HINTS_USER = [
        self::STATUS_OPEN => 'Tiket sudah kami terima dan menunggu giliran dibaca tim.',
        self::STATUS_IN_PROGRESS => 'Tim Exavro sedang menangani tiket ini.',
        self::STATUS_WAITING_USER => 'Tim menunggu balasan Anda. Balas di bawah supaya penanganan bisa dilanjutkan.',
        self::STATUS_DONE => 'Tiket sudah selesai. Percakapan ditutup dan hanya bisa dibaca.',
    ];

    /** Penjelasan status untuk admin. */
    public const STATUS_HINTS_ADMIN = [
        self::STATUS_OPEN => 'Belum ada tindakan. Balas, atau ubah status ke In Progress.',
        self::STATUS_IN_PROGRESS => 'Sedang ditangani tim.',
        self::STATUS_WAITING_USER => 'Menunggu balasan user. Kembali ke Open saat user membalas.',
        self::STATUS_DONE => 'Final: percakapan terkunci dan tiket tidak bisa dibuka kembali.',
    ];

    /** Kelas nada warna (CSS tk-badge--*, tk-step--*) per status. */
    public const STATUS_TONES = [
        self::STATUS_OPEN => 'open',
        self::STATUS_IN_PROGRESS => 'progress',
        self::STATUS_WAITING_USER => 'pending',
        self::STATUS_DONE => 'resolved',
    ];

    public const CATEGORIES = [
        'api' => 'API / Kredensial',
        'url_kustom' => 'Permintaan URL kustom',
        'hapus_integrasi' => 'Permintaan hapus integrasi',
        'tagihan' => 'Tagihan / Paket',
        'bug' => 'Bug',
        'lainnya' => 'Lainnya',
    ];

    public const PRIORITY_LOW = 'rendah';
    public const PRIORITY_NORMAL = 'sedang';
    public const PRIORITY_HIGH = 'tinggi';
    public const PRIORITY_URGENT = 'mendesak';
    public const DEFAULT_PRIORITY = self::PRIORITY_NORMAL;

    /** Urut dari paling rendah ke paling tinggi (urutan ini dipakai buat sorting di admin). */
    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Rendah',
        self::PRIORITY_NORMAL => 'Sedang',
        self::PRIORITY_HIGH => 'Tinggi',
        self::PRIORITY_URGENT => 'Mendesak',
    ];

    /** Penjelasan singkat tiap level, ditampilkan di form buat tiket. */
    public const PRIORITY_HINTS = [
        self::PRIORITY_LOW => 'pertanyaan umum',
        self::PRIORITY_NORMAL => 'ada kendala, tapi layanan masih berjalan',
        self::PRIORITY_HIGH => 'fitur utama terganggu',
        self::PRIORITY_URGENT => 'layanan berhenti total',
    ];

    public const MAX_FILES = 3;
    public const MAX_FILE_KB = 5120; // 5 MB
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    protected $fillable = [
        'user_id',
        'category',
        'subject',
        'status',
        'priority',
        'last_activity_at',
    ];

    protected $casts = [
        'last_activity_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    /** TKT-0012 (dari id, gak disimpan di kolom). */
    public function getNumberAttribute(): string
    {
        return self::formatNumber((int) $this->id);
    }

    public static function formatNumber(int $id): string
    {
        return 'TKT-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? self::PRIORITIES[self::DEFAULT_PRIORITY];
    }

    /** Nada warna badge/indikator (open | progress | pending | resolved). */
    public function getStatusToneAttribute(): string
    {
        return self::STATUS_TONES[$this->status] ?? 'open';
    }

    /** Resolved = final. Tidak ada balasan baru, tidak ada perubahan status. */
    public function isResolved(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    /** Posisi status di alur (0..3); status asing dianggap awal. */
    public function getFlowIndexAttribute(): int
    {
        $index = array_search($this->status, self::FLOW, true);

        return $index === false ? 0 : (int) $index;
    }

    /** User balas -> developer yang perlu lihat lagi, jadi selalu balik ke 'terbuka'. */
    public static function statusAfterUserReply(string $current): string
    {
        return self::STATUS_OPEN;
    }

    /**
     * Admin balas -> default 'menunggu_user'. Kalau admin milih status sendiri di form
     * (dan valid), pakai itu.
     */
    public static function statusAfterAdminReply(string $current, ?string $chosen): string
    {
        if ($chosen !== null && $chosen !== '' && array_key_exists($chosen, self::STATUSES)) {
            return $chosen;
        }

        return self::STATUS_WAITING_USER;
    }

    /** Aturan validasi lampiran -- dipakai bareng oleh form user dan form admin. */
    public static function attachmentRules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'attachments.*' => [
                'file',
                'max:' . self::MAX_FILE_KB,
                'mimes:' . implode(',', self::ALLOWED_EXTENSIONS),
            ],
        ];
    }

    public static function attachmentMessages(): array
    {
        return [
            'attachments.max' => 'Maksimal ' . self::MAX_FILES . ' file per pesan.',
            'attachments.*.max' => 'Ukuran tiap file maksimal ' . (self::MAX_FILE_KB / 1024) . ' MB.',
            'attachments.*.mimes' => 'Format file harus JPG, PNG, WEBP, atau PDF.',
            'attachments.*.file' => 'Lampiran tidak valid.',
            'attachments.*.uploaded' => 'File gagal diunggah. Pastikan ukurannya maksimal ' . (self::MAX_FILE_KB / 1024) . ' MB.',
        ];
    }
}