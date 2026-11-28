import { initializeResourceTable } from './resource-table.js';

initializeResourceTable({
    selector: '[data-course-table]',
    resource: 'course',
    nameField: 'course_name',
    columns: [
        { data: 'course_code' },
        { data: 'course_name' },
        { data: 'department', orderable: false, searchable: false },
        { data: 'course_type' },
        { data: 'status', searchable: false },
    ],
});
