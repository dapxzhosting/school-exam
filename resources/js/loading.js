// Indikator loading global (semua halaman): bilah progres tipis, spinner layar penuh saat pindah halaman lambat,
// dan "pill" kecil saat permintaan (fetch) lambat. Tidak muncul untuk proses yang cepat.
(() => {
    if (window.__loadingInit) return;
    window.__loadingInit = true;

    const BAR_DELAY = 120, SLOW_NAV = 700, SLOW_FETCH = 600, FAILSAFE = 10000;
    let bar, overlay, pill, barT, overlayT, failT, locked = [];

    const mk = (cls, html) => { const d = document.createElement('div'); d.className = cls; if (html) d.innerHTML = html; document.body.appendChild(d); return d; };
    const ensure = () => {
        if (!document.body) return false;
        bar ??= mk('ld-bar');
        overlay ??= mk('ld-overlay', '<div class="ld-box" role="status" aria-live="polite"><span class="ld-spin"></span><span>Memuat…</span></div>');
        pill ??= mk('ld-pill', '<span class="ld-spin ld-spin-sm"></span><span>Memproses…</span>');
        return true;
    };

    const stopNav = () => {
        clearTimeout(barT); clearTimeout(overlayT); clearTimeout(failT);
        bar?.classList.remove('on'); overlay?.classList.remove('on');
        locked.forEach((el) => { el.disabled = false; }); locked = [];
    };
    const startNav = () => {
        if (!ensure()) return;
        clearTimeout(barT); clearTimeout(overlayT); clearTimeout(failT);
        barT = setTimeout(() => bar.classList.add('on'), BAR_DELAY);
        overlayT = setTimeout(() => overlay.classList.add('on'), SLOW_NAV);
        failT = setTimeout(stopNav, FAILSAFE); // mis. unduhan CSV: halaman tidak berpindah, jadi loading dihentikan
    };

    // Klik tautan internal
    document.addEventListener('click', (e) => {
        const a = e.target.closest?.('a[href]');
        if (!a) return;
        setTimeout(() => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle')) return;
            const href = a.getAttribute('href') || '';
            if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
            let u; try { u = new URL(a.href, location.href); } catch { return; }
            if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search && u.hash)) return;
            startNav();
        }, 0);
    });

    // Kirim formulir: tampilkan loading dan cegah klik ganda pada tombol kirim
    document.addEventListener('submit', (e) => {
        const f = e.target;
        setTimeout(() => {
            if (e.defaultPrevented || (f.target && f.target !== '_self')) return;
            startNav();
            f.querySelectorAll('button:not([type=button]):not([type=reset]), input[type=submit]').forEach((b) => { if (!b.disabled) { b.disabled = true; locked.push(b); } });
        }, 0);
    });

    // Pindah halaman dengan cara lain (form.submit(), location.href, reload)
    window.addEventListener('beforeunload', startNav);
    window.addEventListener('pageshow', (e) => { if (e.persisted) stopNav(); });

    // Permintaan fetch yang lambat (kecuali detak berkala di halaman ujian)
    const origFetch = window.fetch.bind(window);
    let pending = 0, pillT;
    window.fetch = function (input, init) {
        const url = typeof input === 'string' ? input : (input && input.url) || '';
        if (/\/guard\/(beat|init)|\/waktu|\/pantau\/data/.test(url)) return origFetch(input, init);
        pending++;
        if (pending === 1) pillT = setTimeout(() => { if (ensure()) pill.classList.add('on'); }, SLOW_FETCH);
        const done = () => { pending = Math.max(0, pending - 1); if (!pending) { clearTimeout(pillT); pill?.classList.remove('on'); } };
        const p = origFetch(input, init);
        p.then(done, done);
        return p;
    };
})();
