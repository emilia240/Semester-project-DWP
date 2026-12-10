/*
Checks opening and closing the comment emoji picker.
Run with: node tests/emoji_picker.js
No database or browser is needed.
*/
const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync('assets/js/app.js', 'utf8');
const start = source.indexOf('        /* The emoji button opens the box with emojis.');
const end = source.indexOf("        editor.addEventListener('input'", start);
if (start < 0 || end < 0) {
    throw new Error('Emoji picker code was not found.');
}

// These objects stand in for the button, panel and comment box.
function element() {
    return {
        hidden: true,
        attributes: {},
        handlers: {},
        addEventListener(name, callback) { this.handlers[name] = callback; },
        setAttribute(name, value) { this.attributes[name] = value; },
        focus() { this.focused = true; },
    };
}
const toggle = element();
const panel = element();
const emoji = element();
const box = element();
const document = element();
box.contains = target => target === toggle || target === panel || target === emoji;

const context = {
    box,
    document,
    $: selector => selector === '[data-emoji-toggle]' ? toggle : panel,
    $$: () => [emoji],
};
vm.runInNewContext(source.slice(start, end), context);

function check(name, correct) {
    if (!correct) { throw new Error('FAIL: ' + name); }
    console.log('PASS: ' + name);
}

check('The button appears when JavaScript is available', !toggle.hidden);
toggle.handlers.click();
check('The picker opens', !panel.hidden && toggle.attributes['aria-expanded'] === 'true');
box.handlers.keydown({ key: 'Escape', target: toggle });
check('Escape from the button closes the picker and returns focus', panel.hidden && toggle.focused && toggle.attributes['aria-expanded'] === 'false');
toggle.handlers.click();
emoji.handlers.click();
check('Choosing an emoji closes the picker', panel.hidden);
toggle.handlers.click();
document.handlers.click({ target: {} });
check('Clicking outside closes the picker', panel.hidden);
