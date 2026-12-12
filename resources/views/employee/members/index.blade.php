@extends('layouts.employee')

@section('title', 'Members')

@php($routePrefix = 'employee.members')
@php($hasFilters = $search || $account)
@php($inputClasses = 'rounded-lg border-gray-300 py-1.5 text-sm text-gray-700 shadow-sm focus:border-brand-500 focus:ring-brand-500')

@section('content')
    <div class="space-y-4">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            {{-- title, count, and filters --}}
            <div class="space-y-4 border-b border-gray-200 px-6 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">All Members</h2>
                        <p class="mt-0.5 text-sm text-gray-500">
                            {{ number_format($members->total()) }} {{ Str::plural('member', $members->total()) }}{{ $hasFilters ? ($members->total() == 1 ? ' matches' : ' match').' these filters' : ' in total' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:shrink-0 sm:justify-end">
                        <a href="{{ route($routePrefix.'.archived') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            View Archive
                        </a>
                        <a href="{{ route($routePrefix.'.create') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            + Add Member
                        </a>
                    </div>
                </div>

                <form method="GET" action="{{ route($routePrefix.'.index') }}" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    {{-- keep the current sort when filtering --}}
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="direction" value="{{ $direction }}">

                    <input name="search" type="search" value="{{ $search }}" placeholder="Search name, contact, address, or username..."
                           aria-label="Search" class="{{ $inputClasses }} col-span-2 w-full sm:w-80">

                    <select name="account" class="{{ $inputClasses }}" aria-label="Login account">
                        <option value="">All accounts</option>
                        <option value="active" @selected($account == 'active')>Active account</option>
                        <option value="inactive" @selected($account == 'inactive')>Inactive account</option>
                        <option value="none" @selected($account == 'none')>No account</option>
                    </select>

                    <button type="submit" class="rounded-lg bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Filter
                    </button>

                    @if ($hasFilters)
                        <a href="{{ route($routePrefix.'.index', ['sort' => $sort, 'direction' => $direction]) }}"
                           class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-center text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Clear filters
                        </a>
                    @endif
                </form>
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <x-sortable-header column="member_id" :sort="$sort" :direction="$direction" class="w-px">ID</x-sortable-header>
                            <x-sortable-header column="name" :sort="$sort" :direction="$direction" class="w-[24%]">Name</x-sortable-header>
                            <x-sortable-header column="address" :sort="$sort" :direction="$direction" class="w-[28%]">Address</x-sortable-header>
                            <x-sortable-header column="account" :sort="$sort" :direction="$direction" class="w-[16%]">Account</x-sortable-header>
                            <x-sortable-header column="loans_count" :sort="$sort" :direction="$direction">Loans</x-sortable-header>
                            <x-sortable-header column="created_at" :sort="$sort" :direction="$direction">Date Joined</x-sortable-header>
                            <th class="w-px px-6 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($members as $member)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $member->member_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="font-medium text-gray-900">{{ $member->first_name }} {{ $member->middle_name }} {{ $member->last_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $member->contact_no }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="text-gray-700">{{ $member->house_no }} {{ $member->street }}, {{ $member->barangay }}</p>
                                    <p class="text-xs text-gray-500">{{ $member->city }}, {{ $member->province }} {{ $member->zip_code }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    @if ($member->username)
                                        <p class="text-gray-900">{{ $member->username }}</p>
                                        <p class="text-xs font-medium capitalize {{ $member->acc_status == 'active' ? 'text-brand-700' : 'text-red-600' }}">{{ $member->acc_status }}</p>
                                    @else
                                        <p class="text-gray-500">No account</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">{{ $member->loans_count }}</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($member->created_at)) }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        {{-- edit member --}}
                                        <a href="{{ route($routePrefix.'.edit', $member) }}" title="Edit"
                                           class="rounded-lg p-2 text-gray-500 hover:bg-brand-100 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                            <span class="sr-only">Edit {{ $member->first_name }} {{ $member->last_name }}</span>
                                        </a>

                                        {{-- only admins can delete members with loans --}}
                                        @if ($member->loans_count > 0 && Auth::user()->role != 'admin')
                                            <button type="button" disabled title="Only an admin can delete a member with loans"
                                                    class="cursor-not-allowed rounded-lg p-2 text-gray-300">
                                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                <span class="sr-only">{{ $member->first_name }} {{ $member->last_name }} cannot be deleted</span>
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route($routePrefix.'.destroy', $member) }}"
                                                  data-confirm="Delete {{ $member->first_name }} {{ $member->last_name }}?"
                                                  data-confirm-text="They will be moved to the archive, where they can be restored."
                                                  data-confirm-button="Yes, delete"
                                                  data-confirm-type="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete"
                                                        class="rounded-lg p-2 text-gray-500 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                    <span class="sr-only">Delete {{ $member->first_name }} {{ $member->last_name }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                    {{ $hasFilters ? 'No members match these filters.' : 'No members found.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($members->hasPages())
                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $members->links('elements.pagination') }}
                </div>
            @endif
        </div>
    </div>
@endsection
