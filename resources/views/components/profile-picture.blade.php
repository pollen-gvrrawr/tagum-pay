{{-- user's profile picture, or their initials when there is none --}}
@props(['user'])

@php($initials = strtoupper(substr($user->first_name, 0, 1).substr($user->last_name, 0, 1)))
@php($initialsClasses = 'flex shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700')

@if ($user->profile_picture)
    {{-- if the file is missing (e.g. Render cleared its disk), show the initials instead --}}
    <img src="{{ asset('storage/'.$user->profile_picture) }}" alt="{{ $user->first_name }} {{ $user->last_name }}"
         onerror="this.style.display = 'none'; this.nextElementSibling.style.display = 'flex';"
         {{ $attributes->merge(['class' => 'shrink-0 rounded-full object-cover']) }}>
    <span style="display: none" {{ $attributes->merge(['class' => $initialsClasses]) }} aria-hidden="true">{{ $initials }}</span>
@else
    <span {{ $attributes->merge(['class' => $initialsClasses]) }} aria-hidden="true">{{ $initials }}</span>
@endif
