<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
    <main class="container d-flex flex-column align-items-center justify-content-center text-center py-5" style="min-height: 100dvh;">
        <img src="{{ asset('img/logo.png') }}" alt="{{ config('app.name') }}" class="mb-4" style="max-width: 200px; width: 60%; height: auto;">
        <p class="display-3 fw-bold text-primary mb-2">@yield('code')</p>
        <h1 class="h4 mb-2">@yield('title')</h1>
        <p class="text-muted mb-4">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
    </main>
</body>
</html>
