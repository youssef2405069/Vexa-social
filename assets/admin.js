document.querySelectorAll('.admin-panels details').forEach((panel) => {
    const controls = panel.querySelector('[data-admin-controls]');
    const search = panel.querySelector('[data-admin-search]');
    const status = panel.querySelector('[data-admin-status]');
    const result = panel.querySelector('[data-admin-result]');
    const rows = [...panel.querySelectorAll('[data-admin-row]')];

    if (!controls || !search || !status || !result) return;
    controls.hidden = false;

    function filterRows() {
        const query = search.value.trim().toLowerCase();
        let visible = 0;

        for (const row of rows) {
            const rowText = row.querySelector('[data-admin-text]').textContent;
            const matchesQuery = rowText.toLowerCase().includes(query);
            const matchesStatus = !status.value || row.dataset.adminRow === status.value;

            row.hidden = !(matchesQuery && matchesStatus);

            if (!row.hidden) {
                visible++;
            }
        }

        if (rows.length === 0) {
            result.textContent = 'Nothing to review here yet.';
        } else if (visible === 0) {
            result.textContent = 'No records match these filters.';
        } else {
            result.textContent = 'Showing ' + visible + ' of ' + rows.length;
        }
    }

    search.addEventListener('input', filterRows);
    status.addEventListener('change', filterRows);
    filterRows();
});

function openAdminSection(hash) {
    const panel = document.getElementById(hash.slice(1));

    if (panel instanceof HTMLDetailsElement) {
        panel.open = true;
    }
}

document.querySelectorAll('[data-admin-jump]').forEach((link) => {
    link.addEventListener('click', () => openAdminSection(link.hash));
});

window.addEventListener('hashchange', () => openAdminSection(location.hash));
openAdminSection(location.hash);