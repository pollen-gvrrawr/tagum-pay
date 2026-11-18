@extends('layouts.employee')

@section('title', 'Loan Types')

@php($routePrefix = 'employee.loan-types')
@php($hasFilters = $search || $usage)
@php($inputClasses = 'rounded-lg border-gray-300 py-1.5 text-sm text-gray-700 shadow-sm focus:border-brand-500 focus:ring-brand-500')

@section('content')
    <div class="space-y-6">
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            <div class="space-y-4 border-b border-gray-200 px-6 py-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Loan Types</h2>
                        <p class="text-sm text-gray-500">{{ number_format($loanTypes->total()) }} {{ Str::plural('loan type', $loanTypes->total()) }}</p>
                    </div>

                    <a href="{{ route($routePrefix.'.create') }}"
                       class="shrink-0 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        + Add Loan Type
                    </a>
                </div>

                <form method="GET" action="{{ route($routePrefix.'.index') }}" class="flex flex-wrap items-center gap-2">
                    {{-- keep the current sort when filtering --}}
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="direction" value="{{ $direction }}">

                    <input name="search" type="search" value="{{ $search }}" placeholder="Search name or description..."
                           aria-label="Search" class="{{ $inputClasses }} w-72">

                    <select name="usage" class="{{ $inputClasses }}" aria-label="Loans filed">
                        <option value="">All loan types</option>
                        <option value="used" @selected($usage == 'used')>Has loans</option>
                        <option value="unused" @selected($usage == 'unused')>No loans yet</option>
                    </select>

                    <button type="submit" class="rounded-lg bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Filter
                    </button>

                    @if ($hasFilters)
                        <a href="{{ route($routePrefix.'.index', ['sort' => $sort, 'direction' => $direction]) }}"
                           class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Clear filters
                        </a>
                    @endif
                </form>
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <x-sortable-header column="loan_type_id" :sort="$sort" :direction="$direction" class="w-px">ID</x-sortable-header>
                            <x-sortable-header column="loan_type_name" :sort="$sort" :direction="$direction">Loan Type</x-sortable-header>
                            <th class="px-6 py-3">Description</th>
                            <x-sortable-header column="loans_count" :sort="$sort" :direction="$direction">No. of Loans</x-sortable-header>
                            <x-sortable-header column="created_at" :sort="$sort" :direction="$direction">Date Added</x-sortable-header>
                            <th class="w-px px-6 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($loanTypes as $loanType)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loanType->loan_type_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">{{ $loanType->loan_type_name }}</td>
                                <td class="min-w-72 px-6 py-3 text-gray-700">{{ $loanType->description ?? '-' }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">{{ $loanType->loans_count }}</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($loanType->created_at)) }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route($routePrefix.'.edit', $loanType) }}" title="Edit"
                                           class="rounded-lg p-2 text-gray-500 hover:bg-brand-100 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        {{-- loan types used by loans cannot be deleted, so the button is turned off --}}
                                        @if ($loanType->loans_count > 0)
                                            <span title="This loan type has loans, so it cannot be deleted" class="cursor-not-allowed rounded-lg p-2 text-gray-300">
                                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                <span class="sr-only">Cannot delete, has loans</span>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route($routePrefix.'.destroy', $loanType) }}"
                                                  data-message="{{ $loanType->loan_type_name }} will be deleted. Members will no longer be able to pick it when applying for a loan."
                                                  onsubmit="event.preventDefault(); confirmDelete(this);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete"
                                                        class="rounded-lg p-2 text-gray-500 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                    <span class="sr-only">Delete</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    {{ $hasFilters ? 'No loan types match these filters.' : 'No loan types found.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($loanTypes->hasPages())
                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $loanTypes->links('elements.pagination') }}
                </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // asks before deleting a loan type, then sends the delete form
        function confirmDelete(form) {
            Swal.fire({
                icon: "warning",
                title: "Delete this loan type?",
                text: form.dataset.message,
                showCancelButton: true,
                confirmButtonText: "Yes, delete it",
                cancelButtonText: "Cancel",
                confirmButtonColor: "#b91c1c",
                cancelButtonColor: "#6b7280"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>

    @if (session('status'))
        <script>
            Swal.fire({
                position: "center",
                icon: "success",
                title: "Success!",
                text: @js(session('status')),
                showConfirmButton: false,
                timer: 2500
            });
        </script>
    @endif
@endsection
