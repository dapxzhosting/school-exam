<x-app-layout><x-slot name="header"><h1 class="h4 fw-bold mb-0">{{ $session->exam->title }}</h1></x-slot>
<div id="exam-shell">
<div id="exam-entry" class="card p-5 text-center">
 <div class="display-4 text-primary"><i class="bi bi-arrows-fullscreen"></i></div>
 <h2 class="h4 fw-bold mt-3">{{ $session->exam->title }}</h2>
 <p class="text-secondary">Klik tombol di bawah untuk masuk ke layar penuh dan mulai mengerjakan. Peringatan ujian akan disertai bunyi.</p>
 <p id="exam-entry-error" class="alert alert-danger d-none" role="alert"></p>
 <button id="exam-entry-button" type="button" class="btn btn-primary btn-lg mx-auto"><i class="bi bi-arrows-fullscreen me-2"></i>Mulai ujian dalam layar penuh</button>
</div>
<div id="exam-content" class="d-none">
<div class="student-timer card p-3 mb-3 sticky-top" style="top:68px;z-index:5"><div class="d-flex justify-content-between align-items-center">
 <div class="text-secondary"><span class="d-block fw-bold text-dark">{{ $session->exam->title }}</span><i class="bi bi-stopwatch me-1"></i>Sisa waktu <span id="timer" class="fs-4 fw-bold font-monospace text-dark ms-1"></span></div>
 <form id="fin" method="POST" action="{{ route('siswa.finish',$session) }}" data-confirm-fn="finMsg" data-title="Selesaikan ujian?" data-variant="success" data-icon="check2-circle" data-ok-text="Ya, selesaikan">@csrf<button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Selesai</button></form></div></div>
<div id="warn" class="d-none"></div>
</div>
<div class="modal fade" id="vio" tabindex="-1" data-bs-backdrop="static"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4 border-0 text-center p-4">
 <div class="display-4 text-danger"><i class="bi bi-exclamation-octagon"></i></div><h5 class="fw-bold mt-2">Peringatan pelanggaran</h5>
 <p class="text-secondary">Kamu meninggalkan halaman ujian. Pelanggaran: <b id="vio-n"></b>. Ujian otomatis dikumpulkan jika batas tercapai.</p>
 <p id="vio-error" class="text-danger d-none" role="alert"></p>
 <button id="vio-resume" type="button" class="btn btn-danger px-4 mx-auto">Kembali ke ujian</button></div></div></div>
<div id="exam-questions" class="d-none">
<div class="question-nav d-flex flex-wrap gap-1 mb-3">@foreach($questions as $i=>$q)<button type="button" id="nb{{ $i }}" data-ans="{{ isset($answers[$q->id]) ? 1 : 0 }}" data-flag="0" onclick="go({{ $i }})" class="btn btn-sm btn-outline-secondary" style="width:2.5rem">{{ $i+1 }}</button>@endforeach</div>
@foreach($questions as $i=>$q)
<div class="q card p-4 {{ $i ? 'd-none' : '' }}" id="q{{ $i }}" data-id="{{ $q->id }}">
 <p class="mb-3"><span class="fw-bold text-primary">{{ $i+1 }}.</span> {!! nl2br(e($q->body)) !!}</p>
 @if($q->type==='mcq')<div class="list-group">@foreach($q->options as $o)<label class="list-group-item list-group-item-action d-flex gap-3"><input class="form-check-input mt-1" type="radio" name="q{{ $q->id }}" value="{{ $o->id }}" @checked(($answers[$q->id]->option_id ?? null)==$o->id)><span>{{ $o->label }}</span></label>@endforeach</div>
 @else<textarea name="q{{ $q->id }}" rows="7" class="form-control" placeholder="Tulis jawabanmu di sini...">{{ $answers[$q->id]->text ?? '' }}</textarea>@endif
 <div class="d-flex justify-content-between mt-4">
  <button type="button" onclick="go({{ $i-1 }})" class="btn btn-light"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
  <button type="button" onclick="flag({{ $i }})" class="btn btn-outline-warning">Ragu-ragu</button>
  <button type="button" onclick="go({{ $i+1 }})" class="btn btn-light">Berikutnya <i class="bi bi-chevron-right"></i></button></div>
