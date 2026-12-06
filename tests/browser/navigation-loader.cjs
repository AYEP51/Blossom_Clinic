const fs = require('fs');
const vm = require('vm');
const assert = require('node:assert/strict');
const listeners = {}, windowListeners = {}, timers = new Map();
let nextId = 0, stopped = false, loader;
const message = {}, content = { append(button) { this.button = button; } };
function element() {
  return { hidden: false, classList: { remove() {} }, setAttribute() {},
    addEventListener(type, fn) { this[type] = fn; },
    querySelector(selector) { return selector.endsWith('> span') ? message : content; } };
}
const document = {
  documentElement: { dataset: {} }, readyState: 'complete',
  createElement: element, querySelectorAll: () => [], querySelector: () => null,
  body: { append(node) { loader = node; } },
  addEventListener(type, fn) { listeners[type] = fn; }
};
const window = { setTimeout(fn, ms) { const id = ++nextId; timers.set(id, { fn, ms }); return id; },
  addEventListener(type, fn) { windowListeners[type] = fn; }, stop() { stopped = true; } };
const tasks = [];
vm.runInNewContext(fs.readFileSync('public/js/blossom-ui.js', 'utf8'), {
  document, window, localStorage: { setItem() {} }, URL,
  location: { href: 'http://localhost/dashboard', origin: 'http://localhost', pathname: '/dashboard', search: '' },
  clearTimeout(id) { timers.delete(id); }, queueMicrotask(fn) { tasks.push(fn); }
});
function flush() { while(tasks.length) tasks.shift()(); }
function tick(ms) { for (const [id, timer] of [...timers]) if(timer.ms === ms) { timers.delete(id); timer.fn(); } }
const link = { href: 'http://localhost/appointments', hasAttribute: () => false };
function click() { const event = { target: { closest: () => link }, button: 0 }; listeners.click(event); return event; }
assert.equal(loader.hidden, true);
click(); flush(); tick(250);
assert.equal(loader.hidden, false, 'Native navigation shows loader');
tick(20000);
assert.equal(loader.hidden, false, 'Slow navigation never flashes outgoing page');
assert.equal(content.button, undefined, 'No cancel button is added');
windowListeners.pageshow();
assert.equal(loader.hidden, true, 'Back/forward restore clears loader');
const intercepted = click(); intercepted.defaultPrevented = true; flush(); tick(250);
assert.equal(loader.hidden, true, 'Intercepted links do not show navigation loader');
const submit = { target: {} }; listeners.submit(submit); submit.defaultPrevented = true; flush(); tick(250);
assert.equal(loader.hidden, true, 'AJAX submissions do not show navigation loader');
console.log('PASS: navigation, slow response, history restore, intercepted link, AJAX submission, no cancel button');
