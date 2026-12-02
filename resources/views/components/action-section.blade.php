{{-- profile card without a form: title on top, then content --}}
<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-gray-200 bg-white']) }}>
    <div class="border-b border-gray-200 px-6 py-4">
        <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
        <p class="mt-0.5 text-sm text-gray-500">{{ $description }}</p>
    </div>

    <div class="p-6">
        {{ $content }}
    </div>
</section>
