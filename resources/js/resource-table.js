import DataTable from 'datatables.net-dt';
import 'datatables.net-dt/css';

export function initializeResourceTable({
    selector, resource, columns, nameField, requestData = () => ({}),
    renderActions, actionArguments = (button) => [Number(button.dataset.id)],
    options = {}, keepPageOnRefresh = false,
}) {
    const container = document.querySelector(selector);
    const tableElement = container.querySelector('table');
    const error = container.querySelector('[data-table-error]');
    const componentId = container.closest('[wire\\:id]').getAttribute('wire:id');
    let bin = false;
    let table;

    DataTable.ext.errMode = 'none';
    tableElement.addEventListener('dt-error', () => {
        error.textContent = `Could not load ${resource}s. Please refresh the page and try again.`;
        error.hidden = false;
    });

    function start() {
        if (table) return;
        table = new DataTable(tableElement, {
            serverSide: true,
            processing: true,
            searchDelay: 400,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[1, 'asc']],
            ...options,
            ajax: {
                url: container.dataset.url,
                data: (data) => Object.assign(data, requestData(container), { bin: bin ? 1 : 0 }),
            },
            columns: [
                ...columns.map((column) => ({ ...column, render: column.render ?? DataTable.render.text() })),
                {
                    data: null, orderable: false, searchable: false,
                    render: (data, type, row) => {
                        if (type !== 'display') return '';
                        if (renderActions) return renderActions(row, container);
                        const actions = document.createElement('div');
                        actions.className = 'flex flex-wrap gap-3';
                        const buttons = bin
                            ? [['restore', 'Restore'], ['permanentlyDelete', 'Delete permanently']]
                            : [['edit', 'Edit'], ['moveToBin', 'Move to bin']];
                        buttons.forEach(([action, label]) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'cursor-pointer underline underline-offset-4 hover:text-gray-600';
                            button.dataset.action = action;
                            button.dataset.id = row.id;
                            button.setAttribute('aria-label', `${label} ${row[nameField]}`);
                            button.textContent = label;
                            actions.append(button);
                        });
                        return actions;
                    },
                },
            ],
        });
        container.querySelector('.dt-search input')?.setAttribute('maxlength', '100');
        tableElement.addEventListener('click', async (event) => {
            const button = event.target.closest('button[data-action]');
            if (!button) return;
            const messages = {
                moveToBin: `Move this ${resource} to the bin?`,
                permanentlyDelete: `Permanently delete this ${resource} and its attachments? This cannot be undone.`,
            };
            if (messages[button.dataset.action] && !window.confirm(messages[button.dataset.action])) return;
            button.disabled = true;
            try {
                await window.Livewire.find(componentId).call(button.dataset.action, ...actionArguments(button));
            } catch (exception) {
                error.textContent = 'The action could not be completed. Please try again.';
                error.hidden = false;
                console.error(exception);
            } finally {
                button.disabled = false;
            }
        });
        window.addEventListener(`${resource}-table-refresh`, (event) => {
            bin = event.detail.bin;
            error.hidden = true;
            table.ajax.reload(null, !keepPageOnRefresh);
        });
        container.dispatchEvent(new CustomEvent('resource-table-ready'));
    }

    document.addEventListener('livewire:initialized', start, { once: true });
    if (window.Livewire?.find(componentId)) start();
}
