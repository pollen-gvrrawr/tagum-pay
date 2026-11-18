@extends('layouts.admin')

@section('title', 'Users')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-6 py-3">ID</th>
                        <th class="px-6 py-3">Name</th>
                        <th class="px-6 py-3">Username</th>
                        <th class="px-6 py-3">Email</th>
                        <th class="px-6 py-3">Role</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Date Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($users as $user)
                        <tr class="even:bg-gray-50 hover:bg-brand-50">
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $user->user_id }}</td>
                            <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">
                                {{ $user->first_name }} {{ $user->middle_name }} {{ $user->last_name }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $user->username }}</td>
                            <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $user->email }}</td>
                            <td class="whitespace-nowrap px-6 py-3">
                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold capitalize text-gray-700">{{ $user->role }}</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3">
                                @if ($user->acc_status == 'active')
                                    <span class="rounded-full bg-brand-100 px-2.5 py-1 text-xs font-semibold capitalize text-brand-800">{{ $user->acc_status }}</span>
                                @else
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold capitalize text-red-700">{{ $user->acc_status }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($user->created_at)) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-500">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-gray-200 px-6 py-4">
                {{ $users->links('elements.pagination') }}
            </div>
        @endif
    </div>
@endsection
