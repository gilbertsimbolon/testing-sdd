@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
    <form method="POST" action="{{ route('lupa-password.store') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Kirim Link Reset Password</button>

        <div class="text-center mt-3">
            <a href="{{ route('login.index') }}">Kembali ke halaman masuk</a>
        </div>
    </form>
@endsection
