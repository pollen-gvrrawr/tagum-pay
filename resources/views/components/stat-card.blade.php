@props(['label', 'value', 'hint' => null, 'color' => 'brand', 'icon'])

{{-- dashboard number card. Each color is written out in full so Tailwind includes it. --}}
@php
    $colors = [
        // green for normal numbers
        'brand' => ['card' => 'border-brand-100', 'tile' => 'bg-brand-50 text-brand-700', 'label' => 'text-gray-600', 'value' => 'text-brand-900'],
        // gold only for things that need attention, like pending loans
        'gold' => ['card' => 'border-gold-300', 'tile' => 'bg-gold-300/40 text-brand-900', 'label' => 'text-gray-600', 'value' => 'text-brand-900'],
    ][$color] ?? null;

    if ($colors == null) {
        $colors = ['card' => 'border-brand-100', 'tile' => 'bg-brand-50 text-brand-700', 'label' => 'text-gray-600', 'value' => 'text-brand-900'];
    }
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl border bg-white p-5 {$colors['card']}"]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-semibold {{ $colors['label'] }}">{{ $label }}</p>
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $colors['tile'] }}" aria-hidden="true">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
        </span>
    </div>
    <p class="mt-1 text-3xl font-bold {{ $colors['value'] }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
</div>
