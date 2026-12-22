document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('[data-favorite-form]')) return;

    event.preventDefault();
    const button = form.querySelector('button');
    const vehicleId = form.elements.namedItem('vehicle_id').value;
    const feedback = form.querySelector('[role=status]');
    button.disabled = true;
    feedback.textContent = '';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams(new FormData(form)),
        });
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not change your favorites.');

        if (!result.saved && form.dataset.savedList === 'yes') {
            form.closest('[data-vehicle-card]').remove();
            if (!document.querySelector('[data-favorite-form]')) window.location.reload();
            return;
        }
        document.querySelectorAll('[data-favorite-form]').forEach(otherForm => {
            if (otherForm.elements.namedItem('vehicle_id').value !== vehicleId) return;
            const otherButton = otherForm.querySelector('button');
            otherButton.textContent = result.saved ? 'Remove favorite' : 'Save favorite';
            otherButton.setAttribute('aria-pressed', String(result.saved));
            otherForm.elements.namedItem('favorite_action').value = result.saved ? 'remove' : 'save';
        });
        feedback.textContent = result.message;
    } catch (error) {
        feedback.textContent = error instanceof SyntaxError ? 'Refresh the page and try again.' : error.message;
    } finally {
        button.disabled = false;
    }
});
