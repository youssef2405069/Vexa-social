document.addEventListener('DOMContentLoaded', function () {
    const themeToggle = document.querySelector('.theme-toggle');
    const root = document.documentElement;

    function updateThemeButton() {
        if (!themeToggle) return;
        const isDark = root.getAttribute('data-theme') === 'dark';
        themeToggle.setAttribute('aria-pressed', String(isDark));
        themeToggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        themeToggle.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
    }

    updateThemeButton();
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const theme = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', theme);
            try { localStorage.setItem('vexaA-theme', theme); } catch (error) {}
            const metaTheme = document.querySelector('meta[name="theme-color"]');
            if (metaTheme) metaTheme.setAttribute('content', document.body.classList.contains('social-site') ? (theme === 'dark' ? '#1b2128' : '#e9ecf0') : (theme === 'dark' ? '#101321' : '#f8f9fd'));
            updateThemeButton();
        });
    }

    const toggle = document.querySelector('.nav-toggle');
    const links = document.querySelector('.nav-links');
    if (toggle && links) {
        toggle.addEventListener('click', function () {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            links.classList.toggle('nav-open', !expanded);
        });
    }
    document.querySelectorAll('textarea[maxlength]').forEach(function (area) {
        const count = area.closest('form')?.querySelector('[data-count-for="' + area.name + '"]');
        if (!count) return;
        const refresh = () => count.textContent = area.value.length + ' / ' + area.maxLength;
        area.addEventListener('input', refresh);
        refresh();
    });
    document.querySelectorAll('.share-button').forEach(function (button) {
        button.addEventListener('click', async function () {
            const link = new URL(button.dataset.sharePath, location.origin).href;
            let shared = false;
            if (navigator.share) {
                try {
                    await navigator.share({ title: 'Post on vexaA', url: link });
                    shared = true;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                }
            }
            if (!shared) {
                try {
                    await navigator.clipboard.writeText(link);
                    shared = true;
                    const original = button.innerHTML;
                    button.textContent = 'Link copied';
                    setTimeout(() => button.innerHTML = original, 1800);
                } catch (error) {
                    shared = window.prompt('Copy this post link:', link) !== null;
                }
            }
            if (shared && button.dataset.shareId) {
                const data = new FormData();
                data.append('post_id', button.dataset.shareId);
                data.append('csrf_token', button.dataset.shareToken);
                try { await fetch(button.dataset.shareEndpoint, { method: 'POST', body: data }); }
                catch (error) {}
            }
        });
    });
    document.querySelectorAll('[data-preview-image]').forEach(function (input) {
        input.addEventListener('change', function () {
            const target = document.getElementById(input.dataset.previewImage);
            if (!target) return;
            if (input.files && input.files[0]) {
                const url = URL.createObjectURL(input.files[0]);
                target.src = url;
                target.hidden = false;
                target.onload = function () { URL.revokeObjectURL(url); };
            }
        });
    });
});
