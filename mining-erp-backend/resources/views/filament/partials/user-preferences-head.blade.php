@php
    $preferredTheme = auth()->user()?->preferredTheme();
@endphp

@if (filled($preferredTheme))
    <script>
        localStorage.setItem('theme', @js($preferredTheme));
    </script>
@endif
