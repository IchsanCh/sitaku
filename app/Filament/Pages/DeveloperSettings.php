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
        $number = AppSetting::get(AppSetting::DEV_WHATSAPP_NUMBER);
        $tokenSet = AppSetting::getSecret(AppSetting::DEV_FONNTE_TOKEN) !== null;

        return [
            'whatsappNumber' => $number,
            // Nomor ditampilkan disamarkan di ringkasan status (4 digit awal + 3 digit akhir).
            'numberMasked' => self::maskNumber($number),
            'tokenSet' => $tokenSet,
            'active' => $number !== null && $tokenSet,
        ];
    }

    public static function maskNumber(?string $number): ?string
    {
        if ($number === null || mb_strlen($number) < 8) {
            return $number;
        }

        return mb_substr($number, 0, 4) . str_repeat('•', mb_strlen($number) - 7) . mb_substr($number, -3);
    }
}