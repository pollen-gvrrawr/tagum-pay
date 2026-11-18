@extends('layouts.admin')

@section('title', 'Edit Payment')

@section('content')
    <x-payment-form :payment="$payment" :loan="$loan"
                    :action="route('admin.payments.update', $payment)" method="PUT"
                    :cancel-url="route('admin.payments.index')"
                    submit-label="Save Changes" />
@endsection
