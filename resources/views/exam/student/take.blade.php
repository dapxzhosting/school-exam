<x-app-layout><x-slot name="header"><h1 class="fs-6 fw-semibold text-secondary mb-0">{{ $session->exam->title }}</h1></x-slot>
<x-slot name="examBar">
 <div class="d-flex align-items-center flex-wrap gap-2 gap-sm-3">
  <div class="text-truncate fw-semibold d-none d-lg-block" style="max-width:22rem">{{ $session->exam->title }}</div>
  <span id="cur-q" class="cur-q ms-lg-auto"></span><div class="d-flex align-items-center gap-2 text-secondary"><i class="bi bi-stopwatch fs-5"></i><span class="small d-none d-sm-inline">Sisa waktu</span><span id="timer" class="fw-bold font-monospace text-dark" style="font-size:1.55rem;line-height:1"></span></div>
 </div>
</x-slot>
<div id="warn" class="d-none"></div>
<div class="modal fade" id="vio" tabindex="-1" data-bs-backdrop="static"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4 border-0 text-center p-4">
 <div class="display-4 text-danger"><i class="bi bi-exclamation-octagon"></i></div><h5 class="fw-bold mt-2">Peringatan pelanggaran</h5>
 <p class="text-secondary">Kamu meninggalkan halaman ujian. Pelanggaran: <b id="vio-n"></b>. Ujian otomatis dikumpulkan jika batas tercapai.</p>
 <button class="btn btn-danger px-4 mx-auto" data-bs-dismiss="modal">Saya mengerti</button></div></div></div>
@foreach($questions as $i=>$q)
<div class="q card p-4 {{ $i ? 'd-none' : '' }}" id="q{{ $i }}" data-id="{{ $q->id }}">
 <p class="mb-3"><span class="fw-bold text-primary">{{ $i+1 }}.</span> {!! nl2br(e($q->body)) !!}</p>
 @if($q->type==='mcq')<div class="list-group">@foreach($q->options as $o)<label class="list-group-item list-group-item-action d-flex gap-3"><input class="form-check-input mt-1" type="radio" autocomplete="off" name="q{{ $q->id }}" value="{{ $o->id }}" @checked(($answers[$q->id]->option_id ?? null)==$o->id)><span>{{ $o->label }}</span></label>@endforeach</div>
 @else<textarea name="q{{ $q->id }}" rows="7" autocomplete="off" class="form-control" placeholder="Tulis jawabanmu di sini...">{{ $answers[$q->id]->text ?? '' }}</textarea>@endif
 <div class="q-foot">
  <button type="button" onclick="go({{ $i-1 }})" class="btn"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
  <button type="button" onclick="go({{ $i+1 }})" class="btn">Berikutnya <i class="bi bi-chevron-right"></i></button>
 </div>
</div>@endforeach
@php $finVisible = $questions->every(fn ($q) => isset($answers[$q->id]) && (($answers[$q->id]->option_id ?? null) || trim((string) ($answers[$q->id]->text ?? '')) !== '')); @endphp
<div id="fin-wrap" class="fin-wrap {{ $finVisible ? '' : 'd-none' }}"><form id="fin" method="POST" action="{{ route('siswa.finish',$session) }}" data-confirm-fn="finMsg" data-title="Selesaikan ujian?" data-variant="success" data-icon="check2-circle" data-ok-text="Ya, selesaikan">@csrf<button class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Selesai</button></form></div>
<div class="nav-box">
 <div class="nav-title"><span>Nomor soal</span><span class="nav-legend"><span><i class="on"></i>Dijawab</span><span><i></i>Belum</span></span></div>
 <div class="question-nav d-flex flex-wrap gap-1 mb-3">@foreach($questions as $i=>$q)<button type="button" id="nb{{ $i }}" data-ans="{{ isset($answers[$q->id]) ? 1 : 0 }}" data-flag="0" onclick="go({{ $i }})" class="btn btn-sm btn-outline-secondary" style="width:2.5rem">{{ $i+1 }}</button>@endforeach</div>
