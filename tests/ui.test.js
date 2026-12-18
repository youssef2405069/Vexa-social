'use strict';

const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');

function script(name, environment) {
    const path = join(__dirname, '..', 'assets', name);
    vm.runInNewContext(readFileSync(path, 'utf8'), environment, { filename: path });
}

function field() {
    return {
        value: '',
        events: {},
        addEventListener(name, listener) { this.events[name] = listener; },
    };
}

test('moderation filters combine text and status and handle zero matches', () => {
    const controls = { hidden: true };
    const search = field();
    const status = field();
    const result = {};
    const rows = [
        { dataset: { adminRow: 'normal' }, querySelector: () => ({textContent: 'Visible post by Sam'}) },
        { dataset: { adminRow: 'restricted' }, querySelector: () => ({textContent: 'Hidden post by Pat'}) },
    ];
    const lookup = {
        '[data-admin-controls]': controls,
        '[data-admin-search]': search,
        '[data-admin-status]': status,
        '[data-admin-result]': result,
    };
    const panel = { querySelector: key => lookup[key], querySelectorAll: () => rows };

    script('admin.js', {
        document: {
            querySelectorAll: selector => selector === '.admin-panels details' ? [panel] : [],
            getElementById: () => null,
        },
        location: { hash: '' },
        window: { addEventListener() {} },
        HTMLDetailsElement: class {},
    });

    assert.equal(controls.hidden, false);
    assert.equal(result.textContent, 'Showing 2 of 2');

    search.value = 'SAM';
    search.events.input();
    assert.deepEqual(rows.map(row => row.hidden), [false, true]);

    status.value = 'restricted';
    status.events.change();
    assert.equal(result.textContent, 'No records match these filters.');
    assert.deepEqual(rows.map(row => row.hidden), [true, true]);

    search.value = '';
    search.events.input();
    assert.deepEqual(rows.map(row => row.hidden), [true, false]);
});

test('admin sections open on direct links, hash navigation and clicks', () => {
    class Details {}
    const panels = { posts: new Details(), comments: new Details() };
    const events = {};
    const location = { hash: '#posts' };
    const jump = { hash: '#posts', addEventListener: (name, listener) => { events[name] = listener; } };
    script('admin.js', {
        document: {
            querySelectorAll: selector => selector === '[data-admin-jump]' ? [jump] : [],
            getElementById: id => panels[id] ?? null,
        },
        location,
        window: { addEventListener: (name, listener) => { events[name] = listener; } },
        HTMLDetailsElement: Details,
    });

    assert.equal(panels.posts.open, true);
    location.hash = '#comments';
    events.hashchange();
    assert.equal(panels.comments.open, true);
    panels.posts.open = false;
    events.click();
    assert.equal(panels.posts.open, true);
});

test('notification polling avoids parallel requests and keeps a focused link', async () => {
    let timer;
    let focus;
    const requests = [];
    const listeners = {};
    const badge = {};
    const list = { innerHTML: 'original', contains: value => value != null && value === focus };
    const document = {
        hidden: false,
        activeElement: null,
        querySelector: selector => ({
            '#alert-count': badge,
            '#notice-list[data-live]': list,
        })[selector],
        addEventListener: (name, listener) => { listeners[name] = listener; },
    };
    const fetch = route => new Promise((resolve, reject) => requests.push({route, resolve, reject}));
    const tick = () => new Promise(resolve => setImmediate(resolve));
    const ok = (unread, html) => ({ ok: true, json: async () => ({unread, list: html}) });
    script('site.js', {
        document,
        fetch,
        setInterval: (callback, ms) => { assert.equal(ms, 4000); timer = callback; },
    });

    assert.equal(requests.length, 1);
    assert.match(requests[0].route, /page=alerts&list=1$/);
    await timer();
    assert.equal(requests.length, 1);

    focus = {};
    document.activeElement = focus;
    requests[0].resolve(ok(3, 'new notifications'));
    await tick();
    assert.equal(badge.textContent, '(3)');
    assert.equal(list.innerHTML, 'original');

    document.activeElement = null;
    const next = timer();
    requests[1].resolve(ok(0, 'new notifications'));
    await next;
    assert.equal(badge.textContent, '');
    assert.equal(list.innerHTML, 'new notifications');

    document.hidden = true;
    await timer();
    assert.equal(requests.length, 2);
    document.hidden = false;
    const resumed = listeners.visibilitychange();
    requests[2].reject(new Error('Service unavailable'));
    await resumed;
    const retry = timer();
    requests[3].resolve(ok(1, 'after retry'));
    await retry;
    assert.equal(badge.textContent, '(1)');
});

test('share controls provide a copy fallback and require confirmation on destructive forms', async () => {
    const events = {};
    const status = {};
    const share = { value: 'index.php?page=post&id=1', focus() {}, select() { this.selected = true; },
                    addEventListener: (name, listener) => { events[name] = listener; } };
    const copy = { hidden: true, addEventListener: (name, listener) => { events[name] = listener; } };
    const elements = { '[data-share]': share, '#copy-link': copy, '#copy-status': status };
    let prevented = false;
    script('site.js', {
        document: {
            querySelector: selector => elements[selector],
            addEventListener: (name, listener) => { events[name] = listener; },
        },
        location: { href: 'http://localhost/Vexa-social/index.php?page=post' },
        navigator: { clipboard: { writeText: async () => { throw new Error('Unavailable'); } } },
        URL,
        confirm: () => false,
    });
    assert.equal(copy.hidden, false);
    assert.match(share.value, /^http:\/\/localhost\/Vexa-social\//);
    await events.click();
    assert.equal(share.selected, true);
    assert.match(status.textContent, /Link selected/);
    events.submit({ target: { matches: () => true }, preventDefault: () => { prevented = true; } });
    assert.equal(prevented, true);
});
