<x-app-layout><x-slot name="header"><a href="{{ route('guru.rekap',$exam) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke rekap</a>
 <h1 class="h3 fw-bold mb-1 mt-1">Pantau langsung: {{ $exam->title }}</h1>
 <p class="text-secondary mb-0">Diperbarui otomatis tiap 8 detik · terakhir <span id="mon-time">-</span> · batas pelanggaran {{ $max }}x</p></x-slot>

<div class="row g-3 mb-4" id="mon-sum">
 @foreach([['berlangsung','Mengerjakan','pencil-square'],['belum','Belum mulai','hourglass'],['selesai','Selesai','check2-circle'],['melanggar','Melanggar','shield-exclamation'],['offline','Offline','wifi-off']] as [$k,$l,$ic])
 <div class="col-6 col-md"><div class="card p-3"><div class="text-secondary small"><i class="bi bi-{{ $ic }} me-1"></i>{{ $l }}</div><div class="fs-3 fw-bold lh-1 mt-1" data-sum="{{ $k }}">0</div></div></div>
 @endforeach
</div>

<div class="row g-3 mb-4">
 <div class="col-12 col-lg-5"><form method="POST" action="{{ route('guru.tambahwaktu',$exam) }}" class="card p-3 h-100">@csrf
  <h2 class="h6 mb-1"><i class="bi bi-clock-history me-1"></i>Tambah waktu untuk semua yang sedang mengerjakan</h2>
  <p class="small text-secondary">Siswa yang sudah selesai tidak terpengaruh.</p>
  <div class="d-flex gap-2"><input type="number" name="minutes" min="1" max="120" value="10" class="form-control" style="max-width:7rem" aria-label="Menit"><button class="btn btn-primary">Tambah menit</button></div>
 </form></div>
 <div class="col-12 col-lg-7"><form method="POST" action="{{ route('guru.pengumuman',$exam) }}" class="card p-3 h-100">@csrf
  <h2 class="h6 mb-1"><i class="bi bi-megaphone me-1"></i>Kirim pengumuman ke peserta</h2>
  <p class="small text-secondary">Muncul di layar siswa dalam maksimal 15 detik.</p>
  <div class="d-flex gap-2"><input name="body" maxlength="300" required class="form-control" placeholder="Contoh: Soal nomor 12 diperbaiki, baca ulang ya." aria-label="Isi pengumuman"><button class="btn btn-primary">Kirim</button></div>
  <div id="mon-ann" class="small text-secondary mt-2"></div>
 </form></div>
</div>

<div class="card">
 <div class="d-flex flex-wrap gap-2 p-3 pb-0 align-items-center justify-content-between">
  <h2 class="h6 mb-0">Daftar siswa</h2>
  <div class="d-flex gap-2"><input id="f-q" class="form-control form-control-sm" placeholder="Cari nama / NIS" style="max-width:12rem">
   <select id="f-s" class="form-select form-select-sm" style="max-width:11rem"><option value="">Semua status</option><option value="berlangsung">Mengerjakan</option><option value="belum">Belum mulai</option><option value="selesai">Selesai</option><option value="melanggar">Melanggar</option><option value="offline">Offline</option></select></div>
 </div>
 <div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr><th class="ps-4">Siswa</th><th>Status</th><th style="min-width:9rem">Progres</th><th>Pelanggaran</th><th>Sisa waktu</th><th>Koneksi</th><th class="text-end pe-4">Aksi</th></tr></thead>
  <tbody id="mon-body"><tr><td colspan="7" class="text-center text-secondary py-4">Memuat…</td></tr></tbody></table></div>
</div>

{{-- Modal: tambah waktu 1 siswa --}}
<div class="modal fade" id="mTime" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('guru.tambahwaktu',$exam) }}" class="modal-content rounded-4 border-0">@csrf
 <input type="hidden" name="session_id" id="mt-id">
 <div class="modal-header border-0"><h5 class="modal-title">Tambah waktu: <span id="mt-n"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><label class="form-label small text-secondary">Tambahan waktu (menit)</label><input type="number" name="minutes" min="1" max="120" value="10" class="form-control"></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Tambah</button></div></form></div></div>
{{-- Modal: buka kembali sesi yang sudah selesai --}}
<div class="modal fade" id="mRo" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="rof" method="POST" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Buka kembali: <span id="ro-n"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><p class="small text-secondary">Jawaban tetap tersimpan, pelanggaran direset, dan waktu dijamin cukup sesuai menit di bawah.</p>
  <label class="form-label small text-secondary">Sisa waktu minimal (menit)</label><input type="number" name="minutes" min="1" max="120" value="15" class="form-control"></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Buka kembali</button></div></form></div></div>

