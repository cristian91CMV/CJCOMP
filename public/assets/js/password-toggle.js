document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');
    if (!button) return;

    const group = button.closest('.password-input-group');
    const input = group?.querySelector('input');
    if (!input) return;

    const showPassword = input.type === 'password';
    input.type = showPassword ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(showPassword));
    button.setAttribute('aria-label', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
    button.title = showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña';

    const showIcon = button.querySelector('[data-password-icon="show"]');
    const hideIcon = button.querySelector('[data-password-icon="hide"]');
    if (showIcon) showIcon.hidden = showPassword;
    if (hideIcon) hideIcon.hidden = !showPassword;
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('[data-disable-on-submit]')) return;

    const submit = form.querySelector('button[type="submit"], input[type="submit"]');
    if (!submit || submit.disabled) return;

    submit.disabled = true;
    submit.setAttribute('aria-busy', 'true');
    submit.dataset.originalText = submit.textContent.trim();
    if (submit.tagName === 'BUTTON') submit.textContent = 'Enviando…';
}, true);
