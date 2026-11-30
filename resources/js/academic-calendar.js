import calendarjs from '@calendarjs/ce';
import '@calendarjs/ce/dist/style.css';
import '../css/academic-calendar.css';

function offsetDate(date, days) {
    const value = new Date(`${date}T12:00:00Z`);
    value.setUTCDate(value.getUTCDate() + days);
    return value.toISOString().slice(0, 10);
}

export function mountAcademicCalendar(widget) {
    const componentId = widget.closest('[wire\\:id]').getAttribute('wire:id');
    const wire = () => window.Livewire.find(componentId);
    const status = widget.querySelector('[data-calendar-status]');
    const mini = widget.querySelector('[data-calendar-grid]');
    const board = widget.querySelector('[data-calendar-schedule]');
    const allDay = widget.querySelector('[data-calendar-all-day]');
    let date = widget.dataset.date;
    const holidayMode = widget.dataset.calendarMode === 'holidays';
    let view = 'week';
    let request = 0;
    let busy = false;
    let syncing = false;

    async function action(method, ...args) {
        try {
            return await wire().call(method, ...args);
        } catch (error) {
            status.textContent = 'The calendar action could not be completed. Please try again.';
            status.hidden = false;
            console.error('Academic calendar action failed.', error);
            throw error;
        }
    }

    function dates() {
        if (view === 'day') return [date];
        const weekday = new Date(`${date}T12:00:00Z`).getUTCDay();
        const sunday = offsetDate(date, -weekday);
        return Array.from({ length: view === 'week' ? 7 : 5 }, (_, index) =>
            offsetDate(sunday, index + (view === 'week' ? 0 : 1)));
    }

    function controls(record, source) {
        const toolbar = document.createElement('div');
        toolbar.className = 'calendar-event-actions';
        for (const [label, method] of [['Edit', 'edit'], ['Delete', 'delete']]) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.setAttribute('aria-label', `${label} ${record.title}`);
            button.addEventListener('mousedown', event => event.stopPropagation());
            button.addEventListener('click', async event => {
                event.stopPropagation();
                if (method === 'delete' && !window.confirm(`Delete "${record.title}"? This cannot be undone.`)) return;
                button.disabled = true;
                try {
                    await action(method, record.id);
                    if (method === 'delete') await load();
                } catch {
                    // action() reports the failure in the calendar status.
                } finally {
                    button.disabled = false;
                }
            });
            toolbar.append(button);
        }
        if (source) toolbar.dataset.source = source;
        return toolbar;
    }

    async function move(record, source, target, start = null, end = null) {
        if (busy) return;
        busy = true;
        try {
            await action('moveCalendarEvent', record.id, source, target, start, end);
            await load();
        } catch {
            // Keep the last confirmed calendar data; action() reports the failure.
            schedule.render();
        } finally {
            busy = false;
        }
    }

    const schedule = calendarjs.Schedule(board, {
        type: view, value: date, grid: 30, snap: 30, overlap: true, data: [],
        onbeforecreate(_, events) {
            const event = events[0];
            const times = holidayMode ? [] : [event.start, event.end];
            action('createCalendarEvent', event.date, ...times).catch(() => {});
            return false;
        },
        ondblclick(_, event) {
            action('edit', event.recordId).catch(() => {});
        },
        onbeforechangeevent(_, state) {
            if (state?.event?.multiDay && state.action === 's-resize') return false;
        },
        onbeforechange(_, state) {
            if (state.action === 'deleteEvents') return false;
            if (state.action !== 'updateEvent') return;
            const event = state.record;
            const changes = state.newValue;
            move({ id: event.recordId }, event.date, changes.date ?? event.date,
                event.multiDay ? null : (changes.start ?? event.start),
                event.multiDay ? null : (changes.end ?? event.end));
            return false;
        },
    });

    const picker = calendarjs.Calendar(mini, {
        type: 'inline', footer: false, wheel: false, value: date,
        onchange(_, selected) {
            if (syncing) return;
            date = selected;
            schedule.value = date;
            load();
        },
    });
    const [previous, next] = mini.querySelectorAll('.lm-calendar-navigation button');
    previous.setAttribute('aria-label', 'Previous month');
    next.setAttribute('aria-label', 'Next month');

    async function load() {
        const current = ++request;
        const visibleDates = dates();
        status.textContent = 'Loading events...';
        status.hidden = false;
        try {
            const records = await wire().call('calendarEvents', date, view);
            if (current !== request || !widget.isConnected) return;
            const timed = [];
            allDay.replaceChildren();
            allDay.style.setProperty('--calendar-days', visibleDates.length);
            const label = document.createElement('span');
            label.textContent = holidayMode ? 'Holidays' : 'All day';
            label.className = 'calendar-all-day-label';
            allDay.append(label);
            for (const day of visibleDates) {
                const column = document.createElement('div');
                column.className = 'calendar-all-day-column';
                column.setAttribute('aria-label', `${holidayMode ? 'Holidays' : 'All-day events'} for ${day}`);
                if (holidayMode) {
                    column.title = `Add a holiday on ${day}`;
                    column.addEventListener('click', event => {
                        if (event.target === column) action('createCalendarEvent', day).catch(() => {});
                    });
                }
                column.addEventListener('dragover', event => event.preventDefault());
                column.addEventListener('drop', event => {
                    event.preventDefault();
                    const [id, source] = event.dataTransfer.getData('text/plain').split('|');
                    const record = records.find(item => item.id === Number(id));
                    if (record && visibleDates.includes(source)) move(record, source, day);
                });
                for (const record of records.filter(item => item.starts_on <= day && item.ends_on >= day)) {
                    if (record.starts_time === null) {
                        const entry = document.createElement('div');
                        entry.className = 'calendar-all-day-event';
                        entry.tabIndex = 0;
                        entry.draggable = true;
                        const title = document.createElement('span');
                        title.textContent = record.title;
                        entry.append(title);
                        entry.title = `${record.title} (${record.category === 'holiday' ? 'Holiday' : 'All day'})`;
                        entry.append(controls(record, day));
                        entry.addEventListener('dragstart', event => event.dataTransfer.setData('text/plain', `${record.id}|${day}`));
                        column.append(entry);
                    } else {
                        if (day === record.ends_on && record.ends_time === '00:00' && record.starts_on !== record.ends_on) continue;
                        timed.push({
                            guid: `academic-${record.id}-${day}`, recordId: record.id,
                            title: record.title, date: day, color: '#e5e7eb',
                            start: day === record.starts_on ? record.starts_time : '00:00',
                            end: day === record.ends_on ? record.ends_time : '24:00',
                            multiDay: record.starts_on !== record.ends_on,
                        });
                    }
                }
                allDay.append(column);
            }
            schedule.setData(timed);
            for (const event of timed) {
                const element = schedule.getEvent(event.guid);
                if (!element) continue;
                element.tabIndex = 0;
                element.setAttribute('aria-label', `${event.title}, ${event.date}, ${event.start} to ${event.end}`);
                element.querySelectorAll('.calendar-event-actions').forEach(toolbar => toolbar.remove());
                element.append(controls({ id: event.recordId, title: event.title }));
            }
            widget.querySelector('[data-calendar-period]').textContent = visibleDates.length === 1
                ? visibleDates[0] : `${visibleDates[0]} to ${visibleDates.at(-1)}`;
            status.hidden = true;
        } catch (error) {
            if (current !== request || !widget.isConnected) return;
            status.textContent = 'Calendar events could not be loaded. Please reload or try another date.';
            status.hidden = false;
            console.error('Academic calendar loading failed.', error);
        }
    }

    function navigate(direction) {
        date = offsetDate(date, direction * (view === 'day' ? 1 : 7));
        sync();
    }

    function sync() {
        schedule.value = date;
        syncing = true;
        picker.setValue(date);
        syncing = false;
        load();
    }

    widget.querySelector('[data-calendar-create]').addEventListener('click', () =>
        action('createCalendarEvent', date).catch(() => {}));
    widget.querySelector('[data-calendar-prev]').addEventListener('click', () => navigate(-1));
    widget.querySelector('[data-calendar-next]').addEventListener('click', () => navigate(1));
    widget.querySelector('[data-calendar-today]').addEventListener('click', () => {
        const today = new Date();
        date = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
        sync();
    });
    widget.querySelectorAll('[data-calendar-view]').forEach(button => button.addEventListener('click', () => {
        view = button.dataset.calendarView;
        schedule.type = view;
        widget.querySelectorAll('[data-calendar-view]').forEach(item =>
            item.setAttribute('aria-pressed', String(item === button)));
        load();
    }));
    window.addEventListener('academic-calendar-refresh', () => {
        if (widget.isConnected) load();
    });
    load();
}
