<?php

namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    // Tampilan kustom: percakapan + form HTML biasa (balas, lampiran, status).
    protected static string $view = 'filament.admin.tickets.view-ticket';

    public function mount(int | string $record): void
    {
        parent::mount($record);

        $this->record->loadMissing(['user', 'messages.attachments']);
    }

    public function getTitle(): string | Htmlable
    {
        return $this->record->number . ' · ' . $this->record->subject;
    }
}