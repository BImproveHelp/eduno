import { initializeResourceTable } from './resource-table.js';

const container = document.querySelector('[data-user-table]');

container.addEventListener('resource-table-ready', () => {
    const search = container.querySelector('.dt-search');
    search.querySelector('label').classList.add('sr-only');
    search.append(container.querySelector('[data-table-search-icon]').content.cloneNode(true));
}, { once: true });

initializeResourceTable({
    selector: '[data-user-table]',
    resource: 'user',
    nameField: 'name',
    keepPageOnRefresh: true,
    options: {
        order: [[3, 'desc']],
        search: { search: container.dataset.search },
        language: {
            search: 'Search users:',
            searchPlaceholder: 'Name, email, phone or status',
            emptyTable: 'No registered users found.',
            zeroRecords: 'No matching users found.',
        },
    },
    columns: [
        { data: 'name' },
        { data: 'email' },
        { data: 'phone', defaultContent: '-' },
        { data: 'created_at', defaultContent: '-' },
        {
            data: 'status',
            render: (status, type) => {
                if (type !== 'display') return status;
                const badge = document.createElement('span');
                const colors = status === 'active' ? 'bg-green-50 text-green-700'
                    : status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600';
                badge.className = `inline-flex rounded px-2 py-0.5 text-xs font-medium ${colors}`;
                badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                return badge;
            },
        },
    ],
    renderActions: (row, root) => {
        const active = row.status === 'active';
        const button = root.querySelector('[data-user-access-toggle]').content.firstElementChild.cloneNode(true);
        button.dataset.action = 'setActive';
        button.dataset.id = row.id;
        button.dataset.active = active ? '0' : '1';
        button.setAttribute('aria-checked', String(active));
        button.setAttribute('aria-label', `Account access for ${row.name} (${row.email})`);
        button.title = `${active ? 'Deactivate' : 'Activate'} ${row.name}`;
        button.classList.add(active ? 'bg-gray-900' : 'bg-gray-300', active ? 'hover:bg-gray-700' : 'hover:bg-gray-400');
        button.querySelector('[data-switch-thumb]').classList.add(active ? 'translate-x-6' : 'translate-x-1');
        return button;
    },
    actionArguments: (button) => [Number(button.dataset.id), button.dataset.active === '1'],
});
