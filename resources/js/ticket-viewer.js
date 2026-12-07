// Pratinjau lampiran tiket (gambar + PDF) tanpa unduh -- dipakai panel user dan panel admin.
//
// - Link lampiran bertanda [data-tk-view]. Tanpa JS / tanpa <dialog>, link itu tetap
//   jalan biasa (buka di tab baru), jadi ini murni peningkatan.
// - Gambar: <img> biasa. PDF: dirender ke <canvas> pakai pdf.js, bukan <iframe>/<embed>,
//   karena Chrome Android & sebagian WebView tidak bisa menampilkan PDF di iframe
//   (malah memicu unduhan). pdf.js baru di-load saat PDF pertama dibuka (lazy chunk).
// - Memakai build "legacy" pdf.js supaya jalan di HP/browser yang agak lama.
// - Sisi server menyajikan file dari route khusus yang mengecek hak akses; file asli
//   tidak pernah bisa diakses lewat URL publik.

const ICON = {
    prev: "M15.75 19.5 8.25 12l7.5-7.5",
    next: "m8.25 4.5 7.5 7.5-7.5 7.5",
    close: "M6 18 18 6M6 6l12 12",
    download:
        "M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3",
};

const svg = (d) =>
    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;

const MAX_CANVAS_PIXELS = 8_000_000; // batas aman memori canvas (iOS Safari ±16 juta)

let dialog = null;
let ui = null;
let items = [];
let index = 0;
let loadToken = 0; // naik tiap ganti lampiran; hasil async dari lampiran lama dibuang
let pdfState = null;
let observer = null;

function build() {
    if (dialog) return;

    dialog = document.createElement("dialog");
    dialog.className = "tk-viewer";
    dialog.setAttribute("aria-labelledby", "tk-viewer-title");
    dialog.innerHTML = `
        <div class="tk-viewer__panel">
            <header class="tk-viewer__bar">
                <div class="tk-viewer__meta">
                    <h2 class="tk-viewer__title" id="tk-viewer-title"></h2>
                    <p class="tk-viewer__sub" aria-live="polite"></p>
                </div>
                <div class="tk-viewer__actions">
                    <button type="button" class="tk-viewer__btn" data-act="prev" aria-label="Lampiran sebelumnya">${svg(ICON.prev)}</button>
                    <button type="button" class="tk-viewer__btn" data-act="next" aria-label="Lampiran berikutnya">${svg(ICON.next)}</button>
                    <a class="tk-viewer__btn tk-viewer__btn--text" data-act="download" href="#">${svg(ICON.download)}<span>Unduh</span></a>
                    <button type="button" class="tk-viewer__btn" data-act="close" aria-label="Tutup pratinjau">${svg(ICON.close)}</button>
                </div>
            </header>
            <div class="tk-viewer__stage" tabindex="0" role="region" aria-label="Isi lampiran"></div>
        </div>`;

    document.body.appendChild(dialog);

    ui = {
        title: dialog.querySelector(".tk-viewer__title"),
        sub: dialog.querySelector(".tk-viewer__sub"),
        stage: dialog.querySelector(".tk-viewer__stage"),
        prev: dialog.querySelector('[data-act="prev"]'),
        next: dialog.querySelector('[data-act="next"]'),
        download: dialog.querySelector('[data-act="download"]'),
        close: dialog.querySelector('[data-act="close"]'),
    };

    ui.close.addEventListener("click", () => dialog.close());
    ui.prev.addEventListener("click", () => step(-1));
    ui.next.addEventListener("click", () => step(1));

    // Klik di luar panel (area gelap) menutup.
    dialog.addEventListener("click", (e) => {
        if (e.target === dialog) dialog.close();
    });

    dialog.addEventListener("keydown", (e) => {
        if (items.length < 2) return;
        if (e.key === "ArrowLeft") {
            e.preventDefault();
            step(-1);
        } else if (e.key === "ArrowRight") {
            e.preventDefault();
            step(1);
        }
    });

    // Esc, tombol tutup, dan dialog.close() semuanya berakhir di sini.
    dialog.addEventListener("close", () => {
        loadToken++;
        cleanupPdf();
        ui.stage.replaceChildren();
        document.documentElement.classList.remove("tk-viewer-open");
    });
}

function step(delta) {
    if (items.length < 2) return;
    show((index + delta + items.length) % items.length);
}

function setMessage(text, link) {
    const box = document.createElement("div");
    box.className = "tk-viewer__msg";
    const p = document.createElement("p");
    p.textContent = text;
    box.appendChild(p);
    if (link) {
        const a = document.createElement("a");
        a.href = link;
        a.textContent = "Unduh file";
        box.appendChild(a);
    }
    ui.stage.className = "tk-viewer__stage";
    ui.stage.replaceChildren(box);
}

function cleanupPdf() {
    if (observer) {
        observer.disconnect();
        observer = null;
    }
    if (pdfState) {
        const { task } = pdfState;
        pdfState = null;
        try {
            Promise.resolve(task?.destroy?.()).catch(() => {});
        } catch (_) {
            /* sudah dibuang */
        }
    }
}

function show(i) {
    index = i;
    const item = items[i];
    const token = ++loadToken;

    cleanupPdf();
    ui.title.textContent = item.name;
    ui.sub.textContent =
        items.length > 1
            ? `${i + 1} dari ${items.length} · ${item.meta}`
            : item.meta;
    ui.prev.hidden = ui.next.hidden = items.length < 2;
    ui.download.href = item.download;
    ui.stage.scrollTop = 0;
    setMessage("Memuat…");

    if (item.kind === "pdf") {
        renderPdf(item, token);
    } else {
        renderImage(item, token);
    }
}

