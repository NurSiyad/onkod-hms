<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareStream Hospital Management System</title>
    <!-- Bootstrap 5 -->
    <link href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.6.4.0.min.css') }}">
    <!-- Google Fonts -->
    <link href="{{ asset('assets/fonts/outfit.css') }}" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .text-gradient {
            background: linear-gradient(135deg, #0f172a 0%, #ef4444 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-section {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            padding: 8rem 0 6rem 0;
            position: relative;
            overflow: hidden;
        }
        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: 0;
            right: 0;
            height: 100px;
            background: #f8fafc;
            transform: skewY(-2deg);
        }
        .navbar-custom {
            background-color: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid #ef4444;
        }
        .navbar-custom .navbar-brand,
        .navbar-custom .nav-link {
            color: #ffffff !important;
        }
        .navbar-custom .nav-link:hover {
            color: #ef4444 !important;
        }
        .btn-danger-custom {
            background-color: #ef4444;
            color: #ffffff;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-danger-custom:hover {
            background-color: #dc2626;
            color: #ffffff;
            box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.4);
            transform: translateY(-2px);
        }
        .btn-outline-white {
            color: #ffffff;
            border: 2px solid #ffffff;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-outline-white:hover {
            background-color: #ffffff;
            color: #0f172a;
            transform: translateY(-2px);
        }
        .card-service {
            border: none;
            border-radius: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .card-service:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .service-icon {
            width: 60px;
            height: 60px;
            background-color: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .stats-counter {
            background: #ffffff;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
            margin-top: -4rem;
            position: relative;
            z-index: 10;
        }
        .footer {
            background-color: #0f172a;
            color: #94a3b8;
            padding: 4rem 0 2rem 0;
            border-top: 5px solid #ef4444;
        }
    </style>
</head>
<body>

    <!-- Header Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-3" href="#">
                <i class="fa-solid fa-square-plus text-danger me-2"></i>CareStream
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center gap-2">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="{{ route('home') }}">Dashboard</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="{{ route('login') }}">Sign In</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-danger-custom" href="{{ route('register') }}">Register</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section d-flex align-items-center">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7 text-center text-lg-start">
                    <h1 class="display-3 fw-bold mb-4">Empowering Healthcare Through <span class="text-danger">Digital Excellence</span></h1>
                    <p class="lead mb-5 opacity-75">Welcome to CareStream Hospital Management System. A complete, secure platform enabling doctors, medical technicians, staff, and patients to collaborate seamlessly.</p>
                    <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                        @auth
                            <a href="{{ route('home') }}" class="btn btn-danger-custom btn-lg"><i class="fa-solid fa-chart-line me-2"></i>Enter Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-danger-custom btn-lg"><i class="fa-solid fa-key me-2"></i>Access Portal</a>
                            <a href="{{ route('register') }}" class="btn btn-outline-white btn-lg"><i class="fa-solid fa-user-plus me-2"></i>Patient Registration</a>
                        @endauth
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block text-center position-relative">
                    <i class="fa-solid fa-heart-pulse text-danger" style="font-size: 15rem; opacity: 0.15; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);"></i>
                    <i class="fa-solid fa-kit-medical text-white" style="font-size: 10rem; filter: drop-shadow(0 20px 20px rgba(0,0,0,0.3))"></i>
                </div>
            </div>
        </div>
    </header>

    <!-- Stats Dashboard Overlay -->
    <section class="container mb-5">
        <div class="stats-counter">
            <div class="row g-4 text-center">
                <div class="col-md-3 col-6">
                    <h2 class="fw-bold text-gradient mb-1">24/7</h2>
                    <p class="text-muted mb-0 fw-medium">Emergency Care</p>
                </div>
                <div class="col-md-3 col-6">
                    <h2 class="fw-bold text-gradient mb-1">50+</h2>
                    <p class="text-muted mb-0 fw-medium font-semibold">Specialists</p>
                </div>
                <div class="col-md-3 col-6">
                    <h2 class="fw-bold text-gradient mb-1">500+</h2>
                    <p class="text-muted mb-0 fw-medium">Available Beds</p>
                </div>
                <div class="col-md-3 col-6">
                    <h2 class="fw-bold text-gradient mb-1">10k+</h2>
                    <p class="text-muted mb-0 fw-medium">Happy Patients</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services / Modules Grid -->
    <section class="container py-5">
        <div class="text-center mb-5">
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-2 rounded-pill fw-semibold mb-2">Our Departments</span>
            <h2 class="fw-bold">Clinical & Support Services</h2>
            <p class="text-muted">Explore the key modules that empower our integrated hospital management platform.</p>
        </div>

        <div class="row g-4">
            <!-- Outpatient / Inpatient -->
            <div class="col-md-4">
                <div class="card card-service h-100 p-4">
                    <div class="service-icon">
                        <i class="fa-solid fa-hospital-user"></i>
                    </div>
                    <h5 class="fw-bold mb-2">OPD / Patient Directory</h5>
                    <p class="text-muted mb-0">Unified medical records, outpatient directories, and clinical history tracking securely accessible by doctors.</p>
                </div>
            </div>
            <!-- Wards -->
            <div class="col-md-4">
                <div class="card card-service h-100 p-4">
                    <div class="service-icon">
                        <i class="fa-solid fa-bed"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Bed & Ward Allocations</h5>
                    <p class="text-muted mb-0">Real-time room occupancy logs, bed statuses, and ward trackers for intensive care units and standard wards.</p>
                </div>
            </div>
            <!-- Pharmacy -->
            <div class="col-md-4">
                <div class="card card-service h-100 p-4">
                    <div class="service-icon">
                        <i class="fa-solid fa-pills"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Pharmacy Inventory</h5>
                    <p class="text-muted mb-0">Automatic medicine stock alerts, prescription dispatch logs, and pharmaceutical inventory trackers.</p>
                </div>
            </div>
            <!-- Lab reports -->
            <div class="col-md-4">
                <div class="card card-service h-100 p-4">
                    <div class="service-icon">
                        <i class="fa-solid fa-flask"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Laboratory Pathology</h5>
                    <p class="text-muted mb-0">Clinical test reports, pathology results, and diagnostic report logs generated directly by lab technicians.</p>
                </div>
            </div>
            <!-- Billing -->
            <div class="col-md-4">
                <div class="card card-service h-100 p-4">
                    <div class="service-icon">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Billing & Invoices</h5>
                    <p class="text-muted mb-0">Instant checkout billing, payment history log, tax/discount calculator, and printable patient invoice receipts.</p>
                </div>
            </div>
            <!-- Staff management -->
            <div class="col-md-4">
                <div class="card card-service h-100 p-4">
                    <div class="service-icon">
                        <i class="fa-solid fa-users-gear"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Staff Administration</h5>
                    <p class="text-muted mb-0">Hospital employee directories, role assignments, and dashboard access controls configured by hospital administrators.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container text-center">
            <h4 class="text-white fw-bold mb-3"><i class="fa-solid fa-square-plus text-danger me-2"></i>CareStream Hospital</h4>
            <p class="mb-4">Connecting doctors, employees, and patients on a secure, modern management system.</p>
            <hr class="border-secondary opacity-25">
            <p class="mb-0 text-muted" style="font-size: 0.9rem;">&copy; {{ date('Y') }} CareStream Hospital. All rights reserved.</p>
        </div>
    </footer>

    <script src="{{ asset('assets/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
