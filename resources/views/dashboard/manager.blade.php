@extends('layouts.app')

@section('title', 'Manager Dashboard')
@section('page-heading', 'Manager Dashboard')

@section('content')
<div class="bms-card">
    <h1 style="font-size:26px;font-weight:800;margin:0 0 8px">
        Welcome, {{ auth()->user()->name }}
    </h1>

    <p class="bms-muted">
        Manager Dashboard
    </p>
</div>
@endsection