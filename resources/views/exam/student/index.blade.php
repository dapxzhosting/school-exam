<x-app-layout><x-slot name="header"><h1 class="h3 fw-bold mb-1">Ujian Saya</h1><p class="text-secondary mb-0">Ujian untuk kelasmu: yang belum dibuka, berlangsung, dan sudah ditutup.</p></x-slot>
<div class="row g-3">
@forelse($exams as $e)
 @php
  $s = $sessions[$e->id] ?? null; $now = now();
  $resume = $s && !$s->finished_at && !$s->expired(); // sesi berjalan tetap bisa dilanjutkan walau jadwal lewat (tambahan waktu)
  $state = ($s && $s->finished_at) ? 'done' : ($resume ? 'open' : ($now->lt($e->start_at) ? 'soon' : ($now->gt($e->end_at) ? 'closed' : 'open')));
 @endphp
 <div class="col-md-6"><div class="card p-4 h-100">
  <div class="d-flex justify-content-between align-items-start mb-2"><h2 class="h5 fw-bold mb-0">{{ $e->title }}</h2>
   @if($state==='done')<span class="badge text-bg-success">Selesai</span>@elseif($state==='soon')<span class="badge text-bg-info">Belum dibuka</span>@elseif($state==='closed')<span class="badge text-bg-dark">Ditutup</span>@else<span class="badge text-bg-primary">Dibuka</span>@endif</div>
  <p class="text-secondary small mb-3"><i class="bi bi-book me-1"></i>{{ $e->subject->name }} <i class="bi bi-stopwatch ms-2 me-1"></i>{{ $e->duration }} menit<br><i class="bi bi-calendar-event me-1"></i>{{ $e->start_at->format('d M H:i') }} – {{ $e->end_at->format('d M H:i') }}</p>
  <div class="mt-auto">
  @if($state==='open')
   <form method="POST" action="{{ route('siswa.start',$e) }}" class="d-flex gap-2" data-title="Mulai ujian?" data-confirm="{{ $e->title }} berlangsung {{ $e->duration }} menit. Waktu berjalan setelah kamu mulai dan tidak bisa dijeda. Berpindah tab atau jendela dicatat sebagai pelanggaran. Setelah halaman ujian terbuka, klik tombol layar penuh untuk mulai mengerjakan." data-variant="primary" data-icon="play-circle" data-ok-text="Mulai sekarang">@csrf
    @if($e->token)<input name="token" placeholder="Token" class="form-control" style="max-width:9rem">@endif
    <button class="btn btn-primary flex-grow-1">{{ $s ? 'Lanjutkan' : 'Mulai ujian' }}</button></form>
  @elseif($state==='soon')<button class="btn btn-outline-secondary w-100" disabled>Dibuka {{ $e->start_at->format('d M H:i') }}</button>
  @elseif($state==='closed')<button class="btn btn-outline-secondary w-100" disabled>Waktu ujian sudah berakhir</button>
  @else<button class="btn btn-outline-success w-100" disabled>Jawaban tersimpan</button>@endif
  </div>
 </div></div>
@empty<div class="col-12"><div class="card p-5 text-center text-secondary"><div class="fs-1"><i class="bi bi-inbox"></i></div>Belum ada ujian untuk kelasmu.</div></div>@endforelse
</div></x-app-layout>
