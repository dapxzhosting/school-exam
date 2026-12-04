<x-app-layout><x-slot name="header"><h2 class="font-semibold text-xl">Hasil: {{ $exam->title }}</h2></x-slot>
<div class="max-w-4xl mx-auto p-4"><table class="w-full bg-white rounded shadow text-left"><tr class="border-b"><th class="p-2">Siswa</th><th>Mulai</th><th>Selesai</th><th>Nilai (PG)</th></tr>
@foreach($sessions as $s)<tr class="border-b"><td class="p-2">{{ $s->user->name }}</td><td>{{ $s->started_at->format('H:i') }}</td><td>{{ $s->finished_at?->format('H:i') ?? 'Berlangsung' }}</td><td>{{ $s->score ?? '-' }}</td></tr>@endforeach</table></div></x-app-layout>
