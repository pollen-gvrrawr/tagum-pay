@extends('layouts.admin')

@section('title', 'Add Loan Type')

@section('content')
    <x-loan-type-form :loan-type="$loanType"
                      :action="route('admin.loan-types.store')"
                      :cancel-url="route('admin.loan-types.index')"
                      submit-label="Add Loan Type" />
@endsection
