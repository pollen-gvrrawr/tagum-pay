@extends('layouts.sidebar')

@section('title', ucfirst($user->role) . ' Dashboard')

@section('content')
    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-brand-900 px-6 py-8 text-white sm:px-10">
            <div class="absolute -right-16 -top-16 size-56 rounded-full bg-brand-700/50" aria-hidden="true"></div>
            <div class="relative">
                <p class="text-sm font-medium capitalize text-gold-400">{{ $user->role }} account</p>
                <h2 class="mt-1 text-xl font-bold sm:text-2xl">
                    Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->first_name }}
                </h2>
                <p class="mt-2 text-brand-100">Here is a quick look at the cooperative today.</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $user->role == 'admin' ? 'xl:grid-cols-4' : 'xl:grid-cols-3' }}">
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Total Members</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($totalMembers) }}</p>
                <p class="mt-1 text-xs text-gray-500">Registered cooperative members</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Active Loans</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($activeLoans) }}</p>
                <p class="mt-1 text-xs text-gray-500">Approved and still being paid</p>
            </div>

            <div class="rounded-2xl border border-gold-300 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Pending Applications</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($pendingLoans) }}</p>
                <p class="mt-1 text-xs text-gray-500">Waiting for approval</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Total Collected</p>
                <p class="mt-2 text-3xl font-bold text-brand-700">₱{{ number_format($totalCollected, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">All payments received</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Outstanding Balance</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">₱{{ number_format($outstandingBalance, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">Still owed on active loans</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Payments Today</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($paymentsToday) }}</p>
                <p class="mt-1 text-xs text-gray-500">Recorded on {{ now()->format('M j, Y') }}</p>
            </div>

            @if ($user->role == 'admin')
                <div class="rounded-2xl border border-gray-200 bg-white p-5">
                    <p class="text-sm font-medium text-gray-500">System Users</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($totalUsers) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Admin, employee, and member accounts</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5">
                    <p class="text-sm font-medium text-gray-500">Activity Today</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($logsToday) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Actions recorded in the logs</p>
                </div>
            @endif
        </div>
    </div>
@endsection
