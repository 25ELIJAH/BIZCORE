@props(['items'])
{{-- Headline numbers: label => value --}}
<div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($items as $label => $value)
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ $value }}</p>
        </div>
    @endforeach
</div>
