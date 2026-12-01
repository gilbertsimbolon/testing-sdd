@extends('layouts.app')

@section('title', 'Eskalasi')
@section('page-title', 'Eskalasi')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>Kasus Eskalasi</span>
            @can('manage ai center')
                <a href="{{ route('escalations.types.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bx bx-cog me-1"></i>Template Eskalasi
                </a>
            @endcan
        </div>
        <div class="card-body">
            <div class="conversations-empty py-5">
                <i class="bx bx-error-circle"></i>
                <p class="mb-0">Belum ada kasus eskalasi.</p>
            </div>
        </div>
    </div>
@endsection
