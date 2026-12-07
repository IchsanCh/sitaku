{{-- Field lampiran (dipakai form buat tiket & form balas). Satu per halaman: id tetap "attachments". --}}
<div>
    <label class="label mb-1" for="attachments">
        <span class="label-text font-medium text-base-content">Lampiran <span class="font-normal text-base-content/70">(opsional)</span></span>
    </label>
    <input id="attachments" name="attachments[]" type="file" multiple
        accept=".jpg,.jpeg,.png,.webp,.pdf"
        class="file-input w-full" aria-describedby="attachments-hint attachments-error attachments-list">
    <p id="attachments-hint" class="mt-1 text-xs text-base-content/70">
        Maksimal {{ \App\Models\Ticket::MAX_FILES }} file, {{ \App\Models\Ticket::MAX_FILE_KB / 1024 }} MB per file. Format JPG, PNG, WEBP, atau PDF.
    </p>
    <p id="attachments-error" class="mt-1 text-sm text-error" role="alert" hidden></p>
    @error('attachments')
        <p class="mt-1 text-sm text-error">{{ $message }}</p>
    @enderror
    @foreach ($errors->get('attachments.*') as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-sm text-error">{{ $message }}</p>
        @endforeach
    @endforeach
    <ul id="attachments-list" class="mt-2 space-y-1 text-sm text-base-content/80"></ul>
</div>

<script>
    // Cek di browser sebelum upload: file yang kelewat besar sering ditolak server/web server
    // dengan halaman error yang membingungkan. Pengecekan resmi tetap di server.
    (function() {
        const input = document.getElementById('attachments');
        if (!input) return;
        const MAX_FILES = {{ \App\Models\Ticket::MAX_FILES }};
        const MAX_BYTES = {{ \App\Models\Ticket::MAX_FILE_KB }} * 1024;
        const error = document.getElementById('attachments-error');
        const list = document.getElementById('attachments-list');

        function size(bytes) {
            return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        input.addEventListener('change', function() {
            const files = Array.from(input.files);
            let message = '';
            if (files.length > MAX_FILES) message = 'Maksimal ' + MAX_FILES + ' file per pesan.';
            else if (files.some(function(f) { return f.size > MAX_BYTES; })) message = 'Ukuran tiap file maksimal {{ \App\Models\Ticket::MAX_FILE_KB / 1024 }} MB.';

            list.replaceChildren();
            if (message) {
                input.value = '';
                error.textContent = message;
                error.hidden = false;
                return;
            }
            error.hidden = true;
            files.forEach(function(f) {
                const li = document.createElement('li');
                li.textContent = f.name + ' (' + size(f.size) + ')';
                list.appendChild(li);
            });
        });

        // Cegah kirim dobel (tiket/balasan ganda kalau tombol ditekan dua kali atau koneksi lambat).
        const form = input.closest('form');
        const submit = form ? form.querySelector('[data-tk-submit]') : null;
        if (form && submit) {
            form.addEventListener('submit', function(e) {
                if (form.dataset.sending === '1') {
                    e.preventDefault();
                    return;
                }
                form.dataset.sending = '1';
                if (!submit.hasAttribute('data-idle-label')) submit.setAttribute('data-idle-label', submit.textContent.trim());
                // Ditunda satu tick: menonaktifkan tombol sebelum submit selesai bisa membatalkan pengiriman.
                setTimeout(function() {
                    submit.disabled = true;
                    submit.textContent = submit.getAttribute('data-busy-label') || 'Mengirim…';
                }, 0);
            });
            // Kembali lewat tombol Back (halaman dari cache): form harus bisa dipakai lagi.
            window.addEventListener('pageshow', function(e) {
                if (!e.persisted) return;
                form.dataset.sending = '0';
                submit.disabled = false;
                submit.textContent = submit.getAttribute('data-idle-label') || submit.textContent;
            });
        }
    })();
</script>