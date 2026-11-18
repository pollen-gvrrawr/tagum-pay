@extends('layouts.admin')

@section('title', 'Add User')

@section('content')
    <x-user-form :user="$user"
                 :action="route('admin.users.store')"
                 :cancel-url="route('admin.users.index')"
                 submit-label="Add User" />
@endsection
