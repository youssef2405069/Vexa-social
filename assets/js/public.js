document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('[data-feed]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (item) {
                const selected = item === tab;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-pressed', String(selected));
            });
            document.querySelectorAll('[data-feed-panel]').forEach(function (panel) {
                panel.hidden = panel.dataset.feedPanel !== tab.dataset.feed;
            });
        });
    });
    document.querySelectorAll('[data-prompt]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.querySelector('.chat-form input[name="message"]');
            if (!input) return;
            input.value = button.dataset.prompt;
            input.focus();
            input.scrollIntoView({ block: 'nearest' });
        });
    });
    const chat = document.querySelector('.chat');
    if (chat) chat.scrollTop = chat.scrollHeight;
});
