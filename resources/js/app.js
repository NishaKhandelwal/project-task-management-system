import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Client-side password confirmation validation.
document.querySelectorAll('[data-password-form]').forEach((form) => {
    const passwordInput = form.querySelector('input[name="password"]');
    const confirmationInput = form.querySelector('[data-password-confirmation]');

    if (!passwordInput || !confirmationInput) {
        return;
    }

    const validatePasswordConfirmation = () => {
        if (confirmationInput.value === '') {
            confirmationInput.setCustomValidity('');
            return;
        }

        if (passwordInput.value !== confirmationInput.value) {
            confirmationInput.setCustomValidity('The password confirmation does not match.');
        } else {
            confirmationInput.setCustomValidity('');
        }
    };

    passwordInput.addEventListener('input', validatePasswordConfirmation);
    confirmationInput.addEventListener('input', validatePasswordConfirmation);

    validatePasswordConfirmation();
});
