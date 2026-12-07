<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAttachment extends Model
{
    protected $fillable = [
        'ticket_message_id',
        'path',
        'original_name',
        'mime',
        'size',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class, 'ticket_message_id');
    }

    public function isImage(): bool
    {
        return in_array($this->mime, ['image/jpeg', 'image/png', 'image/webp'], true);
    }

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }

    /** "1,2 MB" / "340 KB" */
    public function getHumanSizeAttribute(): string
    {
        $size = (int) $this->size;

        if ($size >= 1024 * 1024) {
            return rtrim(rtrim(number_format($size / 1024 / 1024, 1, ',', '.'), '0'), ',') . ' MB';
        }

        return max(1, (int) round($size / 1024)) . ' KB';
    }
}