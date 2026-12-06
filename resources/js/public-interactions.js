import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { MetalFx } from 'metal-fx';
import { TextMorph } from 'torph';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const chip = document.querySelector('[data-latest-commit]');

if (chip) {
    const label = chip.querySelector('[data-commit-label]');
    const root = createRoot(label);
    let text = 'Loading update...';

    const renderChip = () => {
        const content = createElement('span', {
            className: 'block truncate rounded-full bg-white px-2.5 py-1 text-[11px] leading-5 text-gray-900',
        }, text);
        root.render(reducedMotion.matches ? content : createElement(
            MetalFx,
            {
                preset: 'chromatic',
                theme: 'dark',
                strength: 0.7,
                style: { width: '100%', background: '#ffffff' },
            },
            content,
        ));
    };

    label.className = '';
    reducedMotion.addEventListener('change', renderChip);
    renderChip();

    fetch(chip.dataset.feedUrl, { headers: { Accept: 'application/json' } })
        .then(async (response) => {
            if (!response.ok) throw new Error(`Latest commit request failed (${response.status}).`);

            const data = await response.json();
            if (data.commit === null) {
                text = 'No updates yet';
            } else if (typeof data.commit?.title === 'string' && typeof data.commit?.url === 'string') {
                text = data.commit.title;
                chip.href = data.commit.url;
            } else {
                throw new Error('The latest commit response is invalid.');
            }
            chip.title = text;
            chip.setAttribute('aria-label', `Latest commit: ${text}`);
            renderChip();
        })
        .catch((error) => {
            text = 'Update unavailable';
            chip.title = 'The latest commit could not be loaded. Open Updates to view the status.';
            chip.setAttribute('aria-label', chip.title);
            renderChip();
            console.error('Unable to load the latest GitHub commit.', error);
        });
}

document.querySelectorAll('[data-copy-command]').forEach((button) => {
    const label = button.querySelector('[data-copy-label]');
    const status = button.parentElement.querySelector('[data-copy-status]');
    const morph = new TextMorph({ element: label, duration: 350 });
    let resetTimer;

    morph.update('Copy');
    button.hidden = false;
    button.addEventListener('click', async () => {
        clearTimeout(resetTimer);
        button.disabled = true;
        status.textContent = '';

        try {
            await navigator.clipboard.writeText(button.dataset.copyText);
            morph.update('Copied');
            status.textContent = 'Clone command copied.';
        } catch (error) {
            morph.update('Copy failed');
            status.textContent = 'Copy failed. Please select and copy the command manually.';
            console.error('Unable to copy the clone command.', error);
        } finally {
            button.disabled = false;
            resetTimer = setTimeout(() => morph.update('Copy'), 2500);
        }
    });
});
