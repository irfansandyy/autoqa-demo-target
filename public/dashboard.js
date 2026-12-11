const queue = document.querySelector('#task-queue');

if (queue) {
    const table = queue.querySelector('#task-rows');
    const rows = table ? Array.from(table.rows) : [];
    const search = queue.querySelector('#task-search');
    const filter = queue.querySelector('#task-filter');
    const noTasks = queue.querySelector('#no-tasks');
    const completedCount = queue.querySelector('#completed-count');
    const progressBar = queue.querySelector('#task-progress');
    const sortButton = queue.querySelector('#sort-tasks');
    const storageKey = `onboarding-task-status:${queue.dataset.userId ?? ''}`;

    let savedStatuses = {};
    try {
        savedStatuses = JSON.parse(sessionStorage.getItem(storageKey) ?? '{}') || {};
    } catch {
        savedStatuses = {};
    }

    function applyFilters() {
        const query = (search?.value ?? '').trim().toLowerCase();
        const selectedStatus = filter?.value ?? 'all';

        for (const row of rows) {
            const title = (row.cells[0]?.textContent ?? '').toLowerCase();
            const matchesSearch = query === '' || title.includes(query);
            const matchesStatus = selectedStatus === 'all' || row.dataset.status === selectedStatus;
            row.hidden = !matchesSearch || !matchesStatus;
        }

        if (noTasks) {
            noTasks.hidden = rows.some((row) => !row.hidden);
        }
    }

    function setStatus(row, status) {
        const complete = status === 'complete';
        row.dataset.status = complete ? 'complete' : 'open';
        const statusLabel = row.querySelector('[data-status-label]');
        if (statusLabel) {
            statusLabel.textContent = complete ? 'Complete' : 'Open';
        }
        const actionButton = row.querySelector('button');
        if (actionButton) {
            actionButton.textContent = complete ? 'Reopen' : 'Mark complete';
        }
    }

    function updateProgress() {
        const completed = rows.filter((row) => row.dataset.status === 'complete').length;
        if (completedCount) {
            completedCount.textContent = String(completed);
        }
        if (progressBar) {
            progressBar.value = completed;
        }
    }

    function parseDueDate(value) {
        const trimmed = value.trim();
        const slashMatch = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(trimmed);
        if (slashMatch) {
            const [, month, day, year] = slashMatch;
            return Date.UTC(Number(year), Number(month) - 1, Number(day));
        }

        const parsed = Date.parse(trimmed);
        return Number.isNaN(parsed) ? Number.MAX_SAFE_INTEGER : parsed;
    }

    for (const row of rows) {
        const id = row.dataset.task;
        setStatus(row, savedStatuses[id] ?? row.dataset.status);

        const actionButton = row.querySelector('button');
        if (actionButton) {
            actionButton.addEventListener('click', () => {
                const status = row.dataset.status === 'complete' ? 'open' : 'complete';
                setStatus(row, status);
                if (id) {
                    savedStatuses[id] = status;
                    try {
                        sessionStorage.setItem(storageKey, JSON.stringify(savedStatuses));
                    } catch {
                        // Ignore storage errors in restricted browser contexts.
                    }
                }
                updateProgress();
                applyFilters();
            });
        }
    }

    updateProgress();
    search?.addEventListener('input', applyFilters);
    filter?.addEventListener('change', applyFilters);
    applyFilters();

    sortButton?.addEventListener('click', () => {
        if (!table) {
            return;
        }

        const sorted = [...rows].sort((left, right) => {
            const leftDate = parseDueDate(left.querySelector('[data-due-date]')?.textContent ?? '');
            const rightDate = parseDueDate(right.querySelector('[data-due-date]')?.textContent ?? '');
            return leftDate - rightDate;
        });
        table.append(...sorted);
    });
}
