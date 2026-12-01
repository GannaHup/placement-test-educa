<header class="topbar">
    <button
        class="icon-btn nav-toggle"
        type="button"
        aria-label="Toggle navigation"
        aria-expanded="false"
        aria-controls="navigation"
        data-menu
    >
        @include('components.icon', ['name' => 'menu'])
    </button>

    <div class="crumb">
        <span>Workspace</span>
        @include('components.icon', ['name' => 'chevron-right'])
        <strong>{{ $title }}</strong>
    </div>

    <div class="account">
        <span class="avatar">{{ mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8') }}</span>
        <span class="account-name">{{ $user['name'] }}</span>

        <form action="/logout" method="post">
            @include('components.csrf')
            <button class="icon-btn" aria-label="Sign out" title="Sign out">
                @include('components.icon', ['name' => 'log-out'])
            </button>
        </form>
    </div>
</header>
