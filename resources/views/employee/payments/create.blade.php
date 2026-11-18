@extends('layouts.employee')

@section('title', 'Record Payment')

@section('content')
    <x-payment-form :payment="$payment" :loans="$loans" :selected-loan-id="$selectedLoanId"
                    :action="route('employee.payments.store')"
                    :cancel-url="route('employee.payments.index')"
                    submit-label="Record Payment" />
@endsection
