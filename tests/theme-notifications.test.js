'use strict';

const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');

function runScript(name, environment) {
    vm.runInNewContext(readFileSync(join(__dirname, '../assets', name), 'utf8'), environment);
}

function themeFixture(stored, blocked = false) {
    const root = { dataset: {} };
    const label = {}, icon = {}, meta = {};
    const events = {};
    const toggle = {
        hidden: true,
        querySelector: selector => selector === '[data-theme-label]' ? label : icon,
        addEventListener: (name, listener) => { events[name] = listener; },
    };
    const storage = {
        getItem() {
            if (blocked) throw new Error('Storage blocked');
            return stored;
        },
        setItem(key, value) {
            assert.equal(key, 'vexa-theme');
            if (blocked) throw new Error('Storage blocked');
            stored = value;
        },
    };
    runScript('theme.js', {
        document: {
            documentElement: root,
            querySelector: selector => selector === '[data-theme-toggle]' ? toggle : meta,
            addEventListener: (name, listener) => { events[name] = listener; },
        },
        localStorage: storage,
        getComputedStyle: () => ({
            getPropertyValue: () => root.dataset.theme === 'day' ? '#ffffff' : '#101513',
        }),
    });
    events.DOMContentLoaded();
    return {root, label, icon, meta, toggle, events, stored: () => stored};
}

test('theme loads the saved day mode and offers night mode', () => {
    const f = themeFixture('day');
    assert.equal(f.root.dataset.theme, 'day');
    assert.equal(f.toggle.hidden, false);
    assert.equal(f.label.textContent, 'Night mode');
    assert.equal(f.meta.content, '#ffffff');
});

test('theme toggle updates the page, accessible label, icon, and saved preference', () => {
    const f = themeFixture('night');
    f.events.click();
    assert.equal(f.root.dataset.theme, 'day');
    assert.equal(f.label.textContent, 'Night mode');
    assert.equal(f.icon.textContent, '☾');
    assert.equal(f.stored(), 'day');
    f.events.click();
    assert.equal(f.root.dataset.theme, 'night');
    assert.equal(f.stored(), 'night');
    assert.equal(f.meta.content, '#101513');
});

test('theme falls back to night and remains usable if storage is blocked', () => {
    const f = themeFixture('day', true);
    assert.equal(f.root.dataset.theme, 'night');
    f.events.click();
    assert.equal(f.root.dataset.theme, 'day');
    assert.equal(f.label.textContent, 'Night mode');
});

function previewFixture() {
    const events = {};
    const requests = [];
    const summary = { focus() { this.focused = true; } };
    // Simulate textContent clearing innerHTML, as in the real DOM.
    const preview = {
        html: '',
        set textContent(value) { this.html = value; },
        get textContent() { return this.html; },
        set innerHTML(value) { this.html = value; },
        get innerHTML() { return this.html; },
    };
    const menu = {
        open: false,
        querySelector: () => summary,
        addEventListener: (name, listener) => { events[name] = listener; },
    };
    runScript('notifications.js', {
        document: { querySelector: selector => selector === '#notification-menu' ? menu : preview },
        fetch: (url, options) => {
            assert.equal(url, 'index.php?page=alerts&preview=1');
            assert.equal(options.cache, 'no-store');
            return new Promise((resolve, reject) => requests.push({resolve, reject}));
        },
    });
    const toggle = open => {
        menu.open = open;
        return events.toggle();
    };
    const respond = (index, list) => requests[index].resolve({ok: true, json: async () => ({list})});
    return {events, requests, summary, preview, menu, toggle, respond};
}

test('notification preview requests data only when opened and supports Escape', async () => {
    const f = previewFixture();
    await f.toggle(false);
    assert.equal(f.requests.length, 0);
    const pending = f.toggle(true);
    assert.match(f.preview.textContent, /Loading/);
    f.respond(0, '<p>New notification</p>');
    await pending;
    assert.equal(f.preview.innerHTML, '<p>New notification</p>');
    f.events.keydown({key: 'Escape'});
    assert.equal(f.menu.open, false);
    assert.equal(f.summary.focused, true);
});

test('notification preview shows an error and can recover on reopening', async () => {
    const f = previewFixture();
    const pending = f.toggle(true);
    f.requests[0].reject(new Error('Network unavailable'));
    await pending;
    assert.match(f.preview.textContent, /Could not load notifications/);
    await f.toggle(false);
    const retry = f.toggle(true);
    f.respond(1, '<p>Recovered</p>');
    await retry;
    assert.equal(f.preview.innerHTML, '<p>Recovered</p>');
});

test('a stale notification request cannot overwrite the newer preview', async () => {
    const f = previewFixture();
    const old = f.toggle(true);
    await f.toggle(false);
    const fresh = f.toggle(true);
    f.respond(1, '<p>Latest notifications</p>');
    await fresh;
    f.respond(0, '<p>Outdated notifications</p>');
    await old;
    assert.equal(f.preview.innerHTML, '<p>Latest notifications</p>');
});

test('an outdated failure cannot erase a newer successful preview', async () => {
    const f = previewFixture();
    const old = f.toggle(true);
    await f.toggle(false);
    const fresh = f.toggle(true);
    f.respond(1, '<p>Latest notifications</p>');
    await fresh;
    f.requests[0].reject(new Error('Old request failed'));
    await old;
    assert.equal(f.preview.innerHTML, '<p>Latest notifications</p>');
});
