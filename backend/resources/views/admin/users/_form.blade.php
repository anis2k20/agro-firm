@php
    $isEdit = $user->exists;
    $selectedRole = old('role', $isEdit ? $user->getRoleNames()->first() : null);
    $isActive = old('is_active', $isEdit ? $user->is_active : true);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}"
    class="form-stack"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="field">
        <label for="name">{{ __('admin.users.name') }}</label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $user->name) }}"
            required
            maxlength="150"
            class="input"
            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
        >
        @include('partials.errors', ['name' => 'name'])
    </div>

    <div class="field">
        <label for="email">{{ __('admin.users.email') }}</label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email', $user->email) }}"
            required
            maxlength="180"
            class="input"
            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
        >
        @include('partials.errors', ['name' => 'email'])
    </div>

    <div class="field">
        <label for="password">{{ __('admin.users.password') }}</label>
        <input
            id="password"
            name="password"
            type="password"
            class="input"
            autocomplete="new-password"
            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
        >
        @if ($isEdit)
            <p class="field-hint">{{ __('admin.users.password_hint') }}</p>
        @endif
        @include('partials.errors', ['name' => 'password'])
    </div>

    <div class="field">
        <label for="password_confirmation">{{ __('admin.users.password_confirmation') }}</label>
        <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            class="input"
            autocomplete="new-password"
        >
    </div>

    <div class="field">
        <label for="role">{{ __('admin.users.role') }}</label>
        <select id="role" name="role" required class="input">
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected($selectedRole === $role)>
                    {{ __('admin.roles.'.$role) }}
                </option>
            @endforeach
        </select>
        @include('partials.errors', ['name' => 'role'])
    </div>

    <div class="field">
        <label for="locale">{{ __('admin.users.locale') }}</label>
        <select id="locale" name="locale" required class="input">
            <option value="bn" @selected(old('locale', $user->locale ?? 'bn') === 'bn')>{{ __('admin.common.bangla') }}</option>
            <option value="en" @selected(old('locale', $user->locale ?? 'bn') === 'en')>{{ __('admin.common.english') }}</option>
        </select>
        @include('partials.errors', ['name' => 'locale'])
    </div>

    <div class="field">
        <input type="hidden" name="is_active" value="0">
        <label class="checkbox">
            <input type="checkbox" name="is_active" value="1" @checked((bool) $isActive)>
            <span>{{ __('admin.users.is_active') }}</span>
        </label>
        @include('partials.errors', ['name' => 'is_active'])
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
        <a href="{{ route('users.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
    </div>
</form>
