@extends('layouts.employee')

@php($routePrefix = 'employee')

@section('title', 'Add Member')

@section('content')
    <x-member-form :member="$member" :accounts="$accounts"
                   :action="route($routePrefix.'.members.store')"
                   :cancel-url="route($routePrefix.'.members.index')"
                   submit-label="Add Member" />
@endsection
