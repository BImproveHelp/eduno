import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { BorderBeam } from 'border-beam';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const beams = [...document.querySelectorAll('[data-landing-beam]')];
const roots = new Map();

const updateBeams = () => {
    beams.forEach((element, index) => {
        if (reducedMotion.matches) {
            roots.get(element)?.unmount();
            roots.delete(element);
            return;
        }

        if (roots.has(element)) return;

        const radius = Math.min(parseFloat(getComputedStyle(element.parentElement).borderTopLeftRadius), 9999);
        const root = createRoot(element, { identifierPrefix: `landing-beam-${index}-` });
        roots.set(element, root);
        root.render(createElement(
            BorderBeam,
            {
                size: 'sm',
                theme: element.dataset.landingBeam,
                borderRadius: radius,
                strength: 1,
                glowSize: 1.5,
                duration: 3,
                style: {
                    width: '100%',
                    height: '100%',
                    '--beam-stroke-opacity': element.dataset.landingBeam === 'light' ? 5 : 1.5,
                    '--beam-bloom-opacity': element.dataset.landingBeam === 'light' ? 2 : 1,
                },
                css: `
                    [data-beam="{id}"] { overflow: visible; }
                    [data-beam="{id}"] [data-beam-bloom] {
                        clip-path: none;
                        inset: -2px;
                        padding: 3px;
                    }
                `,
            },
            createElement('div', { style: { width: '100%', height: '100%' } }),
        ));
    });
};

reducedMotion.addEventListener('change', updateBeams);
updateBeams();