function renderImage(item, token) {
    const img = new Image();
    img.className = "tk-viewer__img";
    img.alt = item.name;
    img.decoding = "async";
    img.addEventListener("load", () => {
        if (token !== loadToken) return;
        ui.stage.className = "tk-viewer__stage tk-viewer__stage--image";
        ui.stage.replaceChildren(img);
    });
    img.addEventListener("error", () => {
        if (token !== loadToken) return;
        setMessage("Gambar tidak bisa ditampilkan.", item.download);
    });
    img.src = item.src;
}

async function renderPdf(item, token) {
    try {
        const [pdfjs, worker] = await Promise.all([
            import("pdfjs-dist/legacy/build/pdf.mjs"),
            import("pdfjs-dist/legacy/build/pdf.worker.min.mjs?url"),
        ]);
        if (token !== loadToken) return;

        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

        // Tanpa eval & tanpa XFA: JavaScript di dalam PDF tidak pernah dijalankan.
        // disableRange/disableStream: route lampiran menyajikan file utuh (maks 5 MB).
        const task = pdfjs.getDocument({
            url: item.src,
            withCredentials: true,
            isEvalSupported: false,
            enableXfa: false,
            disableRange: true,
            disableStream: true,
        });
        pdfState = { task };

        const pdf = await task.promise;
        if (token !== loadToken) {
            task.destroy();
            return;
        }

        const first = await pdf.getPage(1);
        const base = first.getViewport({ scale: 1 });
        first.cleanup();
        if (token !== loadToken) return;

        const wrap = document.createElement("div");
        wrap.className = "tk-pdf";
        const holders = [];
        for (let n = 1; n <= pdf.numPages; n++) {
            const holder = document.createElement("div");
            holder.className = "tk-pdf__page";
            holder.dataset.page = String(n);
            holder.style.aspectRatio = `${base.width} / ${base.height}`;
            wrap.appendChild(holder);
            holders.push(holder);
        }

        ui.stage.className = "tk-viewer__stage";
        ui.stage.replaceChildren(wrap);
        ui.sub.textContent =
            (items.length > 1 ? `${index + 1} dari ${items.length} · ` : "") +
            `${item.meta} · ${pdf.numPages} halaman`;

        // Halaman dirender saat mendekati layar, satu per satu (hemat memori di HP).
        const queue = [];
        let busy = false;
        const pump = async () => {
            if (busy) return;
            busy = true;
            while (queue.length && token === loadToken) {
                const holder = queue.shift();
                await renderPage(pdf, holder, token);
            }
            busy = false;
        };

        const obs = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (!entry.isIntersecting) continue;
                    obs.unobserve(entry.target);
                    queue.push(entry.target);
                }
                pump();
            },
            { root: ui.stage, rootMargin: "800px 0px" },
        );
        observer = obs;
        holders.forEach((h) => obs.observe(h));
    } catch (err) {
        if (token !== loadToken) return;
        console.error("[ticket-viewer] gagal memuat PDF", err);
        setMessage(
            "PDF tidak bisa ditampilkan. Coba unduh file-nya.",
            item.download,
        );
    }
}

async function renderPage(pdf, holder, token) {
    try {
        const page = await pdf.getPage(Number(holder.dataset.page));
        if (token !== loadToken) return;

        const natural = page.getViewport({ scale: 1 });
        const cssWidth =
            holder.clientWidth || ui.stage.clientWidth || natural.width;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);

        let scale = (cssWidth / natural.width) * dpr;
        const pixels = natural.width * natural.height * scale * scale;
        if (pixels > MAX_CANVAS_PIXELS)
            scale *= Math.sqrt(MAX_CANVAS_PIXELS / pixels);

        const viewport = page.getViewport({ scale });
        const canvas = document.createElement("canvas");
        canvas.width = Math.max(1, Math.floor(viewport.width));
        canvas.height = Math.max(1, Math.floor(viewport.height));

        await page.render({
            canvasContext: canvas.getContext("2d", { alpha: false }),
            viewport,
        }).promise;
        if (token !== loadToken) return;

        holder.style.aspectRatio = `${natural.width} / ${natural.height}`;
        holder.dataset.state = "done";
        holder.replaceChildren(canvas);
        page.cleanup();
    } catch (err) {
        if (token !== loadToken) return;
        holder.dataset.state = "error";
        holder.textContent = `Halaman ${holder.dataset.page} gagal dimuat`;
    }
}

function readItem(node) {
    return {
        node,
        kind: node.dataset.kind === "pdf" ? "pdf" : "image",
        src: node.getAttribute("href"),
        download: node.dataset.download || node.getAttribute("href"),
        name: node.dataset.name || "Lampiran",
        meta: node.dataset.meta || "",
    };
}

document.addEventListener("click", (e) => {
    const link =
        e.target instanceof Element ? e.target.closest("[data-tk-view]") : null;
    if (!link) return;

    // Biarkan perilaku bawaan (tab baru) untuk klik tengah / modifier, atau browser tanpa <dialog>.
    if (
        e.defaultPrevented ||
        e.button !== 0 ||
        e.metaKey ||
        e.ctrlKey ||
        e.shiftKey ||
        e.altKey
    )
        return;
    if (typeof HTMLDialogElement === "undefined") return;

    e.preventDefault();
    build();

    items = Array.from(document.querySelectorAll("[data-tk-view]")).map(
        readItem,
    );
    const start = items.findIndex((it) => it.node === link);

    document.documentElement.classList.add("tk-viewer-open");
    if (!dialog.open) dialog.showModal();
    show(start < 0 ? 0 : start);
});