</div>@endforeach
</div>
</div>
<script>
const total={{ $questions->count() }}, csrf=document.querySelector('meta[name=csrf-token]').content, H={'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf};
let cur=0, left={{ $remaining }}, t;
const examShell=document.getElementById('exam-shell'), examEntry=document.getElementById('exam-entry'), examContent=document.getElementById('exam-content'), examQuestions=document.getElementById('exam-questions');
let examStarted=false, audioContext=null;
function showEntryError(message){const error=document.getElementById('exam-entry-error');error.textContent=message;error.classList.remove('d-none');}
function unlockWarningAudio(){
  const AudioContextClass=window.AudioContext||window.webkitAudioContext;
  if(!AudioContextClass)return false;
  try{
   if(!audioContext)audioContext=new AudioContextClass();
   audioContext.resume().catch(error=>console.error('Gagal mengaktifkan suara peringatan:',error));
   return true;
  }catch(error){console.error('Gagal menyiapkan suara peringatan:',error);return false;}
}
function playWarningSound(){
  if(!audioContext||audioContext.state!=='running')return;
  try{
   const start=audioContext.currentTime;
   [0,.32,.64].forEach(delay=>{
    const oscillator=audioContext.createOscillator(),gain=audioContext.createGain();
    oscillator.type='square';oscillator.frequency.value=880;
    gain.gain.setValueAtTime(.8,start+delay);
    gain.gain.setValueAtTime(0,start+delay+.2);
    oscillator.connect(gain);gain.connect(audioContext.destination);
    oscillator.start(start+delay);oscillator.stop(start+delay+.21);
   });
  }catch(error){console.error('Gagal memutar suara peringatan:',error);}
}
async function enterFullscreen(){
  try{
   if(!document.fullscreenElement)await examShell.requestFullscreen();
   if(document.fullscreenElement!==examShell)throw new Error('Browser tidak masuk ke mode layar penuh.');
   examStarted=true;
   examEntry.classList.add('d-none');examContent.classList.remove('d-none');examQuestions.classList.remove('d-none');
   document.getElementById('vio-error').classList.add('d-none');
   pageAway=false;awayReported=false;stableFrames=0;
   return true;
  }catch(error){
   console.error('Gagal masuk ke layar penuh:',error);
   const message=!window.isSecureContext
    ?'Layar penuh memerlukan koneksi HTTPS atau localhost.'
    :typeof examShell.requestFullscreen!=='function'
     ?'Browser ini tidak mendukung layar penuh. Gunakan browser terbaru.'
     :'Layar penuh diblokir browser. Klik tombol ini langsung dan izinkan layar penuh.';
   showEntryError(message);
   return false;
  }
}
document.getElementById('exam-entry-button').addEventListener('click',async()=>{
  const fullscreenRequest=enterFullscreen();
  const audioReady=unlockWarningAudio();
  if(!audioReady)showEntryError('Browser ini tidak mendukung suara peringatan. Gunakan browser terbaru dengan audio aktif.');
  await fullscreenRequest;
});
document.getElementById('vio-resume').addEventListener('click',async()=>{
  if(await enterFullscreen())bootstrap.Modal.getOrCreateInstance(document.getElementById('vio')).hide();
  else document.getElementById('vio-error').classList.remove('d-none');
});<x-app-layout><x-slot name="header"><h1 class="h4 fw-bold mb-0">{{ $session->exam->title }}</h1></x-slot>
<div class="student-timer card p-3 mb-3 sticky-top" style="top:68px;z-index:5"><div class="d-flex justify-content-between align-items-center">
 <div class="text-secondary"><i class="bi bi-stopwatch me-1"></i>Sisa waktu <span id="timer" class="fs-4 fw-bold font-monospace text-dark ms-1"></span></div>
 <form id="fin" method="POST" action="{{ route('siswa.finish',$session) }}" data-confirm-fn="finMsg" data-title="Selesaikan ujian?" data-variant="success" data-icon="check2-circle" data-ok-text="Ya, selesaikan">@csrf<button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Selesai</button></form></div></div>
<div id="warn" class="d-none"></div>
<div class="modal fade" id="vio" tabindex="-1" data-bs-backdrop="static"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4 border-0 text-center p-4">
 <div class="display-4 text-danger"><i class="bi bi-exclamation-octagon"></i></div><h5 class="fw-bold mt-2">Peringatan pelanggaran</h5>
 <p class="text-secondary">Kamu meninggalkan halaman ujian. Pelanggaran: <b id="vio-n"></b>. Ujian otomatis dikumpulkan jika batas tercapai.</p>
 <button class="btn btn-danger px-4 mx-auto" data-bs-dismiss="modal">Saya mengerti</button></div></div></div>
<div class="question-nav d-flex flex-wrap gap-1 mb-3">@foreach($questions as $i=>$q)<button type="button" id="nb{{ $i }}" data-ans="{{ isset($answers[$q->id]) ? 1 : 0 }}" data-flag="0" onclick="go({{ $i }})" class="btn btn-sm btn-outline-secondary" style="width:2.5rem">{{ $i+1 }}</button>@endforeach</div>
@foreach($questions as $i=>$q)
<div class="q card p-4 {{ $i ? 'd-none' : '' }}" id="q{{ $i }}" data-id="{{ $q->id }}">
 <p class="mb-3"><span class="fw-bold text-primary">{{ $i+1 }}.</span> {!! nl2br(e($q->body)) !!}</p>
 @if($q->type==='mcq')<div class="list-group">@foreach($q->options as $o)<label class="list-group-item list-group-item-action d-flex gap-3"><input class="form-check-input mt-1" type="radio" name="q{{ $q->id }}" value="{{ $o->id }}" @checked(($answers[$q->id]->option_id ?? null)==$o->id)><span>{{ $o->label }}</span></label>@endforeach</div>
 @else<textarea name="q{{ $q->id }}" rows="7" class="form-control" placeholder="Tulis jawabanmu di sini...">{{ $answers[$q->id]->text ?? '' }}</textarea>@endif
 <div class="d-flex justify-content-between mt-4">
  <button type="button" onclick="go({{ $i-1 }})" class="btn btn-light"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
  <button type="button" onclick="flag({{ $i }})" class="btn btn-outline-warning">Ragu-ragu</button>
  <button type="button" onclick="go({{ $i+1 }})" class="btn btn-light">Berikutnya <i class="bi bi-chevron-right"></i></button></div>
</div>@endforeach
<script>
const total={{ $questions->count() }}, csrf=document.querySelector('meta[name=csrf-token]').content, H={'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf};
let cur=0, left={{ $remaining }}, t;
function paint(i){const b=document.getElementById('nb'+i);b.className='btn btn-sm '+(b.dataset.flag==='1'?'btn-warning':b.dataset.ans==='1'?'btn-success':'btn-outline-secondary')+(i===cur?' border-3 border-dark':'');}
function go(n){const o=cur;document.getElementById('q'+cur).classList.add('d-none');cur=Math.max(0,Math.min(total-1,n));document.getElementById('q'+cur).classList.remove('d-none');paint(o);paint(cur);}
function flag(i){const b=document.getElementById('nb'+i);b.dataset.flag=b.dataset.flag==='1'?'0':'1';paint(i);}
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
 const reportGap=gap>500&&!skipNextFrameGap;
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
{{-- ================= TAMBAHAN: layar penuh, dialog ujian berakhir, soal tidak bisa disalin, teks besar ================= --}}
<style>
/* Teks soal & jawaban lebih besar */
.q>p{font-size:1.4rem;line-height:2.1rem;color:#0f172a}
.q>p .fw-bold{font-size:1.4rem}
.q .list-group-item{font-size:1.2rem;line-height:1.8rem;padding:1rem 1.15rem}
.q .form-check-input{width:1.4rem;height:1.4rem;flex:none}
.q textarea.form-control{font-size:1.2rem;line-height:1.8rem}
.q .btn{font-size:1.05rem;min-height:2.9rem;padding:.6rem 1.2rem}
.question-nav .btn{font-size:1rem;min-height:2.6rem;width:3rem!important}
@media (max-width:576px){.q>p,.q>p .fw-bold{font-size:1.2rem;line-height:1.85rem}.q .list-group-item{font-size:1.1rem}}
/* Soal tidak bisa diseleksi/disalin (kolom jawaban esai tetap bisa diketik) */
.q,.q *{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}
.q textarea{-webkit-user-select:text;user-select:text}
@media print{body{display:none!important}}
/* Layar "mulai ujian" (fullscreen) */
#fs-gate{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;padding:1rem;background:#0f172a}
#fs-gate .fs-card{width:min(100%,32rem);border-radius:1.25rem;background:#fff;padding:2rem;text-align:center;box-shadow:0 24px 70px rgb(0 0 0/35%)}
#fs-gate .fs-card p{font-size:1.05rem;line-height:1.7rem;color:#475569}
</style>

<div id="fs-gate" role="dialog" aria-modal="true" aria-labelledby="fs-gate-t">
 <div class="fs-card">
  <div class="display-4 text-primary"><i class="bi bi-fullscreen"></i></div>
  <h2 id="fs-gate-t" class="fw-bold mt-2 fs-3">Siap mengerjakan ujian?</h2>
  <p class="mt-2">Ujian berjalan dalam <b>layar penuh</b>. Keluar dari layar penuh atau berpindah tab/jendela dihitung sebagai pelanggaran. Pada pelanggaran ke-<b>{{ \App\Http\Controllers\ExamExtraController::MAX_VIOLATIONS }}</b>, ujian otomatis dikumpulkan.</p>
  <p id="fs-gate-err" class="text-danger small d-none">Browser menolak layar penuh. Klik tombol sekali lagi.</p>
  <button type="button" id="fs-go" class="btn btn-primary btn-lg mt-3 px-5">Mulai Ujian</button>
 </div>
</div>

<div class="modal fade" id="vio-end" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4 border-0 text-center p-4">
 <div class="display-4 text-danger"><i class="bi bi-slash-circle"></i></div><h5 class="fw-bold mt-2">Ujian Dihentikan</h5>
 <p class="text-secondary">Kamu sudah melakukan pelanggaran sebanyak <b>{{ \App\Http\Controllers\ExamExtraController::MAX_VIOLATIONS }}</b> kali, sehingga ujian otomatis dikumpulkan. Jawaban yang sudah tersimpan tetap dinilai.</p>
 <a href="{{ route('siswa.index') }}" class="btn btn-danger px-4 mx-auto">Kembali ke Daftar Ujian</a></div></div></div>

<script>
(()=>{
 let armed=false, ended=false, lastVio=0, tries=0;
 const root=document.documentElement, gate=document.getElementById('fs-gate');
 const reqFS=root.requestFullscreen||root.webkitRequestFullscreen;
 const inFS=()=>!!(document.fullscreenElement||document.webkitFullscreenElement);
 const goFS=()=>{try{const p=reqFS&&reqFS.call(root);if(p&&p.catch)p.catch(()=>{});}catch(e){}};
 const leaveFS=()=>{try{const f=document.exitFullscreen||document.webkitExitFullscreen;const p=f&&f.call(document);if(p&&p.catch)p.catch(()=>{});}catch(e){}};

 // Pelanggaran baru dihitung setelah ujian dimulai (layar penuh aktif) dan berhenti setelah ujian berakhir.
 const baseViolation=violation;
 violation=function(type){ if(!armed||ended)return; lastVio=Date.now(); return baseViolation(type); };

 // Dialog saat ujian berakhir karena pelanggaran (dipanggil dari violation() saat d.finished)
 window.showEnd=function(){
  if(ended)return; ended=true;
  leaveFS();
  const v=document.getElementById('vio'); const vi=window.bootstrap&&bootstrap.Modal.getInstance(v); if(vi)vi.hide();
  bootstrap.Modal.getOrCreateInstance(document.getElementById('vio-end')).show();
  if(window.gsap)gsap.fromTo('#vio-end .modal-content',{y:-24,opacity:0},{y:0,opacity:1,duration:.5,ease:'back.out(1.6)'});
 };

 // Mulai ujian -> minta layar penuh (harus dari klik pengguna)
 document.getElementById('fs-go').addEventListener('click',()=>{
  if(!reqFS){armed=true;gate.style.display='none';return;}   // perangkat tanpa fullscreen (mis. iPhone): lanjut tanpa
  goFS(); tries++;
  setTimeout(()=>{
   if(inFS()||tries>=3){armed=true;gate.style.display='none';}
   else document.getElementById('fs-gate-err').classList.remove('d-none');
  },500);
 });

 // Keluar layar penuh = pelanggaran (dilewati bila pelanggaran lain baru saja tercatat, mis. Alt+Tab)
 const onFS=()=>{ if(inFS()||!armed||ended||Date.now()-lastVio<2000)return; reportAway('keluar_fullscreen'); };
 document.addEventListener('fullscreenchange',onFS);
 document.addEventListener('webkitfullscreenchange',onFS);
 // Tombol "Saya mengerti" pada peringatan -> kembali ke layar penuh
 const ok=document.querySelector('#vio [data-bs-dismiss]');
 if(ok)ok.addEventListener('click',()=>{ if(reqFS&&!inFS()&&!ended)goFS(); });

 // Soal tidak bisa disalin (kolom esai tetap boleh dipakai mengetik)
 const inTA=e=>!!(e.target&&e.target.closest&&e.target.closest('textarea'));
 ['copy','cut'].forEach(ev=>document.addEventListener(ev,e=>{ if(inTA(e))return; e.preventDefault(); if(e.clipboardData)e.clipboardData.setData('text/plain','Soal ujian tidak dapat disalin.'); }));
 ['selectstart','dragstart','contextmenu'].forEach(ev=>document.addEventListener(ev,e=>{ if(!inTA(e))e.preventDefault(); }));
 document.addEventListener('keydown',e=>{
  const k=(e.key||'').toLowerCase(), mod=e.ctrlKey||e.metaKey;
  if(mod&&['u','s','p'].includes(k))e.preventDefault();
  if(mod&&['c','x','a'].includes(k)&&!inTA(e))e.preventDefault();
 });
})();
</script>
</x-app-layout>
function paint(i){const b=document.getElementById('nb'+i);b.className='btn btn-sm '+(b.dataset.flag==='1'?'btn-warning':b.dataset.ans==='1'?'btn-success':'btn-outline-secondary')+(i===cur?' border-3 border-dark':'');}
function go(n){const o=cur;document.getElementById('q'+cur).classList.add('d-none');cur=Math.max(0,Math.min(total-1,n));document.getElementById('q'+cur).classList.remove('d-none');paint(o);paint(cur);}
function flag(i){const b=document.getElementById('nb'+i);b.dataset.flag=b.dataset.flag==='1'?'0':'1';paint(i);}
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
  if(d.finished){location.href="{{ route('siswa.index') }}";return;}
  const w=document.getElementById('warn');
  w.textContent='Pelanggaran '+d.count+' dari '+d.max+': jangan meninggalkan halaman ujian. Pada pelanggaran ke-'+d.max+' ujian otomatis dikumpulkan.';
  showVio(d);
 }).catch(error=>{
  console.error('Gagal mencatat pelanggaran ujian:',error);
  const w=document.getElementById('warn');
  w.className='alert alert-danger mt-3';
  w.textContent='Pelanggaran tidak dapat dikirim ke server. Hubungi pengawas ujian.';
 });
}
let pageAway=document.hidden||document.visibilityState==='hidden'||!document.hasFocus();
let awayReported=false,stableFrames=0,lastFrame=performance.now(),skipNextFrameGap=false;
function reportAway(type){
 if(!examStarted)return;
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
document.addEventListener('fullscreenchange',()=>{
 if(examStarted&&!document.fullscreenElement){
  examEntry.classList.remove('d-none');examContent.classList.add('d-none');examQuestions.classList.add('d-none');
  reportAway('keluar_layar_penuh');
 }
});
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
 const reportGap=gap>500&&!skipNextFrameGap;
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
function showVio(d){playWarningSound();document.getElementById('vio-n').textContent=d.count+' / '+d.max;document.getElementById('vio-error').classList.add('d-none');bootstrap.Modal.getOrCreateInstance(document.getElementById('vio')).show();if(window.gsap)gsap.fromTo('#vio .modal-content',{x:-14},{x:0,duration:.7,ease:'elastic.out(1,.25)'});}
let w5=0,w1=0;setInterval(()=>{if(!examStarted)return;if(!w5&&left<=300&&left>60){w5=1;playWarningSound();toast('Sisa waktu 5 menit.','warning');}if(!w1&&left<=60&&left>0){w1=1;playWarningSound();toast('Sisa waktu 1 menit! Segera selesaikan.','danger');}},1000);
</script></x-app-layout>
