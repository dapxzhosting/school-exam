@php
 if (auth()->user()->role !== 'admin') { $exams = $exams->where('user_id', auth()->id()); } // guru hanya melihat ujiannya sendiri
@endphp
<x-app-layout><x-slot name="header"><h1 class="h3 fw-bold mb-1">Ujian</h1><p class="text-secondary mb-0">Atur jadwal, pilih soal, lalu pantau hasilnya.</p></x-slot>
<div class="row g-3 mb-4">
 @foreach([['Soal', \App\Models\Question::count(), 'collection'], ['Ujian', $exams->count(), 'clipboard2-check'], ['Kelas', $classes->count(), 'building'], ['Siswa', \App\Models\User::where('role','student')->count(), 'people']] as [$l,$v,$ic])
 <div class="col-6 col-md-3"><div class="card p-3 d-flex flex-row align-items-center gap-3"><div class="fs-3 text-primary"><i class="bi bi-{{ $ic }}"></i></div><div><div class="text-secondary small">{{ $l }}</div><div class="fs-4 fw-bold lh-1">{{ $v }}</div></div></div></div>
 @endforeach
</div>
<form method="POST" action="{{ route('guru.ujian.simpan') }}" class="card p-4 mb-4">@csrf
 <h2 class="h5 mb-3"><i class="bi bi-plus-circle text-primary me-1"></i>Buat ujian baru</h2>
 @if($errors->any())<div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
 <div class="row g-3">
  <div class="col-12"><input name="title" value="{{ old('title') }}" required placeholder="Judul ujian, mis. Ulangan Harian 1" class="form-control form-control-lg"></div>
  <div class="col-md-6"><label class="form-label small text-secondary">Mata pelajaran</label><select name="subject_id" class="form-select">@foreach($subjects as $s)<option value="{{ $s->id }}" @selected(old('subject_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label small text-secondary">Untuk kelas</label><select name="class_id" class="form-select"><option value="">Semua kelas</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(old('class_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label small text-secondary">Mulai</label><input type="datetime-local" name="start_at" value="{{ old('start_at') }}" required class="form-control"></div>
  <div class="col-md-3"><label class="form-label small text-secondary">Selesai</label><input type="datetime-local" name="end_at" value="{{ old('end_at') }}" required class="form-control"></div>
  <div class="col-md-3"><label class="form-label small text-secondary">Durasi (menit)</label><input type="number" name="duration" min="1" value="{{ old('duration',60) }}" class="form-control"></div>
  <div class="col-md-3"><label class="form-label small text-secondary">Token (opsional)</label><input name="token" value="{{ old('token') }}" class="form-control"></div>
  <div class="col-12 d-flex flex-wrap justify-content-between align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="shuffle" value="1" id="sh" checked><label class="form-check-label" for="sh">Acak urutan soal &amp; opsi</label></div><span class="text-secondary small"><i class="bi bi-clock me-1"></i>Zona waktu server: <b>{{ config('app.timezone') }}</b> · sekarang {{ now()->format('d M H:i') }}</span></div>
  <div class="col-12">
   <div class="d-flex flex-wrap align-items-center gap-2 mb-2"><span class="fw-semibold">Pilih soal</span><span id="cnt" class="badge rounded-pill text-bg-primary">0</span>
    <input id="ps" placeholder="Cari..." class="form-control form-control-sm ms-auto" style="width:10rem">
    <select id="pm" class="form-select form-select-sm" style="width:11rem"><option value="">Semua mapel</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
    <button type="button" id="pa" class="btn btn-link btn-sm">Pilih semua yang tampil</button></div>
   <div class="list-group overflow-auto" style="max-height:14rem">
   @forelse($questions as $q)<label class="pq list-group-item list-group-item-action d-flex gap-2 small" data-s="{{ $q->subject_id }}"><input class="form-check-input mt-1" type="checkbox" name="questions[]" value="{{ $q->id }}" @checked(in_array($q->id, old('questions', [])))><span><span class="badge bg-secondary-subtle text-secondary-emphasis me-1">{{ $q->subject->name }} · {{ $q->type==='mcq'?'PG':'Esai' }}</span>{{ \Illuminate\Support\Str::limit($q->body,100) }}</span></label>
   @empty<div class="list-group-item text-secondary">Belum ada soal. Buat dulu di menu Bank Soal.</div>@endforelse</div>
  </div>
  <div class="col-12"><button class="btn btn-primary btn-lg w-100">Buat ujian</button></div>
 </div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
 <thead class="table-light"><tr><th class="ps-4">Ujian</th><th>Kelas</th><th>Jadwal</th><th>Status</th><th class="text-end pe-4"></th></tr></thead>
 <tbody>
 @forelse($exams as $e)
  @php($now = now())
  <tr><td class="ps-4"><div class="fw-semibold">{{ $e->title }}</div><div class="small text-secondary">{{ $e->subject->name }} · {{ $e->duration }} menit</div></td>
   <td>{{ $classes->firstWhere('id',$e->class_id)?->name ?? 'Semua kelas' }}</td>
   <td class="small">{{ $e->start_at->format('d M Y H:i') }}<br><span class="text-secondary">s/d {{ $e->end_at->format('d M Y H:i') }}</span></td>
   <td>@if($now->lt($e->start_at))<span class="badge text-bg-info">Belum dimulai</span>@elseif($now->gt($e->end_at))<span class="badge text-bg-dark">Selesai</span>@else<span class="badge text-bg-success">Berlangsung</span>@endif</td>
   <td class="text-end pe-4"><button type="button" class="btn btn-light btn-sm me-1 js-exam" title="Detail" data-info="{{ json_encode(['t'=>$e->title,'tok'=>$e->token,'c'=>$classes->firstWhere('id',$e->class_id)?->name ?? 'Semua kelas','n'=>$e->questions()->count(),'d'=>$e->duration,'s'=>$e->start_at->format('d M Y H:i'),'e'=>$e->end_at->format('d M Y H:i'),'sh'=>$e->shuffle]) }}"><i class="bi bi-info-circle"></i></button><a href="{{ route('guru.rekap',$e) }}" class="btn btn-outline-primary btn-sm">Rekap ({{ $e->sessions_count }})</a>
   <div class="dropdown d-inline-block ms-1"><button class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots-vertical"></i></button>
    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
     <li><a class="dropdown-item" href="{{ route('guru.pantau',$e) }}"><i class="bi bi-broadcast me-2"></i>Pantau langsung</a></li>
     <li><button type="button" class="dropdown-item js-eu" data-action="{{ route('guru.ujian.ubah',$e) }}" data-v="{{ json_encode(['t'=>$e->title,'d'=>$e->duration,'s'=>$e->start_at->format('Y-m-d\TH:i'),'e'=>$e->end_at->format('Y-m-d\TH:i'),'k'=>$e->token]) }}"><i class="bi bi-pencil me-2"></i>Ubah jadwal</button></li>
     <li><form method="POST" action="{{ route('guru.ujian.tutup',$e) }}" data-title="Tutup ujian sekarang?" data-confirm="Waktu ujian berakhir saat ini dan siswa yang sedang mengerjakan otomatis dikumpulkan." data-variant="warning" data-icon="stop-circle" data-ok-text="Ya, tutup">@csrf<button class="dropdown-item"><i class="bi bi-stop-circle me-2"></i>Tutup sekarang</button></form></li>
     <li><form method="POST" action="{{ route('guru.ujian.hapus',$e) }}" data-title="Hapus ujian ini?" data-confirm="Ujian beserta semua jawaban dan nilai siswa dihapus permanen." data-variant="danger" data-icon="trash3" data-ok-text="Ya, hapus">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="bi bi-trash3 me-2"></i>Hapus</button></form></li>
    </ul></div></td></tr>
 @empty<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada ujian.</td></tr>@endforelse
 </tbody></table></div></div>
<script>
const items=[...document.querySelectorAll('.pq')], ps=document.getElementById('ps'), pm=document.getElementById('pm'), cnt=document.getElementById('cnt');
function filt(){const t=ps.value.toLowerCase(),m=pm.value;items.forEach(e=>e.classList.toggle('d-none',!(e.textContent.toLowerCase().includes(t)&&(!m||e.dataset.s===m))));}
function count(){cnt.textContent=document.querySelectorAll('.pq input:checked').length;}
ps.oninput=filt; pm.onchange=filt; items.forEach(e=>e.querySelector('input').onchange=count);
document.getElementById('pa').onclick=()=>{items.filter(e=>!e.classList.contains('d-none')).forEach(e=>e.querySelector('input').checked=true);count();}; count();
</script><div class="modal fade" id="mExam" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4 border-0">
 <div class="modal-header border-0"><h5 class="modal-title" id="ex-t"></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><dl class="row mb-0"><dt class="col-4">Kelas</dt><dd class="col-8" id="ex-c"></dd><dt class="col-4">Jumlah soal</dt><dd class="col-8" id="ex-n"></dd><dt class="col-4">Durasi</dt><dd class="col-8" id="ex-d"></dd><dt class="col-4">Jadwal</dt><dd class="col-8" id="ex-j"></dd><dt class="col-4">Acak soal</dt><dd class="col-8" id="ex-sh"></dd>
  <dt class="col-4">Token</dt><dd class="col-8"><code id="ex-k"></code> <button type="button" id="ex-copy" class="btn btn-sm btn-light ms-2">Salin</button></dd></dl></div></div></div></div>
<script>
document.querySelectorAll('.js-exam').forEach(b=>b.onclick=()=>{const d=JSON.parse(b.dataset.info),g=i=>document.getElementById(i);
 g('ex-t').textContent=d.t;g('ex-c').textContent=d.c;g('ex-n').textContent=d.n+' soal';g('ex-d').textContent=d.d+' menit';g('ex-j').textContent=d.s+' – '+d.e;g('ex-sh').textContent=d.sh?'Ya':'Tidak';g('ex-k').textContent=d.tok||'(tanpa token)';
 g('ex-copy').classList.toggle('d-none',!d.tok);g('ex-copy').onclick=()=>navigator.clipboard.writeText(d.tok).then(()=>toast('Token disalin','success'));
 bootstrap.Modal.getOrCreateInstance(g('mExam')).show();});
</script>
<div class="modal fade" id="mEu" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="euf" method="POST" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Ubah ujian</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body vstack gap-3"><input name="title" id="eu-t" required class="form-control">
  <div class="row g-2"><div class="col"><label class="form-label small text-secondary">Mulai</label><input type="datetime-local" name="start_at" id="eu-s" required class="form-control"></div>
   <div class="col"><label class="form-label small text-secondary">Selesai</label><input type="datetime-local" name="end_at" id="eu-e" required class="form-control"></div></div>
  <div class="row g-2"><div class="col"><label class="form-label small text-secondary">Durasi (menit)</label><input type="number" name="duration" id="eu-d" min="1" required class="form-control"></div>
   <div class="col"><label class="form-label small text-secondary">Token</label><input name="token" id="eu-k" class="form-control"></div></div></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan perubahan</button></div></form></div></div>
<script>
document.querySelectorAll('.js-eu').forEach(b=>b.onclick=()=>{const d=JSON.parse(b.dataset.v),g=i=>document.getElementById(i);
 g('euf').action=b.dataset.action;g('eu-t').value=d.t;g('eu-s').value=d.s;g('eu-e').value=d.e;g('eu-d').value=d.d;g('eu-k').value=d.k||'';
 bootstrap.Modal.getOrCreateInstance(g('mEu')).show();});
</script></x-app-layout>
