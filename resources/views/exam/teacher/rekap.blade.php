<x-app-layout><x-slot name="header"><a href="{{ route('guru.ujian') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali</a><h1 class="h3 fw-bold mb-1 mt-1">Rekap: {{ $exam->title }}</h1></x-slot>
<div class="d-flex justify-content-end gap-2 mb-3"><a href="{{ route('guru.pantau',$exam) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-broadcast me-1"></i>Pantau langsung</a>
 <a href="{{ route('guru.pelanggaran',$exam) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-shield-exclamation me-1"></i>Log pelanggaran</a>
 <a href="{{ route('guru.analisis',$exam) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bar-chart me-1"></i>Analisis soal</a>
 <a href="{{ route('guru.export',$exam) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Unduh CSV (Excel)</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
 <thead class="table-light"><tr><th class="ps-4">NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Nilai</th><th>0–100</th><th>Pelanggaran</th><th class="pe-4"></th></tr></thead>
 <tbody>@forelse($sessions as $s)<tr>
  <td class="ps-4 font-monospace">{{ $s->user->nis }}</td><td>{{ $s->user->name }}</td><td>{{ $classes[$s->user->class_id] ?? '-' }}</td>
  <td>@if($s->finished_at)<span class="badge text-bg-success">Selesai</span>@else<span class="badge text-bg-warning">Berlangsung</span>@endif @if($s->extra_minutes)<span class="badge text-bg-light border">+{{ $s->extra_minutes }}m</span>@endif</td>
  <td class="fw-bold">{{ $s->score ?? '-' }}</td><td>{{ ($max && $s->score !== null) ? round($s->score / $max * 100) : '-' }}</td>
  <td>@if(($viol[$s->id] ?? 0) > 0)<span class="badge text-bg-danger">{{ $viol[$s->id] }}x</span>@else<span class="text-secondary">0</span>@endif</td>
  <td class="text-end pe-4"><div class="dropdown"><button class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots-vertical"></i></button>
   <ul class="dropdown-menu dropdown-menu-end shadow border-0">
    @if($hasEssay && $s->finished_at)<li><a class="dropdown-item" href="{{ route('guru.koreksi',$s) }}"><i class="bi bi-pencil-square me-2"></i>Koreksi esai</a></li>@endif
    @unless($s->finished_at)<li><button type="button" class="dropdown-item js-tw" data-action="{{ route('guru.tambahwaktu',$s) }}" data-name="{{ $s->user->name }}"><i class="bi bi-hourglass-split me-2"></i>Tambah waktu</button></li>@endunless
    <li><form method="POST" action="{{ route('guru.reset',$s) }}" data-title="Reset sesi {{ $s->user->name }}?" data-confirm="Semua jawaban siswa ini dihapus dan ia bisa mengerjakan ujian dari awal." data-variant="danger" data-icon="arrow-counterclockwise" data-ok-text="Ya, reset">@csrf<button class="dropdown-item text-danger"><i class="bi bi-arrow-counterclockwise me-2"></i>Reset sesi</button></form></li>
   </ul></div></td>
 </tr>@empty<tr><td colspan="8" class="text-center text-secondary py-4">Belum ada siswa yang mengerjakan.</td></tr>@endforelse</tbody></table></div></div>
<p class="small text-secondary mt-3">Nilai = jumlah poin pilihan ganda (otomatis) + esai (setelah dikoreksi).</p>
<div class="modal fade" id="mTw" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="twf" method="POST" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Tambah waktu: <span id="tw-n"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><div class="d-flex gap-2 mb-3">@foreach([5,10,15,30] as $m)<button type="button" class="btn btn-outline-primary btn-sm js-chip" data-m="{{ $m }}">+{{ $m }} menit</button>@endforeach</div>
  <label class="form-label small text-secondary">Atau isi sendiri (menit)</label><input type="number" name="minutes" id="tw-m" min="1" max="120" value="10" class="form-control"></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Tambahkan</button></div></form></div></div>
<script>
document.querySelectorAll('.js-tw').forEach(b=>b.onclick=()=>{document.getElementById('twf').action=b.dataset.action;document.getElementById('tw-n').textContent=b.dataset.name;bootstrap.Modal.getOrCreateInstance(document.getElementById('mTw')).show();});
document.querySelectorAll('.js-chip').forEach(c=>c.onclick=()=>document.getElementById('tw-m').value=c.dataset.m);
</script></x-app-layout>
