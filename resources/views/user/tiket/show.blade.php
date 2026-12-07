@extends('user.layout2')

@section('title', $ticket->number . ' · ' . $ticket->subject)
@section('meta_description', 'Percakapan tiket bantuan Exavro.')
@section('og_description', 'Tiket bantuan Exavro.')

@section('content')
    @php
        $resolved = $ticket->isResolved();
    @endphp

    <div class="tk-scope min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
                <a href="{{ route('tiket.index') }}" class="inline-flex min-h-11 items-center text-sm text-base-content/70 underline underline-offset-2 hover:text-base-content">Semua tiket</a>
                <div class="mt-1 flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-sm text-base-content/60">{{ $ticket->number }}</p>
                        <h1 class="font-display text-2xl font-bold text-base-content sm:text-3xl break-words text-balance">{{ $ticket->subject }}</h1>
                        <p class="mt-1 text-sm text-base-content/70">
                            {{ $ticket->category_label }} · Prioritas {{ $ticket->priority_label }} · dibuat {{ $ticket->created_at->format('d M Y, H:i') }}
                        </p>
                    </div>
                    <span class="tk-badge tk-badge--{{ $ticket->status_tone }} shrink-0">{{ $ticket->status_label }}</span>
                </div>
            </div>
        </div>

        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            {{-- Posisi tiket: "Anda di sini" --}}
            <section class="card bg-base-100 shadow-sm border border-base-300 p-5 sm:p-6" aria-labelledby="progress-title">
                <h2 id="progress-title" class="mb-2 text-xl font-semibold text-base-content">Posisi tiket</h2>
                @include('tickets._progress', ['ticket' => $ticket, 'audience' => 'user'])
            </section>

            @unless ($resolved)
                <aside class="tk-note" aria-label="Informasi penting">
                    <ul>
                        <li>
                            @include('tickets._icon', ['name' => 'clock'])
                            <span>Tiket direspons dalam kurang dari 24 jam. Mohon menunggu.</span>
                        </li>
                        <li>
                            @include('tickets._icon', ['name' => 'refresh'])
                            <span>Halaman ini belum real-time. Muat ulang secara berkala untuk melihat balasan terbaru.</span>
                        </li>
                    </ul>
                    <button type="button" class="btn btn-sm min-h-11 gap-2" data-tk-reload>
                        @include('tickets._icon', ['name' => 'refresh'])
                        Muat ulang
                    </button>
                </aside>
            @endunless

            {{-- Percakapan --}}
            <section aria-labelledby="thread-title">
                <h2 id="thread-title" class="mb-3 text-xl font-semibold text-base-content">
                    Percakapan
                    <span class="text-sm font-normal text-base-content/70">· {{ $ticket->messages->count() }} pesan</span>
                </h2>

                <div class="tk-thread">
                    @foreach ($ticket->messages as $message)
                        @php $own = ! $message->isFromAdmin(); @endphp
                        <article class="tk-msg {{ $own ? 'tk-msg--own' : '' }}">
                            <header class="tk-msg__head">
                                <span class="tk-msg__who">{{ $own ? 'Anda' : 'Tim Exavro' }}</span>
                                <time class="tk-msg__time" datetime="{{ $message->created_at->toIso8601String() }}">
                                    {{ $message->created_at->format('d M Y, H:i') }}
                                </time>
                            </header>
                            <p class="tk-msg__body">{{ $message->body }}</p>

                            @include('tickets._attachments', [
                                'attachments' => $message->attachments,
                                'viewRoute' => 'tiket.lampiran',
                                'downloadRoute' => 'tiket.lampiran.unduh',
                            ])
                        </article>
                    @endforeach
                </div>

                @if ($resolved)
                    <div class="tk-sep" role="separator">
                        Resolved · {{ $ticket->last_activity_at?->format('d M Y, H:i') }}
                    </div>
                @endif
            </section>

            {{-- Balas, atau terkunci kalau sudah Resolved --}}
            @if ($resolved)
                <section class="tk-lock" aria-labelledby="lock-title">
                    <div class="tk-lock__text">
                        @include('tickets._icon', ['name' => 'lock'])
                        <div>
                            <strong id="lock-title">Percakapan ditutup</strong>
                            Tiket ini sudah Resolved, jadi hanya bisa dibaca dan tidak bisa dibuka kembali.
                            Masih ada kendala? Buat tiket baru.
                        </div>
                    </div>
                    <a href="{{ route('tiket.create') }}" class="btn btn-primary min-h-11">Buat tiket baru</a>
                </section>
            @else
                <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="reply-title">
                    <form method="POST" action="{{ route('tiket.reply', $ticket->id) }}" enctype="multipart/form-data"
                        class="space-y-5 p-5 sm:p-6" data-tk-draft="tiket-draft-{{ auth('user')->id() }}-{{ $ticket->id }}">
                        @csrf
                        <h2 id="reply-title" class="text-xl font-semibold text-base-content">
                            {{ $ticket->status === \App\Models\Ticket::STATUS_WAITING_USER ? 'Balas tim Exavro' : 'Tambah balasan' }}
                        </h2>

                        <div>
                            <label class="label mb-1" for="body">
                                <span class="label-text font-medium text-base-content">Pesan</span>
                            </label>
                            <textarea id="body" name="body" rows="5" maxlength="5000" required
                                class="textarea w-full @error('body') textarea-error @enderror"
                                @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
                            @error('body')
                                <p id="body-error" class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        @include('user.tiket._attachments')

                        <div>
                            <button type="submit" class="btn btn-primary min-h-11" data-tk-submit data-busy-label="Mengirim…">Kirim balasan</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast toast-top toast-end z-50" id="toastContainer"></div>
@endsection

@push('styles')
    @vite('resources/css/tickets.css')
@endpush

@push('scripts')
    @vite('resources/js/ticket-viewer.js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                showToast('success', @json(session('success')));
            @endif
            @if (session('error'))
                showToast('error', @json(session('error')));
            @endif

            // Draf balasan disimpan di tab ini, jadi "Muat ulang" tidak membuang tulisan yang belum terkirim.
            var form = document.querySelector('form[data-tk-draft]');
            var body = document.getElementById('body');
            var key = form ? form.getAttribute('data-tk-draft') : null;

            if (form && body && key) {
                try {
                    var saved = sessionStorage.getItem(key);
                    if (saved && body.value === '') body.value = saved;
                } catch (e) { /* storage dimatikan: abaikan */ }

                body.addEventListener('input', function() {
                    try {
                        if (body.value === '') sessionStorage.removeItem(key);
                        else sessionStorage.setItem(key, body.value);
                    } catch (e) { /* abaikan */ }
                });

                form.addEventListener('submit', function() {
                    try { sessionStorage.removeItem(key); } catch (e) { /* abaikan */ }
                });
            }

            document.querySelectorAll('[data-tk-reload]').forEach(function(btn) {
                btn.addEventListener('click', function() { window.location.reload(); });
            });
        });
    </script>
@endpush