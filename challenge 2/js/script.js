document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('vehicle-search');
    const rows = document.querySelectorAll('.inventory-row');
    const noResults = document.getElementById('no-search-results');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const searchText = searchInput.value.trim().toLowerCase();
            let visibleRows = 0;

            rows.forEach(function (row) {
                const matches = row.textContent.toLowerCase().includes(searchText);
                row.hidden = !matches;
                if (matches) visibleRows++;
            });

            if (noResults) noResults.hidden = visibleRows !== 0;
        });
    }

    const statusFilter = document.getElementById('status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', function () {
            window.location.href = statusFilter.value;
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
