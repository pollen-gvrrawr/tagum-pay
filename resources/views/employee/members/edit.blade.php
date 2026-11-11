@extends('layouts.employee')

@section('title', 'Edit Member')

@section('content')
    <x-member-form :member="$member" :accounts="$accounts"
                   :action="route('employee.members.update', $member)" method="PUT"
                   :cancel-url="route('employee.members.show', $member)"
                   submit-label="Save Changes" />
@endsection
