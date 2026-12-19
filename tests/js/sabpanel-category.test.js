const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '../../templates/nova/js/sabpanel.js'), 'utf8');

function createPanel(savedCategory, storageAvailable = true) {
    let stored = savedCategory;
    let selected = '';
    let changeHandler;
    let chosen = false;
    let options = [{value: ''}];
    const ready = [];

    const select = {
        length: 1,
        val(value) {
            if (value === undefined) { return selected; }
            selected = value;
            return this;
        },
        data() { return 'Default'; },
        on(event, handler) {
            if (event === 'change') { changeHandler = handler; }
            return this;
        },
        toggleClass(name, value) {
            if (name === 'chosen') { chosen = value; }
            return this;
        },
        trigger(event) {
            if (event === 'change' && changeHandler) { changeHandler(); }
            return this;
        },
        find(selector) {
            const matches = selector === 'option:not([value=""])'
                ? options.filter(option => option.value !== '')
                : options;
            return {
                remove() { options = options.filter(option => !matches.includes(option)); },
                filter(callback) {
                    return {length: matches.filter(option => callback.call(option)).length};
                },
            };
        },
    };

    function $(selector) {
        if (typeof selector === 'function') { ready.push(selector); return; }
        if (selector === '.sabStatusBar select[name=sabCategory]') { return select; }
        if (selector === '<option></option>') {
            const option = {value: ''};
            return {
                val(value) { option.value = value; return this; },
                text() { return this; },
                appendTo() { options.push(option); return this; },
            };
        }
        throw new Error('Unexpected selector: ' + selector);
    }

    $.isArray = Array.isArray;
    $.map = (items, callback) => items.map(callback);
    $.each = (items, callback) => items.forEach((value, index) => callback(index, value));
    $.getJSON = (url, callback) => callback({categories: ['*', 'films']});

    const sandbox = {
        $,
        localStorage: {
            getItem() {
                if (!storageAvailable) { throw new Error('Storage unavailable'); }
                return stored;
            },
            setItem(key, value) {
                if (!storageAvailable) { throw new Error('Storage unavailable'); }
                stored = value;
            },
        },
    };
    vm.runInNewContext(source, sandbox);
    sandbox.sabBaseURL = () => '?';
    sandbox.sabBarOpen = () => false;
    ready[1]();

    return {
        load: () => sandbox.sabLoadCategories(),
        selected: () => sandbox.sabSelectedCategory(),
        display: () => selected,
        stored: () => stored,
        chosen: () => chosen,
        choose: value => select.val(value).trigger('change'),
    };
}

const removed = createPanel('removed');
removed.load();
assert.strictEqual(removed.display(), '');
assert.strictEqual(removed.selected(), '');
assert.strictEqual(removed.stored(), '');
assert.strictEqual(removed.chosen(), false);

const valid = createPanel('films');
valid.load();
assert.strictEqual(valid.display(), 'films');
assert.strictEqual(valid.selected(), 'films');
assert.strictEqual(valid.stored(), 'films');

const unavailable = createPanel(null, false);
unavailable.load();
unavailable.choose('films');
assert.strictEqual(unavailable.selected(), 'films');
unavailable.choose('');
assert.strictEqual(unavailable.selected(), '');

console.log('SABnzbd category tests passed');
