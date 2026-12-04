<x-app-layout><x-slot name="header"><h1 class="h4 fw-bold mb-0">{{ $session->exam->title }}</h1></x-slot>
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
 const reportGap=gap>3000&&!skipNextFrameGap;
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
</script></x-app-layout>
