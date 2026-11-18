@extends('layouts.employee')

@section('title', 'Loan Types')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-6 py-3">ID</th>
                        <th class="px-6 py-3">Loan Type</th>
                        <th class="px-6 py-3">Description</th>
                        <th class="px-6 py-3">No. of Loans</th>
                        <th class="px-6 py-3">Date Added</th>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-500">No loan types found.</td>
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
@endsection
