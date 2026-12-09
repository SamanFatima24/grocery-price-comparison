<ul class="nav nav-pills admin-nav mb-4 flex-nowrap overflow-auto">
    @foreach([
        ['admin.dashboard', 'admin.dashboard', 'bi-speedometer2', 'Dashboard'],
        ['admin.users.index', 'admin.users.*', 'bi-people', 'Users'],
        ['admin.stores.index', 'admin.stores.*', 'bi-shop', 'Stores'],
        ['admin.categories.index', 'admin.categories.*', 'bi-tags', 'Categories'],
        ['admin.products.index', 'admin.products.*', 'bi-box-seam', 'Products'],
        ['admin.reports.index', 'admin.reports.*', 'bi-flag', 'Price reports'],
        ['admin.scrape-runs.index', 'admin.scrape-runs.*', 'bi-globe2', 'Scraping'],
    ] as [$route, $pattern, $icon, $label])
        <li class="nav-item"><a class="nav-link text-nowrap @if(request()->routeIs($pattern)) active @endif" href="{{ route($route) }}"><i class="bi {{ $icon }}"></i> {{ $label }}</a></li>
    @endforeach
</ul>
