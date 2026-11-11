@extends('layouts.admin')

@section('title', 'Member Details')

@section('content')
    <x-member-details :member="$member" route-prefix="admin.members" />
@endsection
