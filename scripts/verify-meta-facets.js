#!/usr/bin/env node
/** Offline frontend meta-facet regression; no WordPress, browser or dependencies. */
'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const path = require( 'node:path' );

// Minimal DOM boundary: production event handlers, state, chips, URLs and request code run unchanged.
class Element {
	constructor( tag = 'div', attrs = {}, children = [] ) {
		this.tag = tag;
		this.attrs = attrs;
		this.children = [];
		this.value = attrs.value || '';
		this.type = attrs.type || ( tag === 'select' ? 'select-one' : '' );
		this.checked = false;
		this.style = {};
		this.listeners = {};
		this.className = attrs.class || '';
		this.classList = {
			contains: ( name ) => this.className.split( ' ' ).includes( name ),
			add: ( name ) => { if ( ! this.classList.contains( name ) ) this.className += ' ' + name; },
			remove: ( name ) => { this.className = this.className.split( ' ' ).filter( ( item ) => item !== name ).join( ' ' ); },
			toggle: ( name, active ) => { this.classList[ active ? 'add' : 'remove' ]( name ); },
		};
		this.append( ...children );
	}
	appendChild( child ) { this.append( child ); return child; }
	get options() { return this.tag === 'select' ? this.children : undefined; }
	get textContent() { return this.text || this.children.map( ( child ) => child.textContent ).join( ' ' ); }
	set textContent( value ) { this.text = value; }
	set innerHTML( value ) { assert.equal( value, '' ); this.children = []; }
	getAttribute( name ) { return this.attrs[ name ] ?? null; }
	setAttribute( name, value ) { this.attrs[ name ] = String( value ); }
	append( ...children ) { children.forEach( ( child ) => { child.parent = this; this.children.push( child ); } ); }
	matches( selector ) {
		return selector.split( ',' ).some( ( item ) => {
			item = item.trim();
			if ( item.includes( ' ' ) ) return false;
			const tag = item.match( /^[a-z]+/ );
			if ( tag && tag[ 0 ] !== this.tag ) return false;
			if ( [ ...item.matchAll( /\.([\w-]+)/g ) ].some( ( match ) => ! this.classList.contains( match[ 1 ] ) ) ) return false;
			if ( item.includes( ':checked' ) && ! this.checked ) return false;
			return [ ...item.matchAll( /\[([\w-]+)(?:="([^"]*)")?\]/g ) ].every( ( match ) => match[ 2 ] === undefined ? this.getAttribute( match[ 1 ] ) !== null : this.getAttribute( match[ 1 ] ) === match[ 2 ] );
		} );
	}
	closest( selector ) { return this.matches( selector ) ? this : this.parent?.closest( selector ) || null; }
	querySelectorAll( selector ) { return this.children.flatMap( ( child ) => [ ...( child.matches( selector ) ? [ child ] : [] ), ...child.querySelectorAll( selector ) ] ); }
	querySelector( selector ) { return this.querySelectorAll( selector )[ 0 ] || null; }
	addEventListener( type, callback ) { ( this.listeners[ type ] ||= [] ).push( callback ); }
	removeEventListener( type, callback ) { this.listeners[ type ] = ( this.listeners[ type ] || [] ).filter( item => item !== callback ); }
	dispatch( type, target ) { ( this.listeners[ type ] || [] ).forEach( ( callback ) => callback( { target, preventDefault() {} } ) ); }
}

const document = { readyState: 'loading', addEventListener() {}, createElement: ( tag ) => new Element( tag ) };
const location = { href: 'https://grid.test/', search: '' };
const window = { location, addEventListener() {}, history: { pushState( state, title, url ) { location.href = url; location.search = new URL( url ).search; } } };
const requests = [];
const timers = new Map();
let timerId = 0;
const sandbox = { window, document, URL, URLSearchParams, AbortController,
	setTimeout( callback ) { timers.set( ++timerId, callback ); return timerId; },
	clearTimeout( id ) { timers.delete( id ); },
	fetch( url, options ) { requests.push( JSON.parse( options.body ) ); return new Promise( () => {} ); },
};
const source = fs.readFileSync( path.join( __dirname, '../assets/js/frontend-v2.js' ), 'utf8' );
vm.runInNewContext( source.replace( '// Host callers may initialize a placement without touching its siblings.', 'window.TestGridInstance = GridInstance;\n\t// Host callers may initialize a placement without touching its siblings.' ), sandbox );
const plain = ( value ) => JSON.parse( JSON.stringify( value ) );
const input = ( type, key, value ) => new Element( 'input', { type, class: type === 'text' ? 'gm-meta-input' : 'gm-meta-' + type, 'data-meta-key': key, value } );
const label = ( control, text ) => { const span = new Element( 'span' ); span.textContent = text; return new Element( 'label', {}, [ control, span ] ); };
const ny = input( 'checkbox', 'city', 'New York, NY' );
const zero = input( 'checkbox', 'city', '0' );
const all = input( 'radio', 'level', '' );
const gold = input( 'radio', 'level', 'gold' );
const text = input( 'text', 'keyword', '' );
const otherText = input( 'text', 'author', '' );
const option = new Element( 'option', { value: 'london' } ); option.textContent = 'London label';
const select = new Element( 'select', { class: 'gm-meta-input gm-meta-select', 'data-meta-key': 'place' }, [ option ] );
const list = new Element( 'div', { class: 'gm-active-filters-list' } );
const bar = new Element( 'div', { class: 'gm-facet-active-filters' }, [ list ] );
const filters = new Element( 'div', {}, [
	new Element( 'div', { class: 'gm-facet-meta', 'data-meta-key': 'city' }, [ label( ny, 'New York' ), label( zero, 'Zero' ) ] ),
	new Element( 'div', { class: 'gm-facet-meta', 'data-meta-key': 'level' }, [ label( all, 'All' ), label( gold, 'Gold' ) ] ), text, otherText, select, bar,
] );
const grid = Object.create( window.TestGridInstance.prototype );
grid.gridId = 1;
grid.urlNamespace = 'g1_1';
grid.filtersWrap = filters;
grid.container = new Element( 'div', { 'data-grid-id': '1' }, [ filters ] );
grid.state = { page: 1, facets: {}, meta: {}, meta_ranges: {}, search: '', orderby: '', min_price: '', max_price: '', min_rating: 0, on_sale: false, in_stock: false, featured: false, date_from: '', date_to: '' };
grid.setLoadingState = () => {};
grid.initFilters();
let passed = 0;
function test( name, callback ) { callback(); ++passed; console.log( 'PASS: ' + name ); }

test( 'checkbox selections submit arrays, preserve zero, and create labeled chips', () => {
	ny.checked = true; filters.dispatch( 'change', ny );
	zero.checked = true; filters.dispatch( 'change', zero );
	assert.deepEqual( requests.at( -1 ).meta.city, [ 'New York, NY', '0' ] );
	assert.equal( list.children.length, 2 );
	assert.match( list.textContent, /city: New York/ );
	assert.match( list.textContent, /city: Zero/ );
} );
test( 'URL bracket arrays restore values containing commas and control checked state', () => {
	assert.deepEqual( new URL( location.href ).searchParams.getAll( 'gm_g1_1_meta_city[]' ), [ 'New York, NY', '0' ] );
	grid.state.meta = {}; ny.checked = false; zero.checked = false;
	assert.equal( grid.hydrateFromUrl(), true );
	assert.deepEqual( plain( grid.state.meta.city ), [ 'New York, NY', '0' ] );
	assert.equal( ny.checked && zero.checked, true );
} );
test( 'removing one chip preserves the other checkbox selection', () => {
	filters.dispatch( 'click', list.children[ 0 ] );
	assert.deepEqual( requests.at( -1 ).meta.city, [ '0' ] );
	assert.equal( ny.checked, false ); assert.equal( zero.checked, true );
} );
test( 'select and radio submit scalars and select labels appear in chips', () => {
	select.value = 'london'; filters.dispatch( 'change', select );
	gold.checked = true; filters.dispatch( 'change', gold );
	assert.equal( requests.at( -1 ).meta.place, 'london' );
	assert.equal( requests.at( -1 ).meta.level, 'gold' );
	assert.match( list.textContent, /place: London label/ );
} );
test( 'text edits retain each field while sharing a debounce', () => {
	text.value = ' zero '; filters.dispatch( 'input', text );
	otherText.value = 'Ada'; filters.dispatch( 'input', otherText );
	assert.equal( timers.size, 1 );
	assert.equal( grid.state.meta.keyword, 'zero' );
	const callback = timers.values().next().value; timers.clear(); callback();
	assert.equal( requests.at( -1 ).meta.keyword, 'zero' );
	assert.equal( requests.at( -1 ).meta.author, 'Ada' );
	assert.deepEqual( requests.at( -1 ).meta.city, [ '0' ] );
} );
test( 'reset clears values and chips, restores All radio and cancels pending text request', () => {
	text.value = 'pending'; filters.dispatch( 'input', text );
	grid.resetAllFilters();
	assert.equal( timers.size, 0 );
	assert.deepEqual( requests.at( -1 ).meta, {} );
	assert.equal( ny.checked || zero.checked || gold.checked, false );
	assert.equal( all.checked, true );
	assert.equal( select.value, '' ); assert.equal( text.value, '' );
	assert.equal( list.children.length, 0 );
	assert.deepEqual( [ ...new URL( location.href ).searchParams ], [ [ 'gm_g1_1_state', '1' ] ] );
} );
test( 'legacy scalar URL selects a checkbox and next request retains array shape', () => {
	location.href = 'https://grid.test/?gm_meta_city=0'; location.search = '?gm_meta_city=0';
	grid.hydrateFromUrl();
	assert.deepEqual( plain( grid.state.meta.city ), [ '0' ] );
	assert.equal( zero.checked, true );
} );
test( 'unavailable counts hide stale numbers, keep choices usable and recover after retry', () => {
	const count = new Element( 'span', { class: 'gm-term-count' } );
	const option = new Element( 'option', { class: 'gm-term-hidden gm-term-empty' } );
	option.dataset = {};
	option.textContent = 'Category (12)';
	option.hidden = true;
	option.disabled = true;
	const facet = new Element( 'div', { class: 'gm-facet', 'data-taxonomy': 'category' }, [ count, option ] );
	const originalFilters = grid.filtersWrap;
	grid.filtersWrap = new Element( 'div', {}, [ facet ] );
	grid.updateFacetCountAvailability( [ 'category' ], 'Counts unavailable' );
	assert.equal( count.hidden, true );
	assert.equal( option.disabled, false );
	assert.equal( option.hidden, false );
	assert.equal( option.textContent, 'Category' );
	assert.equal( option.classList.contains( 'gm-term-hidden' ), false );
	const notice = grid.filtersWrap.querySelector( '.gm-facet-count-notice' );
	assert.equal( notice.getAttribute( 'role' ), 'status' );
	assert.equal( notice.textContent, 'Counts unavailable' );
	grid.updateFacetCountAvailability( [], '' );
	assert.equal( count.hidden, false );
	assert.equal( notice.hidden, true );
	grid.filtersWrap = originalFilters;
} );
test( 'server rendered initial checkbox selections enter runtime state', () => {
	grid.state.meta = {}; ny.checked = true; zero.checked = true;
	grid.collectInitialMetaState();
	grid.updateActiveFiltersBar();
	assert.deepEqual( plain( grid.state.meta.city ), [ 'New York, NY', '0' ] );
	assert.match( list.textContent, /city: New York/ );
	assert.match( list.textContent, /city: Zero/ );
} );
console.log( `${passed} passed, 0 failed.` );
