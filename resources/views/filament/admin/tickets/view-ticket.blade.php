{{--
    Detail tiket di panel admin. Sengaja HTML biasa: form balas/upload/status post ke
    AdminTicketController (bukan komponen upload / Livewire Filament, yang sering error).
    Gaya bersama (badge, indikator alur, bubble, lampiran, pratinjau) ada di
    resources/css/tickets.css; di sini cuma tata letak halaman admin (kelas tkx-*).
--}}
<x-filament-panels::page>
    @vite(['resources/css/tickets.css', 'resources/js/ticket-viewer.js'])

    <style>
        .tkx { display: grid; gap: 1.25rem; align-items: start; }
        @media (min-width: 64rem) { .tkx { grid-template-columns: minmax(0, 1fr) 20rem; } }
        .tkx__main, .tkx__side { display: grid; gap: 1.25rem; min-width: 0; }
        /* Di layar kecil, ringkasan + kontrol status tampil dulu sebelum percakapan. */
        @media (max-width: 63.99rem) { .tkx__side { order: -1; } }
        .tkx-meta { display: grid; gap: .75rem; margin: 0; }
        .tkx-meta div { display: flex; justify-content: space-between; gap: 1rem; align-items: baseline; }
        .tkx-meta dt { font-size: .8125rem; color: var(--tk-muted); }
        .tkx-meta dd { margin: 0; font-size: .875rem; text-align: right; overflow-wrap: anywhere; }
        .tkx-field { display: grid; gap: .375rem; }
        .tkx-label { font-size: .875rem; font-weight: 500; }
        .tkx-hint { font-size: .8125rem; color: var(--tk-muted); }
        .tkx-form { display: grid; gap: 1rem; }
        .tkx-notice { border-radius: .5rem; padding: .75rem 1rem; font-size: .875rem; border: 1px solid; }
        .tkx-notice--ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .tkx-notice--err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .tkx-notice ul { margin: 0; padding-left: 1.1rem; }
        .dark .tkx-notice--ok { background: #052e22; border-color: #065f46; color: #a7f3d0; }
        .dark .tkx-notice--err { background: #3b0d0d; border-color: #7f1d1d; color: #fecaca; }
        .tkx-warn { display: none; font-size: .8125rem; color: var(--tk-c-pending); font-weight: 600; }
        .tkx-warn.is-on { display: block; }
    </style>

    @php
        $statusOptions = \App\Filament\Resources\TicketResource::adminStatusOptions();
        $acceptTypes = '.' . implode(',.', \App\Models\Ticket::ALLOWED_EXTENSIONS);
        $resolved = $record->isResolved();
    @endphp

    <div class="tk-scope" style="display:grid;gap:1.25rem">
        @if (session('success'))
            <div class="tkx-notice tkx-notice--ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="tkx-notice tkx-notice--err" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="tkx-notice tkx-notice--err" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="tkx">
            <div class="tkx__main">
                <x-filament::section heading="Posisi tiket">
                    @include('tickets._progress', ['ticket' => $record, 'audience' => 'admin'])
                </x-filament::section>

                <x-filament::section heading="Percakapan">
                    <div class="tk-thread">
                        @foreach ($record->messages as $message)
                            @php $own = $message->isFromAdmin(); @endphp
                            <article class="tk-msg {{ $own ? 'tk-msg--own' : '' }}">
                                <header class="tk-msg__head">
                                    <span class="tk-msg__who">{{ $own ? 'Tim Exavro' : ($record->user?->name ?? 'User') }}</span>
                                    <time class="tk-msg__time" datetime="{{ $message->created_at->toIso8601String() }}">
                                        {{ $message->created_at->format('d M Y, H:i') }}
                                    </time>
                                </header>
                                <p class="tk-msg__body">{{ $message->body }}</p>

                                @include('tickets._attachments', [
                                    'attachments' => $message->attachments,
                                    'viewRoute' => 'filament.admins.tickets.attachment',
                                    'downloadRoute' => 'filament.admins.tickets.attachment.download',
                                ])
                            </article>
                        @endforeach
                    </div>

                    @if ($resolved)
                        <div class="tk-sep" role="separator">Resolved · {{ $record->last_activity_at?->format('d M Y, H:i') }}</div>
                    @endif
                </x-filament::section>

                @if ($resolved)
                    <div class="tk-lock">
                        <div class="tk-lock__text">
                            @include('tickets._icon', ['name' => 'lock'])
                            <div>
                                <strong>Tiket terkunci</strong>
                                Tiket ini Resolved. Balasan dan perubahan status sudah ditutup, dan tiket tidak bisa dibuka kembali.
                            </div>
                        </div>
                    </div>
                @else
                    <x-filament::section heading="Balas">
                        <form method="POST" action="{{ route('filament.admins.tickets.reply', $record) }}" enctype="multipart/form-data"
                            class="tkx-form" data-tkx-confirm-resolve>
                            @csrf

                            <div class="tkx-field">
                                <label class="tkx-label" for="reply-body">Pesan</label>
                                <x-filament::input.wrapper :valid="! $errors->has('body')">
                                    <textarea id="reply-body" name="body" rows="6" required maxlength="5000"
                                        class="fi-input block w-full border-none bg-white/0 px-3 py-1.5 text-base text-gray-950 transition duration-75 placeholder:text-gray-400 focus:ring-0 dark:text-white sm:text-sm sm:leading-6">{{ old('body') }}</textarea>
                                </x-filament::input.wrapper>
                            </div>

                            <div class="tkx-field">
                                <label class="tkx-label" for="reply-files">Lampiran (opsional)</label>
                                <input id="reply-files" type="file" name="attachments[]" multiple accept="{{ $acceptTypes }}" aria-describedby="reply-files-hint">
                                <span id="reply-files-hint" class="tkx-hint">Maksimal {{ \App\Models\Ticket::MAX_FILES }} file, {{ \App\Models\Ticket::MAX_FILE_KB / 1024 }} MB per file. Format: JPG, PNG, WEBP, PDF.</span>
                            </div>

                            <div class="tkx-field">
                                <label class="tkx-label" for="reply-status">Status setelah dibalas</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="reply-status" name="status">
                                        <option value="">Otomatis (Pending, menunggu balasan user)</option>
                                        @foreach ($statusOptions as $value => $label)
                                            @continue($value === \App\Models\Ticket::STATUS_OPEN)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                <span class="tkx-warn" data-tkx-warn>Resolved bersifat final: percakapan terkunci dan tiket tidak bisa dibuka lagi.</span>
                            </div>

                            <div>
                                <x-filament::button type="submit" data-tkx-submit>Kirim balasan</x-filament::button>
                            </div>
                        </form>
                    </x-filament::section>
                @endif
            </div>

            <div class="tkx__side">
                <x-filament::section heading="Detail">
                    <dl class="tkx-meta">
                        <div>
                            <dt>Pengirim</dt>
                            <dd>{{ $record->user?->name ?? '-' }}<br><span style="color:var(--tk-muted)">{{ $record->user?->email }}</span></dd>
                        </div>
                        <div>
                            <dt>Kategori</dt>
                            <dd>{{ $record->category_label }}</dd>
                        </div>
                        <div>
                            <dt>Prioritas</dt>
                            <dd>
                                <x-filament::badge :color="\App\Filament\Resources\TicketResource::priorityColor($record->priority)">
                                    {{ $record->priority_label }}
                                </x-filament::badge>
                            </dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd><span class="tk-badge tk-badge--{{ $record->status_tone }}">{{ $record->status_label }}</span></dd>
                        </div>
                        <div>
                            <dt>Dibuat</dt>
                            <dd>{{ $record->created_at->format('d M Y, H:i') }}</dd>
                        </div>
                        <div>
                            <dt>Aktivitas terakhir</dt>
                            <dd>{{ $record->last_activity_at?->format('d M Y, H:i') }}</dd>
                        </div>
                    </dl>
                </x-filament::section>

                @unless ($resolved)
                    <x-filament::section heading="Ubah status">
                        <form method="POST" action="{{ route('filament.admins.tickets.status', $record) }}" class="tkx-form" data-tkx-confirm-resolve>
                            @csrf
                            <div class="tkx-field">
                                <label class="tkx-label" for="status-only">Status baru</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="status-only" name="status">
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" @selected($record->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                <span class="tkx-warn" data-tkx-warn>Resolved bersifat final: percakapan terkunci dan tiket tidak bisa dibuka lagi.</span>
                            </div>
                            <div>
                                <x-filament::button type="submit" color="gray">Simpan status</x-filament::button>
                            </div>
                        </form>
                    </x-filament::section>
                @endunless
            </div>
        </div>
    </div>

    <script>
        // Resolved itu final, jadi minta konfirmasi dulu supaya tidak terpencet.
        document.querySelectorAll('form[data-tkx-confirm-resolve]').forEach(function (form) {
            var select = form.querySelector('select[name="status"]');
            var warn = form.querySelector('[data-tkx-warn]');
            if (!select) return;

            function sync() { if (warn) warn.classList.toggle('is-on', select.value === 'selesai'); }
            select.addEventListener('change', sync);
            sync();

            form.addEventListener('submit', function (e) {
                if (select.value === 'selesai' &&
                    !window.confirm('Tandai tiket ini Resolved?\n\nSetelah Resolved, percakapan dikunci dan tiket tidak bisa dibuka kembali.')) {
                    e.preventDefault();
                    return;
                }
                if (form.dataset.sending === '1') { e.preventDefault(); return; }
                form.dataset.sending = '1';
            });
        });
    </script>
</x-filament-panels::page>