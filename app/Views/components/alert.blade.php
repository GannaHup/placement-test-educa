@if (!empty($error))
    <div role="alert" class="form-alert">
        @include('components.icon', ['name' => 'circle-x'])
        {{ $error }}
    </div>
@endif
