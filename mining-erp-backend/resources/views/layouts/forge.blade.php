@php
    $hasViteAssets = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    $pageTitle = $pageTitle ?? config('app.name', 'Mining ERP');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="dark light">

        <title>{{ $pageTitle }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@400,0&display=swap" rel="stylesheet">

        @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            @include('partials.forge-fallback-assets')
        @endif
    </head>
    <body>
        <div class="forge-shell">
            <header class="forge-topbar">
                <div class="forge-brand">
                    <span class="forge-brand-mark">{{ __('ui.layout.brand_mark') }}</span>
                    <span class="forge-brand-copy">{{ __('ui.layout.brand_copy') }}</span>
                </div>

                <div class="forge-topbar-actions">
                    <label class="forge-search" aria-label="{{ __('ui.layout.global_search') }}">
                        <span class="material-symbols-outlined text-[1.1rem]">search</span>
                        <input type="search" value="{{ $searchValue ?? __('ui.layout.search_placeholder') }}" aria-label="{{ __('ui.layout.global_search_input') }}">
                    </label>

                    <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'es' ? 'en' : 'es') }}">
                        @csrf
                        <button type="submit" class="forge-icon-button forge-theme-toggle">
                            <span class="material-symbols-outlined">translate</span>
                            <span>{{ __('ui.locale.' . (app()->getLocale() === 'es' ? 'switch_to_en' : 'switch_to_es')) }}</span>
                        </button>
                    </form>

                    @auth
                        <div class="forge-user-chip">
                            <span class="material-symbols-outlined text-[1rem]">verified_user</span>
                            <span>{{ auth()->user()->name }}</span>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="forge-icon-button forge-theme-toggle">
                                <span class="material-symbols-outlined">logout</span>
                                <span>{{ __('ui.layout.sign_out') }}</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="forge-icon-button forge-theme-toggle">
                            <span class="material-symbols-outlined">login</span>
                            <span>{{ __('ui.layout.sign_in') }}</span>
                        </a>
                    @endauth

                    <button
                        type="button"
                        class="forge-icon-button forge-theme-toggle"
                        data-theme-toggle
                        aria-label="{{ __('ui.layout.toggle_theme') }}"
                        aria-pressed="false"
                    >
                        <span class="material-symbols-outlined" data-theme-icon>light_mode</span>
                        <span data-theme-label>{{ __('ui.layout.dark_mode') }}</span>
                    </button>
                </div>
            </header>

            <div class="forge-layout">
                <aside class="forge-sidebar">
                    <div class="flex flex-col gap-1">
                        <span class="forge-sidebar-title">{{ __('ui.layout.operations') }}</span>
                        <span class="forge-sidebar-caption forge-mono">node_stable_01</span>
                    </div>

                    <nav class="forge-nav" aria-label="Primary">
                        @foreach (($navigation ?? []) as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                class="forge-nav-item {{ ($item['active'] ?? false) ? 'is-active' : '' }}"
                                @if ($item['active'] ?? false) aria-current="page" @endif
                            >
                                <span class="material-symbols-outlined">{{ $item['icon'] }}</span>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>

                    <div class="forge-side-status">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="forge-sidebar-caption">{{ __('ui.layout.system_status') }}</div>
                                <div class="forge-eyebrow forge-mono">link_active</div>
                            </div>
                            <x-console.status-pill tone="success" icon="sync" :label="__('ui.layout.stable')" />
                        </div>
                    </div>
                </aside>

                <main class="forge-main">
                    <div class="forge-stack">
                        @if (session('status'))
                            <div class="forge-banner forge-banner--success">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="forge-banner forge-banner--danger">
                                <ul class="forge-error-list">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
