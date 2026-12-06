// Small page behaviours declared with data attributes instead of inline onclick/onsubmit
// handlers, so the Content-Security-Policy can forbid inline scripts.
//
//   <form data-confirm="Delete this post?">          ask before submitting
//   <button data-confirm="Turn off?">                 ask before this button submits
//   <form data-ask-reason="Why?" data-reason-default> ask for a reason, put it in the form's "reason" field
//   <select data-autosubmit>                          submit the form when changed
//   <select data-navigate>                            go to the selected option's value (a URL)
//   <img data-remove-on-error>                        remove a broken image
//   <button data-reload> / <button data-back>         reload / go back (home if there's no history)

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const button = event.submitter;

    const question = button?.dataset.confirm ?? form.dataset.confirm;
    if (question && !window.confirm(question)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }

    if (form.dataset.askReason !== undefined) {
        const reason = window.prompt(form.dataset.askReason, form.dataset.reasonDefault ?? '');
        if (!reason) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (form.elements.reason) form.elements.reason.value = reason;
    }
}, true); // capture: runs before any other submit handler on the page

document.addEventListener('change', (event) => {
    const field = event.target;
    if (field.matches?.('[data-autosubmit]')) field.form?.requestSubmit();
    if (field.matches?.('[data-navigate]') && field.value) window.location.href = field.value;
});

document.addEventListener('click', (event) => {
    const target = event.target.closest?.('[data-reload], [data-back]');
    if (!target) return;
    if (target.matches('[data-reload]')) window.location.reload();
    else if (window.history.length > 1) window.history.back();
    else window.location.assign('/');
});

// Error events don't bubble, but they can be caught on the way down.
document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.matches('[data-remove-on-error]')) event.target.remove();
}, true);
// Images that failed before this script ran.
const removeBrokenImages = () => document.querySelectorAll('img[data-remove-on-error]').forEach((image) => {
    if (image.complete && image.naturalWidth === 0) image.remove();
});
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', removeBrokenImages);
else removeBrokenImages();
