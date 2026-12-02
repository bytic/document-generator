const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');
const path = require('node:path');

const script = fs.readFileSync(path.join(__dirname, '../../resources/assets/js/letter-editor.js'), 'utf8');

function setup(fetch, options = {}) {
    function element() {
        return {
            listeners: {}, children: [], elements: [], dataset: {},
            addEventListener(name, callback) { this.listeners[name] = callback; },
            setAttribute() {},
            appendChild(child) { this.children.push(child); },
            querySelector() { return null; }
        };
    }
    const nodes = {};
    ['payload', 'save', 'remove', 'pages-nav', 'fields-palette', 'pages', 'form', 'sidebar-header'].forEach(name => {
        nodes['.dg-pdf-editor__' + name] = element();
    });
    nodes['.dg-pdf-editor__payload'].textContent = JSON.stringify(options.payload || {});
    const frames = options.frames || [];
    const root = {
        dataset: { saveUrl: '/save' },
        querySelector(selector) { return nodes[selector] || null; },
        querySelectorAll(selector) { return selector === 'iframe[data-pdf-fragment]' ? frames : []; }
    };
    const document = {
        querySelectorAll() { return [root]; },
        createElement: element,
        addEventListener() {}
    };
    const URL = { createObjectURL: () => 'blob:pdf' };
    vm.runInNewContext(script, { document, fetch, Blob, URL });
    return { button: nodes['.dg-pdf-editor__save'], status: nodes['.dg-pdf-editor__sidebar-header'].children[0] };
}

test('save displays progress and retains confirmation after rendering', async () => {
    let resolve;
    const { button, status } = setup(() => new Promise(done => { resolve = done; }));
    button.listeners.click();
    assert.equal(button.disabled, true);
    assert.equal(status.textContent, 'Saving…');
    resolve({ ok: true, json: async () => ({ fields: [], availableFields: [] }) });
    await new Promise(setImmediate);
    assert.equal(status.textContent, 'Layout saved.');
    assert.equal(button.disabled, false);
});

test('HTTP errors do not display a success message', async () => {
    const { button, status } = setup(async () => ({ ok: false, json: async () => ({ fields: [] }) }));
    button.listeners.click();
    await new Promise(setImmediate);
    assert.equal(status.textContent, 'Failed to save layout.');
    assert.equal(button.disabled, false);
});

test('invalid save responses do not display a success message', async () => {
    const { button, status } = setup(async () => ({ ok: true, json: async () => ({}) }));
    button.listeners.click();
    await new Promise(setImmediate);
    assert.equal(status.textContent, 'Failed to save layout.');
    assert.equal(button.disabled, false);
});
test('PDF preview frames load the PDF through a blob URL', async () => {
    const requests = [];
    const frame = { src: '', getAttribute: () => '#page=1&toolbar=0' };
    const { status } = setup(async (url, init) => {
        requests.push([url, init]);
        return { ok: true, blob: async () => new Blob(['%PDF']) };
    }, { payload: { pdfSource: '/letters/editor_pdf?id=16' }, frames: [frame] });
    await new Promise(setImmediate);
    assert.equal(requests.length, 1);
    assert.equal(requests[0][0], '/letters/editor_pdf?id=16');
    assert.equal(requests[0][1].credentials, 'same-origin');
    assert.equal(frame.src, 'blob:pdf#page=1&toolbar=0');
    assert.equal(status.textContent, undefined);
});

test('PDF preview load errors are reported', async () => {
    const frame = { src: '', getAttribute: () => '#page=1' };
    const { status } = setup(async () => ({ ok: false }), { payload: { pdfSource: '/pdf' }, frames: [frame] });
    await new Promise(setImmediate);
    assert.equal(frame.src, '');
    assert.equal(status.textContent, 'Unable to load the PDF preview.');
});
