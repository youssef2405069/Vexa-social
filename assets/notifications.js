const notificationMenu = document.querySelector('#notification-menu');
const notificationPreview = document.querySelector('#notification-preview');

if (notificationMenu && notificationPreview) {
    let previewRequest = 0;
    notificationMenu.addEventListener('toggle', async () => {
        const request = ++previewRequest;
        if (!notificationMenu.open) return;
        notificationPreview.textContent = 'Loading notifications…';
        try {
            const response = await fetch('index.php?page=alerts&preview=1', {cache: 'no-store'});
            if (!response.ok) throw new Error('Notifications unavailable');
            const {list} = await response.json();
            if (notificationMenu.open && request === previewRequest) notificationPreview.innerHTML = list;
        } catch {
            if (notificationMenu.open && request === previewRequest) {
                notificationPreview.textContent = 'Could not load notifications. Open the full notification center to retry.';
            }
        }
    });

    notificationMenu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && notificationMenu.open) {
            notificationMenu.open = false;
            notificationMenu.querySelector('summary').focus();
        }
    });
}
