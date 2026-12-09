document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('loginModalForm');
    const errorBox = document.getElementById('loginModalError');

    if (!form || !errorBox) {
        return;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        errorBox.classList.add('d-none');
        errorBox.textContent = '';

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();

            if (result.success && typeof result.redirect === 'string') {
                window.location.assign(result.redirect);
                return;
            }

            errorBox.textContent = Array.isArray(result.errors)
                ? result.errors.join(' ')
                : 'Login could not be completed. Please try again.';
            errorBox.classList.remove('d-none');
        } catch (error) {
            errorBox.textContent = 'The login request could not be completed. Please try again.';
            errorBox.classList.remove('d-none');
        } finally {
            submitButton.disabled = false;
        }
    });
});
