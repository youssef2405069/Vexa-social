document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.source-post').forEach(function (card) {
        const postId = card.dataset.post;
        const panel = card.querySelector('.comments');
        const items = panel.querySelector('.comment-items');
        const more = panel.querySelector('.comment-more');
        const message = card.querySelector('.interaction-message');
        const commentToggle = card.querySelector('[data-interaction="comments"]');
        let loaded = false;
        const form = panel.querySelector('.comment-form');
        const replyContext = panel.querySelector('.reply-context');
        const targetLabel = panel.querySelector('.comment-target');
        function resetReply() {
            form.elements.parent_id.value = '';
            replyContext.hidden = true;
            targetLabel.textContent = 'Comment on the post';
        }
        panel.querySelector('.cancel-reply').addEventListener('click', resetReply);
        function appendComments(comments, prepend) {
            const fragment = document.createDocumentFragment();
            const rows = new Map();
            comments.forEach(comment => rows.set(String(comment.id), commentRow(comment)));
            comments.forEach(function (comment) {
                const row = rows.get(String(comment.id));
                const parent = rows.get(String(comment.parent_id)) || items.querySelector('[data-comment-id="' + Number(comment.parent_id) + '"]');
                if (parent) parent.querySelector('.thread-replies').append(row);
                else fragment.append(row);
            });
            if (prepend) items.prepend(fragment);
            else items.append(fragment);
        }

        function showMessage(text) {
            message.textContent = text;
            message.hidden = !text;
        }
        async function request(action, values) {
            const options = { headers: { Accept: 'application/json' }, credentials: 'same-origin' };
            let url = card.dataset.endpoint;
            if (action === 'comments') {
                url += '?' + new URLSearchParams({ post_id: postId, ...(values || {}) });
            } else {
                const data = new FormData();
                data.append('action', action);
                data.append('post_id', postId);
                data.append('csrf_token', card.dataset.token);
                Object.entries(values || {}).forEach(function (entry) { data.append(entry[0], entry[1]); });
                options.method = 'POST';
                options.body = data;
            }
            const response = await fetch(url, options);
            let data;
            try { data = await response.json(); }
            catch (error) { throw new Error('Please refresh the page or log in again.'); }
            if (!response.ok) throw new Error(data.error || 'Could not complete this action.');
            return data;
        }
        function updateCount(count) {
            card.querySelector('[data-comment-count]').textContent = count || 'Comment';
        }
        function commentRow(comment) {
            const row = document.createElement('div');
            row.className = 'comment-row';
            row.dataset.commentId = comment.id;
            const avatar = document.createElement('span');
            // Avatar markup is produced and escaped by the PHP avatar helper.
            avatar.innerHTML = comment.avatar_html;
            row.append(avatar.firstElementChild);
            const body = document.createElement('div');
            const name = document.createElement('a');
            const author = document.createElement('strong');
            author.textContent = comment.username;
            name.href = new URL('../pages/profile.php?id=' + encodeURIComponent(comment.user_id), new URL(card.dataset.endpoint, location.origin)).href;
            name.append(author);
            const text = document.createElement('p');
            text.textContent = comment.content;
            const time = document.createElement('small');
            time.textContent = comment.time_label;
            body.append(name);
            if (comment.parent_username) {
                const context = document.createElement('small');
                context.textContent = ' replying to @' + comment.parent_username;
                body.append(context);
            }
            body.append(text, time);
            const reply = document.createElement('button');
            reply.type = 'button';
            reply.className = 'link comment-reply';
            reply.textContent = 'Reply';
            reply.addEventListener('click', function () {
                form.elements.parent_id.value = comment.id;
                replyContext.querySelector('span').textContent = 'Replying to @' + comment.username;
                replyContext.hidden = false;
                targetLabel.textContent = 'Reply to a comment';
                form.elements.content.focus();
            });
            body.append(reply);
            if (comment.can_delete) {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'link danger';
                remove.textContent = 'Delete';
                remove.addEventListener('click', async function () {
                    remove.disabled = true;
                    try {
                        const result = await request('delete_comment', { comment_id: comment.id });
                        resetReply();
                        await loadComments();
                        updateCount(result.comment_count);
                        showMessage('');
                    } catch (error) { showMessage(error.message); }
                    finally { remove.disabled = false; }
                });
                body.append(remove);
            }
            const replies = document.createElement('div');
            replies.className = 'thread-replies';
            body.append(replies);
            row.append(body);
            return row;
        }
        async function loadComments(before) {
            const data = await request('comments', before ? { before } : {});
            if (!before) items.replaceChildren();
            appendComments(data.items, Boolean(before));
            if (!items.children.length) {
                const empty = document.createElement('p');
                empty.className = 'muted';
                empty.textContent = 'Be the first to comment.';
                items.append(empty);
            }
            more.replaceChildren();
            if (data.next) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'link';
                button.textContent = 'Earlier comments';
                button.addEventListener('click', async function () {
                    button.disabled = true;
                    try { await loadComments(data.next); }
                    catch (error) { showMessage(error.message); button.disabled = false; }
                });
                more.append(button);
            }
            loaded = true;
        }
        commentToggle.addEventListener('click', async function () {
            panel.hidden = !panel.hidden;
            commentToggle.setAttribute('aria-expanded', String(!panel.hidden));
            if (!panel.hidden && !loaded) {
                commentToggle.disabled = true;
                try { await loadComments(); showMessage(''); }
                catch (error) { showMessage(error.message); }
                finally { commentToggle.disabled = false; }
            }
        });
        ['like', 'save'].forEach(function (action) {
            const form = card.querySelector(action === 'like' ? '.source-like-form' : '.source-save-form');
            const button = form.querySelector('button');
            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                button.disabled = true;
                try {
                    const data = await request(action);
                    button.classList.toggle(action === 'like' ? 'liked' : 'saved', data.active);
                    button.setAttribute('aria-pressed', String(data.active));
                    if (action === 'like') button.querySelector('span').textContent = data.likes || 'Like';
                    else {
                        button.setAttribute('aria-label', (data.active ? 'Unsave' : 'Save') + ' post');
                        showMessage(data.active ? 'Added to your saved collection.' : 'Removed from your saved collection.');
                    }
                    if (action === 'like') showMessage('');
                } catch (error) { showMessage(error.message); }
                finally { button.disabled = false; }
            });
        });
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const button = form.querySelector('button');
            button.disabled = true;
            try {
                const data = await request('comment', { content: form.elements.content.value, parent_id: form.elements.parent_id.value });
                const empty = items.querySelector(':scope > .muted');
                if (empty) empty.remove();
                appendComments([data.comment], false);
                resetReply();
                updateCount(data.comment_count);
                form.elements.content.value = '';
                showMessage('');
            } catch (error) { showMessage(error.message); }
            finally { button.disabled = false; }
        });
    });
});
