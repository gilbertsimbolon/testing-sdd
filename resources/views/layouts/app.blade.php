<!DOCTYPE html>
<html lang="id" class="layout-menu-fixed layout-navbar-fixed layout-compact">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo-profil.jpg') }}">
    <script>
        /* Restore the sidebar state and the theme before the first paint to avoid a flash. */
        try {
            if (window.innerWidth >= 1200 && localStorage.getItem('sidebarCollapsed') === 'true') {
                document.documentElement.classList.add('layout-menu-collapsed');
            }
        } catch (e) {}
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('theme'); } catch (e) {}
            if (theme !== 'dark' && theme !== 'light') {
                theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <a href="#main-content" class="visually-hidden-focusable skip-link">Lewati ke konten</a>

    <div class="layout-wrapper">
        <div class="layout-container">
            @include('partials.sidebar')

            <div class="layout-page">
                @include('partials.navbar')

                <main id="main-content" class="content-wrapper" tabindex="-1">
                    <div class="container-fluid">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        <div class="layout-overlay" data-layout-overlay></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app-shell.js') }}"></script>
    <script src="{{ asset('js/app-clock.js') }}"></script>
    <script src="{{ asset('js/app-theme.js') }}"></script>
    <script src="{{ asset('js/confirm-forms.js') }}"></script>
    @stack('scripts')
</body>
</html>
