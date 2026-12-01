@php
$navigation = [
    'Dashboard' => ['layout-dashboard', '/dashboard'],
    'Products' => ['package', '/products'],
    'Orders' => ['shopping-bag', '/orders'],
];
$activeSection = in_array($title, ['Dashboard', 'Products'], true) ? $title : 'Orders';
@endphp
<aside class="sidebar" id="navigation">
    <a class="brand-link" href="/dashboard" aria-label="Orderly dashboard">
        @include('components.brand')
    </a>

    <button
        class="sidebar-toggle"
        type="button"
        aria-label="Collapse sidebar"
        aria-expanded="true"
        aria-controls="navigation"
        title="Collapse sidebar"
        data-sidebar-toggle
    >
        @include('components.icon', ['name' => 'chevron-left'])
    </button>

    <button class="icon-btn nav-close" type="button" aria-label="Close navigation" data-menu-close>
        <span aria-hidden="true">×</span>
    </button>

    <nav aria-label="Workspace navigation">
        <p class="nav-caption sidebar-label">Workspace</p>
        @foreach ($navigation as $label => [$glyph, $url])
            <a
                class="nav-item {{ $label === $activeSection ? 'active' : '' }}"
                @if ($label === $activeSection) aria-current="page" @endif
                aria-label="{{ $label }}"
                data-tooltip="{{ $label }}"
                href="{{ $url }}"
            >
                @include('components.icon', ['name' => $glyph])
                <span class="sidebar-label">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    <div class="side-foot" title="Sandbox workspace">
        @include('components.icon', ['name' => 'shield-check'])
        <span class="sidebar-label">Sandbox workspace<small>Midtrans test environment</small></span>
    </div>
</aside>
