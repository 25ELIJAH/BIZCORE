@props(['options', 'model' => 'filter', 'current'])
{{-- Filter chips bound to a Livewire property. --}}
<div class="mb-4 flex flex-wrap gap-2">
    @foreach ($options as $value => $label)
        <button type="button" wire:click="$set('{{ $model }}', '{{ $value }}')" aria-pressed="{{ $current === $value ? 'true' : 'false' }}"
            class="rounded-full border px-4 py-1.5 text-sm font-medium transition-colors {{ $current === $value ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">{{ $label }}</button>
    @endforeach
</div>
