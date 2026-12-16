const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const handlers = {};
const documentMock = {
  activeElement: null,
  addEventListener(name, callback) { handlers[name] = callback; },
  querySelectorAll() { return []; }
};
const context = {
  document: documentMock,
  window: { confirm: () => true },
  URL: { createObjectURL: () => 'blob:test', revokeObjectURL() {} },
  console
};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname, '../assets/js/app.js'), 'utf8'), context);

function formatInput(value) {
  const input = {
    value,
    selectionStart: String(value).length,
    setSelectionRange(start) { this.selectionStart = start; },
    matches(selector) { return selector === '[data-money-input]'; }
  };
  documentMock.activeElement = input;
  handlers.input({ target: input });
  return input.value;
}

assert.equal(formatInput('1250000'), '1,250,000');
assert.equal(formatInput('۱۲۳۴۵۶۷'), '1,234,567');
assert.equal(formatInput('١٢٣٤٥٦٧٨'), '12,345,678');
assert.equal(formatInput('990000'), '990,000');
assert.equal(formatInput(''), '');
console.log('Browser money formatting tests passed (5 cases).');
