@extends('layouts.admin')

@section('title', 'Edit Loan Type')

@section('content')
    <x-loan-type-form :loan-type="$loanType" :loans-count="$loansCount"
                      :action="route('admin.loan-types.update', $loanType)" method="PUT"
                      :cancel-url="route('admin.loan-types.index')"
                      submit-label="Save Changes" />
@endsection
