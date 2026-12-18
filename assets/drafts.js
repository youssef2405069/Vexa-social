const draftForm = document.querySelector('[data-post-draft]');
const published = document.querySelector('[data-published-draft]');

if (published) {
    try {
        localStorage.removeItem('vexa:post:' + published.dataset.publishedDraft);
    } catch {
        // The browser may disable local storage.
    }
}

if (draftForm) {
    const key = 'vexa:post:' + draftForm.dataset.postDraft;
    const fields = [...draftForm.querySelectorAll('input[name="title"], textarea[name="content"], input[name="link"], input[name^="values["], select[name="visibility"]')];
    const clear = document.querySelector('#clear-draft');
    const status = document.querySelector('#draft-status');

    try {
        const draft = JSON.parse(localStorage.getItem(key) || '{}');
        if (!document.querySelector('[role="alert"]') && Object.keys(draft).length) {
            for (const field of fields) {
                if (Object.hasOwn(draft, field.name)) field.value = draft[field.name];
            }
            status.textContent = 'Draft restored on this device.';
            clear.hidden = false;
        }
    } catch {
        // Leave the form usable if the browser rejects storage.
    }

    draftForm.addEventListener('input', () => {
        const values = Object.fromEntries(fields.map(field => [field.name, field.value]));
        try {
            localStorage.setItem(key, JSON.stringify(values));
            status.textContent = 'Draft saved on this device.';
            clear.hidden = false;
        } catch {
            status.textContent = 'Your browser could not save this draft.';
        }
    });

    clear.addEventListener('click', () => {
        try {
            localStorage.removeItem(key);
            for (const field of fields) field.value = field.tagName === 'SELECT' ? field.options[0].value : '';
            status.textContent = 'Draft cleared.';
            clear.hidden = true;
        } catch {
            status.textContent = 'Your browser could not clear this draft.';
        }
    });
}
