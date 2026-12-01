@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h4 class="mb-2">Anda berhasil login sebagai {{ $roleLabel }}</h4>
            <p class="text-muted mb-0">{{ $user->name }} &middot; {{ $user->email }}</p>
        </div>
    </div>
@endsection
