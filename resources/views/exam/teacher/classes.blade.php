<x-app-layout><x-slot name="header"><h1 class="h3 fw-bold mb-1">Jurusan &amp; Kelas</h1><p class="text-secondary mb-0">Daftar kelas dan siswa (data demo).</p></x-slot>
<div class="row g-4">
@foreach($majors as $m)
 <div class="col-md-6"><div class="card p-4 h-100">
  <div class="d-flex align-items-center gap-3 mb-3"><span class="badge text-bg-primary fs-6">{{ $m->code }}</span><h2 class="h6 fw-bold mb-0">{{ $m->name }}</h2></div>
  @foreach($m->classes as $c)@php($list = $students[$c->id] ?? collect())
  <details class="border-top py-2"><summary class="d-flex justify-content-between align-items-center" style="cursor:pointer;list-style:none"><span class="fw-semibold small">Kelas {{ $c->name }}</span><span class="badge rounded-pill text-bg-light border">{{ $list->count() }} siswa</span></summary>
   <div class="overflow-auto mt-2 border rounded-3" style="max-height:16rem"><table class="table table-sm table-striped mb-0 small"><tbody>@foreach($list as $i => $s)<tr><td class="text-secondary" style="width:2.5rem">{{ $i+1 }}</td><td class="font-monospace">{{ $s->nis }}</td><td>{{ $s->name }}</td></tr>@endforeach</tbody></table></div></details>
  @endforeach
 </div></div>
@endforeach
</div></x-app-layout>
