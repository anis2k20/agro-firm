@php
    $name = $field['name'];
    $type = $field['type'] ?? 'text';
    $required = (bool) ($field['required'] ?? false);
    $id = 'field-'.$name;
    $rawValue = old($name, data_get($record, $name) ?? ($field['default'] ?? null));
    $value = $rawValue instanceof \BackedEnum ? $rawValue->value : $rawValue;
    $hint = $field['hint'] ?? null;
@endphp

@if ($type === 'checkbox')
    <div class="field">
        <input type="hidden" name="{{ $name }}" value="0">
        <label class="checkbox" for="{{ $id }}">
            <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)>
            <span>{{ $field['label'] }}</span>
        </label>
        @include('partials.errors', ['name' => $name])
    </div>
@else
    <div class="field">
        <label for="{{ $id }}">{{ $field['label'] }}</label>

        @switch($type)
            @case('select')
                <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required)>
                    @if (! $required)
                        <option value="">{{ __('admin.common.none') }}</option>
                    @endif
                    @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>
                            {{ $optionLabel }}
                        </option>
                    @endforeach
                </select>
                @break

            @case('textarea')
                <textarea
                    id="{{ $id }}"
                    name="{{ $name }}"
                    class="input"
                    rows="{{ $field['rows'] ?? 3 }}"
                    @if (! empty($field['maxlength'])) maxlength="{{ $field['maxlength'] }}" @endif
                    @required($required)
                >{{ $value }}</textarea>
                @break

            @case('pairs')
                @php
                    if (is_array($value)) {
                        $lines = [];
                        foreach ($value as $row) {
                            $lines[] = ($row['unit'] ?? '').','.($row['factor'] ?? '');
                        }
                        $pairsValue = implode("\n", $lines);
                    } else {
                        $pairsValue = (string) ($value ?? '');
                    }
                @endphp
                <textarea
                    id="{{ $id }}"
                    name="{{ $name }}"
                    class="input"
                    rows="{{ $field['rows'] ?? 4 }}"
                    placeholder="{{ __('admin.master.products.unit_options_example') }}"
                >{{ $pairsValue }}</textarea>
                @break

            @default
                <input
                    id="{{ $id }}"
                    name="{{ $name }}"
                    type="{{ in_array($type, ['text', 'tel', 'number', 'email'], true) ? $type : 'text' }}"
                    value="{{ $value }}"
                    class="input"
                    @if (! empty($field['maxlength'])) maxlength="{{ $field['maxlength'] }}" @endif
                    @if (isset($field['min'])) min="{{ $field['min'] }}" @endif
                    @if (isset($field['max'])) max="{{ $field['max'] }}" @endif
                    @if (isset($field['step'])) step="{{ $field['step'] }}" @endif
                    @if ($type === 'number') inputmode="decimal" @endif
                    @required($required)
                >
        @endswitch

        @if ($hint)
            <p class="field-hint">{{ $hint }}</p>
        @endif

        @include('partials.errors', ['name' => $name])

        @if ($type === 'pairs')
            @foreach ($errors->getBag('default')->keys() as $errorKey)
                @continue(! str_starts_with($errorKey, $name.'.'))
                <p class="field-error" role="alert">{{ $errors->first($errorKey) }}</p>
            @endforeach
        @endif
    </div>
@endif
