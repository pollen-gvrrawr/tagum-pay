@extends('layouts.employee')

@section('title', 'Edit Loan Type')

@section('content')
    <x-loan-type-form :loan-type="$loanType" :loans-count="$loansCount"
                      :action="route('employee.loan-types.update', $loanType)" method="PUT"
                      :cancel-url="route('employee.loan-types.index')"
                      submit-label="Save Changes" />
@endsection
