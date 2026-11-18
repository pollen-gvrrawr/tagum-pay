@extends('layouts.employee')

@section('title', 'Member Details')

@section('content')
    <x-member-details :member="$member" :user="$user" :loans="$loans" route-prefix="employee.members" />
@endsection
