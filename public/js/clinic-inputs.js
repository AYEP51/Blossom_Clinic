document.addEventListener('DOMContentLoaded', () => {
    const fullName = /^\p{L}[\p{L}.'-]*(?: \p{L}[\p{L}.'-]*)+$/u;
    const displayNameRule = /^[A-Za-z]+(?: [A-Za-z]+)*$/;
    const icRegex = /^\d{6}-\d{2}-\d{4}$/;
    const phoneRegex = /^01[0-9]-\d{7,8}$/;
    const addressRegex = /^(?=.*[A-Za-z])[A-Za-z0-9\s,.\-\/#()]{10,255}$/;

    const formatIc = (raw) => {
        const d = raw.replace(/\D/g, '').slice(0, 12);
        if (d.length > 8) return `${d.slice(0, 6)}-${d.slice(6, 8)}-${d.slice(8)}`;
        if (d.length > 6) return `${d.slice(0, 6)}-${d.slice(6)}`;
        return d;
    };

    const formatPhone = (raw) => {
        const d = raw.replace(/\D/g, '').slice(0, 11);
        if (d.length > 3) return `${d.slice(0, 3)}-${d.slice(3)}`;
        return d;
    };

    const isValidIcDate = (formatted) => {
        if (!icRegex.test(formatted)) return false;
        const digits = formatted.replace(/\D/g, '');
        const mm = Number(digits.slice(2, 4));
        const dd = Number(digits.slice(4, 6));
        return mm >= 1 && mm <= 12 && dd >= 1 && dd <= 31;
    };

    document.querySelectorAll('input[name="ic_number"]').forEach((field) => {
        field.inputMode = 'numeric';
        field.maxLength = 14;
        if (field.value && /^\d{12}$/.test(field.value.trim())) {
            field.value = formatIc(field.value);
        }
        field.dataset.initialValue = field.value;
        field.title = 'Format: XXXXXX-XX-XXXX (e.g. 990514-10-5432)';
        field.addEventListener('input', () => {
            field.value = formatIc(field.value);
        });
    });

    document.querySelectorAll('input[name="phone_number"]').forEach((field) => {
        field.inputMode = 'tel';
        field.maxLength = 12;
        if (field.value && /^01\d{8,9}$/.test(field.value.trim())) {
            field.value = formatPhone(field.value);
        }
        field.dataset.initialValue = field.value;
        field.title = 'Format: 01X-XXXXXXX (e.g. 012-3456789)';
        field.addEventListener('input', () => {
            field.value = formatPhone(field.value);
        });
    });

    document.querySelectorAll('input[name="display_name"]').forEach((field) => {
        field.maxLength = 40;
        field.title = 'Letters and spaces only (no numbers or symbols, e.g. Sarah)';
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('input', (event) => {
            if (event.target instanceof HTMLInputElement) event.target.setCustomValidity('');
        });
        form.addEventListener('submit', (event) => {
            for (const field of form.querySelectorAll('input[name]')) {
                let message = '';
                const val = field.value.trim();
                if (['name', 'patient_name', 'doctor_name', 'admin_name'].includes(field.name) && val && !fullName.test(val)) {
                    message = 'Enter your full name as on IC using letters and spaces only (e.g. Ahmad Amirul bin Ismail).';
                } else if (field.name === 'display_name' && val && !displayNameRule.test(val)) {
                    message = 'Display name may contain letters and spaces only (no numbers or symbols, e.g. Sarah).';
                } else if (field.name === 'ic_number' && val !== (field.dataset.initialValue || '').trim() && !isValidIcDate(val)) {
                    message = 'Enter a valid Malaysian IC in format XXXXXX-XX-XXXX (e.g. 990514-10-5432).';
                } else if (field.name === 'phone_number' && val && val !== (field.dataset.initialValue || '').trim() && !phoneRegex.test(val)) {
                    message = 'Enter a valid Malaysian mobile number in format 01X-XXXXXXX (e.g. 012-3456789).';
                } else if (field.name === 'address' && val && !addressRegex.test(val)) {
                    message = 'Enter a complete street address (e.g. No. 12, Jalan Bunga Raya 3, 43000 Kajang, Selangor).';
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
