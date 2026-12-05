<!DOCTYPE html>
<html lang="id">
<head><x-head /></head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
@php
    $links = auth()->user()->role === 'student'
        ? ['siswa.index' => ['Ujian Saya', 'journal-check'], 'siswa.riwayat' => ['Riwayat Nilai', 'clock-history']]
        : ['guru.soal' => ['Bank Soal', 'collection'], 'guru.ujian' => ['Ujian', 'clipboard2-check'], 'guru.kelas' => ['Kelas', 'people'], 'guru.data' => ['Data', 'database']];
@endphp
<header class="app-header sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
@isset($examBar)
    {{-- Mode ujian: waktu di paling atas, tanpa menu dan tombol keluar. Nama akun tetap di pojok kanan. --}}
    <div class="mx-auto flex max-w-7xl items-center gap-3 px-3 py-2 sm:px-6 lg:px-8">
        <div class="min-w-0 flex-1">{{ $examBar }}</div>
        <div class="flex shrink-0 items-center gap-2">
            <div class="text-right leading-tight"><div class="max-w-24 truncate text-xs font-semibold text-slate-800 sm:max-w-40 sm:text-sm">{{ auth()->user()->name }}</div><div class="hidden text-xs text-slate-500 sm:block">Siswa</div></div>
            <span class="hidden size-9 shrink-0 place-items-center rounded-full bg-indigo-50 font-bold text-indigo-700 sm:grid">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
        </div>
    </div>
@else
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-8 gap-y-3 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ auth()->user()->role === 'student' ? route('siswa.index') : route('guru.ujian') }}" class="flex shrink-0 items-center gap-3 text-slate-900 no-underline">
            <span class="grid size-10 place-items-center rounded-2xl bg-indigo-600 text-lg text-white shadow-lg shadow-indigo-200"><i class="bi bi-mortarboard-fill"></i></span>
            <span><span class="block text-sm font-extrabold tracking-tight">Ruang Ujian</span><span class="block text-xs text-slate-500">Sistem ujian sekolah</span></span>
        </a>
        <nav aria-label="Navigasi utama" class="order-3 flex w-full gap-1 overflow-x-auto pb-0.5 sm:order-none sm:w-auto sm:flex-1">
            @foreach($links as $r => [$label, $icon])
                <a href="{{ route($r) }}" class="nav-link {{ request()->routeIs($r) ? 'nav-link-active' : '' }}">
                    <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="ml-auto flex items-center gap-3">
            <div class="hidden text-right sm:block"><div class="max-w-40 truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</div><div class="text-xs text-slate-500">{{ auth()->user()->role === 'student' ? 'Siswa' : 'Pengelola' }}</div></div>
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-indigo-50 font-bold text-indigo-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <form method="POST" action="{{ route('logout') }}" data-title="Keluar dari akun?" data-confirm="Kamu akan keluar dari sistem." data-variant="primary" data-icon="box-arrow-right" data-ok-text="Keluar">
                @csrf
                <button class="btn btn-light btn-sm" aria-label="Keluar"><i class="bi bi-box-arrow-right sm:hidden"></i><span class="hidden sm:inline">Keluar</span></button>
            </form>
        </div>
    </div>
@endisset
</header>
<main class="mx-auto min-h-[calc(100vh-7rem)] max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    @isset($header)<div class="mb-6">{{ $header }}</div>@endisset
    @if(session('status'))<div class="alert alert-success mb-5" role="status"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>@endif
    @if(session('error'))<div class="alert alert-danger mb-5" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ session('error') }}</span></div>@endif
    {{ $slot }}
</main>
<footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">Ruang Ujian <span class="mx-1">·</span> Ujian yang tertib, hasil yang terpercaya</footer>
<x-fx />
</body>
</html>
