<a class="btn {{ !empty($secondary) ? 'btn-light' : 'btn-primary' }}" href="{{ $url }}">
    @if (!empty($glyph))
        @include('components.icon', ['name' => $glyph])
    @endif
    {{ $label }}
</a>
