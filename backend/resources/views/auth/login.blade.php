@extends('layouts.guest')

@section('title', __('admin.auth.title'))

@section('content')
    <div class="auth-header">
        <h1>{{ __('admin.auth.title') }}</h1>
        <p>{{ __('admin.auth.subtitle') }}</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="form-stack" novalidate>
        @csrf

        <div class="field">
            <label for="email">{{ __('admin.auth.email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                class="input"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
            >
            @include('partials.errors', ['name' => 'email'])
        </div>

        <div class="field">
            <label for="password">{{ __('admin.auth.password') }}</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="input"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
            >
            @include('partials.errors', ['name' => 'password'])
        </div>

        <label class="checkbox">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>{{ __('admin.auth.remember') }}</span>
        </label>

        <button type="submit" class="btn btn-primary btn-block">{{ __('admin.auth.submit') }}</button>
    </form>
@endsection
