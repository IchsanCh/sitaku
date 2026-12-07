<?php

namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use App\Models\Ticket;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    /** Aktif (belum Resolved) | Resolved | Semua. Tiga tab muat di layar HP tanpa geser. */
    public function getTabs(): array
    {
        return [
            'aktif' => Tab::make('Aktif')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', Ticket::STATUS_DONE))
                ->badge(Ticket::query()->where('status', '!=', Ticket::STATUS_DONE)->count()),
            'resolved' => Tab::make('Resolved')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Ticket::STATUS_DONE)),
            'semua' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }
}