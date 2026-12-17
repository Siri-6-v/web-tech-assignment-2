// Live fee calculation (jQuery + Ajax) and client-side validation
$(function () {
    'use strict';
    let fees = null;                       // filled by Ajax
    const $form = $('#hostelForm');

    // ---------- 1. Load the fee catalogue with Ajax ----------
    $.getJSON('data/fees.json')
        .done(function (data) {
            if (!data || !data.room || !data.mess || !data.facility) return showLoadError();
            fees = data;
            $('#feeStatus').text('');
            $('#submitBtn').prop('disabled', false);
            updateFees();
        })
        .fail(showLoadError);

    function showLoadError() {
        $('#feeStatus').addClass('error').text(
            'Fees could not be loaded, so the form cannot be submitted. Open the page through http://localhost and reload.');
    }

    // ---------- 2. Calculate fees instantly ----------
    const rupees = (n) => 'Rs. ' + n.toLocaleString('en-IN');

    function updateFees() {
        if (!fees) return;
        const items = [];
        const room = fees.room[$('#room_type').val()];
        const mess = fees.mess[$('input[name="mess"]:checked').val()];
        if (room) items.push(['Room: ' + room.label, room.fee]);
        if (mess) items.push(['Mess: ' + mess.label, mess.fee]);
        $('input[name="facilities[]"]:checked').each(function () {
            const f = fees.facility[this.value];
            if (f) items.push([f.label, f.fee]);
        });

        let total = 0;
        $('#feeRows').empty();
        items.forEach(function ([label, fee]) {
            total += fee;
            $('#feeRows').append($('<tr>').append($('<th>').text(label), $('<td>').text(rupees(fee))));
        });
        $('#feeTotal').text(rupees(total));
    }
    $('#room_type, input[name="mess"], input[name="facilities[]"]').on('change', updateFees);

    // ---------- 3. Validation ----------
    // Local date as YYYY-MM-DD, so that dates can be compared as text
    function today() {
        const d = new Date();
        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
        return d.toISOString().slice(0, 10);
    }
    const nameRule = [/^[A-Za-z][A-Za-z .'-]{1,59}$/, 'Use 2 to 60 letters, spaces or . \' -'];
    const phoneRule = [/^[6-9]\d{9}$/, 'Enter 10 digits starting with 6, 7, 8 or 9.'];
    const patterns = {
        full_name: nameRule,
        guardian_name: nameRule,
        usn: [/^[1-4][A-Za-z]{2}\d{2}[A-Za-z]{2,3}\d{3}$/, 'Enter a USN like 4GW24CS101.'],
        email: [/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/, 'Enter an email like name@example.com.'],
        mobile: phoneRule,
        guardian_mobile: phoneRule
    };

    // Returns an error message, or '' when the field is valid
    function check(name) {
        const $el = $form.find('[name="' + name + '"]');
        if (name === 'mess') return $el.is(':checked') ? '' : 'Choose a mess preference.';
        if (name === 'declaration') return $el.is(':checked') ? '' : 'Accept the declaration to continue.';

        const isPassword = name === 'password' || name === 'confirm_password';
        const value = isPassword ? $el.val() : $.trim($el.val());
        if ($el[0].validity.badInput) return 'Enter a complete, real date.';
        if (value === '') return 'This field is required.';
        if (patterns[name] && !patterns[name][0].test(value)) return patterns[name][1];
        if (name === 'password' && value.length < 8) return 'Use at least 8 characters.';
        if (name === 'confirm_password' && value !== $('#password').val()) return 'Passwords do not match.';
        if (name === 'dob' && (value >= today() || value < '1900-01-01')) return 'Enter a past date of birth.';
        if (name === 'joining_date' && value < today()) return 'Choose today or a later date.';
        if (name === 'address' && value.length < 10) return 'Enter the full address (at least 10 characters).';
        return '';
    }

    function validate(name) {
        const message = check(name);
        $('#' + name + '-error').text(message);
        $form.find('[name="' + name + '"]').attr('aria-invalid', message ? 'true' : 'false');
        return message === '';
    }

    const names = ['full_name', 'usn', 'email', 'mobile', 'password', 'confirm_password', 'dob', 'department',
        'year', 'guardian_name', 'guardian_mobile', 'relationship', 'address', 'room_type', 'joining_date',
        'mess', 'declaration'];

    // Check a field when the user leaves it; re-check while an error is showing
    $form.on('focusout change input', 'input, select, textarea', function (event) {
        const name = this.name;
        if (!names.includes(name)) return;
        const hasError = $('#' + name + '-error').text() !== '';
        const choice = this.type === 'radio' || this.type === 'checkbox';
        if (hasError || (event.type === 'focusout' && !choice)) validate(name);
        if (name === 'password' && $('#confirm_password').val()) validate('confirm_password');
    });

    $form.on('submit', function (event) {
        const invalid = names.filter((name) => !validate(name));
        if (invalid.length || !fees) {
            event.preventDefault();
            if (invalid.length) $form.find('[name="' + invalid[0] + '"]').first().trigger('focus');
        }
    });

    // ---------- 4. Reset ----------
    $form.on('reset', function () {
        // wait until the browser has cleared the fields
        setTimeout(function () {
            $form.find('.field .error').text('');
            $form.find('[aria-invalid]').removeAttr('aria-invalid');
            updateFees();
        }, 0);
    });
});
