<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Project Custom CSS -->
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-brand sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}"><i class="bi bi-basket2-fill"></i> GroceryCompare</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('products.*')) active @endif" href="{{ route('products.index') }}">Products</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('stores.*')) active @endif" href="{{ route('stores.index') }}">Stores</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('lists.*')) active @endif" href="{{ route('lists.index') }}">Shopping Lists</a></li>
                    @if(auth()->user()->isStoreOwner())
                        <li class="nav-item"><a class="nav-link @if(request()->routeIs('owner.*')) active @endif" href="{{ route('owner.dashboard') }}">My Store</a></li>
                    @endif
                    @if(auth()->user()->isAdmin())
                        <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.*')) active @endif" href="{{ route('admin.dashboard') }}">Admin</a></li>
                    @endif
                @endauth
            </ul>
            <form class="d-flex me-lg-3 my-2 my-lg-0" action="{{ route('products.index') }}" method="get" role="search">
                <input class="form-control form-control-sm" type="search" name="q" value="{{ request('q') }}" placeholder="Search rice, sugar, oil…" aria-label="Search products">
            </form>
            <ul class="navbar-nav">
                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->roleLabel() }}</span></li>
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-gear"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="{{ route('reports.index') }}"><i class="bi bi-flag"></i> My price reports</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="{{ route('logout') }}">@csrf
                                    <button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Log out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2 mt-1" href="{{ route('register') }}">Sign up</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="flex-grow-1 py-4">
    <div class="container">
        @include('partials.flash')
        @yield('content')
    </div>
</main>

<footer class="border-top bg-white py-3 mt-auto">
    <div class="container small text-muted d-flex flex-column flex-md-row justify-content-between gap-2">
        <span>Grocery Price Comparison System · Software Engineering project, SMIU</span>
        <span>Prices are collected from store websites and store owners; always confirm at the store before buying.</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
