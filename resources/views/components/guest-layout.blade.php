<!DOCTYPE html>
<html lang="id">
<head><x-head /></head>
<body class="guest-page min-h-screen bg-slate-950 text-slate-900 antialiased">
    <main class="relative isolate flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6">
        <div class="guest-orb guest-orb-one"></div>
        <div class="guest-orb guest-orb-two"></div>
        <div class="relative z-10 grid w-full max-w-5xl overflow-hidden rounded-[2rem] bg-white shadow-2xl shadow-slate-950/30 lg:grid-cols-[1fr_0.9fr]">
            <section class="hidden flex-col justify-between bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800 p-10 text-white lg:flex xl:p-14">
                <a href="{{ route('portal.siswa') }}" class="flex items-center gap-3 text-white no-underline">
                    <span class="grid size-12 place-items-center rounded-2xl bg-white/15 text-2xl"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="text-lg font-extrabold tracking-tight">Ruang Ujian</span>
                </a>
                <div>
                    <p class="mb-3 text-sm font-bold uppercase tracking-[0.2em] text-indigo-200">Belajar. Berlatih. Berhasil.</p>
                    <h1 class="max-w-md text-4xl font-black leading-tight xl:text-5xl">Satu ruang untuk menguji kemampuan terbaikmu.</h1>
                    <p class="mt-5 max-w-sm leading-7 text-indigo-100">Masuk dengan akun sekolah untuk mengikuti ujian dan melihat perkembangan hasil belajarmu.</p>
                </div>
                <p class="mb-0 text-sm text-indigo-200">Platform ujian digital sekolah</p>
            </section>
            <section class="flex items-center justify-center px-6 py-10 sm:px-10 lg:px-12">
                <div class="w-full max-w-md">
                    <a href="{{ route('portal.siswa') }}" class="mb-8 inline-flex items-center gap-3 text-slate-900 no-underline lg:hidden">
                        <span class="grid size-11 place-items-center rounded-2xl bg-indigo-600 text-xl text-white"><i class="bi bi-mortarboard-fill"></i></span>
                        <span class="text-lg font-extrabold">Ruang Ujian</span>
                    </a>
                    {{ $slot }}
                </div>
            </section>
        </div>
    </main>
    <x-fx />
</body>
</html>
