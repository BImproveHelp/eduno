import * as FilePond from 'filepond';
import 'filepond/dist/filepond.min.css';

const ponds = new Map();

function supportsFormFiles() {
    try {
        const transfer = new DataTransfer();
        transfer.items.add(new File(['test'], 'test.txt'));
        const input = document.createElement('input');
        input.type = 'file';
        input.files = transfer.files;
        return input.files.length === 1;
    } catch {
        return false;
    }
}

function initialize() {
    document.querySelectorAll('input[data-filepond]').forEach((input) => {
        const errorId = input.getAttribute('aria-describedby')?.split(' ').find((id) => id.endsWith('-error'));
        const invalid = Boolean(document.getElementById(errorId)?.textContent.trim());
        if (invalid) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
    });

    if (!FilePond.supported()) return;

    for (const [element, { pond, browser, errorId }] of ponds) {
        if (!pond.element.isConnected) {
            pond.destroy();
            ponds.delete(element);
        } else if (browser) {
            const invalid = Boolean(document.getElementById(errorId)?.textContent.trim());
            if (invalid) {
                browser.setAttribute('aria-invalid', 'true');
                pond.element.setAttribute('data-invalid', '');
            } else {
                browser.removeAttribute('aria-invalid');
                pond.element.removeAttribute('data-invalid');
            }
        }
    }

    document.querySelectorAll('input[data-filepond]').forEach((input) => {
        if (ponds.has(input)) return;
        const property = input.dataset.livewireProperty;
        const root = input.closest('[wire\\:id]');
        const wire = root && window.Livewire?.find(root.getAttribute('wire:id'));
        if (property && !wire) return;
        if (!property && !supportsFormFiles()) return;

        const description = input.getAttribute('aria-describedby');
        const label = document.getElementById(input.dataset.labelId);
        const options = { credits: false, storeAsFile: !property };
        if (property) {
            options.server = {
                process: (field, file, metadata, load, error, progress, abort) => {
                    wire.upload(property, file, load, () => error('Upload failed. Please try again.'),
                        (event) => progress(true, event.detail.progress, 100), abort);
                    return { abort: () => wire.cancelUpload(property) };
                },
                revert: (fileId, load) => wire.removeUpload(property, fileId, load),
            };
        }
        const pond = FilePond.create(input, options);
        const browser = pond.element.querySelector('.filepond--browser');
        const errorId = description?.split(' ').find((id) => id.endsWith('-error'));
        ponds.set(input, { pond, browser, errorId });
        if (browser && label) {
            label.htmlFor = browser.id;
            browser.setAttribute('aria-labelledby', label.id);
            if (description) browser.setAttribute('aria-describedby', description);
            if (input.hasAttribute('aria-invalid')) browser.setAttribute('aria-invalid', 'true');
        }
        const status = pond.element.parentElement.querySelector('[data-filepond-status]');
        pond.on('addfile', () => { if (status) status.hidden = true; });
        pond.on('removefile', () => { if (status) status.hidden = true; });
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    for (const [, { pond }] of ponds) {
        if (!form.contains(pond.element)) continue;
        if (pond.status === FilePond.Status.BUSY || pond.status === FilePond.Status.ERROR) {
            event.preventDefault();
            event.stopImmediatePropagation();
            const error = pond.element.parentElement.querySelector('[data-filepond-status]');
            if (error) {
                error.textContent = 'Finish or remove the failed upload before submitting.';
                error.hidden = false;
            }
            return;
        }
    }
}, true);

new MutationObserver(initialize).observe(document.body, { childList: true, characterData: true, subtree: true });
document.addEventListener('livewire:initialized', initialize);
initialize();
