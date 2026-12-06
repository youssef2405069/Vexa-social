document.addEventListener('DOMContentLoaded', function () {
    const account = document.querySelector('.social-account.fb-profile-wrap');
    if (!account) return;
    document.addEventListener('click', function (event) {
        if (account.open && !account.contains(event.target)) account.open = false;
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && account.open) {
            account.open = false;
            account.querySelector('summary').focus();
        }
    });
});
