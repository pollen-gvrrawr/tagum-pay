@props([
    'name',
    'label',
    'type' => 'text',
    'required' => true,
    'hint' => null,
])

<div>
    <x-label :for="$name" :value="$label" :required="$required" />
    <x-input
        :id="$name"
        :name="$name"
        :type="$type"
        :value="old($name)"
        class="block mt-1.5 w-full"
        :required="$required"
        aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        aria-describedby="{{ $hint ? $name.'-hint' : '' }}"
        {{ $attributes }}
    />
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    <x-input-error :for="$name" class="mt-1.5" />
</div>
