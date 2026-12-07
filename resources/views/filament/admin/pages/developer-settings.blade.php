{{--
    Pengaturan notifikasi tiket. Form HTML biasa -> DeveloperSettingController.
    Token disimpan terenkripsi dan TIDAK pernah ditampilkan balik.
--}}
<x-filament-panels::page>
    @vite('resources/css/tickets.css')

    <style>
        .ds { display: grid; gap: 1.25rem; max-width: 44rem; }
        .ds-form { display: grid; gap: 1.25rem; }
        .ds-field { display: grid; gap: .375rem; }
        .ds-label { font-size: .875rem; font-weight: 500; }
        .ds-hint { font-size: .8125rem; color: var(--tk-muted); }
        .ds-err { font-size: .8125rem; color: #b91c1c; }
        .dark .ds-err { color: #fca5a5; }
        .ds-linkbtn { justify-self: start; padding: .5rem 0; background: none; border: 0; font: inherit; font-size: .8125rem; text-decoration: underline; text-underline-offset: 2px; color: var(--tk-muted); cursor: pointer; }
        .ds-linkbtn:hover { color: var(--tk-ink); }
        .ds-check { display: flex; gap: .625rem; align-items: center; font-size: .875rem; min-height: 2.75rem; }
        .ds-checklist { display: grid; gap: .5rem; margin: 1rem 0 0; padding: 0; list-style: none; font-size: .875rem; }
        .ds-checklist li { display: flex; gap: .625rem; align-items: center; }
        .ds-dot { flex: none; width: .625rem; height: .625rem; border-radius: 50%; background: var(--tk-line); }
        .ds-dot.is-ok { background: var(--tk-c-resolved); }
        .ds-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
        .ds-dirty { font-size: .8125rem; color: var(--tk-c-pending); font-weight: 600; }
        .ds-notice { border-radius: .5rem; padding: .75rem 1rem; font-size: .875rem; border: 1px solid; }
        .ds-notice--ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .ds-notice--err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .dark .ds-notice--ok { background: #052e22; border-color: #065f46; color: #a7f3d0; }
        .dark .ds-notice--err { background: #3b0d0d; border-color: #7f1d1d; color: #fecaca; }
        .ds-steps { margin: .5rem 0 0; padding-left: 1.1rem; font-size: .875rem; line-height: 1.6; color: var(--tk-muted); }
    </style>

    <div class="tk-scope ds">
        @if (session('success'))
            <div class="ds-notice ds-notice--ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="ds-notice ds-notice--err" role="alert">{{ session('error') }}</div>
        @endif

        {{-- 1. Status: aktif atau belum, dan apa yang kurang --}}
        <x-filament::section heading="Status notifikasi"
            description="Kirim WhatsApp ke developer saat user membuat tiket baru atau membalas tiket.">
            <span class="tk-badge {{ $active ? 'tk-badge--resolved' : 'tk-badge--pending' }}">
                {{ $active ? 'Aktif' : 'Belum aktif' }}
            </span>

            <ul class="ds-checklist">
                <li>
                    <span class="ds-dot {{ $whatsappNumber ? 'is-ok' : '' }}" aria-hidden="true"></span>
                    <span>
                        Nomor WhatsApp tujuan:
                        <strong>{{ $numberMasked ?? 'belum diisi' }}</strong>
                        <span class="tk-sr">{{ $whatsappNumber ? '(sudah diisi)' : '(belum diisi)' }}</span>
                    </span>
                </li>
                <li>
                    <span class="ds-dot {{ $tokenSet ? 'is-ok' : '' }}" aria-hidden="true"></span>
                    <span>
                        Token Fonnte:
                        <strong>{{ $tokenSet ? 'tersimpan (terenkripsi)' : 'belum diisi' }}</strong>
                    </span>
                </li>
            </ul>

            @unless ($active)
                <p class="ds-hint" style="margin-top:.75rem">Isi nomor dan token di bawah, lalu simpan. Notifikasi tidak terkirim selama salah satunya kosong.</p>
            @endunless
        </x-filament::section>

        {{-- 2. Pengaturan --}}
        <x-filament::section heading="Pengaturan">
            <form method="POST" action="{{ route('filament.admins.developer-settings.save') }}" class="ds-form" autocomplete="off" id="ds-form">
                @csrf

                <div class="ds-field">
                    <label class="ds-label" for="whatsapp_number">Nomor WhatsApp developer</label>
                    <x-filament::input.wrapper :valid="! $errors->has('whatsapp_number')">
                        <x-filament::input id="whatsapp_number" type="text" name="whatsapp_number" inputmode="tel"
                            placeholder="08xxxxxxxxxx" :value="old('whatsapp_number', $whatsappNumber)"
                            aria-describedby="whatsapp_number-hint" />
                    </x-filament::input.wrapper>
                    @error('whatsapp_number')
                        <span class="ds-err" role="alert">{{ $message }}</span>
                    @enderror
                    <span id="whatsapp_number-hint" class="ds-hint">Format 08xx atau 628xx. Kosongkan untuk mematikan notifikasi.</span>
                </div>

                <div class="ds-field">
                    <label class="ds-label" for="fonnte_token">Token Fonnte</label>
                    <x-filament::input.wrapper :valid="! $errors->has('fonnte_token')">
                        <x-filament::input id="fonnte_token" type="password" name="fonnte_token"
                            autocomplete="new-password" spellcheck="false"
                            :placeholder="$tokenSet ? '•••••••• (tersimpan)' : ''"
                            aria-describedby="fonnte_token-hint" />
                    </x-filament::input.wrapper>
                    @error('fonnte_token')
                        <span class="ds-err" role="alert">{{ $message }}</span>
                    @enderror
                    <button type="button" class="ds-linkbtn" id="ds-reveal" aria-controls="fonnte_token" aria-pressed="false">Tampilkan token yang diketik</button>
                    <span id="fonnte_token-hint" class="ds-hint">
                        @if ($tokenSet)
                            Kosongkan jika tidak ingin mengubah token. Token lama tidak pernah ditampilkan kembali.
                        @else
                            Salin dari dashboard Fonnte (menu Device, lalu token perangkat).
                        @endif
                    </span>

                    @if ($tokenSet)
                        <label class="ds-check">
                            <input type="checkbox" name="clear_token" value="1" id="clear_token">
                            Hapus token tersimpan (notifikasi berhenti sampai token baru diisi)
                        </label>
                    @endif
                </div>

                <div class="ds-actions">
                    <x-filament::button type="submit">Simpan pengaturan</x-filament::button>
                    <span class="ds-dirty" id="ds-dirty" hidden>Ada perubahan yang belum disimpan.</span>
                </div>
            </form>
        </x-filament::section>

        {{-- 3. Tes --}}
        <x-filament::section heading="Tes kirim"
            description="Mengirim satu pesan WhatsApp ke nomor yang sudah tersimpan, memakai token yang sudah tersimpan.">
            <form method="POST" action="{{ route('filament.admins.developer-settings.test') }}" class="ds-form" id="ds-test">
                @csrf
                <div class="ds-actions">
                    <x-filament::button type="submit" color="gray" id="ds-test-btn" :disabled="! $active">Kirim tes WA</x-filament::button>
                    <span class="ds-hint" id="ds-test-hint">
                        @if (! $active)
                            Lengkapi dan simpan nomor serta token dulu.
                        @else
                            Maksimal 5 tes per menit.
                        @endif
                    </span>
                </div>
            </form>
            <ol class="ds-steps">
                <li>Pesan tes tidak masuk? Cek token masih berlaku dan perangkat Fonnte dalam keadaan tersambung.</li>
                <li>Nomor harus nomor WhatsApp aktif yang boleh menerima pesan dari perangkat Fonnte Anda.</li>
            </ol>
        </x-filament::section>
    </div>

    <script>
        (function () {
            var form = document.getElementById('ds-form');
            var number = document.getElementById('whatsapp_number');
            var token = document.getElementById('fonnte_token');
            var clear = document.getElementById('clear_token');
            var dirty = document.getElementById('ds-dirty');
            var reveal = document.getElementById('ds-reveal');
            var testBtn = document.getElementById('ds-test-btn');
            var testHint = document.getElementById('ds-test-hint');
            var initial = number ? number.value : '';
            var testWasDisabled = testBtn ? testBtn.disabled : true;
            var testIdleHint = testHint ? testHint.textContent : '';

            // Tes memakai pengaturan yang TERSIMPAN, jadi saat form diubah tombol tes dimatikan.
            function sync() {
                var changed = (number && number.value !== initial)
                    || (token && token.value !== '')
                    || (clear && clear.checked);
                if (dirty) dirty.hidden = !changed;
                if (testBtn && !testWasDisabled) {
                    testBtn.disabled = changed;
                    if (testHint) testHint.textContent = changed ? 'Simpan perubahan dulu, tes memakai pengaturan yang tersimpan.' : testIdleHint;
                }
                // Token baru dan "hapus token" saling bertentangan: token baru menang.
                if (clear && token && token.value !== '') clear.checked = false;
            }

            [number, token, clear].forEach(function (el) { if (el) el.addEventListener('input', sync); });
            if (clear) clear.addEventListener('change', sync);

            if (reveal && token) {
                reveal.addEventListener('click', function () {
                    var show = token.type === 'password';
                    token.type = show ? 'text' : 'password';
                    reveal.textContent = show ? 'Sembunyikan token' : 'Tampilkan token yang diketik';
                    reveal.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            }

            // Cegah kirim dobel pada simpan & tes.
            [form, document.getElementById('ds-test')].forEach(function (f) {
                if (!f) return;
                f.addEventListener('submit', function (e) {
                    if (f.dataset.sending === '1') { e.preventDefault(); return; }
                    f.dataset.sending = '1';
                });
            });

            if (clear) {
                form.addEventListener('submit', function (e) {
                    if (clear.checked && !window.confirm('Hapus token Fonnte? Notifikasi tiket berhenti sampai token baru diisi.')) {
                        e.preventDefault();
                        form.dataset.sending = '0';
                    }
                });
            }
        })();
    </script>
</x-filament-panels::page>