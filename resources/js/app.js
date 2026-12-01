import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Form UX helpers.
 *
 * These live outside Alpine because they apply to ordinary <form> submits,
 * which is the whole app today. Keeping them here means no Blade view has to
 * repeat the logic, and it degrades gracefully if JavaScript fails.
 */

/**
 * Put a submit button into its loading state.
 *
 * AGENTS.md: the button must stay enabled until the request actually starts,
 * then disable with a spinner while keeping its original label. We therefore
 * only call this from the `submit` event, which the browser fires after
 * native validation passes.
 */
function setButtonLoading(button) {
    if (button.dataset.loading === 'true') {
        return;
    }

    button.dataset.loading = 'true';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    // The spinner is always in the DOM but hidden, so showing it cannot
    // change the button's width and cause a layout shift.
    button.querySelector('[data-button-spinner]')?.classList.remove('hidden');

    // Dim the label instead of removing it: the user keeps their bearings.
    button.querySelector('[data-button-label]')?.classList.add('opacity-70');
}

/**
 * Destructive forms declare `data-confirm="…"` instead of using inline
 * `onsubmit` attributes. Asking here keeps the wording in one place and keeps
 * Blade free of JavaScript.
 *
 * This listener is registered before the loading-state one below, so a
 * cancelled confirmation also prevents the button from being disabled.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const message = form.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    // A confirmation dialog may have cancelled this submit.
    if (event.defaultPrevented) {
        return;
    }

    // Escape hatch for forms that should keep native behaviour
    // (for example a confirmation dialog that runs first).
    if (form.dataset.noLoading !== undefined) {
        return;
    }

    const submitter = event.submitter ?? form.querySelector('[data-submit-button]');

    if (submitter instanceof HTMLElement) {
        setButtonLoading(submitter);
    }
});

/**
 * After a full-page validation round-trip, move focus to the first invalid
 * field so keyboard and screen-reader users land where the fix is needed.
 *
 * `data-has-errors` is set on <body> by the app layout only when the server
 * reported validation failures, so this never steals focus on normal loads.
 */
window.addEventListener('DOMContentLoaded', () => {
    if (!document.body.hasAttribute('data-has-errors')) {
        return;
    }

    const firstError = document.querySelector('[data-field-error]');
    const field = firstError?.closest('[data-field]');
    const control = field?.querySelector('input, select, textarea');

    control?.focus({ preventScroll: true });
    control?.scrollIntoView({ block: 'center' });
});
