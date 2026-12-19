document.addEventListener('input', (event) => {
    const el = event.target;
    if (!(el instanceof HTMLInputElement)) return;
    if (!el.matches('[data-decimals="2"], input[type="number"][step="0.01"]')) return;

    const value = el.value;
    if (!value.includes('.')) return;

    const [intPart, decPart] = value.split('.');
    if (decPart.length > 2) {
        el.value = `${intPart}.${decPart.slice(0, 2)}`;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }
});

document.addEventListener('focusout', (event) => {
    const el = event.target;
    if (!(el instanceof HTMLInputElement)) return;
    if (!el.matches('[data-decimals="2"]')) return;

    if (el.value !== '' && !Number.isNaN(Number(el.value))) {
        el.value = Number(el.value).toFixed(2);
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }
});