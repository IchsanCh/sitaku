@extends('user.layout2')

@section('title', 'Buat Tiket')
@section('meta_description', 'Buat tiket bantuan ke tim Exavro.')
@section('og_description', 'Buat tiket bantuan Exavro.')

@section('content')
    <div class="tk-scope min-h-screen bg-base-200">
        <div class="bg-base-100 border-b border-base-300">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
                <a href="{{ route('tiket.index') }}" class="inline-flex min-h-11 items-center text-sm text-base-content/70 underline underline-offset-2 hover:text-base-content">Semua tiket</a>
                <h1 class="mt-1 font-display text-3xl font-bold text-base-content">Buat tiket</h1>
                <p class="text-base-content/70">Ceritakan kendala Anda. Tim Exavro membalas di halaman tiket ini.</p>
            </div>
        </div>

        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-4">
            <aside class="tk-note" aria-label="Informasi penting">
                <ul>
                    <li>
                        @include('tickets._icon', ['name' => 'clock'])
                        <span>Tiket direspons dalam kurang dari 24 jam. Mohon menunggu.</span>
                    </li>
                    <li>
                        @include('tickets._icon', ['name' => 'refresh'])
                        <span>Balasan belum muncul otomatis. Buka halaman tiket dan muat ulang secara berkala.</span>
                    </li>
                </ul>
            </aside>

            <section class="card bg-base-100 shadow-sm border border-base-300">
                <form method="POST" action="{{ route('tiket.store') }}" enctype="multipart/form-data"
                    class="space-y-6 p-5 sm:p-6">
                    @csrf

                    <div>
                        <label class="label mb-1" for="category">
                            <span class="label-text font-medium text-base-content">Kategori</span>
                        </label>
                        <select id="category" name="category" class="select w-full @error('category') select-error @enderror" required
                            @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                            <option value="" disabled @selected(! old('category'))>Pilih kategori</option>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <p id="category-error" class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Prioritas: 4 pilihan (2x2 di HP, 4 kolom di layar lebar), penjelasan tampil di tiap pilihan. --}}
                    <fieldset>
                        <legend class="label-text mb-2 font-medium text-base-content">Tingkat prioritas</legend>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($priorities as $value => $label)
                                <div>
                                    <input type="radio" name="priority" id="priority-{{ $value }}" value="{{ $value }}"
                                        class="peer sr-only" @checked(old('priority', $defaultPriority) === $value)>
                                    <label for="priority-{{ $value }}"
                                        class="flex h-full min-h-11 cursor-pointer flex-col gap-0.5 rounded-lg border border-base-300 bg-base-100 p-3 transition-colors hover:bg-base-200 peer-checked:border-primary peer-checked:bg-primary/10 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary motion-reduce:transition-none">
                                        <span class="text-sm font-semibold text-base-content">{{ $label }}</span>
                                        <span class="text-xs leading-snug text-base-content/70">{{ ucfirst($priorityHints[$value]) }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('priority')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label class="label mb-1" for="subject">
                            <span class="label-text font-medium text-base-content">Judul</span>
                        </label>
                        <input id="subject" name="subject" type="text" maxlength="150" required
                            class="input w-full @error('subject') input-error @enderror" value="{{ old('subject') }}"
                            placeholder="Ringkas, misalnya: Data pemohon tidak masuk sejak kemarin"
                            @error('subject') aria-invalid="true" aria-describedby="subject-error" @enderror>
                        @error('subject')
                            <p id="subject-error" class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label mb-1" for="body">
                            <span class="label-text font-medium text-base-content">Pesan</span>
                        </label>
                        <textarea id="body" name="body" rows="7" maxlength="5000" required
                            class="textarea w-full @error('body') textarea-error @enderror"
                            aria-describedby="body-hint @error('body') body-error @enderror"
                            @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                        <p id="body-hint" class="mt-1 text-xs text-base-content/70">
                            Jelaskan apa yang terjadi, kapan mulai, dan apa yang sudah Anda coba. Untuk permintaan URL
                            kustom, tulis alamat yang diminta.
                        </p>
                        @error('body')
                            <p id="body-error" class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('user.tiket._attachments')

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <button type="submit" class="btn btn-primary min-h-11" data-tk-submit data-busy-label="Mengirim…">Kirim tiket</button>
                        <a href="{{ route('tiket.index') }}" class="btn btn-ghost min-h-11">Batal</a>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast toast-top toast-end z-50" id="toastContainer"></div>
@endsection

@push('styles')
    @vite('resources/css/tickets.css')
@endpush