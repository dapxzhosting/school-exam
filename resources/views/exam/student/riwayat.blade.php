<x-app-layout><x-slot name="header"><h1 class="h3 fw-bold mb-1">Riwayat Nilai</h1><p class="text-secondary mb-0">Nilai ditampilkan setelah waktu ujian ditutup.</p></x-slot>
<div class="row g-3">
@forelse($sessions as $s)
 @php($closed = now()->gt($s->exam->end_at))@php($mx = (int) ($max[$s->exam_id] ?? 0))@php($pct = $mx ? min(100, (int) round(($s->score ?? 0) / $mx * 100)) : 0)
 <div class="col-md-6"><div class="card p-4 h-100">
  <div class="d-flex justify-content-between align-items-start"><div><h2 class="h5 fw-bold mb-1">{{ $s->exam->title }}</h2><p class="small text-secondary mb-3">{{ $s->exam->subject->name }} · selesai {{ $s->finished_at->format('d M H:i') }}</p></div>
   @if($closed)<span class="badge {{ $pct >= 75 ? 'text-bg-success' : ($pct >= 50 ? 'text-bg-warning' : 'text-bg-danger') }}">{{ $pct }}%</span>@endif</div>
  @if($closed)
   <div class="d-flex justify-content-between small mb-1"><span>Nilai</span><span class="fw-semibold">{{ $s->score ?? 0 }} / {{ $mx }}</span></div>
   <div class="progress" style="height:10px"><div class="progress-bar bar {{ $pct >= 75 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger') }}" data-w="{{ $pct }}" style="width:{{ $pct }}%"></div></div>
   <p class="small text-secondary mt-2 mb-0">Jika ada soal esai, nilainya bisa bertambah setelah dikoreksi guru.</p>
  @else<div class="alert alert-info py-2 small mb-0"><i class="bi bi-lock me-1"></i>Nilai tampil setelah ujian ditutup ({{ $s->exam->end_at->format('d M H:i') }}).</div>@endif
 </div></div>
@empty<div class="col-12"><div class="card p-5 text-center text-secondary"><div class="fs-1"><i class="bi bi-clock-history"></i></div>Belum ada ujian yang kamu selesaikan.</div></div>@endforelse
</div></x-app-layout>
