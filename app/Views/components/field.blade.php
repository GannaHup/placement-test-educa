<label class="form-label" for="{{ $name }}">{{ $label }}</label>

<div class="field-wrap{{ $type === 'password' ? ' has-reveal' : '' }}">
    <input
        class="form-control"
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value ?? '' }}"
        autocomplete="{{ $autocomplete }}"
        placeholder="{{ $placeholder ?? '' }}"
        @if (isset($minlength)) minlength="{{ $minlength }}" @endif
        @if (isset($maxlength)) maxlength="{{ $maxlength }}" @endif
        @if (!empty($hint)) aria-describedby="{{ $name }}-hint" @endif
        required
    >

    @if ($type === 'password')
        <button
            type="button"
            class="icon-btn reveal"
            data-reveal
            aria-label="Show password"
            aria-pressed="false"
        >
            @include('components.icon', ['name' => 'eye'])
        </button>
    @endif
</div>
@if (!empty($hint))
    <div class="form-text mb-3" id="{{ $name }}-hint">{{ $hint }}</div>
@endif
