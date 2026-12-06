<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use Filament\Pages\Page;

/**
 * Pengaturan notifikasi tiket: nomor WA developer + token Fonnte.
 * Form-nya HTML biasa yang post ke DeveloperSettingController (bukan form Livewire).
 */
class DeveloperSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Main';
    protected static ?int $navigationSort = 9;
    protected static ?string $navigationLabel = 'Pengaturan Developer';
    protected static ?string $title = 'Pengaturan Developer';
    protected static ?string $slug = 'developer-settings';

    protected static string $view = 'filament.admin.pages.developer-settings';

    protected function getViewData(): array
    {
        return [
            'whatsappNumber' => AppSetting::get(AppSetting::DEV_WHATSAPP_NUMBER),
            'tokenSet' => AppSetting::getSecret(AppSetting::DEV_FONNTE_TOKEN) !== null,
        ];
    }
}