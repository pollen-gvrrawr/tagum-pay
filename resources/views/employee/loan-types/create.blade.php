@extends('layouts.employee')

@section('title', 'Add Loan Type')

@section('content')
    <x-loan-type-form :loan-type="$loanType"
                      :action="route('employee.loan-types.store')"
                      :cancel-url="route('employee.loan-types.index')"
                      submit-label="Add Loan Type" />
@endsection
