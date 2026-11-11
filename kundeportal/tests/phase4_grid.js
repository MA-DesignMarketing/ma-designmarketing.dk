'use strict';
// Tester hændelseslogikken uden eksterne biblioteker; erstatter ikke browsertest.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
let checks = 0;
const test = (condition) => { assert.ok(condition); checks++; };
const events = {};
const message = { textContent: '' };
const grid = {
  children: [],
  addEventListener: (name, fn) => { events[name] = fn; },
  insertBefore(card, reference) {
    const old = this.children.indexOf(card);
    if (old >= 0) this.children.splice(old, 1);
    const index = reference === null ? this.children.length : this.children.indexOf(reference);
    this.children.splice(index, 0, card);
  },
};
const card = (id) => ({
  dataset: { postId: id },
  classList: { values: new Set(), add(value) { this.values.add(value); }, remove(value) { this.values.delete(value); } },
  position: { value: 0 },
  querySelector() { return this.position; },
  closest(selector) { return selector === '.post-card' ? this : null; },
  get nextSibling() { return this.nextElementSibling; },
  get previousElementSibling() { return grid.children[grid.children.indexOf(this) - 1] || null; },
  get nextElementSibling() { return grid.children[grid.children.indexOf(this) + 1] || null; },
});
const a = card('1'), b = card('2'), c = card('3');
grid.children = [a,b,c];
const document = {
  documentElement: { classList: { add() {} } },
  querySelectorAll() { return []; },
  querySelector(selector) { return selector === '[data-sort-grid]' ? grid : selector === '[data-sort-message]' ? message : null; },
};
vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../public/assets/js/app.js'),'utf8'), { document });
const button = (owner,direction) => ({ dataset: { move:direction }, focused:false, closest(selector) { return selector === '[data-move]' ? this : owner; }, focus() { this.focused = true; } });
let down = button(a,'down'); events.click({ target:down });
test(grid.children.map(x=>x.dataset.postId).join(',') === '2,1,3');
test(down.focused);
test(grid.children.map(x=>x.position.value).join(',') === '1,2,3');
let up = button(a,'up'); events.click({ target:up });
test(grid.children[0] === a);
test(message.textContent.includes('Husk at gemme'));
let transfer = {};
events.dragstart({ target:a, dataTransfer:{ setData:(type,value)=>{transfer[type]=value;} } });
test(transfer['text/plain'] === '1' && a.classList.values.has('is-dragging'));
let prevented=false; events.dragover({preventDefault(){prevented=true;}}); test(prevented);
events.drop({target:c,preventDefault(){}}); test(grid.children.map(x=>x.dataset.postId).join(',') === '2,3,1');
events.dragend(); test(!a.classList.values.has('is-dragging'));
events.dragstart({target:a,dataTransfer:{setData(){}}});events.drop({target:b,preventDefault(){}});events.dragend();
test(grid.children.map(x=>x.dataset.postId).join(',') === '1,2,3');
events.click({target:button(a,'up')});test(grid.children[0]===a);
events.click({target:button(c,'down')});test(grid.children[2]===c);
console.log(checks+' sorterings-tjek bestået (hændelseslogik, ikke browserlayout).');
