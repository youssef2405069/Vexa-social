const badge = document.querySelector('#alert-count');
const notices = document.querySelector('#notice-list[data-live]');
let lastList = notices?.innerHTML;
async function refreshAlerts() {
    if (document.hidden) return;
    try {
        const response = await fetch('index.php?page=alerts' + (notices ? '&list=1' : ''));
        if (!response.ok) return;
        const { unread, list } = await response.json();
        if (notices && list !== lastList) {
            notices.innerHTML = list;
            lastList = list;
        }
        badge.textContent = unread ? '(' + unread + ')' : '';
    } catch {
        // Retry on the next poll.
    }
}
if (badge) {
    refreshAlerts();
    setInterval(refreshAlerts, 4000);
}

const share = document.querySelector('[data-share]');
if (share) {
    share.value = new URL(share.value, location.href).href;
    share.addEventListener('focus', () => share.select());
    const copy = document.querySelector('#copy-link');
    const status = document.querySelector('#copy-status');
    copy.hidden = false;
    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(share.value);
            status.textContent = 'Link copied.';
        } catch {
            share.focus();
            share.select();
            status.textContent = 'Link selected. Use your device’s copy command.';
        }
    });
}
document.addEventListener('submit', event => {
    if (event.target.matches('[data-confirm]') && !confirm('Delete permanently?')) event.preventDefault();
});
