<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Hospital Management System</title>
    <link href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.min.css') }}">
    <link href="{{ asset('assets/fonts/inter.css') }}" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f0f4f8; min-height: 100vh; display: flex; align-items: center; justify-content: center; }

        .login-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Left Panel */
        .login-panel-left {
            background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
            flex: 0 0 45%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 50px;
            position: relative;
            overflow: hidden;
        }
        .login-panel-left::before {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            background: rgba(211,47,47,0.12);
            border-radius: 50%;
            top: -80px; right: -80px;
        }
        .login-panel-left::after {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
            bottom: -60px; left: -60px;
        }
        .brand-icon {
            width: 80px; height: 80px;
            background: rgba(211,47,47,0.2);
            border: 2px solid rgba(211,47,47,0.5);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 24px;
        }
        .stat-pill {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 12px;
            display: flex; align-items: center; gap: 12px;
            backdrop-filter: blur(8px);
        }
        .stat-pill-icon {
            width: 38px; height: 38px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
        }

        /* Right Panel */
        .login-panel-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 50px;
            background: #ffffff;
        }
        .login-form-box { width: 100%; max-width: 440px; }

        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            font-size: 0.95rem;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: #d32f2f;
            box-shadow: 0 0 0 3px rgba(211,47,47,0.1);
        }
        .input-group-text {
            background: #f8f9fa;
            border-radius: 10px 0 0 10px;
            border: 1.5px solid #e2e8f0;
            border-right: none;
            color: #6c757d;
        }
        .input-group .form-control { border-radius: 0 10px 10px 0; }

        .btn-login {
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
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
            background: linear-gradient(135deg, #b71c1c, #d32f2f);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(211,47,47,0.35);
        }

        @media (max-width: 768px) {
            .login-panel-left { display: none; }
            .login-panel-right { padding: 40px 24px; }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <!-- Left Decorative Panel -->
    <div class="login-panel-left">
        <div class="brand-icon">
            <i class="fa-solid fa-user-plus fa-2x text-danger"></i>
        </div>
        <h2 class="text-white fw-bold text-center mb-2" style="font-size:1.8rem;">Patient Registration</h2>
        <p class="text-center mb-5" style="color:rgba(255,255,255,0.6);font-size:0.95rem;">Join the CareStream Portal today</p>

        <div class="w-100" style="max-width:320px;">
            <div class="stat-pill">
                <div class="stat-pill-icon bg-primary bg-opacity-25 text-primary"><i class="fa-solid fa-id-card"></i></div>
                <div>
                    <div class="text-white fw-semibold" style="font-size:0.9rem;">Personal Profile</div>
                    <div style="color:rgba(255,255,255,0.5);font-size:0.78rem;">Keep your data up-to-date</div>
                </div>
            </div>
            <div class="stat-pill">
                <div class="stat-pill-icon bg-success bg-opacity-25 text-success"><i class="fa-solid fa-file-medical"></i></div>
                <div>
                    <div class="text-white fw-semibold" style="font-size:0.9rem;">Medical Reports</div>
                    <div style="color:rgba(255,255,255,0.5);font-size:0.78rem;">View diagnostic and lab sheets</div>
                </div>
            </div>
            <div class="stat-pill">
                <div class="stat-pill-icon bg-warning bg-opacity-25 text-warning"><i class="fa-solid fa-receipt"></i></div>
                <div>
                    <div class="text-white fw-semibold" style="font-size:0.9rem;">Prescriptions & Bills</div>
                    <div style="color:rgba(255,255,255,0.5);font-size:0.78rem;">Track medical scripts & invoices</div>
                </div>
            </div>
        </div>

        <div class="mt-5 text-center" style="color:rgba(255,255,255,0.3);font-size:0.75rem;">
            &copy; {{ date('Y') }} HMS &bull; All Rights Reserved
        </div>
    </div>

    <!-- Right Register Form -->
    <div class="login-panel-right">
        <div class="login-form-box">
            <div class="mb-4">
                <h3 class="fw-bold text-dark mb-1">Create Account 🏥</h3>
                <p class="text-muted" style="font-size:0.92rem;">Register as a patient to schedule appointments.</p>
            </div>

            @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 py-2" style="font-size:0.88rem;">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                {{ $errors->first() }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
            </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size:0.88rem;">Full Name</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-regular fa-user"></i></span>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}" required autofocus placeholder="John Doe">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size:0.88rem;">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" required placeholder="john@example.com">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-dark" style="font-size:0.88rem;">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" id="passwordField" class="form-control @error('password') is-invalid @enderror" required placeholder="••••••••">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold text-dark" style="font-size:0.88rem;">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-shield-halved"></i></span>
                        <input type="password" name="password_confirmation" id="passwordConfirmField" class="form-control" required placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" class="btn btn-login w-100 mb-4">
                    <i class="fa-solid fa-user-plus me-2"></i> Register Account
                </button>
            </form>

            <p class="text-center mt-3 text-muted" style="font-size:0.85rem;">
                Already have an account?
                <a href="{{ route('login') }}" class="text-danger fw-semibold text-decoration-none">Sign in instead</a>
            </p>
        </div>
    </div>
</div>

<script src="{{ asset('assets/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
