{{-- A member's details and loans, shared by the admin and employee "view member" pages. --}}
@props(['member', 'routePrefix'])

<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route($routePrefix.'.index') }}" class="inline-flex w-fit items-center gap-1.5 rounded text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline focus:outline-none focus:ring-2 focus:ring-brand-500">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
            Back to members
        </a>

        <div class="flex gap-2">
            <a href="{{ route($routePrefix.'.edit', $member) }}"
               class="inline-flex items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Edit
            </a>
            <form method="POST" action="{{ route($routePrefix.'.destroy', $member) }}"
                  onsubmit="return confirm(@js('Delete '.$member->first_name.' '.$member->last_name.'? This cannot be undone.'));">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 shadow-sm hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                    Delete
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-gray-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-base font-semibold text-gray-900">{{ $member->first_name }} {{ $member->middle_name }} {{ $member->last_name }}</h2>
            <p class="text-sm text-gray-500">Member #{{ $member->member_id }} · Joined {{ $member->created_at?->format('M j, Y') }}</p>

            <dl class="mt-4 divide-y divide-gray-100 text-sm">
                <div class="grid grid-cols-3 gap-4 py-2.5">
                    <dt class="text-gray-500">Contact number</dt>
                    <dd class="col-span-2 font-medium text-gray-900">{{ $member->contact_no }}</dd>
                </div>
                <div class="grid grid-cols-3 gap-4 py-2.5">
                    <dt class="text-gray-500">Address</dt>
                    <dd class="col-span-2 font-medium text-gray-900">
                        {{ $member->house_no }} {{ $member->street }}, {{ $member->barangay }},
                        {{ $member->city }}, {{ $member->province }} {{ $member->zip_code }}
                    </dd>
                </div>
                <div class="grid grid-cols-3 gap-4 py-2.5">
                    <dt class="text-gray-500">Last updated</dt>
                    <dd class="col-span-2 font-medium text-gray-900">{{ $member->updated_at?->format('M j, Y g:i A') }}</dd>
                </div>
            </dl>
        </section>

        <section class="h-fit rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="text-base font-semibold text-gray-900">Login Account</h2>
            @if ($member->user)
                <dl class="mt-4 divide-y divide-gray-100 text-sm">
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Username</dt>
                        <dd class="font-medium text-gray-900">{{ $member->user->username }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Email</dt>
                        <dd class="min-w-0 truncate font-medium text-gray-900">{{ $member->user->email }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Status</dt>
                        <dd>
                            @if ($member->user->acc_status == 'active')
                                <span class="rounded-full bg-brand-100 px-2.5 py-1 text-xs font-semibold capitalize text-brand-800">{{ $member->user->acc_status }}</span>
                            @else
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold capitalize text-red-700">{{ $member->user->acc_status }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            @else
                <p class="mt-2 text-sm text-gray-500">This member has no login account, so they cannot log in or apply for loans online.</p>
            @endif
        </section>
    </div>

    <section>
        <h2 class="mb-3 text-base font-semibold text-gray-900">Loans</h2>
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <th class="px-6 py-3">Loan ID</th>
                            <th class="px-6 py-3">Loan Type</th>
                            <th class="px-6 py-3">Amount</th>
                            <th class="px-6 py-3">Term</th>
                            <th class="px-6 py-3">Balance</th>
                            <th class="px-6 py-3">Date Applied</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($member->loans as $loan)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->loan_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">{{ $loan->loanType->loan_type_name }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">₱{{ number_format($loan->loan_amount, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $loan->loan_term }} months</td>
                                <td class="whitespace-nowrap px-6 py-3 font-semibold text-gray-900">₱{{ number_format($loan->outstanding_balance, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->date_applied->format('M j, Y') }}</td>
                                <td class="whitespace-nowrap px-6 py-3"><x-loan-status :status="$loan->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">This member has no loans yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
