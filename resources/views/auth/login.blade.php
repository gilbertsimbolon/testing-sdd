@extends('layouts.guest')

@section('title', 'Masuk')
@section('subtitle', 'Silakan masuk untuk melanjutkan')

@section('content')
    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com"
                       class="form-control @error('email') is-invalid @enderror" required autofocus>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                <input type="password" id="password" name="password" placeholder="Masukkan password"
                       class="form-control @error('password') is-invalid @enderror" required>
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Tampilkan password">
                    <i class="bx bx-show"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check mb-0">
                <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                <label for="remember" class="form-check-label">Ingat saya</label>
            </div>
            <a href="{{ route('lupa-password.index') }}">Lupa password?</a>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="bx bx-log-in me-1"></i> Masuk
        </button>
    </form>
@endsection
