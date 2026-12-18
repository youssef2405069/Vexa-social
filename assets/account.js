document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input) return;
    const originalLabel = button.getAttribute('aria-label');
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? originalLabel.replace(/^Show/, 'Hide') : originalLabel);
    });
});

const accountForm = document.querySelector('[data-account-form]');

if (accountForm) {
    const password = accountForm.querySelector('[name="password"]');
    const confirmation = accountForm.querySelector('[name="confirm_password"]');
    const message = document.getElementById('confirm-message');
    const submit = accountForm.querySelector('button[type="submit"]');
    const label = submit.textContent.trim();
    let submitting = false;

    function checkConfirmation() {
        if (!confirmation) return true;
        const mismatch = confirmation.value !== '' && confirmation.value !== password.value;
        const error = mismatch ? 'Passwords do not match.' : '';
        confirmation.setCustomValidity(error);
        confirmation.setAttribute('aria-invalid', String(mismatch));
        message.textContent = error;
        return !mismatch;
    }

    if (confirmation) {
        password.addEventListener('input', checkConfirmation);
        confirmation.addEventListener('input', checkConfirmation);
    }

    accountForm.addEventListener('submit', (event) => {
        if (submitting || !checkConfirmation()) {
            event.preventDefault();
            if (!submitting) confirmation.reportValidity();
            return;
        }

        submitting = true;
        submit.disabled = true;
        submit.textContent = submit.dataset.busy;
        accountForm.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        submit.textContent = label;
        accountForm.removeAttribute('aria-busy');
        checkConfirmation();
    });
}
