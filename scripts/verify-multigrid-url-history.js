#!/usr/bin/env node
/** Offline M1 regression: real controllers/events/history/requests with mocked browser boundaries. */
'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const source = fs.readFileSync( path.join( __dirname, '../assets/js/frontend-v2.js' ), 'utf8' );
const plain = ( value ) => JSON.parse( JSON.stringify( value ) );

function browser( url = 'https://grid.test/?campaign=spring#results' ) {
	let document;
	class Element {
		constructor( tag = 'div', attrs = {}, children = [] ) {
			this.tagName = tag.toUpperCase(); this.attrs = { ...attrs }; this.children = []; this.listeners = {};
			this.value = attrs.value || ''; this.type = attrs.type || ''; this.checked = false;
			this.style = {}; this.dataset = {}; this.disabled = false; this.hidden = 'hidden' in attrs;
			this.className = attrs.class || '';
			this.classList = {
				contains: ( name ) => this.className.split( /\s+/ ).includes( name ),
				add: ( name ) => { if ( ! this.classList.contains( name ) ) this.className += ' ' + name; },
				remove: ( name ) => { this.className = this.className.split( /\s+/ ).filter( ( item ) => item !== name ).join( ' ' ); },
				toggle: ( name, force ) => { const active = force === undefined ? ! this.classList.contains( name ) : force; this.classList[ active ? 'add' : 'remove' ]( name ); return active; },
			};
			this.append( ...children );
		}
		get options() { return this.tagName === 'SELECT' ? this.children : undefined; }
		get checked() { return !! this._checked; }
		set checked( value ) {
			this._checked = value;
			if ( value && this.type === 'radio' && this.attrs.name && this.isConnected ) {
				document.querySelectorAll( 'input[type="radio"]' ).forEach( ( radio ) => {
					if ( radio !== this && radio.attrs.name === this.attrs.name ) radio._checked = false;
				} );
			}
		}
		get isConnected() { return this === document || !! this.parent?.isConnected; }
		get tabIndex() { return this.attrs.tabindex !== undefined ? Number( this.attrs.tabindex ) : /^(INPUT|BUTTON|SELECT|TEXTAREA|A)$/.test( this.tagName ) ? 0 : -1; }
		get textContent() { return this.text ?? this.children.map( ( child ) => child.textContent ).join( ' ' ); }
		set textContent( value ) { this.text = value; this.children = []; }
		set innerHTML( value ) { assert.equal( value, '', 'Unexpected HTML parsing in offline fixture' ); this.children = []; }
		getAttribute( name ) { return name === 'class' ? this.className : this.attrs[ name ] ?? null; }
		setAttribute( name, value ) { this.attrs[ name ] = String( value ); }
		removeAttribute( name ) { delete this.attrs[ name ]; }
		append( ...children ) { children.forEach( ( child ) => { child.parent = this; this.children.push( child ); } ); }
		appendChild( child ) { this.append( child ); return child; }
		remove() { this.parent.children = this.parent.children.filter( ( child ) => child !== this ); this.parent = null; }
		matchesSimple( selector ) {
			const attrs = [ ...selector.matchAll( /\[([\w-]+)(?:="([^"]*)")?\]/g ) ];
			const bare = selector.replace( /\[[^\]]*\]/g, '' );
			const tag = bare.match( /^[a-z]+/i );
			return ( ! tag || tag[ 0 ].toUpperCase() === this.tagName )
				&& ( ! bare.includes( ':disabled' ) || this.disabled || !! this.closest( 'fieldset[disabled]' ) )
				&& [ ...bare.matchAll( /\.([\w-]+)/g ) ].every( ( match ) => this.classList.contains( match[ 1 ] ) )
				&& ( ! bare.includes( ':checked' ) || this.checked )
				&& attrs.every( ( match ) => match[ 2 ] === undefined ? this.getAttribute( match[ 1 ] ) !== null : this.getAttribute( match[ 1 ] ) === match[ 2 ] );
		}
		matches( selector ) {
			return selector.split( ',' ).some( ( item ) => {
				const parts = item.trim().match( /(?:\[[^\]]*\]|[^\s])+/g ) || [];
				if ( ! this.matchesSimple( parts.pop() || '*' ) ) return false;
				let ancestor = this.parent;
				while ( parts.length ) {
					const part = parts.pop();
					while ( ancestor && ! ancestor.matchesSimple( part ) ) ancestor = ancestor.parent;
					if ( ! ancestor ) return false;
					ancestor = ancestor.parent;
				}
				return true;
			} );
		}
		closest( selector ) { return this.matches( selector ) ? this : this.parent?.closest( selector ) || null; }
		querySelectorAll( selector ) { return this.children.flatMap( ( child ) => [ ...( child.matches( selector ) ? [ child ] : [] ), ...child.querySelectorAll( selector ) ] ); }
		querySelector( selector ) { return this.querySelectorAll( selector )[ 0 ] || null; }
		addEventListener( type, callback ) { ( this.listeners[ type ] ||= [] ).push( callback ); }
		removeEventListener( type, callback ) { this.listeners[ type ] = ( this.listeners[ type ] || [] ).filter( item => item !== callback ); }
		dispatchEvent( event ) { this.dispatch( event.type, event ); }
		contains( node ) { return node === this || this.children.some( child => child.contains( node ) ); }
		dispatch( type, properties = {} ) {
			const event = { type, target: this, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, ...properties };
			for ( let element = this; element; element = element.parent ) ( element.listeners[ type ] || [] ).forEach( ( callback ) => callback( event ) );
			return event;
		}
		focus() { document.activeElement = this; }
		getClientRects() { return this.hidden || this.closest( '[hidden]' ) || this.style.display === 'none' ? [] : [ {} ]; }
		scrollIntoView() {}
	}
	document = new Element( 'document' ); document.readyState = 'loading'; document.createElement = ( tag ) => new Element( tag );
	const location = {};
	const visit = ( address ) => { const parsed = new URL( address ); location.href = parsed.href; location.search = parsed.search; };
	visit( url );
	const listeners = {}; const entries = [ location.href ]; let cursor = 0; let pushes = 0;
	const emitPop = () => ( listeners.popstate || [] ).forEach( ( callback ) => callback( {} ) );
	const history = {
		pushState( state, title, address ) { visit( address ); entries.splice( ++cursor ); entries.push( location.href ); ++pushes; },
		back() { assert.ok( cursor > 0 ); visit( entries[ --cursor ] ); emitPop(); },
		forward() { assert.ok( cursor + 1 < entries.length ); visit( entries[ ++cursor ] ); emitPop(); },
	};
	const window = { location, history, getComputedStyle( element ) { return { visibility: element.style.visibility || 'visible' }; }, addEventListener( type, callback ) { ( listeners[ type ] ||= [] ).push( callback ); } };
	const requests = []; const timers = new Map(); let timerId = 0;
	vm.runInNewContext( source.replace( '// Host callers may initialize a placement without touching its siblings.', 'window.testGrids = activeGrids;\n\t// Host callers may initialize a placement without touching its siblings.' ), {
		window, document, URL, URLSearchParams, AbortController,
		CustomEvent: class { constructor( type, options ) { this.type = type; this.detail = options.detail; } },
		setTimeout( callback ) { timers.set( ++timerId, callback ); return timerId; }, clearTimeout( id ) { timers.delete( id ); },
		fetch( address, options ) { requests.push( { url: address, payload: JSON.parse( options.body ), signal: options.signal } ); return new Promise( () => {} ); },
	} );
	const el = ( tag, attrs, children ) => new Element( tag, attrs, children );
	const control = ( tag, className, attrs = {} ) => el( tag, { class: className, ...attrs } );
	function fixture( id, attrs = {} ) {
		const search = control( 'input', 'gm-filter-search' );
		const allTab = control( 'button', 'gm-filter-btn', { 'data-term-id': '0' } );
		const tab = control( 'button', 'gm-filter-btn', { 'data-term-id': '7' } ); tab.textContent = 'Seven';
		const tabs = control( 'div', 'gm-facet gm-facet-tabs', { 'data-taxonomy': 'category' } ); tabs.append( allTab, tab );
		const select = control( 'select', 'gm-filter-select', { 'data-taxonomy': 'category' } );
		[ '0', '7', '8' ].forEach( ( value ) => { const option = el( 'option', { value } ); option.textContent = value; select.append( option ); } );
		const checkbox = control( 'input', 'gm-filter-checkbox', { type: 'checkbox', value: '7', 'data-taxonomy': 'category' } );
		const radioAll = control( 'input', 'gm-filter-radio', { type: 'radio', name: 'gm-radio-' + id + '-category', value: '0', 'data-taxonomy': 'category' } );
		const radio = control( 'input', 'gm-filter-radio', { type: 'radio', name: 'gm-radio-' + id + '-category', value: '7', 'data-taxonomy': 'category' } );
		const city = control( 'input', 'gm-meta-checkbox', { type: 'checkbox', value: 'New York, NY', 'data-meta-key': 'city' } );
		const zero = control( 'input', 'gm-meta-checkbox', { type: 'checkbox', value: '0', 'data-meta-key': 'city' } );
		const cityFacet = control( 'div', 'gm-facet-meta', { 'data-meta-key': 'city' } ); cityFacet.append( city, zero );
		const metaText = control( 'input', 'gm-meta-input', { type: 'text', 'data-meta-key': 'keyword' } );
		const metaAll = control( 'input', 'gm-meta-radio', { type: 'radio', value: '', 'data-meta-key': 'level' } );
		const metaRadio = control( 'input', 'gm-meta-radio', { type: 'radio', value: 'gold', 'data-meta-key': 'level' } );
		const metaSelect = control( 'select', 'gm-meta-input', { 'data-meta-key': 'place' } );
		[ '', 'london' ].forEach( ( value ) => { const option = el( 'option', { value } ); option.textContent = value; metaSelect.append( option ); } );
		const sort = control( 'select', 'gm-woo-sort-select' );
		const from = control( 'input', 'gm-date-from' ); const to = control( 'input', 'gm-date-to' );
		const rating = control( 'button', 'gm-rating-filter-btn', { 'data-rating': '4' } );
		const sale = control( 'button', 'gm-status-toggle-btn', { 'data-status': 'on_sale' } );
		const min = control( 'input', 'gm-meta-input-min' ); const max = control( 'input', 'gm-meta-input-max' );
		const range = control( 'div', 'gm-facet-meta-range', { 'data-meta-key': 'score', 'data-min': '0', 'data-max': '100' } ); range.append( min, max );
		const priceMin = control( 'input', 'gm-price-input-min' ); const priceMax = control( 'input', 'gm-price-input-max' );
		const price = control( 'div', 'gm-facet-price-range', { 'data-min': '0', 'data-max': '500' } ); price.append( priceMin, priceMax );
		const chips = control( 'div', 'gm-active-filters-list' );
		const bar = control( 'div', 'gm-facet-active-filters' ); bar.append( chips );
		const close = control( 'button', 'gm-filter-drawer-close' );
		const filters = control( 'div', 'gm-filters-wrap', { role: 'region', 'aria-label': 'Filters' } );
		filters.append( close, search, tabs, select, checkbox, radioAll, radio, cityFacet, metaText, metaAll, metaRadio, metaSelect, sort, from, to, rating, sale, range, price, bar );
		const toggle = control( 'button', 'gm-filter-drawer-toggle' );
		const badge = control( 'span', 'gm-drawer-count' ); toggle.append( badge );
		const backdrop = control( 'div', 'gm-filters-drawer-backdrop', { hidden: '' } );
		const page = control( 'button', 'gm-page-btn', { 'data-page': '2' } );
		const more = control( 'button', 'gm-btn-load-more', { 'data-page': '3' } );
		const items = control( 'div', 'gm-grid-items' );
		const status = control( 'div', 'gm-sr-status' );
		const root = control( 'div', 'gm-v2-grid', { 'data-grid-id': String( id ), 'data-url-hydrated': '1', ...attrs } );
		root.append( toggle, backdrop, filters, items, page, more, status ); document.append( root );
		return { root, filters, search, allTab, tab, select, checkbox, radioAll, radio, city, zero, metaText, metaAll, metaRadio, metaSelect, sort, from, to, rating, sale, min, max, priceMin, priceMax, chips, close, toggle, backdrop, badge, page, more, items, status };
	}
	return { window, document, history, location, requests, timers, fixture, el, listeners,
		get pushes() { return pushes; },
		init() { window.gridmasterInit(); }, grid( fixture ) { return window.testGrids.get( fixture.root ); },
		flush() { const callbacks = [ ...timers.values() ]; timers.clear(); callbacks.forEach( ( callback ) => callback() ); },
		restore( address ) { visit( address ); emitPop(); },
	};
}

