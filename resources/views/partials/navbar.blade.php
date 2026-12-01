@php
    $currentUser = auth()->user();
    $roleLabel = $currentUser->isDeveloper() ? 'Admin' : 'Agent';
    $initial = mb_strtoupper(mb_substr($currentUser->name, 0, 1));
@endphp
<nav class="layout-navbar" aria-label="Navigasi atas">
    <button type="button" id="layout-menu-toggle" class="btn btn-icon layout-menu-toggle"
            aria-controls="layout-menu" aria-expanded="true" aria-label="Buka/tutup menu">
        <i class="bx bx-menu"></i>
    </button>

    <img src="{{ asset('img/logo-profil.jpg') }}" alt="{{ config('app.name') }}" class="layout-navbar-logo d-xl-none">

    @hasSection('page-title')
        <h1 class="layout-navbar-title d-none d-md-block">@yield('page-title')</h1>
    @endif

    <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
        <div id="app-clock" class="layout-navbar-clock d-flex align-items-center gap-2" title="Waktu lokal perangkat Anda" role="timer" aria-live="off">
            <i class="bx bx-time-five" aria-hidden="true"></i>
            <span class="lh-sm">
                <time id="app-clock-time" class="d-block fw-semibold">--:--:--</time>
                <small id="app-clock-date" class="d-none d-lg-block text-muted"></small>
            </span>
        </div>

        <button type="button" id="theme-toggle" class="btn btn-icon" aria-pressed="false" aria-label="Aktifkan mode gelap"
                title="Mode gelap/terang">
            <i class="bx bx-moon" data-theme-icon></i>
        </button>

    <div class="dropdown">
        <button type="button" class="btn d-flex align-items-center gap-2 p-1" data-bs-toggle="dropdown"
                aria-expanded="false" aria-label="Menu pengguna">
            <span class="avatar avatar-sm avatar-online"><span class="avatar-initial">{{ $initial }}</span></span>
            <span class="d-none d-md-block text-start lh-sm">
                <span class="d-block fw-semibold">{{ $currentUser->name }}</span>
                <small class="text-muted">{{ $roleLabel }}</small>
            </span>
        </button>

        <ul class="dropdown-menu dropdown-menu-end">
            <li class="px-3 py-2 d-md-none">
                <div class="fw-semibold text-truncate">{{ $currentUser->name }}</div>
                <small class="text-muted">{{ $roleLabel }}</small>
            </li>
            <li class="d-md-none"><hr class="dropdown-divider"></li>
            @if (Route::has('profil.index'))
                <li>
                    <a class="dropdown-item" href="{{ route('profil.index') }}">
                        <i class="bx bx-user me-2"></i>Profil
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
            @endif
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger">
                        <i class="bx bx-log-out me-2"></i>Logout
                    </button>
                </form>
            </li>
        </ul>
    </div>
    </div>
</nav>
