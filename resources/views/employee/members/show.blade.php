@extends('layouts.employee')

@section('title', 'Member Details')

@section('content')
    <x-member-details :member="$member" route-prefix="employee.members" />
@endsection
