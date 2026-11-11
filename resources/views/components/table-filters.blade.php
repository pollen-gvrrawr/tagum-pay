{{--
    Filter bar for the staff loans and payments tables.
    The period picks the week, month, or year that contains the chosen date.
--}}
@props(['loanTypes', 'dateLabel', 'rangeLabel', 'periodRange' => null])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500';
    $hasFilters = request()->hasAny(['loan_type', 'status', 'period']);
@endphp

<form method="GET" action="{{ request()->url() }}" x-data="{ period: @js(request('period', '')) }"
      class="rounded-2xl border border-gray-200 bg-white p-4">
    {{-- keep the current sort when filtering --}}
    @foreach (['sort', 'direction'] as $keep)
        @if (request()->filled($keep))
            <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
        @endif
    @endforeach

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <div>
            <x-label for="filter_loan_type" value="Loan type" />
            <select id="filter_loan_type" name="loan_type" class="{{ $selectClasses }}">
                <option value="">All loan types</option>
                @foreach ($loanTypes as $loanType)
                    <option value="{{ $loanType->loan_type_id }}" @selected(request('loan_type') == $loanType->loan_type_id)>{{ $loanType->loan_type_name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <x-label for="filter_status" value="Loan status" />
            <select id="filter_status" name="status" class="{{ $selectClasses }}">
                <option value="">All statuses</option>
                @foreach (App\Models\Loan::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <x-label for="filter_period" value="{{ $dateLabel }}" />
            <select id="filter_period" name="period" x-model="period" class="{{ $selectClasses }}">
                <option value="">All time</option>
                <option value="week">Week</option>
                <option value="month">Month</option>
                <option value="year">Year</option>
            </select>
        </div>

        <div x-show="period" x-cloak>
            <x-label for="filter_date" x-text="'Which ' + period + ' (pick any day in it)'">Which period</x-label>
            <x-input id="filter_date" name="date" type="date" value="{{ request('date', today()->toDateString()) }}"
                     x-bind:disabled="! period" class="mt-1.5 block w-full text-sm" />
        </div>

        <div class="flex gap-2 lg:col-start-5">
            <x-button class="flex-1">Filter</x-button>
            @if ($hasFilters)
                <a href="{{ request()->fullUrlWithoutQuery(['loan_type', 'status', 'period', 'date', 'page']) }}"
                   class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    Clear
                </a>
            @endif
        </div>
    </div>

    @if ($periodRange)
        <p class="mt-3 text-sm text-gray-500">
            Showing {{ $rangeLabel }} from
            <span class="font-semibold text-gray-900">{{ $periodRange[0]->format('M j, Y') }}</span>
            to <span class="font-semibold text-gray-900">{{ $periodRange[1]->format('M j, Y') }}</span>
        </p>
    @endif
</form>
