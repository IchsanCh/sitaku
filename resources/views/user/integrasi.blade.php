@extends('user.layout2')

@section('title', 'Integrasi API')
@section('meta_description', 'Kelola kredensial API v3 dan v4 yang dipakai Exavro untuk mengambil data pemohon.')
@section('og_description', 'Kelola kredensial API Exavro: pilih versi aktif, ubah kredensial, dan tes koneksi.')

@section('content')
    @php
        $hasVersions = count($versions) > 0;
        $bannerState = $activeMissing || $activeIncomplete ? 'warn' : 'ok';
    @endphp

    <div class="min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
                <h1 class="font-display text-3xl font-bold text-base-content">Integrasi API</h1>
                <p class="mt-1 text-base-content/70">Hubungkan Exavro ke API tempat data pemohon diambil.</p>
            </div>
        </div>

        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-4">

            {{-- Ringkasan: apakah integrasi siap jalan --}}
            @if ($hasVersions)
                <div role="status"
                    class="flex gap-3 rounded-xl border px-4 py-3 text-sm {{ $bannerState === 'warn' ? 'border-warning/60 bg-warning/10' : 'border-success/50 bg-success/10' }}">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-base-content/80" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        @if ($bannerState === 'warn')
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.008v.008H12v-.008Z" />
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        @endif
                    </svg>
                    <p class="text-base-content">
                        @if ($activeMissing)
                            <strong class="font-semibold">Versi aktif ({{ $activeVersion }}) belum terpasang.</strong>
                            Data pemohon belum diambil. Pilih versi lain di bawah.
                        @elseif ($activeIncomplete)
                            <strong class="font-semibold">Kredensial {{ $activeVersion }} belum lengkap.</strong>
                            Data pemohon belum diambil. Yang masih kosong: {{ implode(', ', $activeMissingFields) }}.
                        @else
                            <strong class="font-semibold">Versi aktif: {{ $activeVersion }}.</strong>
                            Kredensial lengkap. Data pemohon diambil lewat {{ $activeHost }}.
                        @endif
                    </p>
                </div>
            @endif

            <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="versi-title">
                <div class="px-4 sm:px-6 pt-5 pb-4">
                    <h2 id="versi-title" class="text-xl font-semibold text-base-content">Versi API</h2>
                    <p class="mt-1 text-sm text-base-content/70">
                        Pilih versi untuk mengisi kredensialnya. Hanya satu versi yang aktif dalam satu waktu.
                    </p>

                    @if ($hasVersions)
                        {{-- Tab versi. Tampil hanya kalau JS jalan; tanpa JS semua panel tampil berurutan. --}}
                        <div role="tablist" aria-label="Versi API" id="versi-tabs"
                            class="mt-4 hidden gap-2 [grid-template-columns:repeat(auto-fit,minmax(8.5rem,1fr))]">
                            @foreach ($versions as $v)
                                <button type="button" role="tab" id="tab-{{ $v['version'] }}"
                                    aria-controls="panel-{{ $v['version'] }}" aria-selected="false" tabindex="-1"
                                    data-version="{{ $v['version'] }}"
                                    class="min-h-14 rounded-lg border border-base-300 bg-base-100 px-3 py-2 text-left transition-colors hover:bg-base-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary aria-selected:border-primary aria-selected:bg-primary/10 motion-reduce:transition-none">
                                    <span class="block font-semibold text-base-content">{{ $v['version'] }}</span>
                                    <span class="block text-xs text-base-content/70">
                                        @if ($v['is_active'])
                                            Aktif{{ $v['complete'] ? '' : ' · belum lengkap' }}
                                        @else
                                            {{ $v['complete'] ? 'Siap dipakai' : 'Belum lengkap' }}
                                        @endif
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @forelse ($versions as $v)
                    @php
                        $ver = $v['version'];
                        $formFailed = old('tab') === $ver;
                    @endphp
                    <div role="tabpanel" id="panel-{{ $ver }}" aria-labelledby="tab-{{ $ver }}" tabindex="0"
                        data-tab-panel data-version="{{ $ver }}"
                        class="border-t border-base-300 px-4 sm:px-6 py-5 space-y-6 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary">

                        {{-- Kepala panel: versi, status, alamat, aksi aktifkan --}}
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-semibold text-base-content">Versi {{ $ver }}</h3>
                                    @if ($v['is_active'])
                                        <span class="badge badge-primary">Aktif</span>
                                    @endif
                                </div>
                                <p class="mt-1 break-all font-mono text-xs text-base-content/70" title="{{ $v['api_url'] }}">{{ $v['host'] }}</p>
                            </div>

                            @unless ($v['is_active'])
                                <form method="POST" action="{{ route('integrasi.versi') }}" class="js-confirm-submit"
                                    data-confirm-message="Jadikan {{ $ver }} versi aktif? Data pemohon akan diambil lewat versi ini.">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="version" value="{{ $ver }}">
                                    <button type="submit" class="btn btn-outline min-h-11">Jadikan versi aktif</button>
                                </form>
                            @endunless
                        </div>

                        @unless ($v['editable'])
                            <p class="rounded-lg border border-base-300 bg-base-200 px-4 py-3 text-sm text-base-content/80">
                                Integrasi ini diatur oleh admin dan tidak bisa diubah dari sini.
                            </p>
                        @endunless

                        {{-- Form kredensial --}}
                        <form method="POST" action="{{ route('integrasi.kredensial', $ver) }}" autocomplete="off" class="space-y-5" data-cred-form>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tab" value="{{ $ver }}">

                            <h4 class="text-base font-semibold text-base-content">Kredensial</h4>

                            @if ($isDev)
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-base-content" for="{{ $ver }}-api_url">
                                        Alamat API <span class="font-normal text-base-content/70">(khusus developer)</span>
                                    </label>
                                    <input id="{{ $ver }}-api_url" name="api_url" type="url" inputmode="url"
                                        class="input w-full font-mono" value="{{ $formFailed ? old('api_url', $v['api_url']) : $v['api_url'] }}"
                                        @if ($formFailed && $errors->has('api_url')) aria-invalid="true" aria-describedby="{{ $ver }}-api_url-error" @endif>
                                    @if ($formFailed)
                                        @error('api_url')
                                            <p id="{{ $ver }}-api_url-error" class="mt-1 text-sm text-error">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                            @else
                                <div>
                                    <p class="text-sm font-medium text-base-content">Alamat API</p>
                                    <p class="mt-1 break-all font-mono text-[0.8125rem] text-base-content">{{ $v['api_url'] }}</p>
                                    <p class="mt-1 text-xs text-base-content/70">
                                        @if ($v['standard_url'])
                                            Alamat standar {{ $ver }}, tidak bisa diubah. Butuh alamat lain? Buat tiket.
                                        @else
                                            Alamat ini diatur oleh admin.
                                        @endif
                                    </p>
                                </div>
                            @endif

                            <fieldset @disabled(! $v['editable']) class="space-y-5">
                                <legend class="sr-only">Kredensial {{ $ver }}</legend>

                                @foreach ($v['fields'] as $f)
                                    @php
                                        $id = $ver . '-' . $f['name'];
                                        $hasError = $formFailed && $errors->has($f['name']);
                                    @endphp
                                    <div>
                                        <div class="mb-1 flex flex-wrap items-baseline justify-between gap-x-3">
                                            <label class="text-sm font-medium text-base-content" for="{{ $id }}">{{ $f['label'] }}</label>
                                            <span class="inline-flex items-center gap-1.5 text-xs text-base-content/80">
                                                <span class="h-2 w-2 rounded-full {{ $f['set'] ? 'bg-success' : 'bg-warning' }}" aria-hidden="true"></span>
                                                {{ $f['status'] }}@if ($f['saved_hint']) · {{ $f['saved_hint'] }}@endif
                                            </span>
                                        </div>

                                        <div class="relative">
                                            <input id="{{ $id }}" name="{{ $f['name'] }}"
                                                type="{{ $f['type'] }}"
                                                class="input w-full {{ $f['type'] === 'password' ? 'pr-12' : '' }} font-mono {{ $hasError ? 'input-error' : '' }}"
                                                autocomplete="{{ $f['type'] === 'password' ? 'new-password' : 'off' }}"
                                                autocapitalize="off" spellcheck="false"
                                                placeholder="{{ $f['set'] ? '•••••••• (kosongkan jika tidak diubah)' : $f['placeholder'] }}"
                                                aria-describedby="{{ $id }}-help{{ $hasError ? ' ' . $id . '-error' : '' }}"
                                                @if ($hasError) aria-invalid="true" @endif>
                                            @if ($f['type'] === 'password')
                                                <button type="button" data-reveal="{{ $id }}"
                                                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-[inherit] text-base-content/70 hover:text-base-content focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
                                                    aria-label="Tampilkan {{ $f['label'] }}" aria-pressed="false">
                                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" data-eye
                                                            d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>

                                        <p id="{{ $id }}-help" class="mt-1 text-xs leading-relaxed text-base-content/70">
                                            {{ $f['help'] }}
                                            @if ($f['note']) {{ $f['note'] }} @endif
                                        </p>
                                        @if ($hasError)
                                            <p id="{{ $id }}-error" class="mt-1 text-sm text-error" role="alert">{{ $errors->first($f['name']) }}</p>
                                        @endif
                                    </div>
                                @endforeach

                                <button type="submit" class="btn btn-primary min-h-11 w-full sm:w-auto" data-busy-label="Menyimpan…">
                                    Simpan kredensial
                                </button>
                            </fieldset>
                        </form>

                        {{-- Tes koneksi --}}
                        @if ($canTest)
                            <div class="border-t border-base-300 pt-5">
                                <h4 class="text-base font-semibold text-base-content">Tes koneksi</h4>
                                <p class="mt-1 text-sm text-base-content/70">
                                    Menembak API memakai kredensial yang sudah tersimpan. Simpan perubahan dulu sebelum tes.
                                </p>
                                <button type="button" class="btn btn-outline mt-3 min-h-11 w-full sm:w-auto" data-api-test
                                    data-url="{{ route('integrasi.tes', $ver) }}">
                                    <span class="loading loading-spinner loading-sm hidden" data-api-test-spinner aria-hidden="true"></span>
                                    <span data-api-test-label>Tes koneksi {{ $ver }}</span>
                                </button>
                                <div class="mt-4" data-api-test-result role="status" aria-live="polite"></div>
                            </div>
                        @endif

                        @if ($isDev)
                            <details class="border-t border-base-300 pt-4">
                                <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-base-content/70 underline underline-offset-2 hover:text-base-content">
                                    Pengaturan developer
                                </summary>
                                <form method="POST" action="{{ route('integrasi.destroy', $ver) }}" class="js-confirm-submit mt-2"
                                    data-confirm-message="Hapus integrasi {{ $ver }}? Kredensialnya ikut terhapus.">
                                    @csrf
                                    @method('DELETE')
                                    <p class="mb-3 text-sm text-base-content/70">Menghapus integrasi ini beserta semua kredensialnya.</p>
                                    <button type="submit" class="btn btn-error btn-outline min-h-11">Hapus integrasi {{ $ver }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @empty
                    <div class="border-t border-base-300 px-4 sm:px-6 py-8">
                        <h3 class="font-semibold text-base-content">Belum ada integrasi terpasang</h3>
                        <p class="mt-1 max-w-prose text-sm text-base-content/70">
                            Integrasi v3 dan v4 dibuat otomatis setelah email Anda terverifikasi. Kalau belum ada,
                            hubungi tim Exavro lewat
                            @if ($ticketUrl)
                                <a href="{{ $ticketUrl }}" class="link font-medium">tiket</a>.
                            @else
                                tiket.
                            @endif
                        </p>
                    </div>
                @endforelse
            </section>

            <aside class="px-1 text-sm text-base-content/70">
                <p>
                    Kredensial ini Anda kelola sendiri. Kalau salah, data pemohon tidak terambil dan notifikasi tidak
                    terkirim, dan itu di luar tanggung jawab Exavro. Periksa kredensialnya lalu pakai Tes koneksi. Kalau
                    masih bermasalah,
                    @if ($ticketUrl)
                        <a href="{{ $ticketUrl }}" class="link font-medium">buat tiket</a>.
                    @else
                        buat tiket ke tim Exavro.
                    @endif
                    @if ($isDev)
                        <span class="mt-1 block">Mode developer: alamat API bebas diubah dan integrasi bisa dihapus.</span>
                    @endif
                </p>
            </aside>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast toast-top toast-end z-50" id="toastContainer"></div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                showToast('success', @json(session('success')));
            @endif
            @if (session('info'))
                showToast('info', @json(session('info')));
            @endif
            @if (session('error'))
                showToast('error', @json(session('error')));
            @endif

            // ---- Tab versi -------------------------------------------------------------
            const tablist = document.getElementById('versi-tabs');
            const tabs = tablist ? Array.from(tablist.querySelectorAll('[role="tab"]')) : [];
            const panels = Array.from(document.querySelectorAll('[data-tab-panel]'));

            function selectVersion(version, focus) {
                let found = false;
                tabs.forEach(function(tab) {
                    const on = tab.dataset.version === version;
                    found = found || on;
                    tab.setAttribute('aria-selected', on ? 'true' : 'false');
                    tab.tabIndex = on ? 0 : -1;
                    if (on && focus) tab.focus();
                });
                panels.forEach(function(panel) { panel.hidden = panel.dataset.version !== version; });
                if (found) {
                    try { history.replaceState(null, '', '#' + encodeURIComponent(version)); } catch (e) { /* abaikan */ }
                }
                return found;
            }

            if (tabs.length) {
                tablist.classList.remove('hidden');
                tablist.classList.add('grid');

                const wanted = [
                    @json(old('tab')),
                    decodeURIComponent(location.hash.slice(1)),
                    @json($activeVersion),
                    tabs[0].dataset.version,
                ];
                for (let i = 0; i < wanted.length; i++) {
                    if (wanted[i] && selectVersion(wanted[i], false)) break;
                }

                tabs.forEach(function(tab, i) {
                    tab.addEventListener('click', function() { selectVersion(tab.dataset.version, false); });
                    tab.addEventListener('keydown', function(e) {
                        const last = tabs.length - 1;
                        let next = null;
                        if (e.key === 'ArrowRight') next = i === last ? 0 : i + 1;
                        else if (e.key === 'ArrowLeft') next = i === 0 ? last : i - 1;
                        else if (e.key === 'Home') next = 0;
                        else if (e.key === 'End') next = last;
                        if (next === null) return;
                        e.preventDefault();
                        selectVersion(tabs[next].dataset.version, true);
                    });
                });
            }

            // ---- Tampilkan / sembunyikan nilai kredensial yang sedang diketik ------------
            const EYE = 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z';
            const EYE_OFF = 'M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88';

            document.querySelectorAll('[data-reveal]').forEach(function(btn) {
                const input = document.getElementById(btn.dataset.reveal);
                const path = btn.querySelector('[data-eye]');
                const name = btn.getAttribute('aria-label').replace(/^Tampilkan /, '');
                btn.addEventListener('click', function() {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    path.setAttribute('d', show ? EYE_OFF : EYE);
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + name);
                });
            });

            // ---- Cegah kirim dobel pada form kredensial ----------------------------------
            document.querySelectorAll('[data-cred-form]').forEach(function(form) {
                const submit = form.querySelector('button[type="submit"]');
                form.addEventListener('submit', function(e) {
                    if (form.dataset.sending === '1') { e.preventDefault(); return; }
                    form.dataset.sending = '1';
                    setTimeout(function() {
                        submit.disabled = true;
                        submit.textContent = submit.dataset.busyLabel || 'Menyimpan…';
                    }, 0);
                });
            });
            window.addEventListener('pageshow', function(e) {
                if (!e.persisted) return;
                document.querySelectorAll('[data-cred-form]').forEach(function(form) {
                    form.dataset.sending = '0';
                    const submit = form.querySelector('button[type="submit"]');
                    submit.disabled = false;
                    submit.textContent = 'Simpan kredensial';
                });
            });

            // ---- Tes koneksi API ---------------------------------------------------------
            // POST ke route integrasi.tes, hasil ditampilkan di bawah tombol.
            // Semua teks dari server dipasang lewat textContent (bukan innerHTML).
            const csrf = @json(csrf_token());
            const STATE = {
                success: { title: 'Terhubung', color: 'text-success',
                    icon: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z' },
                warning: { title: 'Terhubung, ada catatan', color: 'text-warning',
                    icon: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.008v.008H12v-.008Z' },
                error: { title: 'Gagal terhubung', color: 'text-error',
                    icon: 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z' },
            };

            function el(tag, className, text) {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text) node.textContent = text;
                return node;
            }

            function renderResult(region, data) {
                const st = STATE[data.state] || STATE.error;
                const ns = 'http://www.w3.org/2000/svg';
                const svg = document.createElementNS(ns, 'svg');
                svg.setAttribute('class', 'mt-0.5 h-5 w-5 shrink-0 ' + st.color);
                svg.setAttribute('fill', 'none');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('stroke-width', '1.5');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('aria-hidden', 'true');
                const path = document.createElementNS(ns, 'path');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('d', st.icon);
                svg.appendChild(path);

                const body = el('div', 'min-w-0 flex-1');
                body.appendChild(el('p', 'font-semibold text-base-content', st.title));
                body.appendChild(el('p', 'text-base-content/80', data.message || ''));
                const meta = [data.detail, data.latency_ms ? data.latency_ms + ' ms' : ''].filter(Boolean).join(' · ');
                if (meta) body.appendChild(el('p', 'mt-1 text-xs text-base-content/70', meta));

                // Respons mentah dari server API, apa adanya (dipotong server kalau kepanjangan).
                if (data.raw) {
                    const more = el('details', 'mt-2');
                    more.appendChild(el('summary', 'inline-flex min-h-11 cursor-pointer items-center text-xs font-medium text-base-content/70 underline underline-offset-2 hover:text-base-content', 'Lihat respons mentah'));
                    more.appendChild(el('pre', 'max-h-64 overflow-auto whitespace-pre-wrap break-all rounded-md bg-base-100 p-3 font-mono text-xs text-base-content', data.raw));
                    body.appendChild(more);
                }

                const box = el('div', 'flex items-start gap-3 rounded-lg border border-base-300 bg-base-200 px-4 py-3 text-sm');
                box.append(svg, body);
                region.replaceChildren(box);
            }

            document.querySelectorAll('[data-api-test]').forEach(function(btn) {
                const region = btn.closest('[data-tab-panel]').querySelector('[data-api-test-result]');
                const spinner = btn.querySelector('[data-api-test-spinner]');
                const label = btn.querySelector('[data-api-test-label]');
                const idleLabel = label.textContent;

                btn.addEventListener('click', async function() {
                    btn.disabled = true;
                    spinner.classList.remove('hidden');
                    label.textContent = 'Menguji…';
                    region.replaceChildren();

                    let data;
                    try {
                        const res = await fetch(btn.dataset.url, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        });
                        data = await res.json().catch(function() { return null; });
                        if (!data || !data.state) {
                            data = { state: 'error', message:
                                res.status === 429 ? 'Terlalu sering mencoba. Tunggu sebentar lalu coba lagi.' :
                                res.status === 419 ? 'Sesi habis. Muat ulang halaman lalu coba lagi.' :
                                'Tes tidak bisa dijalankan (HTTP ' + res.status + ').' };
                        }
                    } catch (e) {
                        data = { state: 'error', message: 'Tidak bisa menghubungi server Exavro. Periksa koneksi internet Anda.' };
                    }

                    renderResult(region, data);
                    spinner.classList.add('hidden');
                    label.textContent = idleLabel;
                    btn.disabled = false;
                });
            });
        });
    </script>
@endpush