<x-app-layout><x-slot name="header"><a href="{{ route('guru.rekap',$exam) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke rekap</a><h1 class="h3 fw-bold mb-1 mt-1">Log pelanggaran: {{ $exam->title }}</h1><p class="text-secondary mb-0">Pada pelanggaran ke-{{ $max }}, ujian siswa otomatis dikumpulkan.</p></x-slot>
@php $fmt = fn ($t) => \Illuminate\Support\Carbon::parse($t)->timezone(config('app.timezone'))->format('d M Y, H:i:s'); @endphp
<div class="row g-3 mb-4">
 @foreach([['Total pelanggaran', $events->total(), 'shield-exclamation'], ['Siswa melanggar', $perStudent->count(), 'people'], ['Dihentikan otomatis', $stopped, 'slash-circle']] as [$l,$v,$ic])
 <div class="col-12 col-md-4"><div class="card p-3 d-flex flex-row align-items-center gap-3"><div class="fs-3 text-danger"><i class="bi bi-{{ $ic }}"></i></div><div><div class="text-secondary small">{{ $l }}</div><div class="fs-4 fw-bold lh-1">{{ $v }}</div></div></div></div>
 @endforeach
</div>
@if($byType->isNotEmpty())<div class="d-flex flex-wrap gap-2 mb-3">@foreach($byType as $t => $c)<span class="badge text-bg-light border">{{ $labels[$t] ?? $t }}: <b>{{ $c }}</b></span>@endforeach</div>@endif
<form method="GET" class="card p-3 mb-4"><div class="row g-2 align-items-end">
 <div class="col-md-4"><label class="form-label small text-secondary">Cari nama / NIS</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nama atau NIS"></div>
 <div class="col-md-3"><label class="form-label small text-secondary">Kelas</label><select name="kelas" class="form-select form-select-sm"><option value="">Semua kelas</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('kelas')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
 <div class="col-md-3"><label class="form-label small text-secondary">Jenis</label><select name="jenis" class="form-select form-select-sm"><option value="">Semua jenis</option>@foreach(collect($labels)->unique() as $k => $l)<option value="{{ $k }}" @selected(request('jenis')===$k)>{{ $l }}</option>@endforeach</select></div>
 <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-fill">Terapkan</button><a href="{{ route('guru.pelanggaran',$exam) }}" class="btn btn-light btn-sm">Reset</a></div>
</div></form>
<div class="card mb-4"><div class="d-flex justify-content-between align-items-center p-3 pb-0"><h2 class="h6 mb-0">Ringkasan per siswa</h2><a href="{{ route('guru.pelanggaran.export', array_merge(['exam'=>$exam->id], request()->only('q','kelas','jenis'))) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Unduh log (CSV)</a></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0">
 <thead class="table-light"><tr><th class="ps-4">NIS</th><th>Nama</th><th>Kelas</th><th>Jumlah</th><th>Terakhir</th><th>Status</th><th class="pe-4"></th></tr></thead>
 <tbody>@forelse($perStudent as $s)<tr>
  <td class="ps-4 font-monospace">{{ $s->nis }}</td><td>{{ $s->name }}</td><td>{{ $classes->firstWhere('id',$s->class_id)->name ?? '-' }}</td>
  <td><span class="badge text-bg-{{ $s->total >= $max ? 'danger' : 'warning' }}">{{ $s->total }}x</span></td><td class="small text-secondary">{{ $fmt($s->last_at) }}</td>
  <td>@if($s->finished_at)<span class="badge text-bg-success">Selesai</span>@else<span class="badge text-bg-warning">Berlangsung</span>@endif</td>
  <td class="text-end pe-4">@if($s->finished_at)<button type="button" class="btn btn-outline-primary btn-sm js-ro" data-action="{{ route('guru.bukakembali',$s->session_id) }}" data-name="{{ $s->name }}"><i class="bi bi-unlock me-1"></i>Buka kembali</button>@endif</td>
 </tr>@empty<tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada pelanggaran yang cocok dengan filter.</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><div class="p-3 pb-0"><h2 class="h6 mb-0">Kronologi kejadian</h2></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0">
 <thead class="table-light"><tr><th class="ps-4">Waktu</th><th>NIS</th><th>Nama</th><th>Kelas</th><th class="pe-4">Jenis</th></tr></thead>
 <tbody>@forelse($events as $e)<tr><td class="ps-4 small">{{ $fmt($e->created_at) }}</td><td class="font-monospace">{{ $e->nis }}</td><td>{{ $e->name }}</td><td>{{ $classes->firstWhere('id',$e->class_id)->name ?? '-' }}</td><td class="pe-4">{{ $labels[$e->type] ?? $e->type }}</td></tr>
 @empty<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada pelanggaran tercatat.</td></tr>@endforelse</tbody></table></div>
 <div class="p-3">{{ $events->links('pagination::tailwind') }}</div></div>
<div class="modal fade" id="mRo" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="rof" method="POST" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Buka kembali: <span id="ro-n"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><p class="small text-secondary">Jawaban siswa tetap tersimpan, hitungan pelanggaran direset, dan ujian dilanjutkan. Waktu dijamin cukup sesuai menit di bawah, dihitung dari sekarang.</p>
  <label class="form-label small text-secondary">Sisa waktu minimal (menit)</label><input type="number" name="minutes" min="1" max="120" value="15" class="form-control"></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Buka kembali</button></div></form></div></div>
<script>document.querySelectorAll('.js-ro').forEach(b=>b.onclick=()=>{document.getElementById('rof').action=b.dataset.action;document.getElementById('ro-n').textContent=b.dataset.name;bootstrap.Modal.getOrCreateInstance(document.getElementById('mRo')).show();});</script></x-app-layout>
