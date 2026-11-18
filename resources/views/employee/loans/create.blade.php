@extends('layouts.employee')

@php($routePrefix = 'employee.loans')

@section('title', 'Add Loan')

@section('content')
    <x-loan-form :loan="$loan" :members="$members" :loan-types="$loanTypes"
                 :term-options="$termOptions" :interest-rate="$interestRate"
                 :action="route($routePrefix.'.store')"
                 :cancel-url="route($routePrefix.'.index')"
                 submit-label="Add Loan" />
@endsection
