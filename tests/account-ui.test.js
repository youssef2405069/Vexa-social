'use strict';

const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');

function element(properties = {}) {
    return {
        events: {},
        attributes: {},
        addEventListener(event, listener) { this.events[event] = listener; },
        setAttribute(name, value) { this.attributes[name] = value; },
        getAttribute(name) { return this.attributes[name]; },
        removeAttribute(name) { delete this.attributes[name]; },
        ...properties,
    };
}

function formFixture(withConfirmation) {
    const password = element({type: 'password', value: 'local-test-pass'});
    const confirmation = withConfirmation ? element({
        type: 'password', value: '',
        setCustomValidity(value) { this.error = value; },
        reportValidity() { this.reported = true; },
    }) : null;
    const toggle = element({hidden: true, dataset: {passwordToggle: 'account-password'}});
    toggle.setAttribute('aria-label', 'Show password');

    const confirmToggle = withConfirmation
        ? element({hidden: true, dataset: {passwordToggle: 'account-confirm'}})
        : null;
    if (confirmToggle) confirmToggle.setAttribute('aria-label', 'Show confirmation password');

    const button = element({textContent: 'Create account', dataset: {busy: 'Creating account…'}});
    const message = element();
    const field = {'[name="password"]': password, '[name="confirm_password"]': confirmation, 'button[type="submit"]': button};
    const form = element({querySelector: selector => field[selector]});
    const window = element();
    const ids = {'account-password': password, 'account-confirm': confirmation, 'confirm-message': message};
    vm.runInNewContext(readFileSync(join(__dirname, '../assets/account.js'), 'utf8'), {
        document: {
            getElementById: id => ids[id],
            querySelectorAll: () => [toggle, ...(confirmToggle ? [confirmToggle] : [])],
            querySelector: () => form,
        },
        window,
    });
    function submit() {
        let prevented = false;
        form.events.submit({preventDefault: () => { prevented = true; }});
        return prevented;
    }
    return {password, confirmation, toggle, confirmToggle, button, message, form, window, submit};
}

test('both eye controls toggle only their own field and update the accessible state', () => {
    const f = formFixture(true);
    assert.equal(f.toggle.hidden, false);
    assert.equal(f.confirmToggle.hidden, false);
    f.toggle.events.click();
    assert.equal(f.password.type, 'text');
    assert.equal(f.confirmation.type, 'password');
    assert.equal(f.toggle.getAttribute('aria-label'), 'Hide password');
    f.confirmToggle.events.click();
    assert.equal(f.confirmation.type, 'text');
    assert.equal(f.confirmToggle.getAttribute('aria-pressed'), 'true');
    f.toggle.events.click();
    assert.equal(f.password.type, 'password');
});

test('mismatched passwords block submission and show an accessible error', () => {
    const f = formFixture(true);
    f.confirmation.value = 'incorrect';
    f.confirmation.events.input();
    assert.equal(f.message.textContent, 'Passwords do not match.');
    assert.equal(f.confirmation.getAttribute('aria-invalid'), 'true');
    assert.equal(f.submit(), true);
    assert.equal(f.confirmation.reported, true);
    f.confirmation.value = f.password.value;
    f.confirmation.events.input();
    assert.equal(f.message.textContent, '');
    assert.equal(f.confirmation.error, '');
    assert.equal(f.submit(), false);
});

test('submission sets a busy state, prevents repeats, and resets on browser back', () => {
    const f = formFixture(false);
    assert.equal(f.submit(), false);
    assert.equal(f.button.disabled, true);
    assert.equal(f.button.textContent, 'Creating account…');
    assert.equal(f.form.getAttribute('aria-busy'), 'true');
    assert.equal(f.submit(), true);
    f.window.events.pageshow();
    assert.equal(f.button.disabled, false);
    assert.equal(f.button.textContent, 'Create account');
    assert.equal(f.form.getAttribute('aria-busy'), undefined);
});
