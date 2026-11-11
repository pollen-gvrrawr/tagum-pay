@extends('layouts.admin')

@section('title', 'Add Member')

@section('content')
    <x-member-form :member="$member" :accounts="$accounts"
                   :action="route('admin.members.store')"
                   :cancel-url="route('admin.members.index')"
                   submit-label="Add Member" />
@endsection
