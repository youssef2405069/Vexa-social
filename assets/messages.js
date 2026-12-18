const thread = document.querySelector('#message-thread');
const refresh = document.querySelector('#message-refresh');
const peers = document.querySelector('#message-peers');
const status = document.querySelector('#message-status');
let requestActive = false;

if (thread) thread.scrollTop = thread.scrollHeight;

if (refresh) {
    let threadHtml = thread.innerHTML.trim();
    let peersHtml = peers.innerHTML.trim();

    async function updateConversation() {
        if (document.hidden || requestActive) return;
        requestActive = true;
        try {
            const response = await fetch(refresh.action, {method: 'POST', body: new FormData(refresh), cache: 'no-store'});
            if (response.redirected || !response.ok) throw new Error('Conversation unavailable');
            const update = await response.json();
            if (update.thread.trim() !== threadHtml && !thread.contains(document.activeElement)) {
                const atEnd = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 64;
                thread.innerHTML = update.thread;
                threadHtml = update.thread.trim();
                if (atEnd) thread.scrollTop = thread.scrollHeight;
            }
            if (!refresh.hasAttribute('data-keep-peers') && update.peers.trim() !== peersHtml && !peers.contains(document.activeElement)) {
                peers.innerHTML = update.peers;
                peersHtml = update.peers.trim();
            }
            status.textContent = '';
        } catch {
            status.textContent = 'Could not refresh. Try again or reopen the conversation.';
        } finally {
            requestActive = false;
        }
    }

    refresh.addEventListener('submit', event => {
        event.preventDefault();
        updateConversation();
    });
    document.addEventListener('visibilitychange', updateConversation);
    setInterval(updateConversation, 4500);
    updateConversation();
}
