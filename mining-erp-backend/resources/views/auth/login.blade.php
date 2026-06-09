@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | ' . __('ui.auth.web_login'),
    'navigation' => [],
    'searchValue' => __('ui.auth.session_login'),
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">{{ __('ui.auth.web_login') }}</span>
            <h1 class="forge-title">{{ __('ui.auth.web_login_title') }}</h1>
            <p class="forge-subtitle">
                {{ __('ui.auth.web_login_subtitle') }}
            </p>
        </div>
    </section>

    <x-console.panel :title="__('ui.auth.session_login')" :subtitle="__('ui.auth.session_login_subtitle')">
        <form method="POST" action="{{ route('login.store') }}" class="forge-form">
            @csrf

            <label class="forge-field">
                <span class="forge-field__label">{{ __('ui.auth.email') }}</span>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email', 'admin@mining-erp.test') }}"
                    class="forge-input"
                    autocomplete="username"
                    required
                >
                @error('email')
                    <span class="forge-field__error">{{ $message }}</span>
                @enderror
            </label>

            <label class="forge-field">
                <span class="forge-field__label">{{ __('ui.auth.password') }}</span>
                <input
                    type="password"
                    name="password"
                    value="password"
                    class="forge-input"
                    autocomplete="current-password"
                    required
                >
                @error('password')
                    <span class="forge-field__error">{{ $message }}</span>
                @enderror
            </label>

            <div class="forge-button-row">
                <button type="submit" class="forge-button forge-button--primary">
                    <span class="material-symbols-outlined text-[1rem]">login</span>
                    {{ __('ui.auth.sign_in') }}
                </button>
            </div>
        </form>
    </x-console.panel>
@endsection
