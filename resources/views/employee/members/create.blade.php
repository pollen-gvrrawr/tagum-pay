@extends('layouts.employee')

@section('title', 'Add Member')

@section('content')
    <x-member-form :member="$member" :accounts="$accounts"
                   :action="route('employee.members.store')"
                   :cancel-url="route('employee.members.index')"
                   submit-label="Add Member" />
@endsection
