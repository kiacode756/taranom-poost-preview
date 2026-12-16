const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const listeners = {};
const attributes = { 'data-admin-theme': 'dark' }; // Simulate the early head-script restore.
const storage = new Map();

function makeNode() {
  return {
    hidden: false,
    attrs: {},
    setAttribute(name, value) { this.attrs[name] = String(value); },
    addEventListener(name, callback) { this['on' + name] = callback; }
  };
}

const lightIcon = makeNode();
const darkIcon = makeNode();
const lightLabel = makeNode();
const darkLabel = makeNode();
const toggle = makeNode();
toggle.querySelector = selector => ({
  '[data-theme-icon-light]': lightIcon,
  '[data-theme-icon-dark]': darkIcon,
  '[data-theme-label-light]': lightLabel,
  '[data-theme-label-dark]': darkLabel
}[selector] || null);

const root = {
  getAttribute(name) { return attributes[name] || null; },
  setAttribute(name, value) { attributes[name] = String(value); }
};
const documentMock = {
  activeElement: null,
  documentElement: root,
  addEventListener(name, callback) { (listeners[name] ||= []).push(callback); },
  querySelectorAll() { return []; },
  querySelector(selector) { return selector === '[data-theme-toggle]' ? toggle : null; }
};
const context = {
  document: documentMock,
  window: { confirm: () => true },
  URL: { createObjectURL: () => 'blob:test', revokeObjectURL() {} },
  localStorage: {
    getItem(key) { return storage.has(key) ? storage.get(key) : null; },
    setItem(key, value) { storage.set(key, String(value)); }
  },
  console
};

const source = fs.readFileSync(path.join(__dirname, '../assets/js/app.js'), 'utf8');
vm.runInNewContext(source, context);

const domReady = listeners.DOMContentLoaded;
assert.ok(domReady && domReady.length >= 1, 'DOMContentLoaded handlers should be registered');
const themeReady = domReady.find(handler => handler.toString().includes('[data-theme-toggle]'));
assert.ok(themeReady, 'Admin theme handler should be registered');
themeReady();

assert.equal(attributes['data-admin-theme'], 'dark');
assert.equal(toggle.attrs['aria-pressed'], 'true');
assert.equal(toggle.attrs['aria-label'], 'فعال‌سازی حالت روشن');
assert.equal(lightIcon.hidden, true);
assert.equal(darkIcon.hidden, false);
assert.equal(lightLabel.hidden, true);
assert.equal(darkLabel.hidden, false);

toggle.onclick();
assert.equal(attributes['data-admin-theme'], 'light');
assert.equal(storage.get('taranom-admin-theme'), 'light');
assert.equal(toggle.attrs['aria-pressed'], 'false');
assert.equal(lightIcon.hidden, false);
assert.equal(darkIcon.hidden, true);

toggle.onclick();
assert.equal(attributes['data-admin-theme'], 'dark');
assert.equal(storage.get('taranom-admin-theme'), 'dark');
assert.equal(toggle.attrs['aria-pressed'], 'true');

console.log('Admin theme toggle tests passed (restore, toggle, persist, accessibility state).');
