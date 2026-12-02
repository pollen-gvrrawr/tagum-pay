@props(['value', 'required' => false])

<label {{ $attributes->merge(['class' => 'block font-semibold text-sm text-brand-800']) }}>
    {{ $value ?? $slot }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif
</label>
