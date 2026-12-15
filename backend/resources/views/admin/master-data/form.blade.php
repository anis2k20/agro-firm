@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $title }}</h1>
        </div>
        <a href="{{ route($routePrefix.'.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        <form
            method="POST"
            action="{{ $record->exists ? route($routePrefix.'.update', $record) : route($routePrefix.'.store') }}"
            class="form-stack"
            novalidate
        >
            @csrf
            @if ($record->exists)
                @method('PUT')
            @endif

            @foreach ($fields as $field)
                @include('admin.master-data._field', ['field' => $field, 'record' => $record])
            @endforeach

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
                <a href="{{ route($routePrefix.'.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
