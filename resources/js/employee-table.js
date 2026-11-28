import { initializeResourceTable } from './resource-table.js';

initializeResourceTable({
    selector: '[data-employee-table]',
    resource: 'employee',
    nameField: 'name',
    requestData: (container) => ({ category: container.dataset.category }),
    columns: [
        { data: 'employee_code' },
        { data: 'name' },
        { data: 'department', orderable: false, searchable: false },
        { data: 'designation', orderable: false, searchable: false },
        { data: 'status', searchable: false },
    ],
});
