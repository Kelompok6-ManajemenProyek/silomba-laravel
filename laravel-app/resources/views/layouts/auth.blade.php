<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - SILOMBA</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
</head>
<body>
<div class="auth-page">
    <section class="auth-left">
        <div class="auth-brand">
            <span class="auth-logo">
                <img src="{{ asset('picture/logo silomba.png') }}" alt="Logo SILOMBA">
            </span>
            <div class="auth-brand-text">
                <strong>SILOMBA</strong>
                <span>Sistem Informasi Lomba</span>
            </div>
        </div>

        <div class="auth-hero">
            @yield('hero')
        </div>

        <div class="auth-left-footer">
            &copy; {{ date('Y') }} SILOMBA · UIN Imam Bonjol Padang
        </div>
    </section>

    <section class="auth-right">
        <div class="auth-container">
            <div class="auth-mobile-brand">
                <span class="auth-logo">
                    <img src="{{ asset('picture/logo silomba.png') }}" alt="Logo SILOMBA">
                </span>
                <div class="auth-brand-text">
                    <strong style="color:#14213d">SILOMBA</strong>
                    <span style="color:#6b7280">Sistem Informasi Lomba</span>
                </div>
            </div>

            <div class="auth-heading">
                <h2>@yield('heading')</h2>
                <p>@yield('description')</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('form')

            <div class="auth-footer">
                SILOMBA · UIN Imam Bonjol Padang
            </div>
        </div>
    </section>
</div>
<script src="{{ asset('assets/js/form.js') }}"></script>
</body>
</html>
