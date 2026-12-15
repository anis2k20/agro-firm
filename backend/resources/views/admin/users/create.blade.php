@extends('layouts.app')

@section('title', __('admin.users.create_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.users.create_title') }}</h1>
        </div>
        <a href="{{ route('users.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        @include('admin.users._form')
    </div>
@endsection
