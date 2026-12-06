@extends('user.layout2')

@section('title', 'Buat Tiket')
@section('meta_description', 'Buat tiket bantuan ke tim Exavro.')
@section('og_description', 'Buat tiket bantuan Exavro.')

@section('content')
    <div class="min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-4xl mx-auto px-6 py-8">
                <a href="{{ route('tiket.index') }}" class="inline-flex min-h-11 items-center text-sm text-base-content/70 underline underline-offset-2 hover:text-base-content">Semua tiket</a>
                <h1 class="mt-1 text-3xl font-bold text-base-content">Buat tiket</h1>
                <p class="text-base-content/70">Ceritakan kendala Anda. Tim Exavro membalas di halaman tiket ini.</p>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-6 py-8">
            <section class="card bg-base-100 shadow-sm border border-base-300">
                <form method="POST" action="{{ route('tiket.store') }}" enctype="multipart/form-data"
                    class="space-y-5 p-6">
                    @csrf

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="label mb-1" for="category">
                                <span class="label-text font-medium text-base-content">Kategori</span>
                            </label>
                            <select id="category" name="category" class="select w-full" required>
                                <option value="" disabled @selected(! old('category'))>Pilih kategori</option>
                                @foreach ($categories as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')
                                <p class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="label mb-1" for="priority">
                                <span class="label-text font-medium text-base-content">Tingkat prioritas</span>
                            </label>
                            <select id="priority" name="priority" class="select w-full" required
                                aria-describedby="priority-hint">
                                @foreach ($priorities as $value => $label)
                                    <option value="{{ $value }}" @selected(old('priority', $defaultPriority) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('priority')
                                <p class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <p id="priority-hint" class="text-xs text-base-content/70 sm:col-span-2">
                            @foreach ($priorityHints as $value => $hint)
                                <span class="whitespace-nowrap"><strong class="font-semibold">{{ $priorities[$value] }}</strong>: {{ $hint }}.</span>
                            @endforeach
                        </p>
                    </div>

                    <div>
                        <label class="label mb-1" for="subject">
                            <span class="label-text font-medium text-base-content">Judul</span>
                        </label>
                        <input id="subject" name="subject" type="text" maxlength="150" required
                            class="input w-full" value="{{ old('subject') }}"
                            placeholder="Ringkas, misalnya: Data pemohon tidak masuk sejak kemarin">
                        @error('subject')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label mb-1" for="body">
                            <span class="label-text font-medium text-base-content">Pesan</span>
                        </label>
                        <textarea id="body" name="body" rows="7" maxlength="5000" required
                            class="textarea w-full" aria-describedby="body-hint">{{ old('body') }}</textarea>
                        <p id="body-hint" class="mt-1 text-xs text-base-content/70">
                            Jelaskan apa yang terjadi, kapan mulai, dan apa yang sudah Anda coba. Untuk permintaan URL
                            kustom, tulis alamat yang diminta.
                        </p>
                        @error('body')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('user.tiket._attachments')

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <button type="submit" class="btn btn-primary min-h-11">Kirim tiket</button>
                        <a href="{{ route('tiket.index') }}" class="btn btn-ghost min-h-11">Batal</a>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast toast-top toast-end z-50" id="toastContainer"></div>
@endsection