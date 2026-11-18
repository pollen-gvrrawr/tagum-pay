@extends('layouts.admin')

@section('title', 'Record Payment')

@section('content')
    <x-payment-form :payment="$payment" :loans="$loans" :selected-loan-id="$selectedLoanId"
                    :action="route('admin.payments.store')"
                    :cancel-url="route('admin.payments.index')"
                    submit-label="Record Payment" />
@endsection
