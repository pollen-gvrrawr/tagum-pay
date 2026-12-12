@extends('layouts.admin')

@section('title', 'Users')

@php($routePrefix = 'admin.users')
@php($hasFilters = $search || $role || $status)
@php($inputClasses = 'rounded-lg border-gray-300 py-1.5 text-sm text-gray-700 shadow-sm focus:border-brand-500 focus:ring-brand-500')

@section('content')
    <div class="space-y-6">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            <div class="space-y-4 border-b border-gray-200 px-6 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">User Accounts</h2>
                        <p class="text-sm text-gray-500">{{ number_format($users->total()) }} {{ Str::plural('user', $users->total()) }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:shrink-0 sm:justify-end">
                        {{-- same filters on the table view --}}
                        <a href="{{ route($routePrefix.'.index', ['search' => $search, 'role' => $role, 'acc_status' => $status]) }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Table View
                        </a>
                        <a href="{{ route($routePrefix.'.create') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            + Add User
                        </a>
                    </div>
                </div>

                <form method="GET" action="{{ route($routePrefix.'.cards') }}" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    <input name="search" type="search" value="{{ $search }}" placeholder="Search name, username, or email..."
                           aria-label="Search" class="{{ $inputClasses }} col-span-2 w-full sm:w-72">

                    <select name="role" class="{{ $inputClasses }}" aria-label="Role">
                        <option value="">All roles</option>
                        <option value="admin" @selected($role == 'admin')>Admin</option>
                        <option value="employee" @selected($role == 'employee')>Employee</option>
                        <option value="member" @selected($role == 'member')>Member</option>
                    </select>

                    <select name="acc_status" class="{{ $inputClasses }}" aria-label="Account status">
                        <option value="">All statuses</option>
                        <option value="active" @selected($status == 'active')>Active</option>
                        <option value="inactive" @selected($status == 'inactive')>Inactive</option>
                    </select>

                    <button type="submit" class="rounded-lg bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Filter
                    </button>

                    @if ($hasFilters)
                        <a href="{{ route($routePrefix.'.cards') }}"
                           class="rounded-lg border border-gray-300 bg-white px-4 py-1.5 text-center text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Clear filters
                        </a>
                    @endif
                </form>
            </div>

            {{-- one card per user --}}
            <div class="grid grid-cols-1 gap-4 bg-gray-50 p-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @forelse ($users as $user)
                    <div class="flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white">
                        <div class="flex justify-center bg-brand-50 py-6">
                            <x-profile-picture :user="$user" class="size-24 text-2xl ring-4 ring-white" />
                        </div>

                        <div class="flex flex-1 flex-col p-4 text-center">
                            <p class="font-semibold text-gray-900">
                                {{ $user->first_name }} {{ $user->middle_name }} {{ $user->last_name }}
                            </p>
                            <p class="text-sm text-gray-500">{{ '@'.$user->username }}</p>
                            <p class="mt-1 truncate text-sm text-gray-700" title="{{ $user->email }}">{{ $user->email }}</p>

                            <div class="mt-3 flex flex-wrap justify-center gap-2">
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-gray-700">{{ $user->role }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $user->acc_status == 'active' ? 'bg-brand-100 text-brand-700' : 'bg-red-100 text-red-700' }}">{{ $user->acc_status }}</span>
                                @if ($user->user_id == Auth::user()->user_id)
                                    <span class="rounded-full bg-gold-300/50 px-2.5 py-0.5 text-xs font-semibold text-amber-900">You</span>
                                @endif
                            </div>

                            <a href="{{ route($routePrefix.'.edit', $user) }}"
                               class="mt-4 rounded-lg border border-gray-300 px-4 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                Edit
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full py-10 text-center text-gray-500">
                        {{ $hasFilters ? 'No users match these filters.' : 'No users found.' }}
                    </p>
                @endforelse
            </div>

            @if ($users->hasPages())
                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $users->links('elements.pagination') }}
                </div>
            @endif
        </div>
    </div>
@endsection