let passed = 0;
function test( name, callback ) { callback(); ++passed; console.log( 'PASS: ' + name ); }

test( 'Grid B preserves Grid A, legacy, unrelated, repeated and hash parameters; cleans only its namespace', () => {
	const b = browser( 'https://grid.test/?campaign=a&campaign=b&gm_q=legacy&gm_g11_1_q=alpha&gm_g11_1_meta_city[]=New%20York%2C%20NY&gm_g22_1_q=beta&gm_g22_1_category=7&gm_g99_1_q=other#results' );
	const a = b.fixture( 11 ); const c = b.fixture( 22 ); b.init();
	assert.equal( a.search.value, 'alpha' ); assert.equal( c.search.value, 'beta' );
	const protectedParams = () => [ ...new URL( b.location.href ).searchParams ].filter( ( [ key ] ) => ! key.startsWith( 'gm_g22_1_' ) );
	const before = protectedParams();
	c.select.value = '8'; c.select.dispatch( 'change' );
	assert.deepEqual( protectedParams(), before ); assert.equal( new URL( b.location.href ).hash, '#results' );
	assert.equal( new URL( b.location.href ).searchParams.get( 'gm_g22_1_category' ), '8' );
	b.grid( c ).resetAllFilters();
	assert.deepEqual( protectedParams(), before );
	assert.deepEqual( [ ...new URL( b.location.href ).searchParams ].filter( ( [ key ] ) => key.startsWith( 'gm_g22_1_' ) ), [ [ 'gm_g22_1_state', '1' ] ] );
	const pushes = b.pushes; b.grid( c ).syncUrl(); assert.equal( b.pushes, pushes );
	b.grid( c ).hydrateFromUrl(); assert.equal( c.search.value, '', 'Empty own state overrides preserved legacy search' );
} );

