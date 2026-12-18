(() => {
    'use strict';

    const key = 'vexa-theme';
    const root = document.documentElement;
    let theme = 'night';

    try {
        if (localStorage.getItem(key) === 'day') theme = 'day';
    } catch {
        // Use Night when storage is unavailable.
    }

    root.dataset.theme = theme;

    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.querySelector('[data-theme-toggle]');
        const themeColor = document.querySelector('meta[name="theme-color"]');

        function updateTheme(nextTheme) {
            theme = nextTheme;
            root.dataset.theme = theme;

            if (themeColor) {
                themeColor.content = getComputedStyle(root).getPropertyValue('--bg').trim();
            }

            if (!toggle) return;

            const dayIsNext = theme === 'night';
            toggle.querySelector('[data-theme-label]').textContent = dayIsNext ? 'Day mode' : 'Night mode';
            toggle.querySelector('[data-theme-icon]').textContent = dayIsNext ? '☀' : '☾';
        }

        updateTheme(theme);
        if (!toggle) return;

        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            updateTheme(theme === 'night' ? 'day' : 'night');
            try {
                localStorage.setItem(key, theme);
            } catch {
                // The switch still works for the current page.
            }
        });
    }, { once: true });
})();
