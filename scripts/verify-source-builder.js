#!/usr/bin/env node
'use strict';

// Exercise the shipped Builder helpers/component without a WordPress or DOM mock framework.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const code = fs.readFileSync(path.join(__dirname, '../admin/assets/builder.js'), 'utf8');
const helpers = code.slice(code.indexOf('\tfunction sourceForConfig('), code.indexOf('\n\t/**\n\t * Safe copy'));
const picker = code.slice(code.indexOf('\tfunction SourcePicker('), code.indexOf('\n\t/**\n\t * Content Tab:'));
const state = [];
let cursor = 0;
const context = {
  __: text => text, sprintf: (text, ...args) => args.reduce((value, arg) => value.replace('%s', arg), text),
  wp: { blocks: { getBlockType: () => null } }, Fragment: 'Fragment', SelectControl: 'SelectControl',
  Notice: 'Notice', Modal: 'Modal', Button: 'Button', serialize: blocks => JSON.stringify(blocks),
  useState(value) { const index = cursor++; if (!(index in state)) state[index] = value; return [state[index], next => { state[index] = next; }]; },
  el: (type, props, ...children) => ({ type, props: props || {}, children: children.flat().filter(Boolean) }),
};
vm.runInNewContext(helpers + picker + '\nthis.api = { sourceForConfig, sourceSupportsFacet, sourceSupportsBlock, sourceChangeIssues, taxonomyChoices, SourcePicker };', context);
const api = context.api;
const plain = value => JSON.parse(JSON.stringify(value));
const posts = { id: 'wordpress/posts', schema_version: 1, label: 'WordPress', available: true, capabilities: ['taxonomy', 'search'], post_types: [] };
const woo = { id: 'woocommerce/products', schema_version: 1, label: 'Woo', available: true, capabilities: ['taxonomy', 'search', 'woo-fields', 'woo-query'], post_types: ['product'] };
const metadata = { sources: [posts, woo] };
const original = { query: { post_type: 'post', tax_query: [{ taxonomy: 'category', terms: [7] }] }, facets: [{ type: 'meta-filter', meta_key: 'price', extra: 'keep' }], premium_unknown: { nested: ['keep'] } };
const before = JSON.stringify(original);
assert.equal(api.sourceForConfig(original, metadata).id, posts.id);
assert.equal(JSON.stringify(original), before, 'Legacy inference never adds a saved source');
assert.equal(api.sourceForConfig({ query: { post_type: ['product'] } }, metadata).id, woo.id);
assert.equal(api.sourceForConfig({ ...original, source: { id: 'unknown/provider', schema_version: 1 } }, metadata).available, false);
assert.equal(api.sourceForConfig({ ...original, source: { id: posts.id, schema_version: 2 } }, metadata).available, false);
assert(api.sourceSupportsFacet(posts, 'taxonomy-checkbox'));
assert(!api.sourceSupportsFacet(posts, 'woo-price-range'));
assert(!api.sourceSupportsFacet({ ...posts, available: false }, 'search'));
assert(api.sourceSupportsFacet(posts, 'reset'));
assert(api.sourceSupportsBlock(woo, { name: 'gridmaster-pro/product-price' }));
assert(!api.sourceSupportsBlock(posts, { name: 'gridmaster-pro/product-price' }));
assert(!api.sourceSupportsBlock(woo, { name: 'gridmaster-pro/product-rating' }), 'Free Woo basics do not imply loaded premium card modules');
assert(api.sourceSupportsBlock(posts, { name: 'third-party/card-element' }), 'Unknown extension elements are preserved without guessing their capabilities');
const taxMetadata = { taxonomies: [{ name: 'category', label: 'Categories', post_types: ['post'] }, { name: 'product_cat', label: 'Product categories', post_types: ['product'] }] };
assert.deepEqual(plain(api.taxonomyChoices({ query: { post_type: 'product' } }, taxMetadata)).map(option => option.value), ['product_cat']);
assert.equal(api.taxonomyChoices({ query: { post_type: 'product' } }, taxMetadata, 'category')[0].disabled, true, 'An incompatible saved taxonomy stays visible instead of being replaced');
assert(plain(api.sourceChangeIssues(original, [], woo, taxMetadata)).some(issue => issue.includes('Taxonomy category')), 'Source review exposes retained taxonomy constraints');
const blocks = [{ name: 'gridmaster/card', innerBlocks: [{ name: 'gridmaster-pro/card-video', attributes: { private_config: 'retain' } }] }];
const issues = plain(api.sourceChangeIssues(original, blocks, woo));
assert(issues.some(issue => issue.includes('Post types')) && issues.some(issue => issue.includes('meta-filter')) && issues.some(issue => issue.includes('card-video')));
let saved;
const props = { config: original, metadata, blocks, title: 'Original', setConfig: callback => { saved = callback(original); } };
const find = (tree, predicate) => predicate(tree) ? tree : tree.children?.map(child => find(child, predicate)).find(Boolean);
const render = () => { cursor = 0; return api.SourcePicker(props); };
let tree = render();
find(tree, item => item.type === 'SelectControl').props.onChange(woo.id);
tree = render();
assert(find(tree, item => item.type === 'Modal'), 'Changing a source opens review before any mutation');
assert.equal(saved, undefined);
find(tree, item => item.type === 'Button' && item.children.includes('Keep current source')).props.onClick();
assert(!find(render(), item => item.type === 'Modal'));
assert.equal(JSON.stringify(original), before, 'Cancel retains the original');
find(render(), item => item.type === 'SelectControl').props.onChange(woo.id);
find(render(), item => item.type === 'Button' && item.children.includes('Change draft source')).props.onClick();
assert.equal(saved.query.post_type, 'product');
assert.deepEqual(plain(saved.source), { id: woo.id, schema_version: 1 });
assert.deepEqual(plain(saved.facets), original.facets);
assert.deepEqual(plain(saved.query.tax_query), original.query.tax_query);
assert.deepEqual(plain(saved.premium_unknown), original.premium_unknown);
assert.equal(JSON.stringify(original), before, 'Apply leaves the old object intact and preserves unknown configuration');
console.log('PASS source Builder: legacy inference, unavailable schemas, capability choices, nested card review, cancel and immutable source changes with premium/query preservation');
