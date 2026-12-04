<x-guest-layout>
    <div class="mb-7">
        <span class="mb-5 grid size-14 place-items-center rounded-2xl bg-violet-50 text-2xl text-violet-600"><i class="bi bi-person-workspace"></i></span>
        <p class="mb-2 text-sm font-bold uppercase tracking-[0.16em] text-violet-600">Portal pengajar</p>
        <h1 class="mb-2 text-3xl font-black tracking-tight text-slate-900">Login guru</h1>
        <p class="mb-0 text-sm leading-6 text-slate-500">Khusus guru dan admin sekolah.</p>
    </div>
    <form method="POST" action="{{ route('portal.guru.login') }}" class="space-y-5">
        @csrf
        <div>
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control form-control-lg @error('email') is-invalid @enderror">
            @error('email')<p class="invalid-feedback">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label" for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="form-control form-control-lg @error('password') is-invalid @enderror">
            @error('password')<p class="invalid-feedback">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary btn-lg w-100">Masuk ke dashboard <i class="bi bi-arrow-right"></i></button>
    </form>
    <div class="my-6 flex items-center gap-3 text-xs text-slate-400"><span class="h-px flex-1 bg-slate-200"></span>ATAU<span class="h-px flex-1 bg-slate-200"></span></div>
    <a href="{{ route('portal.siswa') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 no-underline transition hover:border-indigo-200 hover:bg-indigo-50">
        <span><i class="bi bi-mortarboard me-2 text-indigo-600"></i>Masuk sebagai siswa</span><i class="bi bi-arrow-up-right"></i>
    </a>
    <div class="alert alert-light mt-5 text-xs"><i class="bi bi-info-circle"></i><span>Demo: <b>guru@ujian.test</b> · password <b>password</b></span></div>
</x-guest-layout>
