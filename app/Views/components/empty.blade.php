<div class="empty">
    <span class="empty-icon">@include('components.icon', ['name' => $glyph ?? 'inbox'])</span>
    <h3>{{ $heading }}</h3>
    <p>{{ $text }}</p>

    @if (!empty($url))
        @include('components.button', [
            'url' => $url,
            'label' => $action,
            'secondary' => true,
        ])
    @endif
</div>
