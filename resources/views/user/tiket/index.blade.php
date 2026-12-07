@extends('user.layout2')

@section('title', 'Tiket')
@section('meta_description', 'Hubungi tim Exavro lewat tiket untuk bantuan soal API, tagihan, atau kendala lain.')
@section('og_description', 'Tiket bantuan Exavro.')

@section('content')
    @php
        $tabs = ['semua' => 'Semua', 'aktif' => 'Aktif', 'selesai' => 'Resolved'];
    @endphp

    <div class="tk-scope min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h1 class="font-display text-3xl font-bold text-base-content">Tiket</h1>
                        <p class="text-base-content/70">Hubungi tim Exavro untuk bantuan.</p>
                    </div>
                    <a href="{{ route('tiket.create') }}" class="btn btn-primary min-h-11">Buat tiket</a>
                </div>
            </div>
        </div>

        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-4">
            @if ($needsReply > 0)
                <div class="tk-note tk-note--pending" role="status">
                    <ul>
                        <li>
                            @include('tickets._icon', ['name' => 'info'])
                            <span><strong>{{ $needsReply }} tiket menunggu balasan Anda.</strong> Cari yang berstatus Pending di daftar di bawah.</span>
                        </li>
                    </ul>
                </div>
            @endif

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

            <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="tiket-title">
                <div class="px-4 sm:px-6 pt-5 pb-4 space-y-4">
                    <h2 id="tiket-title" class="text-xl font-semibold text-base-content">Tiket Anda</h2>

                    {{-- Filter: 3 pilihan sama lebar, muat di layar HP tanpa geser. --}}
                    <nav aria-label="Filter tiket">
                        <ul class="grid grid-cols-3 gap-1 rounded-lg bg-base-200 p-1" role="list">
                            @foreach ($tabs as $key => $label)
                                <li>
                                    <a href="{{ $key === 'semua' ? route('tiket.index') : route('tiket.index', ['status' => $key]) }}"
                                        @if ($filter === $key) aria-current="page" @endif
                                        class="flex min-h-11 items-center justify-center gap-1.5 rounded-md px-2 text-sm font-medium transition-colors motion-reduce:transition-none {{ $filter === $key ? 'bg-base-100 text-base-content shadow-sm' : 'text-base-content/70 hover:text-base-content' }}">
                                        {{ $label }}
                                        <span class="text-xs text-base-content/70">{{ $totals[$key] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <details class="text-sm">
                        <summary class="inline-flex min-h-11 cursor-pointer items-center text-base-content/70 underline underline-offset-2 hover:text-base-content">
                            Arti setiap status
                        </summary>
                        <dl class="mt-2 grid gap-3 sm:grid-cols-2">
                            @foreach (\App\Models\Ticket::FLOW as $status)
                                <div>
                                    <dt><span class="tk-badge tk-badge--{{ \App\Models\Ticket::STATUS_TONES[$status] }}">{{ \App\Models\Ticket::STATUSES[$status] }}</span></dt>
                                    <dd class="mt-1 text-base-content/80">{{ \App\Models\Ticket::STATUS_HINTS_USER[$status] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </details>
                </div>

                @forelse ($tickets as $t)
                    @php
                        $tone = $t->status_tone;
                        $flowIndex = $t->flow_index;
                    @endphp
                    <a href="{{ route('tiket.show', $t->id) }}"
                        class="flex flex-col gap-2 border-t border-base-300 px-4 sm:px-6 py-4 transition-colors hover:bg-base-200 focus-visible:bg-base-200 motion-reduce:transition-none sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-base-content break-words">
                                <span class="mr-2 font-mono text-xs font-normal text-base-content/60">{{ $t->number }}</span>{{ $t->subject }}
                            </p>
                            <p class="mt-1 text-sm text-base-content/70">
                                {{ $t->category_label }} · Prioritas {{ $t->priority_label }} · {{ $t->last_activity_at?->format('d M Y, H:i') }}
                            </p>
                            @if ($t->status === \App\Models\Ticket::STATUS_WAITING_USER)
                                <p class="mt-1 text-sm font-semibold text-base-content">Menunggu balasan Anda</p>
                            @endif
                            <div class="tk-mini" style="--c: var(--tk-c-{{ $tone }})" aria-hidden="true">
                                @foreach (\App\Models\Ticket::FLOW as $i => $status)
                                    <i class="{{ $i <= $flowIndex ? 'is-on' : '' }}"></i>
                                @endforeach
                            </div>
                        </div>
                        <span class="tk-badge tk-badge--{{ $tone }} shrink-0 self-start">{{ $t->status_label }}</span>
                    </a>
                @empty
                    <div class="border-t border-base-300 px-4 sm:px-6 py-10">
                        @if ($filter === 'semua')
                            <h3 class="font-semibold text-base-content">Belum ada tiket</h3>
                            <p class="mt-1 max-w-prose text-sm text-base-content/70">
                                Ada kendala dengan integrasi API, tagihan, atau fitur lain? Buat tiket dan tim Exavro akan
                                membalas di sini. Butuh URL API khusus atau penghapusan integrasi? Itu juga lewat tiket.
                            </p>
                            <a href="{{ route('tiket.create') }}" class="btn btn-primary mt-4 min-h-11">Buat tiket pertama</a>
                        @elseif ($filter === 'aktif')
                            <h3 class="font-semibold text-base-content">Tidak ada tiket aktif</h3>
                            <p class="mt-1 max-w-prose text-sm text-base-content/70">Semua tiket Anda sudah Resolved.</p>
                        @else
                            <h3 class="font-semibold text-base-content">Belum ada tiket Resolved</h3>
                            <p class="mt-1 max-w-prose text-sm text-base-content/70">Tiket yang sudah selesai ditangani akan muncul di sini sebagai riwayat.</p>
                        @endif
                    </div>
                @endforelse

                @if ($tickets->hasPages())
                    <div class="border-t border-base-300 px-4 sm:px-6 py-4">{{ $tickets->links() }}</div>
                @endif
            </section>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast toast-top toast-end z-50" id="toastContainer"></div>
@endsection

@push('styles')
    @vite('resources/css/tickets.css')
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                showToast('success', @json(session('success')));
            @endif
            @if (session('error'))
                showToast('error', @json(session('error')));
            @endif

            document.querySelectorAll('[data-tk-reload]').forEach(function(btn) {
                btn.addEventListener('click', function() { window.location.reload(); });
            });
        });
    </script>
@endpush