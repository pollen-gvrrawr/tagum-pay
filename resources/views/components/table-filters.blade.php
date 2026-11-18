{{-- Filter bar for the staff loans and payments tables. The period picks the week, month, or year that has the chosen date. --}}
{{-- search is true on the payments page, which can search by borrower name --}}
@props(['loanTypes', 'dateLabel', 'rangeLabel', 'periodRange' => null, 'search' => false])

@php
    $selectClasses = 'rounded-lg border-gray-300 py-1.5 text-sm text-gray-700 shadow-sm focus:border-brand-500 focus:ring-brand-500';
    $hasFilters = request('loan_type') || request('status') || request('period') || ($search && request('search'));
@endphp

<div>
    <form method="GET" action="{{ request()->url() }}" x-data="{ period: @js(request('period', '')) }" class="flex flex-wrap items-center gap-2">
        {{-- keep the current sort when filtering --}}
        @foreach (['sort', 'direction'] as $keep)
            @if (request()->filled($keep))
                <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
            @endif
        @endforeach

        @if ($search)
            <input name="search" type="search" value="{{ request('search') }}" placeholder="Search borrower..."
                   aria-label="Search borrower" class="{{ $selectClasses }} w-48">
        @endif

        <select name="loan_type" class="{{ $selectClasses }} max-w-[13rem]" aria-label="Loan type">
            <option value="">All loan types</option>
            @foreach ($loanTypes as $loanType)
                <option value="{{ $loanType->loan_type_id }}" @selected(request('loan_type') == $loanType->loan_type_id)>{{ $loanType->loan_type_name }}</option>
            @endforeach
        </select>

        <select name="status" class="{{ $selectClasses }}" aria-label="Loan status">
            <option value="">All statuses</option>
            @foreach (App\Models\Loan::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>

        <select name="period" x-model="period" class="{{ $selectClasses }}" aria-label="{{ $dateLabel }}">
            <option value="">{{ $dateLabel }}: all time</option>
            <option value="week" @selected(request('period') == 'week')>{{ $dateLabel }}: week</option>
            <option value="month" @selected(request('period') == 'month')>{{ $dateLabel }}: month</option>
            <option value="year" @selected(request('period') == 'year')>{{ $dateLabel }}: year</option>
        </select>

        {{-- any day in the week, month, or year --}}
        <input x-show="period" x-cloak name="date" type="date" value="{{ request('date', today()->toDateString()) }}"
               x-bind:disabled="! period" aria-label="Day in the period" class="{{ $selectClasses }}">

        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            Filter
        </button>

        @if ($hasFilters)
            <a href="{{ request()->fullUrlWithoutQuery(['search', 'loan_type', 'status', 'period', 'date', 'page']) }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Clear filters
            </a>
        @endif
    </form>

    @if ($periodRange)
        <p class="mt-2 text-xs text-gray-500">
            Showing {{ $rangeLabel }} from
            <span class="font-semibold text-gray-900">{{ $periodRange[0]->format('M j, Y') }}</span>
            to <span class="font-semibold text-gray-900">{{ $periodRange[1]->format('M j, Y') }}</span>
        </p>
    @endif
</div>
