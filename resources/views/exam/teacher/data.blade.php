<x-app-layout><x-slot name="header"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h1 class="h3 fw-bold mb-1">Kelola Data</h1><p class="text-secondary mb-0">Mata pelajaran, kelas, dan siswa.</p></div>
 <div class="d-flex flex-wrap gap-2">
  <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#mSubject"><i class="bi bi-book me-1"></i>Mapel</button>
  <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#mClass"><i class="bi bi-building me-1"></i>Kelas</button>
  <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#mStudent"><i class="bi bi-person-plus me-1"></i>Siswa</button>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mImport"><i class="bi bi-upload me-1"></i>Import CSV</button></div></div></x-slot>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<div class="row g-4">
 <div class="col-md-5"><div class="card p-4 h-100"><h2 class="h5 mb-3">Mata pelajaran <span class="badge rounded-pill text-bg-secondary">{{ $subjects->count() }}</span></h2>
  <ul class="list-group list-group-flush">@foreach($subjects as $s)<li class="list-group-item px-0"><i class="bi bi-book text-primary me-2"></i>{{ $s->name }}</li>@endforeach</ul></div></div>
 <div class="col-md-7"><div class="card p-4 h-100"><h2 class="h5 mb-3">Kelas <span class="badge rounded-pill text-bg-secondary">{{ $classes->count() }}</span></h2>
  <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>Kelas</th><th>Jurusan</th><th>Tingkat</th><th class="text-end">Siswa</th></tr></thead><tbody>
  @foreach($classes as $c)<tr><td class="fw-semibold">{{ $c->name }}</td><td>{{ $majors->firstWhere('id',$c->major_id)?->code ?? '-' }}</td><td>{{ $c->grade ?? '-' }}</td><td class="text-end"><span class="badge text-bg-light border">{{ $counts[$c->id] ?? 0 }}</span></td></tr>@endforeach</tbody></table></div></div></div>
</div>
<div class="modal fade" id="mSubject" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('guru.data.mapel') }}" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Tambah mata pelajaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><input name="name" required class="form-control form-control-lg" placeholder="Nama mapel, mis. Basis Data"></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form></div></div>
<div class="modal fade" id="mClass" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('guru.data.kelas') }}" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Tambah kelas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body vstack gap-3"><input name="name" required class="form-control" placeholder="Nama kelas, mis. X RPL 2">
  <select name="major_id" class="form-select"><option value="">Jurusan (opsional)</option>@foreach($majors as $m)<option value="{{ $m->id }}">{{ $m->code }} — {{ $m->name }}</option>@endforeach</select>
  <select name="grade" class="form-select"><option value="">Tingkat (opsional)</option><option>10</option><option>11</option><option>12</option></select></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form></div></div>
<div class="modal fade" id="mStudent" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('guru.data.siswa') }}" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Tambah siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body vstack gap-3"><input name="nis" required inputmode="numeric" class="form-control" placeholder="NIS"><input name="name" required class="form-control" placeholder="Nama lengkap">
  <select name="class_id" required class="form-select">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
  <div class="form-text">Password awal: <b>password</b>. Login siswa memakai NIS.</div></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form></div></div>
<div class="modal fade" id="mImport" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('guru.data.import') }}" enctype="multipart/form-data" class="modal-content rounded-4 border-0">@csrf
 <div class="modal-header border-0"><h5 class="modal-title">Import siswa dari CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><p class="small text-secondary">Tiga kolom per baris: <code>nis,nama,kelas</code> (pemisah koma atau titik koma). Nama kelas harus sama persis dengan yang ada di daftar. NIS yang sudah terdaftar dilewati.</p>
  <pre class="bg-light border rounded-3 p-2 small mb-3">202601050,Budi Santoso,X RPL 1
202602051,Siti Aminah,X TKJ 1</pre>
  <input type="file" name="file" accept=".csv,.txt" required class="form-control"></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Import</button></div></form></div></div>
</x-app-layout>
