@extends('user.layout2')

@section('title', 'Integrasi API')
@section('meta_description', 'Kelola kredensial API v3 dan v4 yang dipakai Exavro untuk mengambil data pemohon.')
@section('og_description', 'Kelola kredensial API Exavro: pilih versi aktif, ubah kredensial, dan tes koneksi.')

@section('content')
    <div class="min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-4xl mx-auto px-6 py-8">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-primary/20 flex items-center justify-center">
                        <svg class="w-5 h-5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-base-content">Integrasi API</h1>
                        <p class="text-base-content/70">Kelola kredensial API yang dipakai untuk mengambil data pemohon.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-6 py-8 space-y-6">

            @if ($activeMissing || $activeIncomplete)
                <div role="alert" class="alert alert-warning">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 shrink-0 stroke-current" fill="none"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>
                        @if ($activeMissing)
                            Versi aktif ({{ $activeVersion }}) belum terpasang, jadi data pemohon belum diambil. Pilih versi lain di bawah.
                        @else
                            Kredensial versi aktif ({{ $activeVersion }}) belum lengkap, jadi data pemohon belum diambil. Lengkapi di bawah.
                        @endif
                    </span>
                </div>
            @endif

            <!-- Versi terpasang -->
            <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="versi-title">
                <div class="px-6 pt-6 pb-4">
                    <h2 id="versi-title" class="text-xl font-semibold text-base-content">Versi terpasang</h2>
                    <p class="text-sm text-base-content/70">
                        Satu versi aktif dalam satu waktu. Exavro mengambil data pemohon lewat versi aktif.
                    </p>
                </div>

                <div class="mx-6 mb-4 flex gap-3 rounded-lg border border-base-300 bg-base-200 px-4 py-3 text-sm">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-base-content/60" xmlns="http://www.w3.org/2000/svg"
                        fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                    <p class="text-base-content/80">
                        Kredensial ini Anda kelola sendiri. Kalau kredensialnya salah, data pemohon tidak akan terambil
                        dan notifikasi tidak terkirim, dan itu di luar tanggung jawab Exavro. Kalau ada masalah, periksa
                        kredensialnya lalu pakai <strong class="font-semibold">Tes koneksi</strong>. Kalau masih
                        bermasalah,
                        @if ($ticketUrl)
                            <a href="{{ $ticketUrl }}" class="link font-medium">buat tiket</a>.
                        @else
                            buat tiket ke tim Exavro.
                        @endif
                        @if ($isDev)
                            <span class="mt-1 block text-base-content/70">Mode developer: alamat API bebas diubah dan integrasi bisa dihapus.</span>
                        @endif
                    </p>
                </div>

                @forelse ($versions as $v)
                    <details class="group border-t border-base-300">
                        <summary
                            class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-6 py-3 transition-colors hover:bg-base-200 motion-reduce:transition-none [&::-webkit-details-marker]:hidden">
                            <svg class="h-4 w-4 shrink-0 text-base-content/50 transition-transform duration-150 group-open:rotate-90 motion-reduce:transition-none"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                            </svg>
                            <span class="font-semibold text-base-content">{{ $v['version'] }}</span>
                            @if ($v['is_active'])
                                <span class="badge badge-primary gap-1">
                                    <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none"
                                        viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    Aktif
                                </span>
                            @endif
                            @unless ($v['complete'])
                                <span class="badge badge-ghost">Belum lengkap</span>
                            @endunless
                            <span class="ml-auto max-w-[40%] truncate text-sm text-base-content/60">{{ $v['host'] }}</span>
                        </summary>

                        <div class="px-6 pb-6 sm:pl-[3.25rem]">
                            @unless ($v['editable'])
                                <p class="mb-4 text-sm text-base-content/70">
                                    Integrasi ini diatur oleh admin dan tidak bisa diubah dari sini.
                                </p>
                            @endunless

                            <form method="POST" action="{{ route('integrasi.kredensial', $v['version']) }}"
                                autocomplete="off" class="space-y-5">
                                @csrf
                                @method('PUT')

                                <div>
                                    @if ($isDev)
                                        <label class="label mb-1" for="{{ $v['version'] }}-api_url">
                                            <span class="label-text font-medium text-base-content">
                                                Alamat API <span class="font-normal text-base-content/70">(khusus developer)</span>
                                            </span>
                                        </label>
                                        <input id="{{ $v['version'] }}-api_url" name="api_url" type="url" inputmode="url"
                                            class="input w-full font-mono" value="{{ $v['api_url'] }}">
                                    @else
                                        <p class="text-sm text-base-content/60">Alamat API</p>
                                        <p class="mt-1 break-all font-mono text-[0.8125rem]">{{ $v['api_url'] }}</p>
                                        <p class="mt-1 text-xs text-base-content/70">
                                            @if ($v['standard_url'])
                                                Alamat standar untuk {{ $v['version'] }}, tidak bisa diubah. Butuh alamat lain? Buat tiket.
                                            @else
                                                Alamat ini diatur oleh admin.
                                            @endif
                                        </p>
                                    @endif
                                </div>

                                <fieldset @disabled(! $v['editable']) class="grid gap-4 sm:grid-cols-2">
                                    @foreach ($v['fields'] as $f)
                                        <div>
                                            <label class="label mb-1" for="{{ $v['version'] }}-{{ $f['name'] }}">
                                                <span class="label-text font-medium text-base-content">{{ $f['label'] }}</span>
                                            </label>
                                            <input id="{{ $v['version'] }}-{{ $f['name'] }}" name="{{ $f['name'] }}"
                                                type="{{ $f['type'] }}" class="input w-full {{ $f['type'] === 'text' ? 'font-mono' : '' }}"
                                                autocomplete="off" spellcheck="false"
                                                aria-describedby="{{ $v['version'] }}-{{ $f['name'] }}-hint">
                                            <p id="{{ $v['version'] }}-{{ $f['name'] }}-hint" class="mt-1 text-xs text-base-content/70">
                                                {{ $f['hint'] }}.@if ($f['set']) Kosongkan jika tidak ingin mengubah.@endif
                                                @if ($f['note']) {{ $f['note'] }}@endif
                                            </p>
                                        </div>
                                    @endforeach

                                    <div class="sm:col-span-2">
                                        <button type="submit" class="btn btn-primary min-h-11 w-full sm:w-auto">
                                            Simpan kredensial
                                        </button>
                                    </div>
                                </fieldset>
                            </form>

                            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-base-300 pt-5">
                                @if ($canTest)
                                    <button type="button" class="btn btn-outline min-h-11" data-api-test
                                        data-url="{{ route('integrasi.tes', $v['version']) }}">
                                        <span class="loading loading-spinner loading-sm hidden" data-api-test-spinner
                                            aria-hidden="true"></span>
                                        <span data-api-test-label>Tes koneksi</span>
                                    </button>
                                @endif

                                @unless ($v['is_active'])
                                    <form method="POST" action="{{ route('integrasi.versi') }}" class="js-confirm-submit"
                                        data-confirm-message="Ganti versi API ke {{ $v['version'] }}?">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="version" value="{{ $v['version'] }}">
                                        <button type="submit" class="btn btn-outline min-h-11">Gunakan versi ini</button>
                                    </form>
                                @endunless

                                @if ($isDev)
                                    <form method="POST" action="{{ route('integrasi.destroy', $v['version']) }}"
                                        class="js-confirm-submit sm:ml-auto"
                                        data-confirm-message="Hapus integrasi {{ $v['version'] }}? Kredensialnya ikut terhapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-error btn-outline min-h-11">Hapus integrasi</button>
                                    </form>
                                @endif
                            </div>

                            @if ($v['is_active'])
                                <p class="mt-3 text-sm text-base-content/70">
                                    Versi ini sedang dipakai untuk mengambil data pemohon.
                                </p>
                            @endif

                            @if ($canTest)
                                <div class="mt-4" data-api-test-result role="status" aria-live="polite"></div>
                            @endif
                        </div>
                    </details>
                @empty
                    <div class="border-t border-base-300 px-6 py-8">
                        <h3 class="font-semibold text-base-content">Belum ada integrasi terpasang</h3>
                        <p class="mt-1 max-w-prose text-sm text-base-content/70">
                            Integrasi v3 dan v4 dibuat otomatis setelah email Anda terverifikasi. Kalau belum ada,
                            hubungi tim Exavro lewat tiket.
                        </p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast toast-top toast-end z-50" id="toastContainer"></div>
@endsection

@push('scripts')
    <script>
        // Tes koneksi API: POST ke route integrasi.tes, hasilnya ditampilkan di bawah tombol.
        // Semua teks dari server dipasang lewat textContent (bukan innerHTML).
        document.addEventListener('DOMContentLoaded', function() {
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
                body.appendChild(el('p', 'text-base-content/70', data.message || ''));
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
                const region = btn.closest('details').querySelector('[data-api-test-result]');
                const spinner = btn.querySelector('[data-api-test-spinner]');
                const label = btn.querySelector('[data-api-test-label]');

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
                    label.textContent = 'Tes koneksi';
                    btn.disabled = false;
                });
            });
        });
    </script>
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
            @if ($errors->any())
                @foreach ($errors->all() as $error)
                    showToast('error', @json($error));
                @endforeach
            @endif
        });
    </script>
@endpush