test( 'Repeated IDs get stable distinct namespaces, honor server attributes and survive reinitialization', () => {
	for ( const supplied of [ false, true ] ) {
		const b = browser( 'https://grid.test/?gm_g7_1_q=first&gm_g7_2_q=second' );
		const first = b.fixture( 7, supplied ? { 'data-url-namespace': 'g7_1' } : {} );
		const second = b.fixture( 7, supplied ? { 'data-url-namespace': 'g7_2' } : {} ); b.init();
		assert.equal( b.grid( first ).urlNamespace, 'g7_1' ); assert.equal( b.grid( second ).urlNamespace, 'g7_2' );
		assert.equal( first.search.value, 'first' ); assert.equal( second.search.value, 'second' );
		first.radio.checked = true; first.radio.dispatch( 'change' ); second.radioAll.checked = true; second.radioAll.dispatch( 'change' );
		assert.equal( first.radio.checked, true, 'Native radio groups stay independent across repeated grid IDs' );
		assert.notEqual( first.radio.getAttribute( 'name' ), second.radio.getAttribute( 'name' ) );
		second.search.value = 'changed'; second.search.dispatch( 'input' ); b.flush();
		assert.equal( new URL( b.location.href ).searchParams.get( 'gm_g7_1_q' ), 'first' );
		const controller = b.grid( second ); b.init(); assert.equal( b.grid( second ), controller );
		assert.notEqual( first.toggle.getAttribute( 'aria-controls' ), second.toggle.getAttribute( 'aria-controls' ) );
	}
	const b = browser(); const a = b.fixture( 7, { 'data-url-namespace': 'g7_1' } ); const c = b.fixture( 7, { 'data-url-namespace': 'g7_1' } ); b.init();
	assert.notEqual( b.grid( a ).urlNamespace, b.grid( c ).urlNamespace, 'Copied fragments cannot collide' );
	a.root.remove(); const replacement = b.fixture( 7, { 'data-url-namespace': 'g7_1' } ); b.init();
	assert.equal( b.grid( replacement ).urlNamespace, 'g7_1', 'Replaced fragments retain their namespace' );
} );

