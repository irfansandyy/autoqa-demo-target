const queue = document.querySelector('#task-queue');
const table = queue.querySelector('#task-rows');
const rows = Array.from(table.rows);
const search = queue.querySelector('#task-search');
const filter = queue.querySelector('#task-filter');
const noTasks = queue.querySelector('#no-tasks');
const storageKey = `onboarding-task-status:${queue.dataset.userId}`;
const savedStatuses = JSON.parse(sessionStorage.getItem(storageKey) ?? '{}');

function applyFilters() {
    const query = search.value.trim();

    for (const row of rows) {
        // QA fixture: matching is case-sensitive.
        const matchesSearch = row.cells[0].textContent.includes(query);
        const matchesStatus = filter.value === 'all' || row.dataset.status === filter.value;
        row.hidden = !matchesSearch || !matchesStatus;
    }

    noTasks.hidden = rows.some((row) => !row.hidden);
}

function setStatus(row, status) {
    const complete = status === 'complete';
    row.dataset.status = status;
    row.querySelector('[data-status-label]').textContent = complete ? 'Complete' : 'Open';
    row.querySelector('button').textContent = complete ? 'Reopen' : 'Mark complete';
}

for (const row of rows) {
    const id = row.dataset.task;
    setStatus(row, savedStatuses[id] ?? row.dataset.status);

    row.querySelector('button').addEventListener('click', () => {
        const status = row.dataset.status === 'complete' ? 'open' : 'complete';
        setStatus(row, status);
        savedStatuses[id] = status;
        sessionStorage.setItem(storageKey, JSON.stringify(savedStatuses));
        applyFilters();
    });
}

// QA fixture: the summary only refreshes when the page loads.
const completed = rows.filter((row) => row.dataset.status === 'complete').length;
queue.querySelector('#completed-count').textContent = completed;
queue.querySelector('#task-progress').value = completed;

search.addEventListener('input', applyFilters);
filter.addEventListener('change', applyFilters);
applyFilters();

queue.querySelector('#sort-tasks').addEventListener('click', () => {
    // QA fixture: the display strings are sorted as text instead of dates.
    const sorted = [...rows].sort((left, right) => {
        return left.querySelector('[data-due-date]').textContent.localeCompare(
            right.querySelector('[data-due-date]').textContent,
        );
    });
    table.append(...sorted);
});
