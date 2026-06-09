@auth
    <script>
        (() => {
            if (window.__mineosPreferencesInitialized) {
                return;
            }

            window.__mineosPreferencesInitialized = true;

            const persistTheme = async (theme) => {
                try {
                    await fetch(@js(route('preferences.theme.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document
                                .querySelector('meta[name="csrf-token"]')
                                ?.getAttribute('content') ?? '',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ theme }),
                    });
                } catch (error) {
                    console.error('MineOS theme preference sync failed.', error);
                }
            };

            window.addEventListener('theme-changed', (event) => {
                const theme = typeof event.detail === 'string' ? event.detail : null;

                if (! theme) {
                    return;
                }

                persistTheme(theme);
            });

            window.addEventListener('mineos-profile-preferences-updated', (event) => {
                const detail = event.detail ?? {};
                const theme = typeof detail.theme === 'string' ? detail.theme : null;

                if (theme) {
                    localStorage.setItem('theme', theme);
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: theme }));
                }

                window.location.reload();
            });
        })();
    </script>
@endauth
