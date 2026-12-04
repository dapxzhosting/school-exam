<x-app-layout><x-slot name="header"><h1 class="h3 fw-bold mb-1">Bank Soal</h1><p class="text-secondary mb-0">Buat soal sekali, pakai di banyak ujian.</p></x-slot>
<div class="row g-4">
 <div class="col-lg-7">
  <form method="POST" action="{{ route('guru.soal.simpan') }}" class="card p-4" enctype="multipart/form-data">@csrf
   <h2 class="h5 mb-3"><i class="bi bi-plus-circle text-primary me-1"></i>Soal baru</h2>
   @if($errors->any())<div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
   <div class="row g-3 mb-3">
    <div class="col-sm-5"><label class="form-label small text-secondary">Mata pelajaran</label><select name="subject_id" class="form-select">@foreach($subjects as $s)<option value="{{ $s->id }}" @selected(old('subject_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-sm-4"><label class="form-label small text-secondary">Jenis soal</label><select name="type" id="type" class="form-select"><option value="mcq" @selected(old('type')!=='essay')>Pilihan ganda</option><option value="essay" @selected(old('type')==='essay')>Esai</option></select></div>
    <div class="col-sm-3"><label class="form-label small text-secondary">Poin</label><input type="number" name="points" min="1" max="100" value="{{ old('points',10) }}" class="form-control"></div>
   </div>
   <div class="mb-3"><label class="form-label small text-secondary">Teks soal</label><textarea name="body" rows="4" required class="form-control" placeholder="Tulis pertanyaan di sini...">{{ old('body') }}</textarea></div>
   <div class="mb-3"><label class="form-label small text-secondary">Gambar soal (opsional) — JPG, PNG, WEBP, atau GIF, maks. 1 MB</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control"></div>
   <div id="mcq" class="mb-3"><label class="form-label small text-secondary">Opsi jawaban — pilih bulatan pada jawaban yang benar. Opsi kosong diabaikan.</label><div id="opts" class="vstack gap-2"></div><button type="button" id="add" class="btn btn-link btn-sm px-0 mt-1">+ Tambah opsi</button></div>
   <button class="btn btn-primary btn-lg w-100">Simpan soal</button>
  </form>
 </div>
 <div class="col-lg-5">
  <div class="card p-4">
   <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Daftar soal</h2><span class="badge rounded-pill text-bg-secondary">{{ $questions->total() }}</span></div>
   <div class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
    <input id="q-search" class="form-control form-control-sm" placeholder="Cari soal...">
    <select id="subject-filter" class="form-select form-select-sm"><option value="">Semua mata pelajaran</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
    <select id="type-filter" class="form-select form-select-sm"><option value="">Semua jenis soal</option><option value="mcq">Pilihan ganda</option><option value="essay">Esai</option></select>
   </div>
   <div class="vstack gap-3 overflow-auto pe-1" style="max-height:32rem">
   @forelse($questions as $q)
    @php
     $previewData = [
      's' => $q->subject->name,
      't' => $q->type === 'mcq' ? 'Pilihan ganda' : 'Esai',
      'p' => $q->points,
      'b' => $q->body,
      'o' => $q->options->map(fn ($option) => ['l' => $option->label, 'c' => (bool) $option->is_correct])->values(),
     ];
    @endphp
    <div class="qi border rounded-3 p-3" data-subject="{{ $q->subject_id }}" data-type="{{ $q->type }}">
     <div class="mb-2"><span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">{{ $q->subject->name }}</span> <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $q->type==='mcq' ? 'PG' : 'Esai' }} · {{ $q->points }} poin</span></div>
     <div class="small">{{ \Illuminate\Support\Str::limit($q->body,140) }}</div>
     @if($q->image_mime)<img src="{{ route('soal.gambar',$q) }}" alt="Gambar soal" loading="lazy" class="mt-2 rounded border" style="max-height:7rem;max-width:100%">@endif
     @if($q->type==='mcq')<ul class="list-unstyled small mt-2 mb-0">@foreach($q->options as $o)<li class="{{ $o->is_correct ? 'text-success fw-semibold' : 'text-secondary' }}">{{ $o->is_correct ? '✓' : '•' }} {{ $o->label }}</li>@endforeach</ul>@endif
     <div class="d-flex align-items-center gap-3 mt-2">
      <form method="POST" action="{{ route('guru.soal.gambar',$q) }}" enctype="multipart/form-data" class="d-inline">@csrf<label class="btn btn-link btn-sm p-0 mb-0" title="{{ $q->image_mime ? 'Ganti gambar' : 'Tambah gambar' }}" style="cursor:pointer"><i class="bi bi-image"></i><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" onchange="this.form.submit()"></label></form>
      @if($q->image_mime)<form method="POST" action="{{ route('guru.soal.gambar.hapus',$q) }}" class="d-inline" data-title="Hapus gambar soal?" data-confirm="Gambar dihapus dari soal ini. Teks soal tidak berubah." data-variant="danger" data-icon="image" data-ok-text="Ya, hapus">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0" title="Hapus gambar"><i class="bi bi-x-circle"></i></button></form>@endif
     </div>
     <div class="d-flex justify-content-between mt-2"><button type="button" class="btn btn-link btn-sm p-0 js-qv" data-q="{{ json_encode($previewData) }}">Lihat</button>
      <form method="POST" action="{{ route('guru.soal.hapus',$q) }}" data-title="Hapus soal ini?" data-confirm="Soal dihapus permanen. Soal yang sudah dipakai di ujian tidak bisa dihapus." data-variant="danger" data-icon="trash3" data-ok-text="Ya, hapus">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0">Hapus</button></form></div>
    </div>
   @empty<p class="text-secondary mb-0">Belum ada soal. Buat yang pertama di formulir.</p>@endforelse
   <p id="q-empty-filter" class="d-none text-center text-secondary">Tidak ada soal yang cocok dengan filter.</p>
   </div>
   <div class="mt-3">{{ $questions->links('pagination::tailwind') }}</div>
  </div>
 </div>
</div>
<script>
@php
 $oldQuestionOptions = old('options');
 if (!is_array($oldQuestionOptions)) $oldQuestionOptions = array_fill(0, 4, '');
@endphp
const oldOpts=@json($oldQuestionOptions);
const oldCorrect={{ (int) old('correct', 0) }};
const optsBox=document.getElementById('opts'); let n=0;
function addOpt(v,checked){
 if(n>=6) return; const i=n++, L=String.fromCharCode(65+i), d=document.createElement('div');
 d.className='input-group';
 d.innerHTML='<div class="input-group-text"><input class="form-check-input mt-0" type="radio" name="correct" value="'+i+'"'+(checked?' checked':'')+'></div><span class="input-group-text fw-semibold">'+L+'</span><input name="options['+i+']" class="form-control" placeholder="Opsi '+L+'">';
 d.querySelector('input[name^=options]').value=v||''; optsBox.appendChild(d);
}
Object.values(oldOpts).forEach((v,i)=>addOpt(v,i===oldCorrect));
document.getElementById('add').onclick=()=>addOpt('',false);
const type=document.getElementById('type'), mcq=document.getElementById('mcq');
type.onchange=()=>mcq.classList.toggle('d-none',type.value!=='mcq'); type.onchange();
const questionSearch=document.getElementById('q-search'), subjectFilter=document.getElementById('subject-filter'), typeFilter=document.getElementById('type-filter');
function filterQuestions(){
 const term=questionSearch.value.trim().toLowerCase(), subject=subjectFilter.value, typeValue=typeFilter.value;
 let visible=0;
 document.querySelectorAll('.qi').forEach(item=>{
  const matches=item.textContent.toLowerCase().includes(term)&&(!subject||item.dataset.subject===subject)&&(!typeValue||item.dataset.type===typeValue);
  item.classList.toggle('d-none',!matches);
  if(matches) visible++;
 });
 document.getElementById('q-empty-filter').classList.toggle('d-none',visible>0);
}
questionSearch.addEventListener('input',filterQuestions);
subjectFilter.addEventListener('change',filterQuestions);
typeFilter.addEventListener('change',filterQuestions);
</script><div class="modal fade" id="qv" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content rounded-4 border-0">
 <div class="modal-header border-0"><h5 class="modal-title">Pratinjau soal</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><p class="small text-secondary" id="qv-s"></p><p style="white-space:pre-line" id="qv-b"></p><ul class="list-group" id="qv-o"></ul></div></div></div></div>
<script>
document.querySelectorAll('.js-qv').forEach(b=>b.onclick=()=>{const d=JSON.parse(b.dataset.q);document.getElementById('qv-s').textContent=d.s+' · '+d.t+' · '+d.p+' poin';document.getElementById('qv-b').textContent=d.b;
 const ul=document.getElementById('qv-o');ul.innerHTML='';(d.o||[]).forEach(o=>{const li=document.createElement('li');li.className='list-group-item'+(o.c?' list-group-item-success fw-semibold':'');li.textContent=(o.c?'✓ ':'')+o.l;ul.appendChild(li);});
 bootstrap.Modal.getOrCreateInstance(document.getElementById('qv')).show();});
</script></x-app-layout>
