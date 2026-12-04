<x-app-layout><x-slot name="header"><a href="{{ route('guru.rekap',$session->exam_id) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali</a><h1 class="h4 fw-bold mb-0 mt-1">Koreksi esai: {{ $session->user->name }}</h1></x-slot>
<form method="POST" action="{{ route('guru.koreksi.save',$session) }}" class="vstack gap-3" style="max-width:48rem">@csrf
@forelse($answers as $a)
 <div class="card p-4">
  <p class="fw-semibold">{!! nl2br(e($a->question->body)) !!}</p>
  <div class="bg-light border rounded-3 p-3 small" style="white-space:pre-line">{{ $a->text ?: '(tidak dijawab)' }}</div>
  <div class="d-flex align-items-center gap-2 mt-3"><label class="small text-secondary">Nilai (0 – {{ $a->question->points }})</label>
   <input type="number" step="0.5" min="0" max="{{ $a->question->points }}" name="score[{{ $a->id }}]" value="{{ $a->score }}" class="form-control form-control-sm" style="width:6rem"></div>
 </div>
@empty<p class="text-secondary">Tidak ada soal esai di ujian ini.</p>@endforelse
 <div class="d-flex gap-2"><button class="btn btn-primary">Simpan nilai</button><a href="{{ route('guru.rekap',$session->exam_id) }}" class="btn btn-light">Batal</a></div>
</form></x-app-layout>
