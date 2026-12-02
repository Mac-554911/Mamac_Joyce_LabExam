(() => {
    'use strict';

    const $  = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

    $$('.toggle-pw').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = $('input', btn.parentElement);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('is-on', show);
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    $$('.info-btn').forEach((btn) => {
        const field = btn.closest('.field');
        const open  = () => field.classList.add('show-info');
        const close = () => field.classList.remove('show-info');
        btn.addEventListener('mouseenter', open);
        btn.addEventListener('mouseleave', close);
        btn.addEventListener('focus', open);
        btn.addEventListener('blur', close);
        btn.addEventListener('click', () => field.classList.toggle('show-info'));
    });

    $$('[data-notice]').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const box = $('#notice');
            if (!box) return;
            box.textContent = link.dataset.notice;
            box.hidden = false;
        });
    });

    const NAME_RE = /^[\p{L}][\p{L}\p{M}\s.'’-]*$/u;
    const MSG_NAME = 'Use 2–50 letters only (spaces, hyphens, apostrophes and periods are allowed).';
    const nameOk = (v, min) => v.length >= min && v.length <= 50 && NAME_RE.test(v);

    const strongPassword = (p) =>
        p.length >= 8 && p.length <= 64 &&
        /[A-Z]/.test(p) && /[a-z]/.test(p) && /[0-9]/.test(p) && /[^A-Za-z0-9]/.test(p);

    const rules = {
        first_name:  (v) => !v ? 'First name is required.' : nameOk(v, 2) ? '' : MSG_NAME,
        middle_name: (v) => !v || nameOk(v, 1) ? '' : MSG_NAME,                 // optional
        last_name:   (v) => !v ? 'Last name is required.'  : nameOk(v, 2) ? '' : MSG_NAME,
        contact: (v) => {
            if (!v) return 'Contact number is required.';
            return /^(?:\+63|0)9\d{9}$/.test(v.replace(/[\s-]+/g, ''))
                ? '' : 'Enter a valid mobile number (e.g., 09123456789).';
        },
        email: (v) => {
            if (!v) return 'Email address is required.';
            return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) && v.length <= 254
                ? '' : 'Enter a valid email address (e.g., name@example.com).';
        },
        address: (v) => !v ? 'Home address is required.'
            : (v.length < 5 || v.length > 150) ? 'Address must be 5–150 characters long.' : '',
        username: (v) => !v ? 'Username is required.'
            : /^[A-Za-z0-9_]{3,20}$/.test(v) ? '' : 'Invalid username.',
        password: (v) => !v ? 'Password is required.' : strongPassword(v) ? '' : 'Invalid Password.',
        confirm_password: (v, form) => !v ? 'Please confirm your password.'
            : v !== form.elements.password.value ? 'Passwords do not match.' : '',
    };

    function setError(field, message, silent = false) {
        const input = $('input', field);
        const p = $('.field__error', field);
        const bad = message !== '' || silent;
        field.classList.toggle('has-error', bad);
        input.setAttribute('aria-invalid', String(bad));
        if (p) {
            p.textContent = message;
            p.hidden = message === '';
        }
        return !bad;
    }

    const form = $('[data-stepper]');
    if (!form) return;

    const steps    = $$('.step', form);
    const backBtn  = $('#back-btn');
    const nextBtn  = $('#next-btn');
    const counter  = $('#step-count');
    let current    = Number(form.dataset.start) || 1;

    function validateField(field) {
        const name = field.dataset.field;
        const rule = rules[name];
        if (!rule) return true;
        const value = $('input', field).value;
        const trimmed = name.includes('password') ? value : value.trim();
        return setError(field, rule(trimmed, form));
    }

    function validateStep(n) {
        const step = steps[n - 1];
        let ok = true;
        $$('.field', step).forEach((field) => { if (!validateField(field)) ok = false; });
        // a mismatch also highlights the first password field
        if (n === 3) {
            const pw = $('[data-field="password"]', form);
            const cf = $('[data-field="confirm_password"]', form);
            if (cf.classList.contains('has-error') && !pw.classList.contains('has-error')
                && $('.field__error', cf).textContent === 'Passwords do not match.') {
                setError(pw, '', true);
            }
        }
        return ok;
    }

    function show(n, focus = false) {
        current = n;
        steps.forEach((s, i) => s.classList.toggle('is-active', i === n - 1));
        counter.textContent = String(n);
        backBtn.hidden = n === 1;
        form.classList.toggle('is-last', n === steps.length);
        if (focus) {
            const first = $('input', steps[n - 1]);
            if (first) first.focus();
        }
    }

    nextBtn.addEventListener('click', () => {
        if (validateStep(current)) show(current + 1, true);
        else $('.has-error input', steps[current - 1])?.focus();
    });

    backBtn.addEventListener('click', () => show(current - 1, true));

    form.addEventListener('submit', (e) => {
        if (current < steps.length) {
            e.preventDefault();
            nextBtn.click();
            return;
        }
        for (let n = 1; n <= steps.length; n++) {
            if (!validateStep(n)) {
                e.preventDefault();
                show(n);
                $('.has-error input', steps[n - 1])?.focus();
                return;
            }
        }
    });

    $$('.field', form).forEach((field) => {
        const input = $('input', field);
        input.addEventListener('input', () => {
            if (field.classList.contains('has-error')) setError(field, '');
            // typing in password again may resolve a mismatch highlight
            if (field.dataset.field === 'password') {
                const cf = $('[data-field="confirm_password"]', form);
                if ($('.field__error', cf).textContent === 'Passwords do not match.') setError(cf, '');
            }
        });
        input.addEventListener('blur', () => { if (input.value !== '') validateField(field); });
    });

    show(current);
})();