const legacy = 'gm_q=hello&gm_paged=3&gm_category=7&gm_meta_city[]=New%20York%2C%20NY&gm_meta_city[]=0&gm_meta_keyword=word&gm_meta_level=gold&gm_meta_place=london&gm_meta_min_score=0&gm_meta_max_score=80&gm_min_price=10&gm_max_price=300&gm_rating=4&gm_sale=1&gm_stock=true&gm_featured=1&gm_sort=price&gm_from=2026-01-01&gm_to=2026-12-31';
function assertSelected( f ) {
	assert.equal( f.search.value, 'hello' ); assert.equal( f.select.value, '7' );
	assert.equal( f.tab.classList.contains( 'gm-active' ), true ); assert.equal( f.tab.getAttribute( 'aria-selected' ), 'true' );
	assert.equal( f.checkbox.checked && f.radio.checked && ! f.radioAll.checked, true );
	assert.equal( f.city.checked && f.zero.checked && f.metaRadio.checked && ! f.metaAll.checked, true );
	assert.equal( f.metaSelect.value, 'london' ); assert.equal( f.metaText.value, 'word' );
	assert.equal( f.min.value, '0' ); assert.equal( f.max.value, '80' );
	assert.equal( f.priceMin.value, '10' ); assert.equal( f.priceMax.value, '300' );
	assert.equal( f.sort.value, 'price' ); assert.equal( f.from.value, '2026-01-01' ); assert.equal( f.to.value, '2026-12-31' );
	assert.equal( f.rating.getAttribute( 'aria-pressed' ), 'true' ); assert.equal( f.sale.getAttribute( 'aria-pressed' ), 'true' );
	assert.match( f.chips.textContent, /city:/ ); assert.match( f.chips.textContent, /hello/ );
	assert.ok( Number( f.badge.textContent ) > 0 );
}
function assertCleared( f ) {
	assert.equal( f.search.value, '' ); assert.equal( f.select.value, '0' );
	assert.equal( f.tab.getAttribute( 'aria-selected' ), 'false' ); assert.equal( f.allTab.getAttribute( 'aria-selected' ), 'true' );
	assert.equal( f.checkbox.checked || f.radio.checked || f.city.checked || f.zero.checked || f.metaRadio.checked, false );
	assert.equal( f.radioAll.checked && f.metaAll.checked, true );
	assert.equal( f.metaSelect.value, '' ); assert.equal( f.metaText.value, '' );
	assert.equal( f.min.value, '0' ); assert.equal( f.max.value, '100' ); assert.equal( f.priceMin.value, '0' ); assert.equal( f.priceMax.value, '500' );
	assert.equal( f.sort.value + f.from.value + f.to.value, '' );
	assert.equal( f.rating.getAttribute( 'aria-pressed' ), 'false' ); assert.equal( f.sale.getAttribute( 'aria-pressed' ), 'false' );
	assert.equal( f.chips.children.length, 0 ); assert.equal( f.badge.hidden, true );
}

