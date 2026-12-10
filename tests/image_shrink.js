/*
Checks picture preparation with example files and a pretend browser.
Run with: node tests/image_shrink.js
No database or real uploads are used.
*/
const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync('assets/js/app.js', 'utf8');
const start = source.indexOf('    var SHRINK_TO_SIDE = 2000;');
const end = source.lastIndexOf('\n})();');
if (start < 0 || end < start) {
    throw new Error('Picture preparation code was not found.');
}

// These simple examples act like browser file inputs, images and a canvas.
const status = { textContent: '' };
const buttonStatus = { textContent: '' };
const jobs = [];
const form = {
    handlers: {},
    sent: [],
    getAttribute: () => '100',
    addEventListener(name, callback) { this.handlers[name] = callback; },
    requestSubmit(button) { this.sent.push(button); },
};
const input = {
    files: [],
    attributes: {},
    previews: 0,
    matches: () => true,
    getAttribute(name) { return this.attributes[name]; },
    setAttribute(name, value) { this.attributes[name] = value; },
    removeAttribute(name) { delete this.attributes[name]; },
    dispatchEvent(event) {
        event.target = this;
        form.handlers.change(event);
        if (!event.stopped) { this.previews++; }
    },
};
class ExampleEvent {
    constructor(name) { this.name = name; this.stopped = false; }
    stopImmediatePropagation() { this.stopped = true; }
    preventDefault() { this.prevented = true; }
}
class ExampleTransfer {
    constructor() {
        this.files = [];
        this.items = { add: file => this.files.push(file) };
    }
}
class ExampleFile {
    constructor(parts, name, options) {
        this.size = parts[0].size;
        this.name = name;
        this.type = options.type;
        this.lastModified = options.lastModified;
    }
}
class ExampleImage {
    set src(file) {
        jobs.push(() => {
            if (file.broken) { this.onerror(); return; }
            this.naturalWidth = file.width;
            this.naturalHeight = file.height;
            this.onload();
        });
    }
}
const canvases = [];
const document = {
    createElement() {
        const canvas = {
            width: 0,
            height: 0,
            getContext() { return { fillRect() {}, drawImage() {} }; },
            toBlob(callback, type, quality) {
                canvases.push([this.width, this.height, quality]);
                jobs.push(() => callback({ size: quality > 0.6 ? 150 : 80 }));
            },
        };
        return canvas;
    },
};
const context = {
    document,
    Image: ExampleImage,
    File: ExampleFile,
    DataTransfer: ExampleTransfer,
    Event: ExampleEvent,
    WeakMap,
    URL: { createObjectURL: file => file, revokeObjectURL() {} },
    console,
    $$: (selector) => {
        if (selector === 'form') { return [form]; }
        if (selector === '[data-shrink-status]') { return [status, buttonStatus]; }
        return [input];
    },
};
vm.runInNewContext(source.slice(start, end), context);

function select(files) {
    input.files = files;
    const event = new ExampleEvent('change');
    input.dispatchEvent(event);
    return event;
}
function finishJobs() {
    while (jobs.length > 0) { jobs.shift()(); }
}
function check(name, correct) {
    if (!correct) { throw new Error('FAIL: ' + name); }
    console.log('PASS: ' + name);
}
function picture(name, type, size, width, height) {
    return { name, type, size, width, height, lastModified: 123 };
}

// A normal picture stays exactly as it was.
const small = picture('small.png', 'image/png', 80, 800, 600);
select([small]);
finishJobs();
check('Small picture is unchanged', input.files[0] === small && status.textContent === '');

// A large picture is prepared before the queued Publish button is sent.
const large = picture('large.png', 'image/png', 200, 4000, 3000);
select([large]);
const submit = new ExampleEvent('submit');
submit.submitter = 'publish';
form.handlers.submit(submit);
check('Submit waits while the picture is prepared', submit.prevented && form.sent.length === 0 && status.textContent === buttonStatus.textContent);
finishJobs();
check('Large picture is resized and compressed', input.files[0].size === 80 && input.files[0].name === 'large.jpg' && canvases[0][0] === 2000 && canvases[0][1] === 1500);
check('The chosen button is sent after preparation', form.sent[0] === 'publish' && input.previews === 2);

// A heavy file can need compression even when its dimensions are already small.
const heavy = picture('heavy.png', 'image/png', 200, 1200, 800);
select([heavy]);
finishJobs();
check('Oversized file with smaller dimensions is compressed', input.files[0].size === 80 && input.files[0].name === 'heavy.jpg');

// Two step photos are prepared in order and both remain selected.
select([large, heavy]);
finishJobs();
check('Multiple step photos stay together', input.files.length === 2 && input.files[0].name === 'large.jpg' && input.files[1].name === 'heavy.jpg');

// A GIF is left for the server to reject, not converted into an accepted JPEG.
const gif = picture('picture.gif', 'image/gif', 200, 4000, 3000);
select([gif]);
finishJobs();
check('Other file types are not converted', input.files[0] === gif);

// An older selection must not replace a newer choice after it finishes.
const newer = picture('newer.jpg', 'image/jpeg', 80, 800, 600);
select([large]);
select([newer]);
finishJobs();
check('A newer selection is kept', input.files[0] === newer);

// Broken files keep their normal server checks, and a waiting form is not sent.
const broken = picture('broken.jpg', 'image/jpeg', 200, 4000, 3000);
broken.broken = true;
select([broken]);
const brokenSubmit = new ExampleEvent('submit');
brokenSubmit.submitter = 'save';
form.handlers.submit(brokenSubmit);
finishJobs();
check('Preparation failure is visible and stops the waiting submit', status.textContent.includes('Could not prepare') && form.sent.length === 1 && input.files[0] === broken);
