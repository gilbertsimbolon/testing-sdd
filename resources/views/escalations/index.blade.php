@extends('layouts.app')

@section('title', 'Kasus Eskalasi')
@section('page-title', 'Kasus Eskalasi')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="conversations-empty py-5">
                <i class="bx bx-error-circle"></i>
                <p class="mb-0">Belum ada kasus eskalasi.</p>
            </div>
        </div>
    </div>
@endsection