test( 'Legacy URLs hydrate every state family and DOM control without reading other grid namespaces', () => {
	const b = browser( 'https://grid.test/?' + legacy + '&gm_g99_1_category=8' ); const f = b.fixture( 12 ); b.init();
	assertSelected( f ); const state = plain( b.grid( f ).state );
	assert.equal( state.page, 3 ); assert.deepEqual( state.facets, { category: [ 7 ] } );
	assert.deepEqual( state.meta.city, [ 'New York, NY', '0' ] ); assert.deepEqual( state.meta_ranges.score, { min: 0, max: 80 } );
	assert.equal( state.in_stock && state.featured, true ); assert.equal( b.pushes, 0 ); assert.equal( b.requests.length, 0 );
	b.restore( 'https://grid.test/?gm_meta_city=0&gm_q=0' ); assert.equal( f.zero.checked, true ); assert.equal( f.city.checked, false ); assert.equal( f.search.value, '0' );
} );

test( 'Own namespace takes precedence over legacy; initial client hydration reloads when SSR did not hydrate', () => {
	const b = browser( 'https://grid.test/?' + legacy + '&gm_g12_1_state=1&gm_g12_1_q=own' );
	const f = b.fixture( 12, { 'data-url-hydrated': '0' } ); b.init();
	assert.equal( b.grid( f ).state.search, 'own' ); assert.deepEqual( plain( b.grid( f ).state.facets ), {} );
	assert.equal( f.city.checked, false ); assert.equal( b.requests.length, 1 ); assert.equal( b.pushes, 0 );
} );

test( 'Search, filter and page actions push once; Back/Forward restores changed grids and aborts stale requests', () => {
	const b = browser(); const a = b.fixture( 11 ); const f = b.fixture( 12 ); b.init();
	assert.equal( b.listeners.popstate.length, 1 );
	f.search.value = 'hello'; f.search.dispatch( 'input' ); b.flush(); assert.equal( b.pushes, 1 );
	f.select.value = '7'; f.select.dispatch( 'change' ); assert.equal( b.pushes, 2 );
	f.city.checked = true; f.city.dispatch( 'change' ); assert.equal( b.pushes, 3 );
	f.page.dispatch( 'click' ); assert.equal( b.pushes, 4 ); assert.equal( b.requests.at( -1 ).payload.page, 2 );
	f.page.dispatch( 'click' ); b.grid( f ).syncUrl(); assert.equal( b.pushes, 4 );
	let count = b.requests.length; let pending = b.requests.at( -1 );
	b.history.back(); assert.equal( b.grid( f ).state.page, 1 ); assert.equal( b.requests.length, ++count ); assert.equal( pending.signal.aborted, true );
	assert.equal( f.city.checked, true );
	b.history.back(); assert.equal( f.city.checked, false ); assert.equal( f.search.value, 'hello' ); assert.equal( f.checkbox.checked && f.radio.checked, true ); assert.equal( b.requests.length, ++count );
	b.history.back(); assert.equal( f.select.value, '0' ); assert.equal( f.tab.getAttribute( 'aria-selected' ), 'false' ); assert.equal( b.requests.length, ++count );
	b.history.back(); assertCleared( f ); assert.equal( b.requests.length, ++count );
	b.history.forward(); assert.equal( f.search.value, 'hello' ); assert.equal( b.requests.length, ++count );
	assert.equal( b.pushes, 4 ); assert.equal( b.grid( a ).state.search, '' );
	assert.ok( b.requests.every( ( request ) => request.url.endsWith( '/12/render' ) ), 'Unchanged Grid A never reloads' );
} );

