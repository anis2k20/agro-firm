@props([
    'id',
    'name',
    'label',
    'options' => [],
    'value' => '',
    'placeholder' => null,
])

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="select-control">
        <select id="{{ $id }}" name="{{ $name }}" class="input select-input">
            <option value="">{{ $placeholder ?? __('admin.common.none') }}</option>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>
                    {{ $optionLabel }}
                </option>
            @endforeach
        </select>
        <svg class="select-chevron" viewBox="0 0 20 20" aria-hidden="true">
            <path d="m5 7.5 5 5 5-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" />
        </svg>
    </div>
</div>
