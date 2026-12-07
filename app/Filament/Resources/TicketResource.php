<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages;
use App\Models\Ticket;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar + detail tiket user. Detail (ViewTicket) memakai Blade kustom dengan form HTML
 * biasa untuk balas / upload lampiran / ubah status -- bukan komponen form Filament.
 */
class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationGroup = 'Main';
    protected static ?int $navigationSort = 8;
    protected static ?string $navigationIcon = 'heroicon-o-ticket';
    protected static ?string $navigationLabel = 'Tiket';
    protected static ?string $modelLabel = 'Tiket';
    protected static ?string $pluralModelLabel = 'Tiket';

    public static function canCreate(): bool
    {
        return false;
    }

    /** Angka merah = tiket Open, yaitu yang menunggu balasan kita. */
    public static function getNavigationBadge(): ?string
    {
        $count = Ticket::query()->where('status', Ticket::STATUS_OPEN)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_activity_at', 'desc')
            // Tiket baru dari user muncul sendiri tanpa admin harus refresh.
            ->poll('60s')
            ->emptyStateHeading('Belum ada tiket')
            ->emptyStateDescription('Tiket dari user akan muncul di sini.')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('No.')
                    ->formatStateUsing(fn ($state) => Ticket::formatNumber((int) $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (Ticket $record) => $record->user?->email)
                    ->searchable(['name', 'email']),
                Tables\Columns\TextColumn::make('subject')
                    ->label('Judul')
                    ->limit(50)
                    ->tooltip(fn (Ticket $record) => $record->subject)
                    ->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Ticket::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Ticket::PRIORITIES[$state] ?? $state)
                    ->color(fn (string $state): string => self::priorityColor($state))
                    // Urut sesuai tingkat (rendah -> mendesak), bukan abjad.
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

                        return $query->orderByRaw("FIELD(priority, 'rendah', 'sedang', 'tinggi', 'mendesak') {$direction}");
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => self::adminStatusLabel($state))
                    ->color(fn (string $state): string => self::statusColor($state)),
                Tables\Columns\TextColumn::make('last_activity_at')
                    ->label('Aktivitas terakhir')
                    ->since()
                    ->tooltip(fn (Ticket $record) => $record->last_activity_at?->format('d M Y, H:i'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::adminStatusOptions()),
                Tables\Filters\SelectFilter::make('priority')
                    ->label('Prioritas')
                    ->options(Ticket::PRIORITIES),
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(Ticket::CATEGORIES),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Buka'),
            ]);
    }

    /** Label status di tabel / badge admin (sama dengan yang dilihat user). */
    public static function adminStatusLabel(string $status): string
    {
        return Ticket::STATUSES[$status] ?? $status;
    }

    /** Opsi dropdown filter/ubah status; Pending dijelaskan supaya admin tahu artinya. */
    public static function adminStatusOptions(): array
    {
        $options = [];
        foreach (array_keys(Ticket::STATUSES) as $status) {
            $options[$status] = $status === Ticket::STATUS_WAITING_USER
                ? 'Pending (menunggu balasan user)'
                : self::adminStatusLabel($status);
        }

        return $options;
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            Ticket::STATUS_OPEN => 'danger',
            Ticket::STATUS_IN_PROGRESS => 'info',
            Ticket::STATUS_WAITING_USER => 'warning',
            Ticket::STATUS_DONE => 'success',
            default => 'gray',
        };
    }

    public static function priorityColor(string $priority): string
    {
        return match ($priority) {
            Ticket::PRIORITY_URGENT => 'danger',
            Ticket::PRIORITY_HIGH => 'warning',
            Ticket::PRIORITY_NORMAL => 'info',
            default => 'gray',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'view' => Pages\ViewTicket::route('/{record}'),
        ];
    }
}