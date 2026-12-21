import { startStimulusApp } from '@symfony/stimulus-bridge';
import { Tooltip } from 'bootstrap';

// Registers Stimulus controllers from controllers.json and in the controllers/ directory
export const app = startStimulusApp(require.context(
    '@symfony/stimulus-bridge/lazy-controller-loader!./controllers',
    true,
    /\.[jt]sx?$/
));

function initTooltips(root = document) {
    root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        if (!el._tooltip) {
            el._tooltip = new Tooltip(el);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => initTooltips());

// LiveComponent: компонент перерендерился
document.addEventListener('live:connect', () => initTooltips());

// Или для Symfony UX LiveComponent:
document.addEventListener('ux:live-component:connected', () => initTooltips());
