@props(['status'])

@php
    $statusClasses = [
        'pending' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-brand-100 text-brand-800',
        'paid' => 'bg-blue-100 text-blue-800',
        'rejected' => 'bg-red-100 text-red-700',
    ][$status] ?? 'bg-gray-100 text-gray-700';
@endphp

<span {{ $attributes->merge(['class' => "rounded-full px-2.5 py-1 text-xs font-semibold capitalize {$statusClasses}"]) }}>{{ $status }}</span>
