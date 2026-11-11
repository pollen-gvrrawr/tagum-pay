@extends('layouts.employee')

@section('title', 'Members')

@php($routePrefix = 'employee.members')

@section('content')
    <div class="space-y-4">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
        @endif

        <div class="flex justify-end">
            <a href="{{ route($routePrefix.'.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Add Member
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <th class="px-6 py-3">Member ID</th>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Contact No.</th>
                            <th class="px-6 py-3">Address</th>
                            <th class="px-6 py-3">Account</th>
                            <th class="px-6 py-3">Date Joined</th>
                            <th class="px-6 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($members as $member)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $member->member_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">
                                    <a href="{{ route($routePrefix.'.show', $member) }}" class="rounded hover:text-brand-700 hover:underline focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        {{ $member->first_name }} {{ $member->middle_name }} {{ $member->last_name }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $member->contact_no }}</td>
                                <td class="min-w-64 px-6 py-3 text-gray-700">
                                    {{ $member->house_no }} {{ $member->street }}, {{ $member->barangay }},
                                    {{ $member->city }}, {{ $member->province }} {{ $member->zip_code }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    @if ($member->user)
                                        <p class="font-medium text-gray-900">{{ $member->user->username }}</p>
                                        @if ($member->user->acc_status == 'active')
                                            <span class="mt-1 inline-block rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-brand-800">{{ $member->user->acc_status }}</span>
                                        @else
                                            <span class="mt-1 inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-red-700">{{ $member->user->acc_status }}</span>
                                        @endif
                                    @else
                                        <span class="text-gray-500">No account</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($member->created_at)) }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route($routePrefix.'.show', $member) }}"
                                           class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 focus:outline-none focus:ring-2 focus:ring-brand-500">View</a>
                                        <a href="{{ route($routePrefix.'.edit', $member) }}"
                                           class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 focus:outline-none focus:ring-2 focus:ring-brand-500">Edit</a>
                                        <form method="POST" action="{{ route($routePrefix.'.destroy', $member) }}"
                                              onsubmit="return confirm(@js('Delete '.$member->first_name.' '.$member->last_name.'? This cannot be undone.'));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">No members found.</td>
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
