@extends('layouts.sidebar')

@section('title', 'Logs')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-6 py-3">Log ID</th>
                        <th class="px-6 py-3">User</th>
                        <th class="px-6 py-3">Role</th>
                        <th class="px-6 py-3">Action</th>
                        <th class="px-6 py-3">Date and Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        @php
                            // find the user who did this action
                            $logUser = $users->where('user_id', $log->user_id)->first();
                        @endphp
                        <tr class="even:bg-gray-50 hover:bg-brand-50">
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $log->log_id }}</td>
                            <td class="whitespace-nowrap px-6 py-3">
                                @if ($logUser)
                                    <p class="font-medium text-gray-900">{{ $logUser->first_name }} {{ $logUser->last_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $logUser->username }}</p>
                                @else
                                    <p class="text-gray-500">Unknown user</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3 capitalize text-gray-700">{{ $logUser ? $logUser->role : '-' }}</td>
                            <td class="px-6 py-3 text-gray-700">{{ $log->action }}</td>
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y g:i A', strtotime($log->date)) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-500">No activity has been logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-gray-200 px-6 py-4">
                {{ $logs->links('elements.pagination') }}
            </div>
        @endif
    </div>
@endsection
