@extends('user.layout2')

@section('title', 'Tiket')
@section('meta_description', 'Hubungi tim Exavro lewat tiket untuk bantuan soal API, tagihan, atau kendala lain.')
@section('og_description', 'Tiket bantuan Exavro.')

@section('content')
    <div class="min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-4xl mx-auto px-6 py-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-primary/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-base-content">Tiket</h1>
                            <p class="text-base-content/70">Hubungi tim Exavro untuk bantuan.</p>
                        </div>
                    </div>
                    <a href="{{ route('tiket.create') }}" class="btn btn-primary min-h-11">Buat tiket</a>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-6 py-8">
            <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="tiket-title">
                <div class="px-6 pt-6 pb-4">
                    <h2 id="tiket-title" class="text-xl font-semibold text-base-content">Tiket Anda</h2>
                </div>

                @forelse ($tickets as $t)
                    <a href="{{ route('tiket.show', $t->id) }}"
                        class="flex flex-col gap-2 border-t border-base-300 px-6 py-4 transition-colors hover:bg-base-200 motion-reduce:transition-none sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-base-content">
                                <span class="mr-2 font-mono text-xs font-normal text-base-content/60">{{ $t->number }}</span>{{ $t->subject }}
                            </p>
                            <p class="mt-1 text-sm text-base-content/70">
                                {{ $t->category_label }} · Prioritas {{ $t->priority_label }} · {{ $t->last_activity_at?->format('d M Y, H:i') }}
                            </p>
                        </div>
                        <span class="badge shrink-0 {{ $t->status_badge_class }}">{{ $t->status_label }}</span>
                    </a>
                @empty
                    <div class="border-t border-base-300 px-6 py-10">
                        <h3 class="font-semibold text-base-content">Belum ada tiket</h3>
                        <p class="mt-1 max-w-prose text-sm text-base-content/70">
                            Ada kendala dengan integrasi API, tagihan, atau fitur lain? Buat tiket dan tim Exavro akan
                            membalas di sini. Butuh URL API khusus atau penghapusan integrasi? Itu juga lewat tiket.
                        </p>
                        <a href="{{ route('tiket.create') }}" class="btn btn-primary mt-4 min-h-11">Buat tiket pertama</a>
                    </div>
                @endforelse

                @if ($tickets->hasPages())
                    <div class="border-t border-base-300 px-6 py-4">{{ $tickets->links() }}</div>
                @endif
            </section>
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
            @if (session('error'))
                showToast('error', @json(session('error')));
            @endif
        });
    </script>
@endpush