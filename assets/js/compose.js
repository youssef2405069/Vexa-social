document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('compose-modal');
    if (modal) {
        const frame = modal.querySelector('iframe');
        let trigger = null;
        function closeComposer() {
            if (typeof modal.close === 'function') modal.close();
            else modal.removeAttribute('open');
            document.body.classList.remove('compose-open');
            if (trigger && trigger.isConnected) trigger.focus();
        }
        document.addEventListener('click', function (event) {
            const link = event.target.closest('a[href]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0 || link.target === '_blank') return;
            const url = new URL(link.href, location.href);
            if (url.origin !== location.origin || !/\/(new_post|create_post)\.php$/.test(url.pathname)) return;
            event.preventDefault();
            trigger = link;
            url.pathname = url.pathname.replace(/new_post\.php$/, 'create_post.php');
            url.searchParams.set('embed', '1');
            if (frame.dataset.composeUrl !== url.href) {
                frame.src = url.href;
                frame.dataset.composeUrl = url.href;
            }
            if (!modal.open) {
                if (typeof modal.showModal === 'function') modal.showModal();
                else modal.setAttribute('open', '');
            }
            document.body.classList.add('compose-open');
        });
        modal.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeComposer();
        });
        modal.addEventListener('click', function (event) {
            if (event.target !== modal) return;
            const box = modal.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) closeComposer();
        });
        function syncFrameTheme() {
            try { frame.contentDocument.documentElement.setAttribute('data-theme', document.documentElement.getAttribute('data-theme')); } catch (error) {}
        }
        frame.addEventListener('load', syncFrameTheme);
        new MutationObserver(syncFrameTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        window.addEventListener('message', function (event) {
            if (event.origin !== location.origin || event.source !== frame.contentWindow) return;
            if (event.data?.type === 'vexa-compose-close') closeComposer();
            if (event.data?.type === 'vexa-post-created') {
                closeComposer();
                location.reload();
            }
        });
    }
    document.querySelectorAll('[data-compose-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (parent !== window) parent.postMessage({ type: 'vexa-compose-close' }, location.origin);
            else location.href = new URL('home.php', location.href).href;
        });
    });
    if (document.body.classList.contains('compose-embedded')) {
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') parent.postMessage({ type: 'vexa-compose-close' }, location.origin);
        });
    }
    const form = document.getElementById('compose-form');
    if (form) {
        const select = form.elements.section_id;
        const attributes = JSON.parse(document.getElementById('compose-attributes').textContent);
        const fields = form.querySelector('.community-fields');
        const details = form.querySelector('.compose-details');
        const values = {};
        function updateFields() {
            fields.querySelectorAll('input').forEach(function (input) { values[input.name] = input.value; });
            fields.replaceChildren();
            const items = attributes.filter(function (attr) { return Number(attr.section_id) === Number(select.value); });
            details.hidden = !items.length;
            items.forEach(function (attr) {
                const label = document.createElement('label');
                const input = document.createElement('input');
                input.id = 'attr_' + attr.id;
                input.name = input.id;
                input.maxLength = 255;
                input.value = values[input.name] || '';
                label.htmlFor = input.id;
                label.textContent = attr.name;
                fields.append(label, input);
            });
        }
        select.addEventListener('change', updateFields);
        form.querySelectorAll('[data-compose-count]').forEach(function (counter) {
            const input = form.elements[counter.dataset.composeCount];
            function refresh() { counter.textContent = input.value.length + ' / ' + input.maxLength; }
            input.addEventListener('input', refresh);
            refresh();
        });
        let previewUrl = null;
        function showMedia() {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const preview = form.querySelector('.compose-preview');
            preview.replaceChildren();
            ['image', 'video'].forEach(function (name) {
                const file = form.elements[name].files[0];
                if (!file) return;
                const label = document.createElement('p');
                label.textContent = file.name;
                preview.append(label);
                if (name === 'image') {
                    const image = document.createElement('img');
                    previewUrl = URL.createObjectURL(file);
                    image.src = previewUrl;
                    image.alt = 'Selected photo preview';
                    preview.append(image);
                }
            });
        }
        form.elements.image.addEventListener('change', showMedia);
        form.elements.video.addEventListener('change', showMedia);
        form.addEventListener('submit', function () {
            const button = form.querySelector('[type=submit]');
            button.disabled = true;
            button.textContent = 'Posting…';
        });
    }
    const notifications = document.querySelector('[data-notification-through]');
    if (notifications && Number(notifications.dataset.notificationThrough) > 0) {
        const data = new FormData();
        data.append('through', notifications.dataset.notificationThrough);
        data.append('csrf_token', notifications.dataset.token);
        fetch(notifications.dataset.readEndpoint, { method: 'POST', body: data, headers: { Accept: 'application/json' } })
            .then(function (response) { if (!response.ok) throw new Error('Could not mark notifications read'); return response.json(); })
            .then(function (result) {
                document.querySelectorAll('.social-tools .nav-count').forEach(function (badge) {
                    badge.hidden = !result.unread;
                    badge.textContent = Math.min(result.unread, 99);
                });
            }).catch(function () {});
    }
});