test( 'Popstate clears absent state, restores chips/ranges/meta choices, cancels all pending debounces and skips unchanged grids', () => {
	const b = browser(); const a = b.fixture( 11 ); const f = b.fixture( 12 ); b.init();
	const address = 'https://grid.test/?campaign=spring&gm_g12_1_state=1&' + legacy.replaceAll( 'gm_', 'gm_g12_1_' );
	b.restore( address ); assertSelected( f ); assert.equal( b.requests.length, 1 );
	assert.equal( b.requests.at( -1 ).payload.page, 3 );
	f.search.value = 'uncommitted'; f.search.dispatch( 'input' );
	f.metaText.value = 'pending'; f.metaText.dispatch( 'input' );
	f.priceMin.value = '20'; f.priceMin.dispatch( 'change' );
	f.min.value = '10'; f.min.dispatch( 'change' );
	assert.equal( b.timers.size, 4 ); const pushes = b.pushes;
	b.restore( 'https://grid.test/?campaign=spring' );
	assertCleared( f ); assert.equal( b.timers.size, 0 ); assert.equal( b.requests.length, 2 );
	b.flush(); assert.equal( b.pushes, pushes ); assert.equal( b.requests.length, 2 );
	b.restore( 'https://grid.test/?campaign=changed' ); assert.equal( b.requests.length, 2 );
	assertCleared( a );
	f.root.remove(); b.restore( address ); assert.equal( b.requests.length, 2, 'Detached grids are skipped' );
} );

test( 'Interleaved grid histories restore only the grid changed by each navigation step', () => {
	const b = browser(); const a = b.fixture( 11 ); const f = b.fixture( 12 ); b.init();
	a.search.value = 'alpha'; a.search.dispatch( 'input' ); b.flush();
	f.select.value = '7'; f.select.dispatch( 'change' );
	a.page.dispatch( 'click' );
	assert.equal( b.pushes, 3 ); assert.equal( b.requests.length, 3 );
	b.history.back(); assert.equal( b.requests.length, 4 );
	assert.ok( b.requests.at( -1 ).url.endsWith( '/11/render' ) );
	assert.equal( b.grid( a ).state.page, 1 ); assert.equal( f.select.value, '7' );
	b.history.back(); assert.equal( b.requests.length, 5 );
	assert.ok( b.requests.at( -1 ).url.endsWith( '/12/render' ) );
	assert.equal( f.select.value, '0' ); assert.equal( a.search.value, 'alpha' );
	b.history.back(); assert.equal( b.requests.length, 6 );
	assert.ok( b.requests.at( -1 ).url.endsWith( '/11/render' ) );
	assert.equal( a.search.value, '' ); assert.equal( b.pushes, 3 );
} );

test( 'User Load More writes page history; preview interactions and popstate never write history or reload', () => {
	const b = browser(); const f = b.fixture( 12 ); const preview = b.fixture( 13, { 'data-preview-mode': '1' } ); b.init();
	f.more.dispatch( 'click' ); assert.equal( b.pushes, 1 ); assert.equal( new URL( b.location.href ).searchParams.get( 'gm_g12_1_paged' ), '3' );
	assert.equal( b.requests.at( -1 ).payload.page, 3 );
	b.grid( preview ).state.search = 'draft'; b.grid( preview ).syncUrl();
	b.restore( b.location.href + '&gm_g13_1_q=public' );
	assert.equal( b.grid( preview ).state.search, 'draft' ); assert.equal( b.pushes, 1 ); assert.equal( b.requests.length, 1 );
} );

test( 'Popstate reloads when a cancelled range debounce left results behind the restored URL', () => {
	const b = browser(); const f = b.fixture( 12 ); b.init();
	f.search.value = 'hello'; f.search.dispatch( 'input' ); b.flush();
	const oldRequest = b.requests.at( -1 );
	f.priceMin.value = '20'; f.priceMin.dispatch( 'change' );
	const address = b.location.href; const pushes = b.pushes;
	b.restore( address );
	assert.equal( b.timers.size, 0 ); assert.equal( b.requests.length, 2 ); assert.equal( oldRequest.signal.aborted, true );
	assert.equal( b.requests.at( -1 ).payload.min_price, 20 ); assert.equal( b.pushes, pushes );
} );

