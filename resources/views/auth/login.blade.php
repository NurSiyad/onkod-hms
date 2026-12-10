<!DOCTYPE html>
<html lang="en">
@php
    $loginPageTitle   = \App\Models\Setting::get('login_page_title');
    $browserTabTitle  = \App\Models\Setting::get('browser_tab_title');
    $hospitalName     = \App\Models\Setting::get('hospital_name', 'Hospital Management System');
    $systemTitle      = \App\Models\Setting::get('system_title', $hospitalName);
    
    // General Login Branding vs Hospital Logo fallback
    $loginLogo        = \App\Models\Setting::get('login_logo');
    $hospitalLogo     = \App\Models\Setting::get('hospital_logo');
    $displayLogo      = !empty($loginLogo) ? $loginLogo : $hospitalLogo;

    // Login Titles & Texts
    $loginTitle       = \App\Models\Setting::get('login_title');
    $displayTitle     = !empty($loginTitle) ? $loginTitle : $systemTitle;

    $loginSubtitle    = \App\Models\Setting::get('login_subtitle');
    $displaySubtitle  = !empty($loginSubtitle) ? $loginSubtitle : ($loginPageTitle ?: 'Sign in to access the hospital portal');

    // Button Color
    $buttonColor      = \App\Models\Setting::get('login_button_color', '#d32f2f');

    // Copyright
    $loginCopyright   = \App\Models\Setting::get('login_copyright');
    if (!empty($loginCopyright)) {
        $copyrightText = str_replace(
            ['{year}', '{hospital_name}', '{hospital}'],
            [date('Y'), $hospitalName, $hospitalName],
            $loginCopyright
        );
    } else {
        $copyrightText = '© ' . date('Y') . ' ' . $hospitalName . ' • All Rights Reserved';
    }

    // Favicon: System/Login Page Favicon with fallback to Hospital Favicon
    $loginFavicon     = \App\Models\Setting::get('login_favicon');
    $hospitalFavicon  = \App\Models\Setting::get('favicon');
    $faviconPath      = !empty($loginFavicon) ? $loginFavicon : $hospitalFavicon;
    $loginBg          = \App\Models\Setting::get('login_background');
    $bgUrl            = null;
    $hasCustomBg      = false;

    if (!empty($loginBg)) {
        $cleanBg = ltrim($loginBg, '/');
        if (str_starts_with($cleanBg, 'http://') || str_starts_with($cleanBg, 'https://') || str_starts_with($cleanBg, '//')) {
            $bgUrl = $cleanBg;
            $hasCustomBg = true;
        } else {
            if (str_starts_with($cleanBg, 'storage/')) {
                $cleanBg = substr($cleanBg, 8);
            }
            $bgUrl = asset('storage/' . $cleanBg);
            $hasCustomBg = true;
        }
    }
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $browserTabTitle ?: ($displayTitle . ' — Login') }}</title>
    <link href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.min.css') }}">
    <link href="{{ asset('assets/fonts/inter.css') }}" rel="stylesheet">
    <!-- Favicon -->
    @if($faviconPath)
        <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . $faviconPath) }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-color: #0f2027;
            @if($hasCustomBg && $bgUrl)
                background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.45) 0%, rgba(15, 23, 42, 0.55) 100%), url('{{ $bgUrl }}') !important;
                background-repeat: no-repeat !important;
                background-position: center center !important;
                background-size: cover !important;
                background-attachment: fixed !important;
            @else
                background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
            @endif
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 40px 36px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
        }

        .brand-logo-wrap {
            width: 72px;
            height: 72px;
            background: rgba(211, 47, 47, 0.08);
            border: 2px solid rgba(211, 47, 47, 0.2);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px auto;
            overflow: hidden;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1.5px solid #cbd5e1;
            font-size: 0.95rem;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: {{ $buttonColor }};
            box-shadow: 0 0 0 3px {{ $buttonColor }}26;
        }
        .input-group-text {
            background: #f8fafc;
            border-radius: 10px 0 0 10px;
            border: 1.5px solid #cbd5e1;
            border-right: none;
            color: #64748b;
        }
        .input-group .form-control { border-radius: 0 10px 10px 0; }

        .btn-login {
            background-color: {{ $buttonColor }};
            color: white;
            border: none;
            padding: 13px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
            letter-spacing: 0.3px;
        }
        .btn-login:hover {
            background-color: {{ $buttonColor }};
            filter: brightness(0.9);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 8px 25px {{ $buttonColor }}55;
        }
        .btn-login:focus, .btn-login:active {
            color: white;
            background-color: {{ $buttonColor }};
            filter: brightness(0.85);
            box-shadow: 0 0 0 3px {{ $buttonColor }}35;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <div class="brand-logo-wrap">
            @if(!empty($displayLogo))
                <img src="{{ asset('storage/' . $displayLogo) }}" alt="Logo" style="width:56px;height:56px;object-fit:contain;border-radius:10px;">
            @else
                <i class="fa-solid fa-hospital fa-2x" style="color: {{ $buttonColor }};"></i>
            @endif
        </div>
        <h3 class="fw-bold text-dark mb-1" style="font-size: 1.5rem;">{{ $displayTitle }}</h3>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">{{ $displaySubtitle }}</p>
    </div>

    @if (isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show rounded-3 py-2 mb-4" style="font-size:0.88rem;">
        <i class="fa-solid fa-circle-exclamation me-2"></i>
        {{ $errors->first() }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold text-dark" style="font-size:0.88rem;">Email Address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email') }}" required autofocus placeholder="admin@hospital.com">
            </div>
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-semibold text-dark mb-0" style="font-size:0.88rem;">Password</label>
                @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-decoration-none" style="font-size:0.82rem; color: {{ $buttonColor }};">Forgot password?</a>
                @endif
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                <input type="password" name="password" id="passwordField" class="form-control @error('password') is-invalid @enderror" required placeholder="••••••••">
                <button class="btn btn-outline-secondary" type="button" onclick="togglePwd()" style="border-radius:0 10px 10px 0;border-left:none;">
                    <i class="fa-regular fa-eye" id="eyeIcon"></i>
                </button>
            </div>
        </div>
        <div class="mb-4 d-flex align-items-center gap-2">
            <input class="form-check-input mt-0" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="text-muted" for="remember" style="font-size:0.88rem;">Keep me signed in</label>
        </div>
        <button type="submit" class="btn btn-login w-100 mb-3">
            <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In
        </button>
    </form>

    <p class="text-center mb-3 text-muted" style="font-size:0.85rem;">
        Don't have an account?
        <a href="{{ route('register') }}" class="fw-semibold text-decoration-none" style="color: {{ $buttonColor }};">Create one</a>
    </p>

    <div class="text-center border-top pt-3 text-muted" style="font-size:0.75rem;">
        {{ $copyrightText }}
    </div>
</div>

<script src="{{ asset('assets/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script>
function togglePwd() {
    const f = document.getElementById('passwordField');
    const i = document.getElementById('eyeIcon');
    if (f.type === 'password') {
        f.type = 'text';
        i.className = 'fa-regular fa-eye-slash';
    } else {
        f.type = 'password';
        i.className = 'fa-regular fa-eye';
    }
}
</script>
@include('layouts.partials.browser_protection', ['allowGuest' => true])
</body>
</html>