<script>
(()=>{
 const DATA="{{ route('guru.pantau.data',$exam) }}", FIN="{{ route('guru.paksaselesai','__ID__') }}", RO="{{ route('guru.bukakembali','__ID__') }}", CSRF=document.querySelector('meta[name=csrf-token]').content;
 const $=id=>document.getElementById(id); let last=null;
 const el=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e;};
 const ST={berlangsung:['Mengerjakan','warning'],belum:['Belum mulai','secondary'],selesai:['Selesai','success']};
 const mmss=s=>Math.floor(s/60)+':'+String(s%60).padStart(2,'0');
 const modal=id=>bootstrap.Modal.getOrCreateInstance($(id));
 function btn(label,cls,fn){const b=el('button','btn btn-sm '+cls,label);b.type='button';b.onclick=fn;return b;}
 function finForm(r){
  const f=el('form','d-inline'); f.method='POST'; f.action=FIN.replace('__ID__',r.session_id);
  f.dataset.title='Selesaikan ujian siswa ini?'; f.dataset.confirm=r.name+': jawaban yang sudah masuk dinilai dan siswa tidak bisa melanjutkan.'; f.dataset.variant='warning'; f.dataset.icon='stop-circle'; f.dataset.okText='Ya, selesaikan';
  const t=document.createElement('input'); t.type='hidden'; t.name='_token'; t.value=CSRF; f.appendChild(t);
  const b=el('button','btn btn-sm btn-outline-danger','Selesaikan'); f.appendChild(b); return f;
 }
 function match(r){
  const q=$('f-q').value.trim().toLowerCase(), s=$('f-s').value;
  if(q&&!(r.name.toLowerCase().includes(q)||String(r.nis||'').toLowerCase().includes(q)))return false;
  if(!s)return true; if(s==='melanggar')return r.violations>0; if(s==='offline')return r.status==='berlangsung'&&!r.online; return r.status===s;
 }
 function render(d){
  last=d; $('mon-time').textContent=d.time;
  document.querySelectorAll('[data-sum]').forEach(e=>e.textContent=d.summary[e.dataset.sum]??0);
  $('mon-ann').textContent=d.announcements.length?'Terakhir dikirim: '+d.announcements.map(a=>a.at+' — '+a.body).slice(0,2).join(' | '):'';
  const tb=$('mon-body'); tb.replaceChildren(); const rows=d.rows.filter(match);
  if(!rows.length){const tr=el('tr'),td=el('td','text-center text-secondary py-4','Tidak ada siswa yang cocok.');td.colSpan=7;tr.appendChild(td);tb.appendChild(tr);return;}
  rows.forEach(r=>{
   const tr=el('tr'); const who=el('td','ps-4'); who.appendChild(el('div','fw-semibold',r.name)); who.appendChild(el('div','small text-secondary font-monospace',(r.nis||'')+' · '+r.class)); tr.appendChild(who);
   const st=el('td'); st.appendChild(el('span','badge text-bg-'+ST[r.status][1],ST[r.status][0])); tr.appendChild(st);
   const pr=el('td'); if(r.status==='belum'){pr.textContent='-';}else{
    pr.appendChild(el('div','small',r.answered+' / '+r.total)); const bar=el('div'); bar.style.cssText='height:.5rem;border:1px solid #cbd5e1;border-radius:99px;overflow:hidden;background:#fff';
    const fill=el('div'); fill.style.cssText='height:100%;background:#0f172a;width:'+(r.total?Math.round(r.answered/r.total*100):0)+'%'; bar.appendChild(fill); pr.appendChild(bar);} tr.appendChild(pr);
   const vi=el('td'); vi.appendChild(r.violations?el('span','badge text-bg-'+(r.violations>=({{ $max }})?'danger':'warning'),r.violations+'x'):el('span','text-secondary','0')); tr.appendChild(vi);
   tr.appendChild(el('td','font-monospace',r.left==null?(r.status==='selesai'&&r.score!=null?'Nilai '+r.score:'-'):mmss(r.left)));
   const cn=el('td'); if(r.status==='berlangsung'){const on=el('span',r.online?'text-success':'text-danger',r.online?'● Online':'● Offline');cn.appendChild(on);}else cn.textContent='-'; tr.appendChild(cn);
   const ac=el('td','text-end pe-4 text-nowrap');
   if(r.status==='berlangsung'){ac.appendChild(btn('+ Waktu','btn-outline-primary me-1',()=>{$('mt-id').value=r.session_id;$('mt-n').textContent=r.name;modal('mTime').show();}));ac.appendChild(finForm(r));}
   else if(r.status==='selesai'){ac.appendChild(btn('Buka kembali','btn-outline-primary',()=>{$('rof').action=RO.replace('__ID__',r.session_id);$('ro-n').textContent=r.name;modal('mRo').show();}));}
   tr.appendChild(ac); tb.appendChild(tr);
  });
 }
 async function load(){
  if(document.hidden)return;
  try{const r=await fetch(DATA,{headers:{Accept:'application/json'}});if(r.ok)render(await r.json());}catch(e){$('mon-time').textContent='gagal memuat — mencoba lagi';}
 }
 ['input','change'].forEach(ev=>{$('f-q').addEventListener(ev,()=>last&&render(last));$('f-s').addEventListener(ev,()=>last&&render(last));});
 document.addEventListener('visibilitychange',load);
 load(); setInterval(load,8000);
})();
</script></x-app-layout>
