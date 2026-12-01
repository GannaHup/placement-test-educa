@if ($pages > 1)
    <nav class="pager" aria-label="Order pages">
        @if ($page > 1)
            <a href="?{{ http_build_query(['status' => $status, 'page' => $page - 1]) }}">Previous</a>
        @endif

        <span>Page {{ $page }} of {{ $pages }}</span>

        @if ($page < $pages)
            <a href="?{{ http_build_query(['status' => $status, 'page' => $page + 1]) }}">Next</a>
        @endif
    </nav>
@endif
