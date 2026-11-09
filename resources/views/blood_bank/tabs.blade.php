<ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm gap-2 border">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_bank.dashboard') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_bank.dashboard') }}">
            <i class="fa-solid fa-chart-line me-1"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_donors.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_donors.index') }}">
            <i class="fa-solid fa-users-line me-1"></i> Donors
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_donations.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_donations.index') }}">
            <i class="fa-solid fa-hand-holding-droplet me-1"></i> Donations
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_bank.inventory') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_bank.inventory') }}">
            <i class="fa-solid fa-warehouse me-1"></i> Inventory
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_requests.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_requests.index') }}">
            <i class="fa-solid fa-file-medical-flag me-1"></i> Requests
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_transfers.*') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_transfers.index') }}">
            <i class="fa-solid fa-truck-ramp-box me-1"></i> Transfers
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('blood_bank.reports') ? 'active bg-danger text-white fw-bold' : 'text-dark fw-semibold' }}" href="{{ route('blood_bank.reports') }}">
            <i class="fa-solid fa-square-poll-vertical me-1"></i> Reports
        </a>
    </li>
</ul>
