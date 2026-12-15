@extends('layouts.app')

@section('title', __('admin.livestock.create_title'))

@section('content')
    @php
        $selectedTracking = (string) old('tracking_mode', $defaults['tracking_mode']);
        $selectedSpecies = (string) old('species_id', '');
        $selectedBreed = (string) old('breed_id', '');
        $selectedShed = (string) old('shed_id', '');
        $selectedPond = (string) old('pond_id', '');
        $selectedSex = (string) old('sex', '');
        $selectedDam = (string) old('dam_id', '');
        $startedOn = old('started_on', $defaults['started_on']);
        $stockingRows = old('stockings');
        if (! is_array($stockingRows) || $stockingRows === []) {
            $stockingRows = [[
                'species_id' => '',
                'quantity' => '',
                'avg_weight_g' => '',
                'stocked_on' => $startedOn,
            ]];
        }
        $stockingsDisabled = $selectedTracking !== \App\Enums\TrackingMode::PondCycle->value;
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.livestock.create_title') }}</h1>
            <p class="muted">{{ __('admin.livestock.create_hint') }}</p>
        </div>
        <a href="{{ route('livestock-units.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('livestock-units.store') }}" class="form-stack" novalidate>
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label for="code">{{ __('admin.livestock.fields.code') }}</label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code') }}"
                        class="input"
                        maxlength="30"
                        required
                        aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                    >
                    @include('partials.errors', ['name' => 'code'])
                </div>

                <div class="field">
                    <label for="tracking_mode">{{ __('admin.livestock.fields.tracking_mode') }}</label>
                    <select
                        id="tracking_mode"
                        name="tracking_mode"
                        class="input"
                        required
                        data-tracking-mode
                    >
                        @foreach ($trackingModeOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedTracking === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'tracking_mode'])
                </div>

                <div class="field">
                    <label for="species_id">{{ __('admin.livestock.fields.species') }}</label>
                    <select id="species_id" name="species_id" class="input">
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($speciesOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedSpecies === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'species_id'])
                </div>

                <div class="field">
                    <label for="breed_id">{{ __('admin.livestock.fields.breed') }}</label>
                    <select id="breed_id" name="breed_id" class="input">
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($breedOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedBreed === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'breed_id'])
                </div>

                <div class="field">
                    <label for="shed_id">{{ __('admin.livestock.fields.shed') }}</label>
                    <select id="shed_id" name="shed_id" class="input">
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($shedOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedShed === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'shed_id'])
                </div>

                <div class="field">
                    <label for="pond_id">{{ __('admin.livestock.fields.pond') }}</label>
                    <select id="pond_id" name="pond_id" class="input">
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($pondOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedPond === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'pond_id'])
                </div>

                <div class="field">
                    <label for="tag_no">{{ __('admin.livestock.fields.tag_no') }}</label>
                    <input
                        id="tag_no"
                        name="tag_no"
                        type="text"
                        value="{{ old('tag_no') }}"
                        class="input"
                        maxlength="40"
                    >
                    @include('partials.errors', ['name' => 'tag_no'])
                </div>

                <div class="field">
                    <label for="sex">{{ __('admin.livestock.fields.sex') }}</label>
                    <select id="sex" name="sex" class="input">
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($sexOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedSex === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'sex'])
                </div>

                <div class="field">
                    <label for="dob">{{ __('admin.livestock.fields.dob') }}</label>
                    <input
                        id="dob"
                        name="dob"
                        type="date"
                        value="{{ old('dob') }}"
                        class="input"
                        max="{{ $today }}"
                    >
                    @include('partials.errors', ['name' => 'dob'])
                </div>

                <div class="field">
                    <label for="dam_id">{{ __('admin.livestock.fields.dam') }}</label>
                    <select id="dam_id" name="dam_id" class="input">
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($damOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedDam === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'dam_id'])
                </div>

                <div class="field">
                    <label for="started_on">{{ __('admin.livestock.fields.started_on') }}</label>
                    <input
                        id="started_on"
                        name="started_on"
                        type="date"
                        value="{{ $startedOn }}"
                        class="input"
                        max="{{ $today }}"
                        required
                    >
                    @include('partials.errors', ['name' => 'started_on'])
                </div>

                <div class="field field-full">
                    <label for="notes">{{ __('admin.livestock.fields.notes') }}</label>
                    <textarea id="notes" name="notes" class="input" rows="3" maxlength="2000">{{ old('notes') }}</textarea>
                    @include('partials.errors', ['name' => 'notes'])
                </div>
            </div>

            <section
                class="field-group"
                data-stockings-wrapper
                @if ($stockingsDisabled) hidden @endif
            >
                <h2>{{ __('admin.livestock.sections.stockings') }}</h2>
                <p class="field-hint">{{ __('admin.livestock.fields.stockings_hint') }}</p>
                @include('partials.errors', ['name' => 'stockings'])

                <div class="stockings-list" data-rows-container="stockings">
                    @foreach ($stockingRows as $index => $row)
                        @include('admin.livestock.units._stocking_row', [
                            'index' => $index,
                            'row' => is_array($row) ? $row : [],
                            'speciesOptions' => $speciesOptions,
                            'disabled' => $stockingsDisabled,
                            'today' => $today,
                        ])
                    @endforeach
                </div>

                <template id="stocking-row-template">
                    @include('admin.livestock.units._stocking_row', [
                        'index' => '__INDEX__',
                        'row' => [],
                        'speciesOptions' => $speciesOptions,
                        'disabled' => true,
                        'today' => $today,
                    ])
                </template>

                <div class="form-actions">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-add-row="stockings"
                        data-template="stocking-row-template"
                    >
                        {{ __('admin.livestock.fields.add_stocking') }}
                    </button>
                </div>
            </section>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
                <a href="{{ route('livestock-units.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
