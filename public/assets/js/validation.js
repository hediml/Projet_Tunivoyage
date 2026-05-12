document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form[data-validate]');

    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let valid = true;
            const inputs = form.querySelectorAll('input, textarea, select');

            inputs.forEach(input => {
                const value = input.value ? input.value.trim() : '';
                const isRequired = input.hasAttribute('required');
                const minLength = parseInt(input.getAttribute('minlength') || '0', 10);
                const maxLengthAttr = input.getAttribute('maxlength');
                const maxLength = maxLengthAttr ? parseInt(maxLengthAttr, 10) : null;

                if(isRequired && !value) {
                    valid = false;
                    markInvalid(input, "Required field.");
                    return;
                }

                if(value && minLength > 0 && value.length < minLength) {
                    valid = false;
                    markInvalid(input, `Minimum ${minLength} characters.`);
                    return;
                }

                if(value && maxLength && value.length > maxLength) {
                    valid = false;
                    markInvalid(input, `Maximum ${maxLength} characters.`);
                    return;
                }

                markValid(input);
            });

            if(!valid) e.preventDefault();
        });
    });

    function markInvalid(el, msg) {
        el.style.borderColor = "#f44336";

        let err = el.parentElement.querySelector('.error');
        if(!err) {
            err = document.createElement('div');
            err.className = 'error';
            el.parentElement.appendChild(err);
        }
        err.textContent = msg;
    }

    function markValid(el) {
        el.style.borderColor = "#ddd";
        const err = el.parentElement.querySelector('.error');
        if(err) err.remove();
    }
});
