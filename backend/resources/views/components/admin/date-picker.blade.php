@props([
    'id',
    'name',
    'label',
    'value' => '',
])

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="date-picker-control">
        <input
            id="{{ $id }}"
            type="date"
            name="{{ $name }}"
            value="{{ $value }}"
            class="input date-picker-input"
        >
        <svg class="date-picker-icon" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3.5" y="5" width="17" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.75" />
            <path d="M7.5 3v4M16.5 3v4M3.5 10h17" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.75" />
        </svg>
    </div>
</div>
