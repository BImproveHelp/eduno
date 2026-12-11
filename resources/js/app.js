if (document.querySelector('[data-course-table]')) {
    import('./course-table.js');
}

if (document.querySelector('[data-employee-table]')) {
    import('./employee-table.js');
}

if (document.querySelector('[data-user-table]')) {
    import('./superadmin-users-table.js').catch((error) => {
        const message = document.querySelector('[data-user-table] [data-table-error]');
        message.textContent = 'The users table could not load. Reload the page to try again.';
        message.hidden = false;
        console.error('Unable to load the superadmin users table.', error);
    });
}

if (document.querySelector('[data-registration-chart]')) {
    import('./superadmin-registrations-chart.js').catch((error) => {
        const message = document.querySelector('[data-chart-error]');
        message.textContent = 'The registration chart could not load. Reload the page to try again.';
        message.hidden = false;
        console.error('Unable to load the registration chart.', error);
    });
}

if (document.querySelector('[data-landing-beam]')) {
    import('./landing-beam.js').catch((error) => {
        console.error('Unable to load the landing page border effects.', error);
    });
}

if (document.querySelector('[data-latest-commit], [data-copy-command]')) {
    import('./public-interactions.js').catch((error) => {
        const commitLabel = document.querySelector('[data-commit-label]');
        if (commitLabel) commitLabel.textContent = 'Update unavailable';
        console.error('Unable to load the public page interactions.', error);
    });
}

document.querySelectorAll('[data-mobile-menu]').forEach((menu) => {
    menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => menu.open = false));
    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });
});

const academicCalendar = document.querySelector('[data-academic-calendar]');

if (academicCalendar) {
    import('./academic-calendar.js')
        .then(({ mountAcademicCalendar }) => mountAcademicCalendar(academicCalendar))
        .catch((error) => {
            academicCalendar.querySelector('[data-calendar-status]').textContent =
                'The calendar could not load. Reload the page to try again.';
            console.error('Unable to load the academic calendar.', error);
        });
}

if (document.querySelector('[data-filepond], [data-courses], [data-employees], [data-admissions], [data-hostel]')) {
    import('./file-inputs.js');
}

document.querySelectorAll('[data-inline-validation]').forEach((form) => {
    const fields = [...form.querySelectorAll('input[required], [data-validation-field]')];

    const validateField = (field) => {
        const error = document.getElementById(`${field.id}-error`);
        const label = field.labels[0].textContent.replace('*', '').trim().toLowerCase();
        const requiredIf = field.dataset.requiredIf && form.elements.namedItem(field.dataset.requiredIf);
        const match = field.dataset.match && form.elements.namedItem(field.dataset.match);
        let message = '';

        if (requiredIf) {
            field.required = Boolean(requiredIf.value);
        }

        if (field.validity.valueMissing || (field.required && field.type !== 'password' && !field.value.trim())) {
            message = `Please enter ${label}.`;
        } else if (field.validity.typeMismatch) {
            message = `Please enter a valid ${field.type === 'email' ? 'email address' : 'URL'}.`;
        } else if (!field.validity.valid) {
            message = field.validationMessage;
        } else if (match?.value && field.value !== match.value) {
            message = 'The password confirmation does not match.';
        }

        if (message) {
            field.setAttribute('aria-invalid', 'true');
        } else {
            field.removeAttribute('aria-invalid');
        }
        error.textContent = message;
        error.hidden = !message;

        return !message;
    };

    form.noValidate = true;
    form.addEventListener('submit', (event) => {
        const results = fields.map(validateField);
        const firstInvalid = results.indexOf(false);

        if (firstInvalid !== -1) {
            event.preventDefault();
            fields[firstInvalid].focus();
        }
    });

    fields.forEach((field) => {
        field.addEventListener('input', () => {
            if (field.hasAttribute('aria-invalid')) {
                validateField(field);
            }
            fields.filter((dependent) => dependent.dataset.requiredIf === field.name || dependent.dataset.match === field.name)
                .filter((dependent) => dependent.hasAttribute('aria-invalid'))
                .forEach(validateField);
        });
    });
});

const dashboard = document.querySelector('[data-dashboard]');

