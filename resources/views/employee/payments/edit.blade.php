@extends('layouts.employee')

@section('title', 'Edit Payment')

@section('content')
    <x-payment-form :payment="$payment" :loan="$loan"
                    :action="route('employee.payments.update', $payment)" method="PUT"
                    :cancel-url="route('employee.payments.index')"
                    submit-label="Save Changes" />
@endsection
