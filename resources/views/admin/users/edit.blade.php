@extends('layouts.admin')

@section('title', 'Edit User')

@section('content')
    <x-user-form :user="$user" :member="$member"
                 :action="route('admin.users.update', $user)" method="PUT"
                 :cancel-url="route('admin.users.index')"
                 submit-label="Save Changes" />
@endsection
