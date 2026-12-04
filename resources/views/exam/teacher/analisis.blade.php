<x-app-layout><x-slot name="header"><a href="{{ route('guru.rekap',$exam) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke rekap</a><h1 class="h3 fw-bold mb-1 mt-1">Analisis soal: {{ $exam->title }}</h1><p class="text-secondary mb-0">Berdasarkan {{ $total }} siswa yang sudah selesai. Soal tak dijawab dihitung salah.</p></x-slot>
@if($total === 0)<div class="card p-5 text-center text-secondary"><div class="fs-1"><i class="bi bi-graph-up"></i></div>Belum ada siswa yang selesai, jadi belum ada yang bisa dianalisis.</div>@else
<div class="vstack gap-3">
@foreach($questions as $i => $q)
 @php($qa = $answers[$q->id] ?? collect())
 <div class="card p-4">
  <div class="d-flex justify-content-between gap-3 mb-2"><div><span class="fw-bold text-primary">{{ $i+1 }}.</span> {{ \Illuminate\Support\Str::limit($q->body, 160) }}</div>
  @if($q->type==='mcq')
   @php($right = $qa->filter(fn($a) => $q->options->firstWhere('id', $a->option_id)?->is_correct)->count())
   @php($pct = (int) round($right / $total * 100))
   <span class="badge align-self-start {{ $pct >= 70 ? 'text-bg-success' : ($pct >= 40 ? 'text-bg-warning' : 'text-bg-danger') }}">{{ $pct >= 70 ? 'Mudah' : ($pct >= 40 ? 'Sedang' : 'Sulit') }} · {{ $pct }}% benar</span>
  @else <span class="badge text-bg-secondary align-self-start">Esai</span>@endif</div>
  @if($q->type==='mcq')
   <div class="vstack gap-2 mt-2">@foreach($q->options as $o)
    @php($n = $qa->where('option_id', $o->id)->count())@php($w = (int) round($n / $total * 100))
    <div><div class="d-flex justify-content-between small"><span class="{{ $o->is_correct ? 'text-success fw-semibold' : '' }}">{{ $o->is_correct ? '✓ ' : '' }}{{ $o->label }}</span><span class="text-secondary">{{ $n }} siswa ({{ $w }}%)</span></div>
     <div class="progress" style="height:8px"><div class="progress-bar bar {{ $o->is_correct ? 'bg-success' : 'bg-secondary' }}" data-w="{{ $w }}" style="width:{{ $w }}%"></div></div></div>
   @endforeach</div>
  @else <p class="small text-secondary mb-0">Dijawab {{ $qa->count() }} dari {{ $total }} siswa · rata-rata nilai {{ $qa->whereNotNull('score')->count() ? round($qa->avg('score'), 1) . ' dari ' . $q->points : 'belum dikoreksi' }}.</p>@endif
 </div>
@endforeach</div>@endif
</x-app-layout>
