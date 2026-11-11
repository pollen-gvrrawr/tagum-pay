@extends('layouts.employee')

@section('title', 'Members')

@section('content')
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
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($members as $member)
                        <tr class="even:bg-gray-50 hover:bg-brand-50">
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $member->member_id }}</td>
                            <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">
                                {{ $member->first_name }} {{ $member->middle_name }} {{ $member->last_name }}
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500">No members found.</td>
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
@endsection
