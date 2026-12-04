<div class="modal" id="cfm" tabindex="-1" aria-labelledby="cfm-t" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-body px-6 py-7 text-center">
   <div id="cfm-ic" class="mb-3 text-5xl"></div>
   <h2 id="cfm-t" class="mb-2 text-xl font-bold text-slate-900"></h2>
   <p id="cfm-m" class="mb-0 text-sm leading-6 text-slate-500"></p>
  </div>
  <div class="modal-footer justify-center gap-2">
   <button type="button" class="btn btn-light px-5" data-bs-dismiss="modal">Batal</button>
   <button type="button" id="cfm-ok" class="btn px-5"></button>
  </div>
 </div></div>
</div>
<div id="toasts" class="position-fixed bottom-0 end-0 z-50 flex w-full max-w-sm flex-col gap-2 p-4"></div>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@11.18.2/dist/motion.js"></script>
<script>
window.addEventListener('DOMContentLoaded', () => {
 const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
 const { animate, stagger } = window.Motion || {};
 const mo = !RM && animate;                       // Motion aktif?
 // ---- GSAP: masuk halaman, hitung naik, bar progres ----
 if (window.gsap && !RM) {
  gsap.from('.navbar', { y: -56, opacity: 0, duration: .5, ease: 'power3.out' });
  gsap.from('.container .card, .container .alert', { y: 22, opacity: 0, duration: .55, ease: 'power3.out', stagger: .07, delay: .1, clearProps: 'transform,opacity' });
  gsap.from('body > div > .text-center', { y: -20, opacity: 0, duration: .6, ease: 'back.out(1.7)' });
  document.querySelectorAll('.fs-4.fw-bold.lh-1').forEach(el => { const to = parseInt(el.textContent); if (isNaN(to)) return; const o = { v: 0 }; gsap.to(o, { v: to, duration: 1.1, ease: 'power2.out', onUpdate: () => el.textContent = Math.round(o.v) }); });
  document.querySelectorAll('.bar[data-w]').forEach(b => { b.style.width = '0%'; gsap.to(b, { width: b.dataset.w + '%', duration: 1, ease: 'power3.out', delay: .3 }); });
 } else document.querySelectorAll('.bar[data-w]').forEach(b => b.style.width = b.dataset.w + '%');
 // ---- Motion: baris tabel & item daftar masuk bergantian ----
 if (mo) {
  const rows = [...document.querySelectorAll('tbody tr, .list-group-item')].slice(0, 40);
  if (rows.length) animate(rows, { opacity: [0, 1], transform: ['translateX(-12px)', 'translateX(0px)'] }, { delay: stagger(.03), duration: .35 });
  document.addEventListener('show.bs.modal', e => { const c = e.target.querySelector('.modal-content'); if (c) animate(c, { opacity: [0, 1], scale: [.9, 1] }, { type: 'spring', stiffness: 380, damping: 26 }); });
  let pressed = null;
  document.addEventListener('pointerdown', e => { pressed = e.target.closest('.btn:not(:disabled)'); if (pressed) animate(pressed, { scale: .95 }, { duration: .1 }); });
  document.addEventListener('pointerup', () => { if (pressed) { animate(pressed, { scale: 1 }, { type: 'spring', stiffness: 500, damping: 18 }); pressed = null; } });
 }
 // ---- Toast ----
 window.toast = (msg, variant = 'primary') => {
  const el = document.createElement('div'); el.className = 'toast align-items-center text-bg-' + variant + ' border-0 show mb-2';
  el.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  el.querySelector('.toast-body').textContent = msg; document.getElementById('toasts').appendChild(el);
  if (mo) animate(el, { opacity: [0, 1], x: [40, 0] }, { type: 'spring', stiffness: 300, damping: 24 });
  setTimeout(() => el.remove(), 6000);
 };
 // ---- Dialog konfirmasi global: <form data-confirm="..." data-title data-variant data-icon data-ok-text data-confirm-fn> ----
 const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('cfm')); let pending = null;
 document.addEventListener('submit', e => {
  const f = e.target; if (!f.dataset || (!f.dataset.confirm && !f.dataset.confirmFn) || f.dataset.confirmed === '1') return;
  e.preventDefault(); pending = f;
  const v = f.dataset.variant || 'danger', fn = f.dataset.confirmFn;
  document.getElementById('cfm-t').textContent = f.dataset.title || 'Yakin?';
  document.getElementById('cfm-m').textContent = fn && window[fn] ? window[fn]() : (f.dataset.confirm || '');
  document.getElementById('cfm-ic').innerHTML = '<i class="bi bi-' + (f.dataset.icon || 'exclamation-triangle') + ' text-' + v + '"></i>';
  const ok = document.getElementById('cfm-ok'); ok.className = 'btn px-4 btn-' + v; ok.textContent = f.dataset.okText || 'Ya'; modal.show();
 }, true);
 document.getElementById('cfm-ok').onclick = () => { if (!pending) return; const f = pending; pending = null; f.dataset.confirmed = '1'; modal.hide(); f.submit(); };
});
</script>
