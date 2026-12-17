result.textContent = visible
    ? `Showing ${visible} of ${rows.length}`
    : 'No records match these filters.';
document.querySelectorAll('.admin-panels details').forEach((panel) => {
    const controls = panel.querySelector('[data-admin-controls]');
    const search = panel.querySelector('[data-admin-search]');
    const status = panel.querySelector('[data-admin-status]');
    const result = panel.querySelector('[data-admin-result]');
    const rows = [...panel.querySelectorAll('[data-admin-row]')];

    controls.hidden = false;

    function filterRows() {
        const query = search.value.trim().toLowerCase();
        let visible = 0;

        for (const row of rows) {
            const text = row.querySelector('[data-admin-text]').textContent.toLowerCase();
            const matchesStatus = !status.value || row.dataset.adminRow === status.value;

            row.hidden = !(text.includes(query) && matchesStatus);

            if (!row.hidden) visible++;
        }

        result.textContent = visible
            ? \`Showing \${visible} of \${rows.length}\`
            : 'No records match these filters.';
    }

    search.addEventListener('input', filterRows);
    status.addEventListener('change', filterRows);
    filterRows();
});

document.querySelectorAll('[data-admin-jump]').forEach((link) => {
    link.addEventListener('click', () => {
        const panel = document.getElementById(link.hash.slice(1));
        if (panel instanceof HTMLDetailsElement) panel.open = true;
    });
});