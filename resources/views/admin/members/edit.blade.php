@extends('layouts.admin')

@section('title', 'Edit Member')

@section('content')
    <x-member-form :member="$member" :accounts="$accounts"
                   :action="route('admin.members.update', $member)" method="PUT"
                   :cancel-url="route('admin.members.show', $member)"
                   submit-label="Save Changes" />
@endsection