test( 'Drawer traps Tab/Shift+Tab, ignores hidden/disabled controls and restores trigger on every dismissal', () => {
	const b = browser(); const f = b.fixture( 12 ); b.init();
	const hidden = b.el( 'button', { hidden: '' } ); const disabled = b.el( 'button' ); disabled.disabled = true;
	const excluded = b.el( 'button', { tabindex: '-1' } ); f.filters.append( hidden, disabled, excluded );
	f.toggle.focus(); f.toggle.dispatch( 'click' );
	assert.equal( b.document.activeElement, f.close ); assert.equal( f.filters.getAttribute( 'aria-modal' ), 'true' );
	assert.equal( f.toggle.getAttribute( 'aria-expanded' ), 'true' ); assert.equal( f.backdrop.hidden, false );
	f.priceMax.focus(); assert.equal( f.priceMax.dispatch( 'keydown', { key: 'Tab' } ).defaultPrevented, true ); assert.equal( b.document.activeElement, f.close );
	assert.equal( f.close.dispatch( 'keydown', { key: 'Tab', shiftKey: true } ).defaultPrevented, true ); assert.equal( b.document.activeElement, f.priceMax );
	f.search.focus(); assert.equal( f.search.dispatch( 'keydown', { key: 'Tab' } ).defaultPrevented, false );
	for ( const dismiss of [ () => f.search.dispatch( 'keydown', { key: 'Escape' } ), () => f.close.dispatch( 'click' ), () => f.backdrop.dispatch( 'click' ), () => f.toggle.dispatch( 'click' ) ] ) {
		if ( ! f.filters.classList.contains( 'is-open' ) ) f.toggle.dispatch( 'click' );
		dismiss(); assert.equal( b.document.activeElement, f.toggle );
		assert.equal( f.toggle.getAttribute( 'aria-expanded' ), 'false' ); assert.equal( f.backdrop.hidden, true );
		assert.equal( f.filters.getAttribute( 'aria-modal' ), null ); assert.equal( f.filters.getAttribute( 'role' ), 'region' );
	}
	f.filters.children.forEach( ( element ) => { element.disabled = true; element.querySelectorAll( 'button, input, select' ).forEach( ( child ) => { child.disabled = true; } ); } );
	f.toggle.dispatch( 'click' ); assert.equal( b.document.activeElement, f.filters );
	assert.equal( f.filters.dispatch( 'keydown', { key: 'Tab' } ).defaultPrevented, true ); assert.equal( b.document.activeElement, f.filters );
} );

test( 'Live announcements use localized singular/plural/empty strings and English fallbacks', () => {
	const b = browser(); const f = b.fixture( 12 ); b.init(); const grid = b.grid( f );
	b.window.gridmasterV2 = { showingItemText: 'Un élément (%d).', showingItemsText: 'Éléments : %d.', noResultsText: 'Aucun résultat.' };
	grid.announceResults(); assert.equal( f.status.textContent, 'Aucun résultat.' );
	f.items.append( b.el( 'article', { class: 'gm-grid-item' } ) ); grid.announceResults(); assert.equal( f.status.textContent, 'Un élément (1).' );
	f.items.append( b.el( 'article', { class: 'gm-grid-item' } ) ); grid.announceResults(); assert.equal( f.status.textContent, 'Éléments : 2.' );
	delete b.window.gridmasterV2; grid.announceResults(); assert.equal( f.status.textContent, 'Showing 2 items.' );
	f.items.children.pop(); grid.announceResults(); assert.equal( f.status.textContent, 'Showing 1 item.' );
	f.items.innerHTML = ''; grid.announceResults(); assert.equal( f.status.textContent, 'No posts found matching your filters.' );
} );