if (dashboard) {
    const greetingElement = dashboard.querySelector('[data-dashboard-greeting]');

    if (greetingElement) {
        const hour = new Date().getHours();
        let greeting = 'Good night \u{1F319}';

        if (hour >= 5 && hour < 12) {
            greeting = 'Good morning \u{2600}\u{FE0F}';
        } else if (hour >= 12 && hour < 17) {
            greeting = 'Good afternoon \u{1F324}\u{FE0F}';
        } else if (hour >= 17 && hour < 21) {
            greeting = 'Good evening \u{1F307}';
        }

        greetingElement.textContent = greeting;
    }

    const navigationToggle = dashboard.querySelector('[data-nav-toggle]');
    const railTooltip = dashboard.querySelector('[data-rail-tooltip]');

    if (railTooltip) {
        const tooltipLabel = railTooltip.querySelector('[data-rail-tooltip-label]');
        const hideTooltip = () => railTooltip.hidden = true;
        const showTooltip = (event) => {
            const trigger = event.target.closest('[data-tooltip]');
            if (!trigger) return hideTooltip();
            if (trigger.contains(event.relatedTarget)) return;
            const rect = trigger.getBoundingClientRect();
            tooltipLabel.textContent = trigger.dataset.tooltip;
            railTooltip.style.left = `${rect.right + 10}px`;
            railTooltip.style.top = `${rect.top + rect.height / 2}px`;
            railTooltip.hidden = false;
        };
        const rail = railTooltip.closest('nav');

        rail.addEventListener('mouseover', showTooltip);
        rail.addEventListener('focusin', (event) => {
            if (event.target.matches(':focus-visible')) showTooltip(event);
        });
        rail.addEventListener('mouseleave', hideTooltip);
        rail.addEventListener('focusout', hideTooltip);
        rail.addEventListener('click', hideTooltip);
        rail.addEventListener('scroll', hideTooltip, true);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') hideTooltip();
        });
    }
    const navigationOverlay = dashboard.querySelector('[data-nav-overlay]');
    const profileMenu = dashboard.querySelector('[data-profile-menu]');
    const quickSearch = dashboard.querySelector('[data-quick-search]');
    const quickSearchInput = quickSearch.querySelector('[data-quick-search-input]');
    const quickSearchResults = quickSearch.querySelector('[data-quick-search-results]');
    const quickSearchStatus = quickSearch.querySelector('[data-quick-search-status]');
    const quickSearchItems = [...quickSearch.querySelectorAll('[data-quick-search-item]')];

    const updateQuickSearch = () => {
        const terms = quickSearchInput.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        let count = 0;

        quickSearchItems.forEach((item) => {
            const text = item.dataset.searchText.toLowerCase();
            item.hidden = !terms.length || !terms.every((term) => text.includes(term));
            if (!item.hidden) count++;
        });

        quickSearchResults.hidden = !terms.length;
        quickSearchStatus.textContent = count ? `${count} ${count === 1 ? 'result' : 'results'}` : 'No matching menus.';
    };

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            quickSearchInput.focus();
            quickSearchInput.select();
            updateQuickSearch();
        }
    });

    quickSearchInput.addEventListener('input', updateQuickSearch);
    quickSearchInput.addEventListener('focus', updateQuickSearch);
    quickSearchInput.addEventListener('keydown', (event) => {
        const firstLink = quickSearch.querySelector('[data-quick-search-item]:not([hidden]) a');
        if (event.key === 'ArrowDown' && firstLink && !quickSearchResults.hidden) {
            event.preventDefault();
            firstLink.focus();
        } else if (event.key === 'Enter' && firstLink && !quickSearchResults.hidden) {
            event.preventDefault();
            firstLink.click();
        }
    });
    quickSearch.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !quickSearchResults.hidden) {
            event.preventDefault();
            quickSearchInput.focus();
            quickSearchResults.hidden = true;
        }
    });
    quickSearch.addEventListener('focusout', (event) => {
        if (!quickSearch.contains(event.relatedTarget)) quickSearchResults.hidden = true;
    });

    document.addEventListener('click', (event) => {
        if (!quickSearch.contains(event.target)) quickSearchResults.hidden = true;
        if (!profileMenu.contains(event.target)) {
            profileMenu.open = false;
        }
    });

    profileMenu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && profileMenu.open) {
            profileMenu.open = false;
            profileMenu.querySelector('summary').focus();
        }
    });

    const setNavigationOpen = (open) => {
        dashboard.classList.toggle('navigation-open', open);
        navigationToggle.setAttribute('aria-expanded', String(open));
        navigationOverlay.hidden = !open;
    };

    navigationToggle.addEventListener('click', () => {
        setNavigationOpen(!dashboard.classList.contains('navigation-open'));
    });

    navigationOverlay.addEventListener('click', () => setNavigationOpen(false));

    dashboard.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dashboard.classList.contains('navigation-open')) {
            setNavigationOpen(false);
            navigationToggle.focus();
        }
    });

    dashboard.querySelectorAll('[data-nav-group]').forEach((button) => {
        button.addEventListener('click', () => {
            const group = button.dataset.navGroup;

            dashboard.querySelectorAll('[data-nav-group]').forEach((item) => {
                const active = item === button;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', String(active));
                dashboard.querySelector(`#nav-${item.dataset.navGroup}`).hidden = !active;
            });

            dashboard.querySelector('[data-nav-title]').textContent = button.getAttribute('aria-label');

            if (matchMedia('(max-width: 767px)').matches) {
                setNavigationOpen(true);
                const panel = dashboard.querySelector(`#nav-${group}`);
                const focusTarget = panel.querySelector('a, summary') ?? panel;
                focusTarget.focus();
            }
        });
    });

    const navigationLinks = dashboard.querySelectorAll('#dashboard-navigation a[href^="#"]');

    navigationLinks.forEach((link) => {
        link.addEventListener('click', () => {
            navigationLinks.forEach((item) => {
                item.classList.remove('is-active');
                item.removeAttribute('aria-current');
            });
            link.classList.add('is-active');
            link.setAttribute('aria-current', 'location');
            setNavigationOpen(false);

            const target = dashboard.querySelector(link.getAttribute('href'));
            if (target) {
                target.setAttribute('tabindex', '-1');
                target.focus({ preventScroll: true });
            }
        });
    });

    const moduleCards = [...dashboard.querySelectorAll('[data-module-card]')];
    const moduleSearch = dashboard.querySelector('[data-module-search]');

    moduleSearch?.addEventListener('input', (event) => {
        const query = event.target.value.trim().toLowerCase();

        moduleCards.forEach((card) => {
            card.hidden = !card.dataset.moduleTitle.includes(query);
        });

        dashboard.querySelector('[data-module-empty]').hidden = moduleCards.some((card) => !card.hidden);
    });
}