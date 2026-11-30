@extends('layouts.admin')

@section('title', 'Logs')

@php($hasFilters = $search || $from || $to)
@php($inputClasses = 'rounded-lg border-gray-300 py-1.5 text-sm text-gray-700 shadow-sm focus:border-brand-500 focus:ring-brand-500')
@php($roleColors = ['admin' => 'bg-brand-100 text-brand-800', 'employee' => 'bg-amber-100 text-amber-800', 'member' => 'bg-blue-100 text-blue-800'])

@section('content')
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <div class="space-y-4 border-b border-gray-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Activity Logs</h2>
                <p class="text-sm text-gray-500">{{ number_format($logs->total()) }} {{ Str::plural('action', $logs->total()) }}</p>
            </div>

            <div>
                <form method="GET" action="{{ route('admin.logs.index') }}" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    {{-- keep the current sort when filtering --}}
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="direction" value="{{ $direction }}">

                    <input name="search" type="search" value="{{ $search }}" placeholder="Search action, name, or username..."
                           aria-label="Search" class="{{ $inputClasses }} col-span-2 w-full sm:w-72">

                    <div class="col-span-2 flex items-center gap-2">
                        <label for="from" class="w-10 text-sm text-gray-500 sm:ms-1 sm:w-auto">From</label>
                        <input id="from" name="from" type="date" value="{{ $from }}" class="{{ $inputClasses }} flex-1 sm:flex-none">
                    </div>

                    <div class="col-span-2 flex items-center gap-2">
                        <label for="to" class="w-10 text-sm text-gray-500 sm:w-auto">to</label>
                        <input id="to" name="to" type="date" value="{{ $to }}" class="{{ $inputClasses }} flex-1 sm:flex-none">
                    </div>

                    <button type="submit" class="rounded-lg bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Filter
                    </button>

                    @if ($hasFilters)
                        <a href="{{ route('admin.logs.index', ['sort' => $sort, 'direction' => $direction]) }}"
                           class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-center text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Clear filters
                        </a>
                    @endif
                </form>

                @if ($from || $to)
                    <p class="mt-2 text-xs text-gray-500">
                        Showing activity
                        @if ($from)
                            from <span class="font-semibold text-gray-900">{{ date('M j, Y', strtotime($from)) }}</span>
                        @endif
                        @if ($to)
                            to <span class="font-semibold text-gray-900">{{ date('M j, Y', strtotime($to)) }}</span>
                        @endif
                    </p>
                @endif
            </div>
        </div>

        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                    <tr>
                        <x-sortable-header column="log_id" :sort="$sort" :direction="$direction" class="w-px">ID</x-sortable-header>
                        <x-sortable-header column="user" :sort="$sort" :direction="$direction" class="w-[25%]">User</x-sortable-header>
                        <x-sortable-header column="role" :sort="$sort" :direction="$direction" class="w-[12%]">Role</x-sortable-header>
                        <x-sortable-header column="action" :sort="$sort" :direction="$direction">Action</x-sortable-header>
                        <x-sortable-header column="date" :sort="$sort" :direction="$direction" class="w-[16%]">Date and Time</x-sortable-header>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr class="even:bg-gray-50 hover:bg-brand-50">
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $log->log_id }}</td>
                            <td class="whitespace-nowrap px-6 py-3">
                                @if ($log->username)
                                    <p class="font-medium text-gray-900">{{ $log->first_name }} {{ $log->last_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $log->username }}</p>
                                    @if ($log->user_deleted_at)
                                        {{-- user was deleted --}}
                                        <span class="mt-1 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Deleted account</span>
                                    @endif
                                @else
                                    <p class="text-gray-500">Unknown user</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3">
                                @if ($log->role)
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize {{ $roleColors[$log->role] ?? 'bg-gray-100 text-gray-700' }}">{{ $log->role }}</span>
                                @else
                                    <span class="text-gray-500">-</span>
                                @endif
                            </td>
                            <td class="min-w-64 px-6 py-3 text-gray-700">{{ $log->action }}</td>
                            <td class="whitespace-nowrap px-6 py-3">
                                <p class="text-gray-700">{{ date('M j, Y', strtotime($log->date)) }}</p>
                                <p class="text-xs text-gray-500">{{ date('g:i A', strtotime($log->date)) }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                {{ $hasFilters ? 'No logs match these filters.' : 'No activity has been logged yet.' }}
                            </td>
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
