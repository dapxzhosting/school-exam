@props(['messages' => null])
@if($messages)<ul {{ $attributes->merge(['class' => 'text-sm text-red-600 space-y-1']) }}>@foreach((array) $messages as $m)<li>{{ $m }}</li>@endforeach</ul>@endif
