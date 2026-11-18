@extends('layouts.admin')

@section('title', 'Member Details')

@section('content')
    <x-member-details :member="$member" :user="$user" :loans="$loans" route-prefix="admin.members" />
@endsection
