'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../assets/privacy-lite-video-embeds.js'), 'utf8');
const timers = [];
const classes = new Set();
let clickHandler;
let insertedIframe;
const wrapper = {
  classList: {
    contains: name => classes.has(name),
    add: name => classes.add(name)
  },
  getAttribute(name) {
    return {
      'data-plve-video-id': 'dQw4w9WgXcQ',
      'data-plve-list': 'PLUl4u3cNGP63WbdFxL8giv4yhgdMGaZNA',
      'data-plve-index': '2',
      'data-plve-autoplay': '1',
      'data-plve-start': '45'
    }[name] || null;
  },
  set innerHTML(value) {
    assert.equal(value, '');
    button.parentNode = null;
  },
  appendChild(iframe) { insertedIframe = iframe; }
};
const button = {
  parentNode: wrapper,
  closest(selector) { return selector === '.plve-video__button' ? this : wrapper; }
};
const document = {
  activeElement: button,
  readyState: 'complete',
  addEventListener(type, handler) { if (type === 'click') clickHandler = handler; },
  createElement(tag) {
    assert.equal(tag, 'iframe');
    return {
      focus() { document.activeElement = this; },
      contentWindow: { focus() { this.focused = true; } }
    };
  }
};
vm.runInNewContext(source, {
  document,
  window: { setTimeout: callback => timers.push(callback) }
});
const event = { target: button, preventDefault() {} };
clickHandler(event);
assert.equal(button.parentNode, wrapper, 'Later document click listeners must still see the button parent');
assert.equal(button.parentNode.getAttribute('data-lbwps-width'), null);
clickHandler(event);
assert.equal(timers.length, 1, 'Repeated activation must schedule only one player');
timers.shift()();
assert.equal(button.parentNode, null);
assert.match(insertedIframe.src, /youtube-nocookie\.com\/embed\/dQw4w9WgXcQ/);
assert.match(insertedIframe.src, /start=45/);
assert.equal(document.activeElement, insertedIframe, 'Focus must transfer to the inserted player');
insertedIframe.onload();
assert.equal(insertedIframe.contentWindow.focused, true, 'Keyboard input must reach the loaded player document');
document.activeElement = {};
insertedIframe.contentWindow.focused = false;
insertedIframe.onload();
assert.equal(insertedIframe.contentWindow.focused, false, 'A late load must respect focus moved elsewhere');
assert.equal(new URL(insertedIframe.src).searchParams.get('list'), 'PLUl4u3cNGP63WbdFxL8giv4yhgdMGaZNA');
assert.equal(new URL(insertedIframe.src).searchParams.get('index'), '2');
console.log('PASS keyboard click preserves the target for other listeners and creates one player');

classes.clear();
button.parentNode = wrapper;
document.activeElement = button;
wrapper.getAttribute = name => ({
  'data-plve-provider': 'vimeo',
  'data-plve-video-id': '76979871',
  'data-plve-hash': 'f1a2b3c4d5',
  'data-plve-autoplay': '0',
  'data-plve-start': '12'
})[name] || null;
clickHandler(event);
timers.shift()();
const vimeo = new URL(insertedIframe.src);
assert.equal(vimeo.origin, 'https://player.vimeo.com');
assert.equal(vimeo.pathname, '/video/76979871');
assert.equal(vimeo.searchParams.get('dnt'), '1');
assert.equal(vimeo.searchParams.get('h'), 'f1a2b3c4d5');
assert.notEqual(vimeo.searchParams.get('autoplay'), '1');
assert.equal(vimeo.hash, '#t=12s');
console.log('PASS Vimeo DNT, unlisted hash, autoplay preference and start time');

for (const provider of ['youtube', 'vimeo']) {
  classes.clear();
  classes.add('plve-video--cover');
  wrapper.getAttribute = name => ({
    'data-plve-provider': provider,
    'data-plve-video-id': provider === 'youtube' ? 'M7lc1UVf-VE' : '76979871',
    'data-plve-autoplay': '1'
  })[name] || null;
  clickHandler(event);
  timers.shift()();
  const params = new URL(insertedIframe.src).searchParams;
  assert.equal(params.get(provider === 'youtube' ? 'mute' : 'muted'), '1');
  assert.equal(params.get('loop'), '1');
  if (provider === 'youtube') assert.equal(params.get('playlist'), 'M7lc1UVf-VE');
  if (provider === 'vimeo') assert.equal(params.get('dnt'), '1');
}
console.log('PASS Cover playback is muted and loops');
