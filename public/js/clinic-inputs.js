document.addEventListener('DOMContentLoaded', () => {
    const fullName = /^\p{L}[\p{L}.'-]*(?: \p{L}[\p{L}.'-]*)+$/u;
    const mobile = /^01[0-9]{8,9}$/;

    document.querySelectorAll('input[name="ic_number"]').forEach((field) => {
        field.inputMode = 'numeric';
        field.maxLength = 12;
        field.dataset.initialValue = field.value;
        field.title = 'Enter 12 IC digits without hyphens.';
    });
    document.querySelectorAll('input[name="phone_number"]').forEach((field) => {
        field.inputMode = 'numeric';
        field.maxLength = 11;
        field.dataset.initialValue = field.value;
        field.title = 'Enter a Malaysian mobile number using digits only, for example 0123456789.';
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('input', (event) => {
            if (event.target instanceof HTMLInputElement) event.target.setCustomValidity('');
        });
        form.addEventListener('submit', (event) => {
            for (const field of form.querySelectorAll('input[name]')) {
                let message = '';
                if (['name', 'patient_name', 'doctor_name', 'admin_name'].includes(field.name) && field.value.trim() && !fullName.test(field.value.trim())) {
                    message = 'Enter your full name using letters and spaces, without numbers.';
                } else if (field.name === 'ic_number' && field.value !== field.dataset.initialValue && !/^[0-9]{12}$/.test(field.value)) {
                    message = 'Enter the 12 digits of your new IC without hyphens.';
                } else if (field.name === 'phone_number' && field.value && field.value !== field.dataset.initialValue && !mobile.test(field.value)) {
                    message = 'Enter a Malaysian mobile number using digits only, for example 0123456789.';
                } else if (field.name === 'password' && field.value && form.querySelector('[name="password_confirmation"]')
                    && !/^(?=.*[A-Za-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{10,}$/.test(field.value)) {
                    message = 'Use at least 10 characters with a letter, number and symbol.';
                }
                if (message) {
                    field.setCustomValidity(message);
                    field.reportValidity();
                    field.focus();
                    event.preventDefault();
                    break;
                }
            }
        });
    });
});
