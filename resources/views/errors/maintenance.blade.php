<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Under Maintenance — HMS</title>
    <link href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.min.css') }}">
    <style>
        :root {
            --primary-dark: #0f2027;
            --primary-blue: #203a43;
            --primary-light: #2c5364;
        }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-blue) 50%, var(--primary-light) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Nunito', 'Segoe UI', sans-serif;
        }
        .maintenance-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 20px;
            backdrop-filter: blur(12px);
            padding: 3rem 2.5rem;
            max-width: 560px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 60px rgba(0,0,0,0.4);
        }
        .lock-icon {
            font-size: 5rem;
            color: #ffc107;
            margin-bottom: 1.5rem;
            filter: drop-shadow(0 0 20px rgba(255,193,7,0.5));
            animation: pulse 2s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }
        .maintenance-title {
            color: #ffffff;
            font-size: 1.85rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }
        .maintenance-subtitle {
            color: rgba(255,255,255,0.6);
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }
        .maintenance-message {
            background: rgba(255,193,7,0.1);
            border: 1px solid rgba(255,193,7,0.3);
            border-radius: 10px;
            padding: 1rem 1.25rem;
            color: rgba(255,255,255,0.85);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        .contact-info {
            color: rgba(255,255,255,0.45);
            font-size: 0.82rem;
        }
        .hospital-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }
        .hospital-brand i {
            font-size: 1.5rem;
            color: #d32f2f;
        }
        .hospital-brand span {
            color: rgba(255,255,255,0.9);
            font-size: 1.1rem;
            font-weight: 600;
        }
        .btn-try-again {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            border-radius: 8px;
            padding: 0.5rem 1.5rem;
            font-size: 0.875rem;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
        }
        .btn-try-again:hover {
            background: rgba(255,255,255,0.15);
            color: #fff;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="maintenance-card">
        <div class="hospital-brand">
            <i class="fa-solid fa-hospital"></i>
            <span>{{ config('app.name', 'Hospital Management System') }}</span>
        </div>

        <div class="lock-icon">
            <i class="fa-solid fa-lock"></i>
        </div>

        <h1 class="maintenance-title">System Locked</h1>
        <p class="maintenance-subtitle">The HMS is currently under maintenance</p>

        <div class="maintenance-message">
            <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>
            @php
                $message = \App\Models\Setting::get('lockdown_message', 'The system is currently undergoing scheduled maintenance. Access has been temporarily restricted. Please try again later or contact your system administrator.');
            @endphp
            {{ $message }}
        </div>

        <p class="contact-info mb-3">
            <i class="fa-solid fa-envelope me-1"></i>
            Contact your Root Administrator or IT department for assistance.
        </p>

        <a href="{{ route('login') }}" class="btn-try-again">
            <i class="fa-solid fa-arrow-rotate-left me-1"></i> Try Login Again
        </a>
    </div>
</body>
</html>
