@props(['disabled' => false])
<input @disabled($disabled) {{ $attributes->merge(['class' => 'border border-gray-300 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500']) }}>
