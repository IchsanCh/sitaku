{{--
    Indikator alur tiket: Open -> In Progress -> Pending -> Resolved, dengan penanda
    "Anda di sini". Muat di layar HP tanpa geser (4 kolom sama lebar, label boleh turun
    ke baris kedua). Statusnya tetap tertulis (bukan cuma warna) dan terbaca pembaca layar.

    Variabel: $ticket (App\Models\Ticket), $audience ('user' | 'admin')
--}}
@php
    $isAdmin = ($audience ?? 'user') === 'admin';
    $current = $ticket->flow_index;
    $hints = $isAdmin ? \App\Models\Ticket::STATUS_HINTS_ADMIN : \App\Models\Ticket::STATUS_HINTS_USER;
@endphp

<div class="tk-progress">
    <ol class="tk-steps" aria-label="Alur tiket">
        @foreach (\App\Models\Ticket::FLOW as $i => $status)
            @php
                $state = $i < $current ? 'done' : ($i === $current ? 'current' : 'todo');
            @endphp
            <li class="tk-step tk-step--{{ \App\Models\Ticket::STATUS_TONES[$status] }} tk-step--{{ $state }}"
                @if ($state === 'current') aria-current="step" @endif>
                @if ($state === 'current')
                    <span class="tk-step__here" aria-hidden="true">{{ $isAdmin ? 'Saat ini' : 'Anda di sini' }}</span>
                @endif
                <span class="tk-step__dot" aria-hidden="true">
                    @if ($state === 'done')
                        @include('tickets._icon', ['name' => 'check'])
                    @else
                        {{ $i + 1 }}
                    @endif
                </span>
                <span class="tk-step__label">
                    {{ \App\Models\Ticket::STATUSES[$status] }}
                    <span class="tk-sr">
                        — {{ $state === 'done' ? 'sudah dilewati' : ($state === 'current' ? ($isAdmin ? 'status saat ini' : 'Anda di sini') : 'belum') }}
                    </span>
                </span>
            </li>
        @endforeach
    </ol>

    <p class="tk-progress__note" role="status">
        <strong>{{ $ticket->status_label }}</strong>: {{ $hints[$ticket->status] ?? '' }}
    </p>
</div>