test( 'Drawer boundaries follow native radio groups, positive tabindex order and visibility', () => {
	const b = browser(); const f = b.fixture( 12 ); b.init();
	const earlier = b.el( 'button', { tabindex: '1' } );
	const chosen = b.el( 'input', { type: 'radio', name: 'last-group' } ); chosen.checked = true;
	const unchecked = b.el( 'input', { type: 'radio', name: 'last-group' } );
	const invisible = b.el( 'button' ); invisible.style.visibility = 'hidden';
	const fieldset = b.el( 'fieldset', { disabled: '' }, [ b.el( 'button' ) ] );
	f.filters.append( earlier, chosen, unchecked, invisible, fieldset );
	f.toggle.dispatch( 'click' ); assert.equal( b.document.activeElement, earlier );
	assert.equal( earlier.dispatch( 'keydown', { key: 'Tab', shiftKey: true } ).defaultPrevented, true );
	assert.equal( b.document.activeElement, chosen );
	assert.equal( chosen.dispatch( 'keydown', { key: 'Tab' } ).defaultPrevented, true );
	assert.equal( b.document.activeElement, earlier );
} );
test( 'Each placement preserves its server language on filtering and history without rewriting language URLs', () => {
	const b = browser( 'https://grid.test/fr/?lang=fr&campaign=spring#results' );
	const signed = { provider: 'wpml', code: 'fr', _signature: 'server-fixture-integrity', _expires: 2000000000 };
	const a = b.fixture( 11, { 'data-language': JSON.stringify( signed ) } );
	const f = b.fixture( 12, { 'data-language': JSON.stringify( { provider: 'polylang', code: 'ar' } ) } );
	b.init();
	a.search.value = 'bonjour'; a.search.dispatch( 'input' ); b.flush();
	assert.deepEqual( b.requests.at( -1 ).payload.language, signed );
	f.more.dispatch( 'click' );
	assert.deepEqual( b.requests.at( -1 ).payload.language, { provider: 'polylang', code: 'ar' } );
	b.history.back();
	assert.deepEqual( b.requests.at( -1 ).payload.language, { provider: 'polylang', code: 'ar' } );
	b.history.back();
	assert.deepEqual( b.requests.at( -1 ).payload.language, signed );
	assert.equal( new URL( b.location.href ).pathname, '/fr/' );
	assert.equal( new URL( b.location.href ).searchParams.get( 'lang' ), 'fr' );
	assert.equal( new URL( b.location.href ).searchParams.get( 'campaign' ), 'spring' );
	assert.equal( new URL( b.location.href ).hash, '#results' );
} );
test( 'Per-placement localized live messages override shared strings without accepting transport settings', () => {
	const b = browser();
	const f = b.fixture( 11, { 'data-runtime-messages': JSON.stringify( { showingItemText: 'Un élément : %d.', showingItemsText: 'Éléments : %d.', noResultsText: 'Aucun élément.', restUrl: 'https://attacker.invalid/' } ) } );
	const sibling = b.fixture( 12 ); b.init();
	b.window.gridmasterV2 = { restUrl: '/native-rest/', noResultsText: 'No items.' };
	b.grid( f ).announceResults(); assert.equal( f.status.textContent, 'Aucun élément.' );
	b.grid( sibling ).announceResults(); assert.equal( sibling.status.textContent, 'No items.' );
	f.items.append( b.el( 'article', { class: 'gm-grid-item' } ) );
	b.grid( f ).announceResults(); assert.equal( f.status.textContent, 'Un élément : 1.' );
	f.items.append( b.el( 'article', { class: 'gm-grid-item' } ) );
	b.grid( f ).announceResults(); assert.equal( f.status.textContent, 'Éléments : 2.' );
	f.more.dispatch( 'click' ); assert.ok( b.requests.at( -1 ).url.startsWith( '/native-rest/' ) );
} );
test( 'Opt-in public control labels keep virtual field names out of chips and preserve transport identities', () => {
	const b = browser(); const f = b.fixture( 11 );
	f.metaSelect.setAttribute( 'data-meta-key', 'gm_wpjm_remote' );
	f.metaSelect.setAttribute( 'data-gm-meta-label', 'Work location' );
	f.metaSelect.classList.add( 'gm-meta-select' );
	b.init(); f.metaSelect.value = 'london'; f.metaSelect.dispatch( 'change' );
	const chip = f.chips.querySelector( '.gm-active-filter-chip[data-chip-key="gm_wpjm_remote"]' );
	assert.equal( chip.textContent, 'Work location: london ×' );
	assert.equal( b.requests.at( -1 ).payload.meta.gm_wpjm_remote, 'london' );
} );
test( 'Reset and Clear All work once in either DOM order, including multiple and late reset buttons', () => {
	for ( const clearFirst of [ true, false ] ) {
		const b = browser(); const f = b.fixture( 11 ); const sibling = b.fixture( 12 );
		const clear = b.el( 'button', { class: 'gm-btn-reset gm-clear-all-filters' } );
		const reset = b.el( 'button', { class: 'gm-btn gm-btn-reset' } );
		f.filters.append( ...( clearFirst ? [ clear, reset ] : [ reset, clear ] ) ); b.init();
		b.grid( sibling ).state.search = 'keep';
		for ( const button of [ reset, clear ] ) {
			b.grid( f ).state.search = 'selected'; f.search.value = 'selected';
			const before = b.requests.length; button.dispatch( 'click' );
			assert.equal( b.requests.length, before + 1, 'Each reset has one request: ' + ( clearFirst ? 'clear-first' : 'reset-first' ) );
			assert.equal( f.search.value, '' ); assert.equal( b.grid( sibling ).state.search, 'keep' );
		}
		const lateReset = b.el( 'button', { class: 'gm-btn-reset' } ); f.filters.append( lateReset );
		b.grid( f ).state.search = 'late'; const before = b.requests.length;
		lateReset.dispatch( 'click' ); assert.equal( b.requests.length, before + 1 ); assert.equal( b.grid( f ).state.search, '' );
	}
} );
console.log( `${passed} passed, 0 failed.` );
