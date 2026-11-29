/** Shared builder canvas lifecycle. Public embeds use the same scoped frontend API. */
( function () {
	'use strict';
	if ( window.__gmPreviewBridgeReady ) return;
	window.__gmPreviewBridgeReady = true;

	const roots = new Map();
	const pending = new Set();
	const registeredHooks = new WeakSet();
	const canvasSelector = '.elementor[data-elementor-id], .fl-builder-content, #bricks-content, .gm-builder-preview-wrapper';
	let timer = null;

	function asRoot( value ) {
		return value?.nodeType === 1 ? value : value?.[ 0 ]?.nodeType === 1 ? value[ 0 ] : document;
	}

	function reinitGrids( value ) {
		const root = asRoot( value );
		if ( typeof window.gridmasterInit === 'function' ) window.gridmasterInit( root );
		if ( typeof window.jQuery === 'function' ) window.jQuery( document ).trigger( 'gridmaster_init_all_sliders' );
		observeCanvases( root );
	}

	function containsGrid( node ) {
		return node.nodeType === 1 && ( node.matches( '.gm-v2-grid, .am_ajax_post_grid_wrap' ) || node.querySelector( '.gm-v2-grid, .am_ajax_post_grid_wrap' ) );
	}

	function observeCanvases( root = document ) {
		roots.forEach( ( observer, element ) => {
			if ( ! element.isConnected ) { observer.disconnect(); roots.delete( element ); }
		} );
		const candidates = [ ...( root.matches?.( canvasSelector ) ? [ root ] : [] ), ...root.querySelectorAll( canvasSelector ) ];
		candidates.forEach( ( element ) => {
			if ( roots.has( element ) || roots.size >= 32 || [ ...roots.keys() ].some( ( parent ) => parent.contains( element ) ) ) return;
			const observer = new MutationObserver( ( mutations ) => {
				mutations.forEach( ( mutation ) => {
					mutation.removedNodes.forEach( ( node ) => {
						if ( ! node.isConnected && containsGrid( node ) && typeof window.gridmasterDestroy === 'function' ) window.gridmasterDestroy( node );
					} );
					mutation.addedNodes.forEach( ( node ) => { if ( containsGrid( node ) ) pending.add( node ); } );
				} );
				if ( ! pending.size ) return;
				clearTimeout( timer );
				timer = setTimeout( () => {
					const added = [ ...pending ]; pending.clear();
					added.forEach( ( node ) => { if ( node.isConnected ) reinitGrids( node ); } );
				}, 100 );
			} );
			observer.observe( element, { childList: true, subtree: true } );
			roots.set( element, observer );
		} );
	}

	function registerElementor() {
		const hooks = window.elementorFrontend?.hooks;
		if ( ! hooks || registeredHooks.has( hooks ) ) return;
		hooks.addAction( 'frontend/element_ready/gridmaster-grid.default', reinitGrids );
		registeredHooks.add( hooks );
		observeCanvases();
	}
	registerElementor();
	window.addEventListener( 'elementor/frontend/init', registerElementor );
	if ( typeof window.jQuery === 'function' ) {
		window.jQuery( window ).on( 'elementor/frontend/init.gridmasterPreview', registerElementor );
		window.jQuery( document ).on( 'fl-builder.layout-rendered.gridmasterPreview fl-builder.preview-rendered.gridmasterPreview', () => reinitGrids( document.querySelector( '.fl-builder-content' ) ) );
	}
	window.gridmasterBricksInit = reinitGrids;

	// Keep editor navigation inside the canvas; native filtering/pagination stays interactive.
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest?.( 'a' );
		if ( ! link || ! link.closest( '.gm-builder-preview-wrapper' ) ) return;
		if ( link.closest( '.gm-builder-edit-badge, .gm-builder-btn' ) || link.matches( '.gm-filter-btn, .gm-pagination-btn, .gm-page-num' ) ) return;
		event.preventDefault(); event.stopPropagation();
	}, true );
	window.addEventListener( 'pagehide', () => {
		clearTimeout( timer ); pending.clear();
		roots.forEach( ( observer ) => observer.disconnect() ); roots.clear();
	} );
	window.addEventListener( 'pageshow', ( event ) => { if ( event.persisted ) reinitGrids(); } );
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', () => reinitGrids() );
	else reinitGrids();
} )();
