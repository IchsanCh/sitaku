{{--
    Pengaturan notifikasi tiket. Form HTML biasa -> DeveloperSettingController.
    Token disimpan terenkripsi dan TIDAK pernah ditampilkan balik.
--}}
<x-filament-panels::page>
    <style>
        .ds-stack { display: grid; gap: 1.25rem; max-width: 40rem; }
        .ds-field { display: grid; gap: .375rem; }
        .ds-label { font-size: .875rem; font-weight: 500; }
        .ds-hint { font-size: .75rem; color: #6b7280; }
        .ds-row { display: flex; flex-wrap: wrap; gap: .75rem; }
        .ds-notice { border-radius: .5rem; padding: .75rem 1rem; font-size: .875rem; border: 1px solid; }
        .ds-notice--ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .ds-notice--err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .ds-notice ul { margin: 0; padding-left: 1.1rem; }
        .dark .ds-hint { color: #9ca3af; }
        .dark .ds-notice--ok { background: #052e22; border-color: #065f46; color: #a7f3d0; }
        .dark .ds-notice--err { background: #3b0d0d; border-color: #7f1d1d; color: #fecaca; }
    </style>

    <div class="ds-stack">
        @if (session('success'))
            <div class="ds-notice ds-notice--ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="ds-notice ds-notice--err" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="ds-notice ds-notice--err" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-filament::section heading="Notifikasi tiket via WhatsApp"
            description="Saat user membuat tiket atau membalas, WhatsApp dikirim ke nomor ini lewat Fonnte.">
            <form method="POST" action="{{ route('filament.admins.developer-settings.save') }}" class="ds-stack" autocomplete="off">
                @csrf

                <div class="ds-field">
                    <label class="ds-label" for="whatsapp_number">Nomor WhatsApp developer</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="whatsapp_number" type="text" name="whatsapp_number" inputmode="tel"
                            placeholder="08xxxxxxxxxx" :value="old('whatsapp_number', $whatsappNumber)" />
                    </x-filament::input.wrapper>
                    <span class="ds-hint">Format 08xx atau 628xx. Kosongkan untuk mematikan notifikasi.</span>
                </div>

                <div class="ds-field">
                    <label class="ds-label" for="fonnte_token">Token Fonnte</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="fonnte_token" type="password" name="fonnte_token"
                            autocomplete="new-password" spellcheck="false" />
                    </x-filament::input.wrapper>
                    <span class="ds-hint">
                        {{ $tokenSet ? 'Token tersimpan (terenkripsi). Kosongkan jika tidak ingin mengubah.' : 'Belum diisi.' }}
                    </span>
                </div>

                <div class="ds-row">
                    <x-filament::button type="submit">Simpan</x-filament::button>
                </div>
            </form>

            <form method="POST" action="{{ route('filament.admins.developer-settings.test') }}" style="margin-top:1.25rem">
                @csrf
                <x-filament::button type="submit" color="gray">Kirim tes WA</x-filament::button>
                <p class="ds-hint" style="margin-top:.5rem">Mengirim satu pesan tes ke nomor di atas memakai pengaturan yang sudah tersimpan.</p>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>