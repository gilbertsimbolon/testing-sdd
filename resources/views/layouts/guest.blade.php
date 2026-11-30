<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <style>
        .auth-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #2563eb 100%);
        }
        .auth-card {
            max-width: 430px;
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 1.25rem 3rem rgba(15, 23, 42, .3);
        }
        .auth-logo {
            width: 64px;
            height: 64px;
            border-radius: 1rem;
            font-size: 2rem;
            background: rgba(79, 70, 229, .12);
            color: #4f46e5;
        }
        .auth-card .input-group-text {
            background: #f8fafc;
            color: #64748b;
        }
        .auth-card .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: 0;
            padding-top: .65rem;
            padding-bottom: .65rem;
        }
    </style>
</head>
<body>
    <div class="auth-page d-flex align-items-center justify-content-center p-3">
        <div class="card auth-card w-100">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="auth-logo d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="bx bx-envelope"></i>
                    </div>
                    <h4 class="mb-1 fw-bold">{{ config('app.name') }}</h4>
                    <p class="text-muted mb-0">@yield('subtitle', 'Silakan masuk untuk melanjutkan')</p>
                </div>

                @if (session('success'))
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="bx bx-check-circle me-2"></i>{{ session('success') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.togglePassword);
                var icon = button.querySelector('i');
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.className = show ? 'bx bx-hide' : 'bx bx-show';
            });
        });
    </script>
</body>
</html>
