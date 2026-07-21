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


            const labelResponsiveTables = () => {
                document.querySelectorAll('.mineos-table, .fi-ta-table').forEach((table) => {
                    const headers = Array.from(table.querySelectorAll('thead th'))
                        .map((header) => header.textContent?.trim() ?? '');

                    table.querySelectorAll('tbody tr').forEach((row) => {
                        Array.from(row.children).forEach((cell, index) => {
                            const label = headers[index] ?? '';

                            if (label) {
                                cell.dataset.label = label;
                            }
                        });
                    });
                });
            };

            let tableLabelFrame = null;
            const scheduleTableLabels = () => {
                if (tableLabelFrame !== null) {
                    cancelAnimationFrame(tableLabelFrame);
                }

                tableLabelFrame = requestAnimationFrame(() => {
                    labelResponsiveTables();
                    tableLabelFrame = null;
                });
            };

            scheduleTableLabels();
            document.addEventListener('livewire:navigated', scheduleTableLabels);
            new MutationObserver(scheduleTableLabels).observe(document.body, {
                childList: true,
                subtree: true,
            });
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
