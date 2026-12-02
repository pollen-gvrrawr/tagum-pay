@props(['submit'])

{{-- profile form card: title on top, fields, then buttons --}}
<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-gray-200 bg-white']) }}>
    <div class="border-b border-gray-200 px-6 py-4">
        <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
        <p class="mt-0.5 text-sm text-gray-500">{{ $description }}</p>
    </div>

    <form wire:submit="{{ $submit }}">
        <div class="p-6">
            <div class="grid grid-cols-6 gap-5">
                {{ $form }}
            </div>
        </div>

        @if (isset($actions))
            <div class="flex items-center justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-3">
                {{ $actions }}
            </div>
        @endif
    </form>
</section>
