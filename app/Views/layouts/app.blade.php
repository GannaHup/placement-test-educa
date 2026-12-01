<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="theme-color" content="#14243d">
        <title>{{ $title }} · Orderly</title>
        <link rel="icon" href="/assets/images/mark.svg" type="image/svg+xml">
        <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
        <link rel="stylesheet" href="/assets/css/app.css">
        <script src="/assets/js/app.js" defer></script>
    </head>
    <body class="{{ $user ? 'workspace' : 'guest' }}">
        <a class="skip" href="#content">Skip to content</a>

        @if ($user)
            @include('components.sidebar', ['title' => $title])
            <div class="nav-backdrop" data-menu-backdrop aria-hidden="true"></div>
            <div class="shell">
                @include('components.topbar', compact('title', 'user'))
                <main id="content" class="content">
                    @yield('content')
                </main>
            </div>
        @else
            <main id="content" class="login-wrap">
                <aside class="auth-brand" aria-label="About Orderly">
                    @include('components.brand')
                    <div class="auth-intro">
                        <p class="eyebrow">Orders. Payments. In order.</p>
                        <p class="auth-statement">A little more clarity.<br>A lot more order.</p>
                        <p>Your products, orders, and payments.<br>One place to keep track of it all.</p>
                    </div>
                    <p class="auth-brand-foot">A workspace for your everyday orders.</p>
                </aside>
                <div class="auth-content">
                    @yield('content')
                </div>
            </main>
        @endif
    </body>
</html>
