<?php

namespace App\Providers\Filament;

use App\Http\Controllers\AdminTicketController;
use App\Http\Controllers\DeveloperSettingController;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admins')
            ->path('admins')
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // Aksi tiket & pengaturan dev (form HTML biasa, bukan Livewire). Dipasang lewat
            // authenticatedRoutes() -> prefix /admins + middleware auth panel yang sama.
            ->authenticatedRoutes(function () {
                Route::prefix('ticket-actions')->name('tickets.')->group(function () {
                    Route::post('{ticket}/reply', [AdminTicketController::class, 'reply'])->name('reply');
                    Route::post('{ticket}/status', [AdminTicketController::class, 'status'])->name('status');
                    Route::get('attachment/{attachment}', [AdminTicketController::class, 'attachment'])->name('attachment');
                    Route::get('attachment/{attachment}/download', [AdminTicketController::class, 'attachmentDownload'])->name('attachment.download');
                });

                Route::post('developer-settings/save', [DeveloperSettingController::class, 'save'])->name('developer-settings.save');
                // Dibatasi 5x/menit: tiap tes mengirim WA sungguhan lewat Fonnte (kuota + spam).
                Route::post('developer-settings/test', [DeveloperSettingController::class, 'test'])
                    ->middleware('throttle:5,1')
                    ->name('developer-settings.test');
            });
    }
}