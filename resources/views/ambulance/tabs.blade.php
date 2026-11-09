<ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm gap-2 border">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulance.dashboard') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulance.dashboard') }}">
            <i class="fa-solid fa-chart-line me-1"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulances.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulances.index') }}">
            <i class="fa-solid fa-truck-medical me-1"></i> Vehicle Fleet
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulance_drivers.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulance_drivers.index') }}">
            <i class="fa-solid fa-id-card me-1"></i> Drivers
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulance_requests.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulance_requests.index') }}">
            <i class="fa-solid fa-route me-1"></i> Requests & Trips
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulance_maintenances.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulance_maintenances.index') }}">
            <i class="fa-solid fa-wrench me-1"></i> Maintenance
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulance_fuel_logs.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulance_fuel_logs.index') }}">
            <i class="fa-solid fa-gas-pump me-1"></i> Fuel Log
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ambulance.reports') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('ambulance.reports') }}">
            <i class="fa-solid fa-file-invoice-dollar me-1"></i> Reports
        </a>
    </li>
</ul>
