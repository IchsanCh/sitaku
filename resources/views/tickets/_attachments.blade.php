{{--
    Daftar lampiran satu pesan, dengan pratinjau tanpa unduh (dipakai panel user + admin).
    Klik nama = buka pratinjau (dialog, lihat resources/js/ticket-viewer.js); ikon panah = unduh.
    Tanpa JS, link tetap membuka file di tab baru.

    Variabel: $attachments (Collection<TicketAttachment>),
              $viewRoute (nama route tampil), $downloadRoute (nama route unduh)
--}}
@if ($attachments->isNotEmpty())
    <ul class="tk-att-list" role="list" aria-label="Lampiran">
        @foreach ($attachments as $attachment)
            @php
                $kind = $attachment->isImage() ? 'image' : ($attachment->isPdf() ? 'pdf' : 'file');
                $viewUrl = route($viewRoute, $attachment->id);
                $downloadUrl = route($downloadRoute, $attachment->id);
                $meta = ($kind === 'pdf' ? 'PDF' : ($kind === 'image' ? 'Gambar' : 'File')) . ' · ' . $attachment->human_size;
            @endphp
            <li class="tk-att">
                @if ($kind === 'file')
                    {{-- Tipe tak dikenal (data lama): tidak ditampilkan di browser, hanya diunduh. --}}
                    <a class="tk-att__open" href="{{ $downloadUrl }}">
                        <span class="tk-att__thumb" aria-hidden="true">@include('tickets._icon', ['name' => 'document'])</span>
                        <span class="tk-att__text">
                            <span class="tk-att__name" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</span>
                            <span class="tk-att__meta">{{ $meta }}</span>
                        </span>
                    </a>
                @else
                    <a class="tk-att__open" href="{{ $viewUrl }}" target="_blank" rel="noopener"
                        data-tk-view data-kind="{{ $kind }}" data-name="{{ $attachment->original_name }}"
                        data-meta="{{ $meta }}" data-download="{{ $downloadUrl }}">
                        <span class="tk-att__thumb" aria-hidden="true">
                            @if ($kind === 'image')
                                <img src="{{ $viewUrl }}" alt="" width="44" height="44" loading="lazy" decoding="async">
                            @else
                                @include('tickets._icon', ['name' => 'document'])
                            @endif
                        </span>
                        <span class="tk-att__text">
                            <span class="tk-att__name" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</span>
                            <span class="tk-att__meta">{{ $meta }} · Lihat</span>
                        </span>
                    </a>
                @endif
                <a class="tk-att__dl" href="{{ $downloadUrl }}" aria-label="Unduh {{ $attachment->original_name }}" title="Unduh">
                    @include('tickets._icon', ['name' => 'download'])
                </a>
            </li>
        @endforeach
    </ul>
@endif