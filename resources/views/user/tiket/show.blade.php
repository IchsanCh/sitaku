@extends('user.layout2')

@section('title', $ticket->number . ' · ' . $ticket->subject)
@section('meta_description', 'Percakapan tiket bantuan Exavro.')
@section('og_description', 'Tiket bantuan Exavro.')

@section('content')
    <div class="min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-4xl mx-auto px-6 py-8">
                <a href="{{ route('tiket.index') }}" class="inline-flex min-h-11 items-center text-sm text-base-content/70 underline underline-offset-2 hover:text-base-content">Semua tiket</a>
                <div class="mt-1 flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-sm text-base-content/60">{{ $ticket->number }}</p>
                        <h1 class="text-2xl font-bold text-base-content sm:text-3xl">{{ $ticket->subject }}</h1>
                        <p class="mt-1 text-sm text-base-content/70">
                            {{ $ticket->category_label }} · Prioritas {{ $ticket->priority_label }} · dibuat {{ $ticket->created_at->format('d M Y, H:i') }}
                        </p>
                    </div>
                    <span class="badge shrink-0 {{ $ticket->status_badge_class }}">{{ $ticket->status_label }}</span>
                </div>
                @if ($ticket->status === 'menunggu_user')
                    <p class="mt-3 text-sm text-base-content/80">Tim Exavro menunggu balasan Anda.</p>
                @endif
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-6 py-8 space-y-6">
            <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="thread-title">
                <div class="px-6 pt-6 pb-4">
                    <h2 id="thread-title" class="text-xl font-semibold text-base-content">Percakapan</h2>
                </div>

                @foreach ($ticket->messages as $message)
                    <article class="border-t border-base-300 px-6 py-5 {{ $message->isFromAdmin() ? 'bg-base-200' : '' }}">
                        <header class="mb-2 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 text-sm">
                            <span class="font-semibold text-base-content">{{ $message->isFromAdmin() ? 'Tim Exavro' : 'Anda' }}</span>
                            <time class="text-base-content/70" datetime="{{ $message->created_at->toIso8601String() }}">
                                {{ $message->created_at->format('d M Y, H:i') }}
                            </time>
                        </header>
                        <p class="max-w-prose whitespace-pre-wrap break-words text-base-content">{{ $message->body }}</p>

                        @if ($message->attachments->isNotEmpty())
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($message->attachments as $attachment)
                                    <li>
                                        <a href="{{ route('tiket.lampiran', $attachment->id) }}" target="_blank" rel="noopener"
                                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-base-300 bg-base-100 px-3 text-sm underline underline-offset-2 hover:bg-base-200">
                                            <span class="break-all">{{ $attachment->original_name }}</span>
                                            <span class="text-xs text-base-content/70 no-underline">{{ $attachment->human_size }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </section>

            <section class="card bg-base-100 shadow-sm border border-base-300" aria-labelledby="reply-title">
                <form method="POST" action="{{ route('tiket.reply', $ticket->id) }}" enctype="multipart/form-data"
                    class="space-y-5 p-6">
                    @csrf
                    <h2 id="reply-title" class="text-xl font-semibold text-base-content">Balas</h2>

                    @if ($ticket->status === 'selesai')
                        <p class="text-sm text-base-content/70">Tiket ini sudah selesai. Membalas akan membukanya kembali.</p>
                    @endif

                    <div>
                        <label class="label mb-1" for="body">
                            <span class="label-text font-medium text-base-content">Pesan</span>
                        </label>
                        <textarea id="body" name="body" rows="5" maxlength="5000" required class="textarea w-full">{{ old('body') }}</textarea>
                        @error('body')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('user.tiket._attachments')

                    <div>
                        <button type="submit" class="btn btn-primary min-h-11">Kirim balasan</button>
                    </div>
                </form>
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