</div>
<script>
const total={{ $questions->count() }}, csrf=document.querySelector('meta[name=csrf-token]').content, H={'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf};
let cur=0, left={{ $remaining }}, t;
function paint(i){const b=document.getElementById('nb'+i);b.className='btn btn-sm '+(b.dataset.flag==='1'?'btn-warning':b.dataset.ans==='1'?'btn-success':'btn-outline-secondary')+(i===cur?' border-3 border-dark':'');}
function go(n){const o=cur;document.getElementById('q'+cur).classList.add('d-none');cur=Math.max(0,Math.min(total-1,n));document.getElementById('q'+cur).classList.remove('d-none');paint(o);paint(cur);}
function save(box,payload){
 fetch("{{ route('siswa.answer',$session) }}",{method:'POST',headers:H,body:JSON.stringify({question_id:box.dataset.id,...payload})})
 .then(r=>{if(r.ok){const i=[...document.querySelectorAll('.q')].indexOf(box);document.getElementById('nb'+i).dataset.ans='1';paint(i);}else if(r.status==409)location.reload();});
}
document.querySelectorAll('.q').forEach(b=>{
 b.querySelectorAll('input[type=radio]').forEach(i=>i.onchange=()=>save(b,{option_id:i.value}));
 const ta=b.querySelector('textarea'); if(ta) ta.oninput=()=>{clearTimeout(t);t=setTimeout(()=>save(b,{text:ta.value}),600);};
});
for(let i=0;i<total;i++)paint(i);
// Anti-curang: batas pelanggaran ditentukan server
function violation(type){
 fetch("{{ route('siswa.pelanggaran',$session) }}",{method:'POST',headers:H,body:JSON.stringify({type}),keepalive:true})
 .then(r=>{if(!r.ok)throw new Error('HTTP '+r.status);return r.json();}).then(d=>{
  if(d.finished){showEnd();return;}
  const w=document.getElementById('warn');
  w.textContent='Pelanggaran '+d.count+' dari '+d.max+': jangan meninggalkan halaman ujian. Pada pelanggaran ke-'+d.max+' ujian otomatis dikumpulkan.';
  showVio(d);
 }).catch(error=>{
  console.error('Gagal mencatat pelanggaran ujian:',error);
  if(window.queueViolation)queueViolation(type);
  const w=document.getElementById('warn');
  w.className='alert alert-danger mt-3';
  w.textContent='Pelanggaran tidak dapat dikirim ke server. Hubungi pengawas ujian.';
 });
}
let pageAway=document.hidden||document.visibilityState==='hidden'||!document.hasFocus();
let awayReported=false,stableFrames=0,lastFrame=performance.now(),skipNextFrameGap=false;
function reportAway(type){
 if(awayReported)return;
 awayReported=true;stableFrames=0;violation(type);
}
function checkPageState(){
 const hidden=document.hidden||document.visibilityState==='hidden';
 const away=hidden||!document.hasFocus();
 if(away&&!pageAway)reportAway(hidden?'pindah_tab':'keluar_jendela');
 pageAway=away;
}
document.addEventListener('visibilitychange',checkPageState);
window.addEventListener('blur',()=>{
 if(!pageAway)reportAway('keluar_jendela');
 pageAway=true;
});
window.addEventListener('focus',()=>{
 pageAway=false;
 if(awayReported){
  awayReported=false;
  stableFrames=0;
  skipNextFrameGap=true;
 }
});
// Fallback for extensions that suppress visibilitychange but leave hasFocus intact.
setInterval(checkPageState,1000);
// Background tabs pause animation frames even when visibility events are blocked.
function checkFrameGap(now){
 const gap=now-lastFrame;
 const reportGap=gap>2500&&!skipNextFrameGap;
 skipNextFrameGap=false;
 if(reportGap)reportAway('frame_pause');
 lastFrame=now;
 const visible=!document.hidden&&document.visibilityState!=='hidden';
 pageAway=!visible||!document.hasFocus();
 if(visible){
  if(++stableFrames>=3)awayReported=false;
 }else{
  stableFrames=0;
 }
 requestAnimationFrame(checkFrameGap);
}
requestAnimationFrame(checkFrameGap);
const el=document.getElementById('timer'), f=document.getElementById('fin');
const timeURL="{{ route('siswa.waktu',$session) }}", indexURL="{{ route('siswa.index') }}";
const fmt=s=>String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');
let ending=false;
// Waktu resmi selalu dari server: tambahan waktu dari guru berlaku tanpa refresh, dan ujian baru dikumpulkan jika server memastikan waktu habis.
function sync(cb){fetch(timeURL,{headers:H}).then(r=>r.json()).then(d=>{if(d.finished){location.href=indexURL;return;}left=d.left;if(cb)cb();}).catch(()=>{if(cb)cb();});}
setInterval(()=>{left--;
 if(left<=0){if(!ending){ending=true;sync(()=>{ending=false;if(left<=0){f.dataset.confirmed='1';f.submit();}});}return;}
 el.textContent=fmt(left);},1000);
setInterval(()=>sync(),30000);
el.textContent=fmt(left);
function finMsg(){const a=document.querySelectorAll('[id^=nb][data-ans="1"]').length;return 'Terjawab '+a+' dari '+total+' soal'+(a<total?'. '+(total-a)+' soal belum dijawab.':'.')+' Setelah diselesaikan, jawaban tidak bisa diubah.';}
function showVio(d){document.getElementById('vio-n').textContent=d.count+' / '+d.max;bootstrap.Modal.getOrCreateInstance(document.getElementById('vio')).show();if(window.gsap)gsap.fromTo('#vio .modal-content',{x:-14},{x:0,duration:.7,ease:'elastic.out(1,.25)'});}
let w5=0,w1=0;setInterval(()=>{if(!w5&&left<=300&&left>60){w5=1;toast('Sisa waktu 5 menit.','warning');}if(!w1&&left<=60&&left>0){w1=1;toast('Sisa waktu 1 menit! Segera selesaikan.','danger');}},1000);
</script>
{{-- ================= TAMBAHAN: layar penuh, deteksi refresh/tab ganda, jawaban offline, gambar soal, anti-salin, teks besar ================= --}}
@php $imgMap = $questions->filter(fn ($q) => $q->image_mime)->mapWithKeys(fn ($q) => [$q->id => route('soal.gambar', $q)]); @endphp
<style>
/* Teks soal & jawaban lebih besar */
.q>p{font-size:1.4rem;line-height:2.1rem;color:#0f172a}
.q>p .fw-bold{font-size:1.4rem}
.q .list-group-item{font-size:1.2rem;line-height:1.8rem;padding:1rem 1.15rem}
.q .form-check-input{width:1.4rem;height:1.4rem;flex:none}
.q textarea.form-control{font-size:1.2rem;line-height:1.8rem}
.q .btn{font-size:1.05rem;min-height:2.9rem;padding:.6rem 1.2rem}
/* Tampilan HP: soal, opsi, dan tombol dibuat lebih besar */
@media (max-width:576px){
 .q.card{padding:1.1rem!important}
 .q>p,.q>p .fw-bold{font-size:1.55rem;line-height:2.25rem}
 .q .list-group-item{font-size:1.35rem;line-height:1.95rem;padding:1.15rem 1rem;gap:.9rem!important}
 .q .form-check-input{width:1.7rem;height:1.7rem}
 .q textarea.form-control{font-size:1.3rem;line-height:1.9rem}
 .q .btn{font-size:1.2rem;min-height:3.3rem}
 .q-foot .btn,.fin-wrap .btn{font-size:1.2rem;min-height:3.4rem}
 .nav-box{padding:.85rem}
 #timer{font-size:1.4rem!important}
 .q-head{font-size:1.1rem}.q-head b{font-size:1.5rem}.q-state{font-size:1rem}
}
.opt-letter{font-weight:700;color:#0f172a;margin-right:.45rem}
/* Tampilan ujian: sederhana, berbingkai garis tepi (tanpa bayangan) */
.q.card{border:2px solid #cbd5e1!important;border-radius:.9rem;box-shadow:none!important;background:#fff}
.q .list-group{display:flex;flex-direction:column;gap:.75rem}
.q .list-group-item,.q .list-group-item+.list-group-item{border:2px solid #cbd5e1!important;border-radius:.75rem!important;background:#fff}
.q .list-group-item:hover{border-color:#64748b!important;background:#f8fafc}
.q .list-group-item:has(input:checked){border-color:#0f172a!important;background:#f1f5f9;box-shadow:inset 0 0 0 1px #0f172a}
.q textarea.form-control{border:2px solid #cbd5e1;border-radius:.75rem}
.q textarea.form-control:focus{border-color:#0f172a;box-shadow:none}
.question-nav .btn{border:2px solid #cbd5e1;border-radius:.6rem;background:#fff;color:#334155}
.question-nav .btn-success{background:#0f172a;border-color:#0f172a;color:#fff}
.question-nav .btn-warning{background:#fef3c7;border-color:#d97706;color:#92400e}
.question-nav .btn.border-dark{box-shadow:0 0 0 2px #fff,0 0 0 4px #0f172a;border-color:#0f172a}
.student-timer{display:none}
.cur-q{border:2px solid #0f172a;border-radius:.6rem;padding:.15rem .55rem;font-weight:700;font-size:.95rem;white-space:nowrap;color:#0f172a}
/* Urutan halaman: soal + jawaban (atas) -> Selesai -> nomor soal (bawah) */
.q-foot{display:flex;gap:.75rem;margin-top:1.5rem}
.q-foot .btn{flex:1;min-height:3.2rem;border:2px solid #cbd5e1;border-radius:.75rem;background:#fff;color:#0f172a;font-size:1.1rem;font-weight:600}
.fin-wrap{margin-top:1rem}
.fin-wrap .btn{width:100%;min-height:3.3rem;font-size:1.15rem;font-weight:700;border-radius:.75rem}
.nav-box{margin-top:1rem;padding:1rem;border:2px solid #cbd5e1;border-radius:.9rem;background:#fff}
.nav-title{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.85rem;font-weight:700;color:#0f172a}
.nav-legend{display:flex;gap:.9rem;font-size:.85rem;font-weight:500;color:#475569}
.nav-legend i{display:inline-block;width:.9rem;height:.9rem;margin-right:.3rem;border:2px solid #cbd5e1;border-radius:.25rem;vertical-align:-.12rem}
.nav-legend i.on{background:#0f172a;border-color:#0f172a}
.question-nav{display:grid!important;grid-template-columns:repeat(auto-fill,minmax(3rem,1fr));gap:.5rem!important;overflow:visible;padding:.2rem;margin:0!important}
.question-nav .btn{width:auto!important;flex:none!important;min-height:3rem!important;padding:0!important;font-size:1.05rem!important}
.q-head{display:flex;justify-content:space-between;align-items:center;gap:.75rem;margin:0 0 1rem;padding-bottom:.75rem;border-bottom:2px solid #e2e8f0;font-size:1.05rem;color:#475569}
.q-head b{color:#0f172a;font-size:1.3rem}
.q-state{border:2px solid #cbd5e1;border-radius:999px;padding:.1rem .75rem;font-size:.9rem;font-weight:600;white-space:nowrap}
.q-state.done{border-color:#0f172a;background:#0f172a;color:#fff}
/* Soal tidak bisa diseleksi/disalin (kolom jawaban esai tetap bisa diketik) */
.q,.q *{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}
.q textarea{-webkit-user-select:text;user-select:text}
@media print{body{display:none!important}}
/* Gambar soal */
.q-imgbox{margin:.25rem 0 1.25rem;cursor:zoom-in}
.q-img{display:block;max-width:100%;max-height:28rem;border:1px solid #e2e8f0;border-radius:.75rem;background:#fff;pointer-events:none;-webkit-user-drag:none}
#zoom{position:fixed;inset:0;z-index:2200;display:none;align-items:center;justify-content:center;padding:1rem;background:rgb(15 23 42/92%);cursor:zoom-out}
#zoom.show{display:flex}
#zoom img{max-width:100%;max-height:100%;border-radius:.75rem;background:#fff;pointer-events:none}
/* Layar "mulai ujian", tab ganda, dan bilah koneksi */
#fs-gate,#stale{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;padding:1rem;background:#0f172a}
#stale{display:none;z-index:2100}
.fs-card{width:min(100%,32rem);border-radius:1.25rem;background:#fff;padding:2rem;text-align:center;box-shadow:0 24px 70px rgb(0 0 0/35%)}
.fs-card p{font-size:1.05rem;line-height:1.7rem;color:#475569}
#ann{position:fixed;top:4.25rem;left:.75rem;right:.75rem;z-index:2100;max-width:40rem;margin:0 auto}
.ann-in{display:flex;gap:.75rem;align-items:flex-start;padding:.9rem 1rem;border:2px solid #0f172a;border-radius:.9rem;background:#fff;color:#0f172a;font-size:1.05rem}
.ann-in i{font-size:1.4rem;line-height:1.2}
.ann-in .btn{margin-left:auto;border:2px solid #cbd5e1;border-radius:.6rem;background:#fff;font-weight:600}
#net-bar{position:fixed;left:0;right:0;bottom:0;z-index:1500;padding:.7rem 1rem;background:#b45309;color:#fff;text-align:center;font-size:.95rem}
</style>

<div id="fs-gate" role="dialog" aria-modal="true" aria-labelledby="fs-gate-t">
 <div class="fs-card">
  <div class="display-4 text-primary"><i class="bi bi-fullscreen"></i></div>
  <h2 id="fs-gate-t" class="fw-bold mt-2 fs-3">Siap mengerjakan ujian?</h2>
  <p class="mt-2">Ujian berjalan dalam <b>layar penuh</b>. Keluar dari layar penuh, berpindah tab/jendela, atau memuat ulang halaman dihitung sebagai pelanggaran. Pada pelanggaran ke-<b>{{ \App\Http\Controllers\ExamExtraController::MAX_VIOLATIONS }}</b>, ujian otomatis dikumpulkan.</p>
  <p id="fs-gate-err" class="text-danger small d-none">Browser menolak layar penuh. Klik tombol sekali lagi.</p>
  <button type="button" id="fs-go" class="btn btn-primary btn-lg mt-3 px-5">Mulai Ujian</button>
 </div>
</div>
<div id="stale" role="alertdialog" aria-modal="true"><div class="fs-card"><div class="display-4 text-danger"><i class="bi bi-window-stack"></i></div><h2 class="fw-bold mt-2 fs-3">Ujian dibuka di tab lain</h2><p class="mt-2">Ujian ini sedang dibuka di tab atau perangkat lain. Tutup halaman ini dan lanjutkan di tab yang baru.</p></div></div>
<div id="ann" class="d-none" role="alert"><div class="ann-in"><i class="bi bi-megaphone"></i><div><b>Pengumuman dari guru</b><div id="ann-body"></div></div><button type="button" id="ann-ok" class="btn btn-sm">Tutup</button></div></div>
<div id="net-bar" class="d-none" role="status"><i class="bi bi-wifi-off me-2"></i><span></span></div>
<div id="zoom" role="dialog" aria-label="Gambar soal diperbesar"><img id="zoom-img" alt="Gambar soal diperbesar"></div>

<div class="modal fade" id="vio-end" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4 border-0 text-center p-4">
 <div class="display-4 text-danger"><i class="bi bi-slash-circle"></i></div><h5 class="fw-bold mt-2">Ujian Dihentikan</h5>
 <p class="text-secondary">Kamu sudah melakukan pelanggaran sebanyak <b>{{ \App\Http\Controllers\ExamExtraController::MAX_VIOLATIONS }}</b> kali, sehingga ujian otomatis dikumpulkan. Jawaban yang sudah tersimpan tetap dinilai.</p>
 <a href="{{ route('siswa.index') }}" class="btn btn-danger px-4 mx-auto">Kembali ke Daftar Ujian</a></div></div></div>

<script>
(()=>{
 const $=id=>document.getElementById(id);
 const U={init:"{{ route('siswa.guard.init',$session) }}",beat:"{{ route('siswa.guard.beat',$session) }}",flush:"{{ route('siswa.guard.flush',$session) }}",answer:"{{ route('siswa.answer',$session) }}"};
 const IMGS=@json($imgMap), KEY='ujian:{{ $session->id }}:';
 const TOKEN=(window.crypto&&crypto.randomUUID)?crypto.randomUUID():(String(Math.random()).slice(2,18)+Date.now());
 let armed=false, ended=false, blocked=false, lastVio=0, fsFails=0, pendingVio=null, initOK=false, offline=!navigator.onLine;

 // ---------- penyimpanan lokal (jawaban & pelanggaran yang belum terkirim) ----------
 const ls={get(k,d){try{const v=localStorage.getItem(KEY+k);return v?JSON.parse(v):d;}catch(e){return d;}},set(k,v){try{localStorage.setItem(KEY+k,JSON.stringify(v));}catch(e){}}};
 let aq=ls.get('aq',{}), vq=ls.get('vq',[]);
 const pendingA=()=>Object.keys(aq).length;
 function bar(){
  const n=pendingA()+vq.length, el=$('net-bar'), now=Date.now();
  // tampil hanya bila offline, atau ada data tertahan > 6 detik (pengiriman normal selesai < 1 detik)
  const stuck=Object.values(aq).some(x=>now-x.ts>6000)||vq.some(x=>now-Date.parse(x.at)>6000);
  if(!offline&&!stuck){el.classList.add('d-none');return;}
  let t=offline?'Koneksi terputus. Jawaban disimpan sementara di perangkat dan dikirim otomatis saat tersambung kembali.':'Pengiriman jawaban tertunda, mencoba lagi…';
  if(n)t+=' ('+n+' belum terkirim)';
  if(n&&typeof left==='number'&&left<=120)t+=' Waktu hampir habis: jawaban yang belum terkirim akan hilang jika waktu habis sebelum koneksi pulih.';
  el.querySelector('span').textContent=t; el.classList.remove('d-none');
 }
 function persist(){ls.set('aq',aq);ls.set('vq',vq);bar();}
 const netDown=()=>{offline=true;bar();}, netUp=()=>{offline=false;bar();};

 // ---------- jawaban: simpan lokal dulu, kirim ke server, ulangi bila gagal ----------
 const boxes=[...document.querySelectorAll('.q')];
 // Samakan status "terjawab" dengan isi formulir (esai kosong = belum dijawab)
 const syncAnswered=()=>boxes.forEach((b,i)=>{const ta=b.querySelector('textarea');const done=!!b.querySelector('input[type=radio]:checked')||(!!ta&&ta.value.trim()!=='');$('nb'+i).dataset.ans=done?'1':'0';paint(i);});
 syncAnswered();
 let touched=false; // sudah ada interaksi siswa? (jangan timpa pilihan yang baru dibuat)
 // Tombol Selesai hanya muncul setelah semua soal terjawab
 function updateFinish(){$('fin-wrap').classList.toggle('d-none',!boxes.every((_,i)=>$('nb'+i).dataset.ans==='1'));}
 updateFinish();
 // Penanda "Soal ke-… dari …" + status terjawab di tiap soal
 const setState=i=>{const st=boxes[i].querySelector('.q-state');if(!st)return;const done=$('nb'+i).dataset.ans==='1';st.textContent=done?'Sudah dijawab':'Belum dijawab';st.classList.toggle('done',done);};
 boxes.forEach((b,i)=>{const h=document.createElement('div');h.className='q-head';h.innerHTML='<span>Soal <b>'+(i+1)+'</b> dari '+boxes.length+'</span><span class="q-state"></span>';b.prepend(h);setState(i);});
 function markAnswered(box){const i=boxes.indexOf(box);if(i<0)return;$('nb'+i).dataset.ans='1';paint(i);setState(i);updateFinish();}
 function markUnanswered(box){const i=boxes.indexOf(box);if(i<0)return;$('nb'+i).dataset.ans='0';paint(i);setState(i);updateFinish();}
 save=function(box,payload){touched=true;aq[box.dataset.id]={payload,ts:Date.now()};persist();(typeof payload.text==='string'&&payload.text.trim()==='')?markUnanswered(box):markAnswered(box);flushAnswers();};
 let flushing=false;
 async function flushAnswers(){
  if(flushing)return; flushing=true; let retry=false;
  try{
   for(const qid of Object.keys(aq)){
    const item=aq[qid]; let r;
    try{r=await fetch(U.answer,{method:'POST',headers:H,body:JSON.stringify({question_id:qid,...item.payload})});}
    catch(e){netDown();return;}
    if(r.ok){if(aq[qid]&&aq[qid].ts===item.ts)delete aq[qid];persist();netUp();if(aq[qid])retry=true;}
    else if(r.status===409){aq={};persist();location.reload();return;}
    else if(r.status>=500||r.status===419||r.status===401){return;}
    else{if(aq[qid]&&aq[qid].ts===item.ts)delete aq[qid];persist();if(window.toast)toast('Satu jawaban ditolak server dan tidak tersimpan.','danger');}
   }
  }finally{flushing=false;}
  if(retry||pendingA())setTimeout(flushAnswers,retry?300:8000);
 }
 // pulihkan jawaban yang belum terkirim ke formulir (mis. halaman dimuat ulang saat offline)
 function restorePending(){
  Object.keys(aq).forEach(qid=>{
   const box=boxes.find(b=>b.dataset.id===qid); if(!box)return; const p=aq[qid].payload;
   if(p.option_id){const r=box.querySelector('input[type=radio][value="'+p.option_id+'"]');if(r)r.checked=true;}
   if(typeof p.text==='string'){const ta=box.querySelector('textarea');if(ta)ta.value=p.text;}
   markAnswered(box);
  });
 }
 // Browser (terutama Chrome Android) bisa memulihkan pilihan lama setelah muat ulang. Status selalu mengikuti data server.
 function applyState(){
  boxes.forEach(b=>{b.querySelectorAll('input[type=radio]').forEach(r=>{r.checked=r.defaultChecked;});const ta=b.querySelector('textarea');if(ta)ta.value=ta.defaultValue;});
  syncAnswered(); restorePending(); boxes.forEach((_,i)=>setState(i)); updateFinish();
 }
 applyState();
 window.addEventListener('load',()=>{if(!touched){applyState();setTimeout(()=>{if(!touched)applyState();},500);}});
 // Klik pada pilihan yang sudah tampak terpilih tetapi belum tersimpan: simpan sekarang (klik pada pilihan yang sama tidak memicu "change")
 boxes.forEach((b,i)=>b.querySelectorAll('input[type=radio]').forEach(r=>r.addEventListener('click',()=>setTimeout(()=>{if(r.checked&&$('nb'+i).dataset.ans!=='1')save(b,{option_id:r.value});},0))));
 document.querySelectorAll('.q textarea').forEach(t=>t.maxLength=10000);
 // Huruf A–E di depan opsi pilihan ganda (mengikuti urutan tampil, termasuk bila opsi diacak)
 boxes.forEach(b=>b.querySelectorAll('.list-group-item>span').forEach((sp,i)=>{
  if(sp.querySelector('.opt-letter'))return;
  const l=document.createElement('span');l.className='opt-letter';l.textContent=String.fromCharCode(65+i)+'.';sp.prepend(l);
 }));

 // ---------- tombol "Selesai": jangan selesai kalau masih ada jawaban belum terkirim ----------
 const fin=$('fin'), nativeSubmit=fin.submit.bind(fin);
 document.addEventListener('submit',e=>{
  if(e.target!==fin||!pendingA())return;
  e.preventDefault();e.stopImmediatePropagation();
  flushAnswers().then(()=>{if(!window.toast)return;pendingA()?toast('Masih ada '+pendingA()+' jawaban belum terkirim. Periksa koneksi internet lalu coba lagi.','danger'):toast('Semua jawaban sudah terkirim. Klik Selesai sekali lagi.','success');});
 },true);
 fin.submit=function(){ // dipakai juga oleh pengumpulan otomatis saat waktu habis
  if(!pendingA()){nativeSubmit();return;}
  Promise.race([flushAnswers(),new Promise(r=>setTimeout(r,4000))]).then(nativeSubmit);
 };

 // ---------- pelanggaran: layar penuh, antrean saat offline ----------
 const root=document.documentElement, gate=$('fs-gate');
 const reqFS=root.requestFullscreen||root.webkitRequestFullscreen;
 const inFS=()=>!!(document.fullscreenElement||document.webkitFullscreenElement);
 const goFS=()=>{try{const p=reqFS&&reqFS.call(root);if(p&&p.catch)p.catch(()=>{});}catch(e){}};
 const leaveFS=()=>{try{const f=document.exitFullscreen||document.webkitExitFullscreen;const p=f&&f.call(document);if(p&&p.catch)p.catch(()=>{});}catch(e){}};
 const enterFS=()=>new Promise((res,rej)=>{try{const p=reqFS.call(root);if(p&&p.then)p.then(res,rej);else setTimeout(()=>inFS()?res():rej(new Error('fs')),800);}catch(e){rej(e);}});

 const baseViolation=violation; // pelanggaran dihitung hanya setelah ujian dimulai
 violation=function(type){if(!armed||ended||blocked)return;lastVio=Date.now();return baseViolation(type);};
 window.queueViolation=function(type){vq.push({type,at:new Date().toISOString()});persist();flushViol();}; // dipanggil dari catch violation()
 let vflush=false;
 async function flushViol(){
  if(vflush||!vq.length)return; vflush=true; const batch=vq.slice(0,20);
  try{
   const r=await fetch(U.flush,{method:'POST',headers:H,body:JSON.stringify({events:batch})});
   if(r.ok){vq.splice(0,batch.length);persist();netUp();afterViolation(await r.json());}
   else if(r.status<500&&r.status!==419&&r.status!==401){vq.splice(0,batch.length);persist();}
  }catch(e){netDown();}finally{vflush=false;}
 }
 function afterViolation(d){const w=$('warn');w.className='d-none';w.textContent='';if(d.finished){showEnd();return;}showVio(d);}

 window.showEnd=function(){
  if(ended)return; ended=true; leaveFS(); gate.style.display='none';
  const v=$('vio'); const vi=window.bootstrap&&bootstrap.Modal.getInstance(v); if(vi)vi.hide();
  bootstrap.Modal.getOrCreateInstance($('vio-end')).show();
  if(window.gsap)gsap.fromTo('#vio-end .modal-content',{y:-24,opacity:0},{y:0,opacity:1,duration:.5,ease:'back.out(1.6)'});
 };
 $('fs-go').addEventListener('click',()=>{
  const go=()=>{armed=true;gate.style.display='none';if(pendingVio){const d=pendingVio;pendingVio=null;afterViolation(d);}};
  if(!reqFS){go();return;} // perangkat tanpa fullscreen (mis. iPhone): lanjut tanpa
  enterFS().then(go).catch(()=>{if(++fsFails>=3)go();else $('fs-gate-err').classList.remove('d-none');}); // fallback hanya bila browser MENOLAK 3x
 });
 const onFS=()=>{if(inFS()||!armed||ended||blocked||Date.now()-lastVio<2000)return;reportAway('keluar_fullscreen');};
 document.addEventListener('fullscreenchange',onFS);document.addEventListener('webkitfullscreenchange',onFS);
 const ok=document.querySelector('#vio [data-bs-dismiss]');
 if(ok)ok.addEventListener('click',()=>{if(reqFS&&!inFS()&&!ended)goFS();});

 // ---------- deteksi muat ulang & tab ganda ----------
 // ---------- pengumuman guru & sinkron sisa waktu (dari detak) ----------
 let annSince=ls.get('ann',0); const annQ=[];
 function showAnn(){const a=annQ[0];if(!a){$('ann').classList.add('d-none');return;}$('ann-body').textContent=a.body;$('ann').classList.remove('d-none');}
 $('ann-ok').addEventListener('click',()=>{annQ.shift();showAnn();});
 function syncFromBeat(d){
  (d.announcements||[]).forEach(a=>{if(a.id>annSince)annSince=a.id;annQ.push(a);});
  if((d.announcements||[]).length){ls.set('ann',annSince);showAnn();if(navigator.vibrate)navigator.vibrate(200);}
  if(typeof d.left==='number'&&Math.abs(d.left-left)>3){
   if(d.left-left>30&&window.toast)toast('Waktu ujian ditambah oleh guru.','success');
   left=d.left; // server adalah sumber kebenaran waktu
  }
 }
 async function doInit(){
  try{
   const r=await fetch(U.init,{method:'POST',headers:H,body:JSON.stringify({token:TOKEN})});
   if(!r.ok)return; const d=await r.json(); initOK=true; netUp();
   if(d.finished){if(d.violated)showEnd();else location.href=indexURL;return;}
   if(d.violated)pendingVio=d; // peringatan ditampilkan setelah tombol "Mulai Ujian"
  }catch(e){netDown();}
 }
 doInit();
 setInterval(async()=>{
  if(ended||blocked)return;
  if(!initOK){doInit();return;}
  try{
   const r=await fetch(U.beat,{method:'POST',headers:H,body:JSON.stringify({token:TOKEN,since:annSince})});
   if(r.ok){netUp();const d=await r.json();if(d.finished){location.href=indexURL;return;}if(d.stale){blocked=true;$('stale').style.display='flex';return;}syncFromBeat(d);}
  }catch(e){netDown();}
  if(pendingA())flushAnswers(); if(vq.length)flushViol();
 },15000);
 setInterval(bar,3000);
 window.addEventListener('offline',()=>{offline=true;bar();});
 window.addEventListener('online',()=>{offline=false;bar();flushAnswers();flushViol();if(!initOK)doInit();});
 bar(); if(pendingA())flushAnswers(); if(vq.length)flushViol();

 // nomor soal aktif di bilah atas
 const updateCur=()=>{$('cur-q').innerHTML='<span class="d-none d-sm-inline">Soal </span>'+(cur+1)+'/'+boxes.length;};
 const baseGo=go; go=function(n){baseGo(n);updateCur();window.scrollTo(0,0);}; updateCur();

 // ---------- gambar soal (dimuat di awal agar tetap tampil saat koneksi putus) ----------
 boxes.forEach(b=>{
  const url=IMGS[b.dataset.id],p=b.querySelector(':scope>p'); if(!url||!p)return;
  const img=new Image(); img.src=url; img.alt='Gambar soal'; img.draggable=false; img.className='q-img';
  const wrap=document.createElement('div'); wrap.className='q-imgbox'; wrap.title='Klik untuk memperbesar'; wrap.appendChild(img);
  wrap.addEventListener('click',()=>{$('zoom-img').src=url;$('zoom').classList.add('show');});
  p.after(wrap);
 });
 $('zoom').addEventListener('click',()=>$('zoom').classList.remove('show'));

 // ---------- soal tidak bisa disalin (kolom esai tetap boleh dipakai mengetik) ----------
 const inTA=e=>!!(e.target&&e.target.closest&&e.target.closest('textarea'));
 ['copy','cut'].forEach(ev=>document.addEventListener(ev,e=>{if(inTA(e))return;e.preventDefault();if(e.clipboardData)e.clipboardData.setData('text/plain','Soal ujian tidak dapat disalin.');}));
 ['selectstart','dragstart','contextmenu'].forEach(ev=>document.addEventListener(ev,e=>{if(!inTA(e))e.preventDefault();}));
 ['paste','drop'].forEach(ev=>document.addEventListener(ev,e=>{if(!inTA(e))return;e.preventDefault();if(window.toast)toast('Menempel teks tidak diizinkan saat ujian. Ketik jawabanmu sendiri.','warning');}));
 document.addEventListener('keydown',e=>{
  const k=(e.key||'').toLowerCase(),mod=e.ctrlKey||e.metaKey;
  if(mod&&['u','s','p'].includes(k))e.preventDefault();
  if(mod&&['c','x','a'].includes(k)&&!inTA(e))e.preventDefault();
 });
})();
</script>
</x-app-layout>
