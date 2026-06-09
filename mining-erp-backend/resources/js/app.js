const storageKey = 'forge-theme';

const applyTheme = (theme) => {
    document.documentElement.dataset.theme = theme;
    document.documentElement.style.colorScheme = theme;

    document.querySelectorAll('[data-theme-label]').forEach((node) => {
        node.textContent = theme === 'dark' ? 'Dark mode' : 'Light mode';
    });

    document.querySelectorAll('[data-theme-icon]').forEach((node) => {
        node.textContent = theme === 'dark' ? 'light_mode' : 'dark_mode';
    });

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', String(theme === 'light'));
        button.setAttribute(
            'aria-label',
            theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode',
        );
    });
};

const systemTheme = () =>
    window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';

const resolveTheme = () => localStorage.getItem(storageKey) || systemTheme();

document.addEventListener('DOMContentLoaded', () => {
    applyTheme(resolveTheme());

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextTheme =
                document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

            localStorage.setItem(storageKey, nextTheme);
            applyTheme(nextTheme);
        });
    });

    window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', () => {
        if (!localStorage.getItem(storageKey)) {
            applyTheme(systemTheme());
        }
    });
});
