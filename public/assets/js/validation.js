/**
 * Shared client-side validation for EVERY form of the project.
 * Add  data-validate novalidate  to a <form>, then use normal HTML attributes:
 *   required, maxlength, min, max, type="email", pattern
 *   data-message="..."  custom text when the pattern does not match
 * Each field needs a <small class="error"></small> after the input.
 * PHP validates again on the server (JS can be turned off by the user).
 */
(function () {
    function messageFor(input) {
        var v = input.validity;
        var label = input.labels && input.labels[0]
            ? input.labels[0].textContent.replace('*', '').trim()
            : input.name;

        if (v.valueMissing)    return label + ' is required.';
        if (v.typeMismatch)    return label + ' is not valid.';
        if (v.patternMismatch) return input.dataset.message || label + ' has a wrong format.';
        if (v.tooLong)         return label + ' must be at most ' + input.maxLength + ' characters.';
        if (v.rangeUnderflow)  return label + ' must be at least ' + input.min + '.';
        if (v.rangeOverflow)   return label + ' must be at most ' + input.max + '.';
        if (v.badInput)        return label + ' is not valid.';
        return '';
    }

    function check(input) {
        // trim spaces first so "   " counts as empty
        if (input.type !== 'password' && typeof input.value === 'string' && input.tagName !== 'SELECT') {
            input.value = input.value.trim();
        }
        var msg = input.checkValidity() ? '' : messageFor(input);
        var box = input.parentElement.querySelector('.error');
        if (box) box.textContent = msg;
        input.classList.toggle('invalid', msg !== '');
        return msg === '';
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var fields = form.querySelectorAll('input:not([type=hidden]), select, textarea');

        // check a field again when the user leaves it
        fields.forEach(function (f) {
            f.addEventListener('blur', function () { check(f); });
        });

        // block submit while any field is wrong
        form.addEventListener('submit', function (event) {
            var ok = true;
            fields.forEach(function (f) { if (!check(f)) ok = false; });
            if (!ok) {
                event.preventDefault();
                var first = form.querySelector('.invalid');
                if (first) first.focus();
            }
        });
    });
})();
