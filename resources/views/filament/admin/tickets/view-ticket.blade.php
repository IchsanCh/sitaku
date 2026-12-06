{{--
    Detail tiket di panel admin. Sengaja HTML biasa: form balas/upload/status post ke
    AdminTicketController (bukan komponen upload / Livewire Filament, yang sering error).
    CSS-nya kecil & mandiri (kelas tk-*) karena panel Filament cuma punya utility class
    yang dipakai view-view Filament sendiri.
--}}
<x-filament-panels::page>
    <style>
        .tk-stack { display: grid; gap: 1.25rem; }
        .tk-meta { display: grid; gap: .75rem 1.5rem; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); margin: 0; }
        .tk-meta dt { font-size: .75rem; color: #6b7280; margin-bottom: .125rem; }
        .tk-meta dd { margin: 0; font-size: .875rem; overflow-wrap: anywhere; }
        .tk-msg { border: 1px solid #e5e7eb; border-radius: .75rem; padding: 1rem 1.125rem; background: #fff; }
        .tk-msg--admin { background: #f3f4f6; }
        .tk-msg__head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .25rem 1rem; margin-bottom: .5rem; font-size: .8125rem; }
        .tk-msg__who { font-weight: 600; }
        .tk-msg__time { color: #6b7280; }
        .tk-msg__body { white-space: pre-wrap; overflow-wrap: anywhere; font-size: .875rem; line-height: 1.55; margin: 0; }
        .tk-files { display: flex; flex-wrap: wrap; gap: .5rem; margin: .75rem 0 0; padding: 0; list-style: none; }
        .tk-file { display: inline-flex; align-items: center; gap: .375rem; border: 1px solid #d1d5db; border-radius: .5rem; padding: .3rem .625rem; font-size: .8125rem; text-decoration: underline; text-underline-offset: 2px; color: inherit; }
        .tk-file:hover { background: #f9fafb; }
        .tk-file small { color: #6b7280; text-decoration: none; }
        .tk-field { display: grid; gap: .375rem; }
        .tk-label { font-size: .875rem; font-weight: 500; }
        .tk-hint { font-size: .75rem; color: #6b7280; }
        .tk-row { display: flex; flex-wrap: wrap; align-items: end; gap: 1rem; }
        .tk-notice { border-radius: .5rem; padding: .75rem 1rem; font-size: .875rem; border: 1px solid; }
        .tk-notice--ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .tk-notice--err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .tk-notice ul { margin: 0; padding-left: 1.1rem; }
        .dark .tk-meta dt, .dark .tk-msg__time, .dark .tk-hint, .dark .tk-file small { color: #9ca3af; }
        .dark .tk-msg { background: #111827; border-color: #374151; }
        .dark .tk-msg--admin { background: #1f2937; }
        .dark .tk-file { border-color: #4b5563; }
        .dark .tk-file:hover { background: #1f2937; }
        .dark .tk-notice--ok { background: #052e22; border-color: #065f46; color: #a7f3d0; }
        .dark .tk-notice--err { background: #3b0d0d; border-color: #7f1d1d; color: #fecaca; }
    </style>

    @php
        $statusOptions = \App\Filament\Resources\TicketResource::adminStatusOptions();
        $statusColor = \App\Filament\Resources\TicketResource::statusColor($record->status);
        $acceptTypes = '.' . implode(',.', \App\Models\Ticket::ALLOWED_EXTENSIONS);
    @endphp

    <div class="tk-stack">
        @if (session('success'))
            <div class="tk-notice tk-notice--ok" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="tk-notice tk-notice--err" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-filament::section>
            <dl class="tk-meta">
                <div>
                    <dt>Pengirim</dt>
                    <dd>{{ $record->user?->name ?? '-' }}<br><span style="color:#6b7280">{{ $record->user?->email }}</span></dd>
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
                    <dd>
                        <x-filament::badge :color="$statusColor">
                            {{ \App\Filament\Resources\TicketResource::adminStatusLabel($record->status) }}
                        </x-filament::badge>
                    </dd>
                </div>
                <div>
                    <dt>Dibuat</dt>
                    <dd>{{ $record->created_at->format('d M Y, H:i') }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('filament.admins.tickets.status', $record) }}" class="tk-row" style="margin-top:1rem">
                @csrf
                <div class="tk-field">
                    <label class="tk-label" for="status-only">Ubah status saja</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="status-only" name="status">
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected($record->status === $value)>{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button type="submit" color="gray">Simpan status</x-filament::button>
            </form>
        </x-filament::section>

        <x-filament::section heading="Percakapan">
            <div class="tk-stack">
                @foreach ($record->messages as $message)
                    <article class="tk-msg {{ $message->isFromAdmin() ? 'tk-msg--admin' : '' }}">
                        <header class="tk-msg__head">
                            <span class="tk-msg__who">{{ $message->isFromAdmin() ? 'Tim Exavro' : ($record->user?->name ?? 'User') }}</span>
                            <time class="tk-msg__time" datetime="{{ $message->created_at->toIso8601String() }}">
                                {{ $message->created_at->format('d M Y, H:i') }}
                            </time>
                        </header>
                        <p class="tk-msg__body">{{ $message->body }}</p>

                        @if ($message->attachments->isNotEmpty())
                            <ul class="tk-files">
                                @foreach ($message->attachments as $attachment)
                                    <li>
                                        <a class="tk-file" href="{{ route('filament.admins.tickets.attachment', $attachment) }}" target="_blank" rel="noopener">
                                            {{ $attachment->original_name }}
                                            <small>{{ $attachment->human_size }}</small>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Balas">
            <form method="POST" action="{{ route('filament.admins.tickets.reply', $record) }}" enctype="multipart/form-data" class="tk-stack">
                @csrf

                <div class="tk-field">
                    <label class="tk-label" for="reply-body">Pesan</label>
                    <x-filament::input.wrapper>
                        <textarea id="reply-body" name="body" rows="6" required maxlength="5000"
                            class="fi-input block w-full border-none bg-white/0 px-3 py-1.5 text-base text-gray-950 transition duration-75 placeholder:text-gray-400 focus:ring-0 dark:text-white sm:text-sm sm:leading-6">{{ old('body') }}</textarea>
                    </x-filament::input.wrapper>
                </div>

                <div class="tk-field">
                    <label class="tk-label" for="reply-files">Lampiran (opsional)</label>
                    <input id="reply-files" type="file" name="attachments[]" multiple accept="{{ $acceptTypes }}">
                    <span class="tk-hint">Maksimal {{ \App\Models\Ticket::MAX_FILES }} file, {{ \App\Models\Ticket::MAX_FILE_KB / 1024 }} MB per file. Format: JPG, PNG, WEBP, PDF.</span>
                </div>

                <div class="tk-row">
                    <div class="tk-field">
                        <label class="tk-label" for="reply-status">Status setelah dibalas</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="reply-status" name="status">
                                <option value="">Otomatis (Menunggu user)</option>
                                @foreach ($statusOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="submit">Kirim balasan</x-filament::button>
                </div>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>