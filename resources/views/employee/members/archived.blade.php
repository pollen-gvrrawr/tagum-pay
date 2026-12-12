@extends('layouts.employee')

@section('title', 'Archived Members')

@php($routePrefix = 'employee.members')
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
            {{-- title, count, and search --}}
            <div class="space-y-4 border-b border-gray-200 px-6 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Archived Members</h2>
                        <p class="mt-0.5 text-sm text-gray-500">
                            {{ number_format($members->total()) }} deleted {{ Str::plural('member', $members->total()) }}
                        </p>
                    </div>

                    <a href="{{ route($routePrefix.'.index') }}"
                       class="whitespace-nowrap text-center sm:shrink-0 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        &larr; Back to Members
                    </a>
                </div>

                <form method="GET" action="{{ route($routePrefix.'.archived') }}" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    <input name="search" type="search" value="{{ $search }}" placeholder="Search name or contact number..."
                           aria-label="Search" class="{{ $inputClasses }} col-span-2 w-full sm:w-80">

                    <button type="submit" class="rounded-lg bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Search
                    </button>

                    @if ($search)
                        <a href="{{ route($routePrefix.'.archived') }}"
                           class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-center text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Clear search
                        </a>
                    @endif
                </form>
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <th class="w-px px-6 py-3">ID</th>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Address</th>
                            <th class="px-6 py-3">Date Deleted</th>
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
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y g:i A', strtotime($member->deleted_at)) }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <form method="POST" action="{{ route($routePrefix.'.restore', $member->member_id) }}"
                                          data-confirm="Restore {{ $member->first_name }} {{ $member->last_name }}?"
                                          data-confirm-text="They will show up in the members list again. Their login account stays unlinked until you edit the member."
                                          data-confirm-button="Yes, restore">
                                        @csrf
                                        <button type="submit" title="Restore"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" /></svg>
                                            Restore
                                            <span class="sr-only">{{ $member->first_name }} {{ $member->last_name }}</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    {{ $search ? 'No deleted members match this search.' : 'No deleted members.' }}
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
