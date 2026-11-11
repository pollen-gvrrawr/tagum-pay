{{-- A table header that sorts the table by its column. Clicking it again flips the order. --}}
@props(['column', 'sort', 'direction'])

@php
    $isSorted = $sort === $column;
    $nextDirection = $isSorted && $direction === 'asc' ? 'desc' : 'asc';
@endphp

<th {{ $attributes->merge(['class' => 'px-6 py-3']) }} @if ($isSorted) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection, 'page' => null]) }}"
       class="group inline-flex items-center gap-1.5 whitespace-nowrap rounded hover:text-gold-400 focus:outline-none focus:ring-2 focus:ring-gold-400">
        {{ $slot }}
        @if ($isSorted && $direction === 'asc')
            <svg class="size-3.5 text-gold-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" /></svg>
            <span class="sr-only">(sorted ascending)</span>
        @elseif ($isSorted)
            <svg class="size-3.5 text-gold-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
            <span class="sr-only">(sorted descending)</span>
        @else
            <svg class="size-3.5 text-brand-300 group-hover:text-gold-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15 12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" /></svg>
        @endif
    </a>
</th>
