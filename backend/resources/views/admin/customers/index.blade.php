@extends('layouts.app')

@section('title', __('admin.customers.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.customers.title') }}</h1>
            <p class="muted">{{ __('admin.customers.hint') }}</p>
        </div>
        @if ($canManage)
            <a href="{{ route('customers.create') }}" class="btn btn-primary">{{ __('admin.customers.new') }}</a>
        @endif
    </div>

    <form method="GET" action="{{ route('customers.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="customer-search">{{ __('admin.common.search') }}</label>
        <input
            id="customer-search"
            type="search"
            name="q"
            value="{{ $search }}"
            class="input"
            maxlength="100"
            placeholder="{{ __('admin.customers.search_hint') }}"
        >
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.search') }}</button>
        @if ($search !== '')
            <a href="{{ route('customers.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
    </form>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.customers.fields.name') }}</th>
                    <th>{{ __('admin.customers.fields.phone') }}</th>
                    <th>{{ __('admin.customers.fields.address') }}</th>
                    @if ($canSeeCreditLimit)
                        <th>{{ __('admin.customers.fields.credit_limit') }}</th>
                    @endif
                    <th>{{ __('admin.customers.fields.status') }}</th>
                    @if ($canManage)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td data-label="{{ __('admin.customers.fields.name') }}">
                            <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                        </td>
                        <td data-label="{{ __('admin.customers.fields.phone') }}">{{ $customer->phone ?? '—' }}</td>
                        <td data-label="{{ __('admin.customers.fields.address') }}">{{ $customer->address ?: '—' }}</td>
                        @if ($canSeeCreditLimit)
                            <td data-label="{{ __('admin.customers.fields.credit_limit') }}">{{ $customer->credit_limit }}</td>
                        @endif
                        <td data-label="{{ __('admin.customers.fields.status') }}">
                            <span class="badge {{ $customer->is_active ? 'badge-success' : 'badge-muted' }}">
                                {{ $customer->is_active ? __('admin.common.active') : __('admin.common.inactive') }}
                            </span>
                        </td>
                        @if ($canManage)
                            <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary btn-sm">
                                    {{ __('admin.common.edit') }}
                                </a>
                                @if ($canDelete)
                                    <form
                                        method="POST"
                                        action="{{ route('customers.destroy', $customer) }}"
                                        data-confirm="{{ __('admin.master.confirm_delete') }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.common.delete') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + ($canSeeCreditLimit ? 1 : 0) + ($canManage ? 1 : 0) }}" class="empty-cell">
                            {{ __('admin.customers.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $customers])
@endsection
