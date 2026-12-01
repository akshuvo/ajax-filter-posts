/**
 * GridMaster 2.0 — Frontend Interactive AJAX Controller
 *
 * Provides isolated state, facet filtering, URL sync, and pagination
 * across multiple independent grids on the same page.
 */
( function () {
	'use strict';

	// Map of wrapper element -> GridInstance controller
	const activeGrids = new Map();
	const namespaceOwners = new Map();
	const namespacedParam = /^gm_g\d+_\d+_/;

	const defaultState = () => ( {
		page: 1, facets: {}, search: '', orderby: '', min_price: '', max_price: '',
		min_rating: 0, on_sale: false, in_stock: false, featured: false,
		meta: {}, meta_ranges: {}, date_from: '', date_to: '',
	} );
	// Query parameter order does not change the meaning of a filter map.
	const stateSignature = ( state ) => JSON.stringify( state, ( key, value ) => value && ! Array.isArray( value ) && typeof value === 'object'
		? Object.fromEntries( Object.keys( value ).sort().map( ( name ) => [ name, value[ name ] ] ) ) : value );

	// One listener for the page; restoration never writes history.
	window.addEventListener( 'popstate', () => {
		activeGrids.forEach( ( grid, element ) => {
			if ( ! element.isConnected || grid.isPreviewMode() ) return;
			grid.restoreFromUrl();
		} );
	} );

	class GridInstance {
		constructor( element ) {
			this.container = element;
			this.eventCleanups = [];
			this.destroyed = false;
			this.gridId = parseInt( element.getAttribute( 'data-grid-id' ), 10 );
			this.itemsContainer = element.querySelector( '.gm-grid-items' );
			this.filtersWrap = element.querySelector( '.gm-filters-wrap' );
			this.paginationWrap = element.querySelector( '.gm-pagination' );

			this.assignUrlNamespace();
			this.state = defaultState();

			this.activeAbortController = null;
			this.isLoading = false;
			this.searchTimeout = null;
			this.priceTimeout = null;
			this.metaTimeout = null;
			this.metaRangeTimeout = null;

			this.collectInitialMetaState();
			this.initFilters();
			this.initFilterDrawer();
			this.initPagination();
			this.initInfiniteScroll();
			this.initSlider();
			this.initVerticalReels();
			this.initMasonry();

			const hadUrlParams = this.hydrateFromUrl( false );
			this.requestedStateSignature = stateSignature( this.state );
			if ( hadUrlParams && this.container.getAttribute( 'data-url-hydrated' ) !== '1' && ! this.isPreviewMode() ) {
				this.fetchResults( false );
			}
		}

		listen( target, type, callback, options ) {
			target.addEventListener( type, callback, options );
			( this.eventCleanups ||= [] ).push( () => target.removeEventListener( type, callback, options ) );
		}

		destroy() {
			if ( this.destroyed ) return;
			this.destroyed = true;
			this.cancelPendingFilters();
			if ( this.activeAbortController ) this.activeAbortController.abort();
			this.activeAbortController = null;
			this.isLoading = false;
			if ( this.closeDrawer ) this.closeDrawer();
			if ( this.sliderCleanup ) this.sliderCleanup();
			if ( this.reelsCleanup ) this.reelsCleanup();
			if ( this.infiniteObserver ) this.infiniteObserver.disconnect();
			if ( this.masonryResizeObserver ) this.masonryResizeObserver.disconnect();
			if ( this.masonryFrame ) window.cancelAnimationFrame( this.masonryFrame );
			this.masonryImageCleanups?.forEach( ( cleanup ) => cleanup() );
			this.masonryImageCleanups?.clear();
			this.eventCleanups?.forEach( ( cleanup ) => cleanup() );
			this.eventCleanups = [];
			this.container.querySelectorAll( 'video' ).forEach( ( video ) => video.pause() );
			if ( this.itemsContainer ) this.setLoadingState( false, false );
			if ( namespaceOwners.get( this.urlNamespace ) === this.container ) namespaceOwners.delete( this.urlNamespace );
			activeGrids.delete( this.container );
			document.dispatchEvent( new CustomEvent( 'gridmaster:destroyed', { detail: { gridId: this.gridId, container: this.container } } ) );
		}

		refresh() {
			if ( this.destroyed ) return;
			if ( this.container.getClientRects().length === 0 ) {
				if ( this.sliderPause ) this.sliderPause();
				this.container.querySelectorAll( 'video' ).forEach( ( video ) => video.pause() );
				return;
			}
			if ( this.sliderRefresh ) this.sliderRefresh();
			if ( this.reelsRefresh ) this.reelsRefresh();
			this.layoutMasonry();
		}

		isPreviewMode() {
			return this.container.getAttribute( 'data-preview-mode' ) === '1' || !! window.__gm_preview_mode;
		}

		initFilters() {
			if ( ! this.filtersWrap ) {
				return;
			}

			// 1. Tab buttons (Supports single-select and multi-select chips)
			this.listen( this.filtersWrap, 'click', ( e ) => {
				const btn = e.target.closest( '.gm-filter-btn' );
				if ( ! btn ) return;

				const facetEl = btn.closest( '.gm-facet' );
				const taxonomy = facetEl.getAttribute( 'data-taxonomy' );
				const termId = parseInt( btn.getAttribute( 'data-term-id' ), 10 );
				const isMulti = facetEl.getAttribute( 'data-multi-select' ) === '1';

				if ( isMulti ) {
					if ( termId === 0 ) {
						// Reset group to 'All'
						facetEl.querySelectorAll( '.gm-filter-btn' ).forEach( ( b ) => {
							const isAll = parseInt( b.getAttribute( 'data-term-id' ), 10 ) === 0;
							b.classList.toggle( 'gm-active', isAll );
							b.setAttribute( 'aria-selected', isAll ? 'true' : 'false' );
						} );
						delete this.state.facets[ taxonomy ];
					} else {
						// Deselect the 'All' button
						const allBtn = facetEl.querySelector( '.gm-filter-btn[data-term-id="0"]' );
						if ( allBtn ) {
							allBtn.classList.remove( 'gm-active' );
							allBtn.setAttribute( 'aria-selected', 'false' );
						}

						btn.classList.toggle( 'gm-active' );
						const isActive = btn.classList.contains( 'gm-active' );
						btn.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );

						const current = Array.isArray( this.state.facets[ taxonomy ] ) ? [ ...this.state.facets[ taxonomy ] ] : [];
						const idx = current.indexOf( termId );
						if ( isActive && idx === -1 ) {
							current.push( termId );
						} else if ( ! isActive && idx !== -1 ) {
							current.splice( idx, 1 );
						}

						if ( current.length === 0 ) {
							delete this.state.facets[ taxonomy ];
							if ( allBtn ) {
								allBtn.classList.add( 'gm-active' );
								allBtn.setAttribute( 'aria-selected', 'true' );
							}
						} else {
							this.state.facets[ taxonomy ] = current;
						}
					}
				} else {
					// Update active classes within single-select tab group
					facetEl.querySelectorAll( '.gm-filter-btn' ).forEach( ( b ) => {
						b.classList.remove( 'gm-active' );
						b.setAttribute( 'aria-selected', 'false' );
					} );
					btn.classList.add( 'gm-active' );
					btn.setAttribute( 'aria-selected', 'true' );

					if ( termId === 0 ) {
						delete this.state.facets[ taxonomy ];
					} else {
						this.state.facets[ taxonomy ] = [ termId ];
					}

					// Sync any sibling dropdown for the same taxonomy
					const siblingSelect = this.filtersWrap.querySelector( `.gm-filter-select[data-taxonomy="${taxonomy}"]` );
					if ( siblingSelect ) {
						siblingSelect.value = String( termId );
					}
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 2. Dropdown select
			this.listen( this.filtersWrap, 'change', ( e ) => {
				const select = e.target.closest( '.gm-filter-select' );
				if ( ! select ) return;

				const taxonomy = select.getAttribute( 'data-taxonomy' );
				const termId = parseInt( select.value, 10 );

				if ( termId === 0 ) {
					delete this.state.facets[ taxonomy ];
				} else {
					this.state.facets[ taxonomy ] = [ termId ];
				}

				// Sync any sibling tabs for the same taxonomy
				this.filtersWrap.querySelectorAll( `.gm-facet[data-taxonomy="${taxonomy}"] .gm-filter-btn` ).forEach( ( b ) => {
					const bTermId = parseInt( b.getAttribute( 'data-term-id' ), 10 );
					const isActive = bTermId === termId;
					b.classList.toggle( 'gm-active', isActive );
					b.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
				} );

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 3. Checkboxes & Pro Multi-Select Pills (<input> and <button>)
			this.listen( this.filtersWrap, 'change', ( e ) => {
				const checkbox = e.target.closest( 'input.gm-filter-checkbox, input.gm-filter-checkbox-pill' );
				if ( ! checkbox ) return;

				const taxonomy = checkbox.getAttribute( 'data-taxonomy' );
				const pillLabel = checkbox.closest( '.gm-pill-option, label' );
				if ( pillLabel ) {
					pillLabel.classList.toggle( 'gm-active', checkbox.checked );
				}

				const checked = Array.from(
					this.filtersWrap.querySelectorAll(
						`input.gm-filter-checkbox[data-taxonomy="${taxonomy}"]:checked, input.gm-filter-checkbox-pill[data-taxonomy="${taxonomy}"]:checked`
					)
				).map( ( cb ) => parseInt( cb.value, 10 ) ).filter( Boolean );

				if ( checked.length === 0 ) {
					delete this.state.facets[ taxonomy ];
				} else {
					this.state.facets[ taxonomy ] = checked;
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			this.listen( this.filtersWrap, 'click', ( e ) => {
				const pillBtn = e.target.closest( 'button.gm-filter-checkbox-pill' );
				if ( ! pillBtn ) return;

				const taxonomy = pillBtn.getAttribute( 'data-taxonomy' ) || pillBtn.closest( '.gm-facet' )?.getAttribute( 'data-taxonomy' );
				if ( ! taxonomy ) return;

				const isActive = ! pillBtn.classList.contains( 'gm-active' );
				pillBtn.classList.toggle( 'gm-active', isActive );
				pillBtn.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );

				const selectedIds = [];
				this.filtersWrap
					.querySelectorAll(
						`button.gm-filter-checkbox-pill[data-taxonomy="${taxonomy}"].gm-active, input.gm-filter-checkbox[data-taxonomy="${taxonomy}"]:checked, input.gm-filter-checkbox-pill[data-taxonomy="${taxonomy}"]:checked`
					)
					.forEach( ( el ) => {
						const id = parseInt( el.getAttribute( 'data-term-id' ) || el.value, 10 );
						if ( id && ! selectedIds.includes( id ) ) {
							selectedIds.push( id );
						}
					} );

				if ( selectedIds.length === 0 ) {
					delete this.state.facets[ taxonomy ];
				} else {
					this.state.facets[ taxonomy ] = selectedIds;
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 4. Radio buttons
			this.listen( this.filtersWrap, 'change', ( e ) => {
				const radio = e.target.closest( '.gm-filter-radio' );
				if ( ! radio ) return;

				const taxonomy = radio.getAttribute( 'data-taxonomy' );
				const termId = parseInt( radio.value, 10 );

				if ( termId === 0 ) {
					delete this.state.facets[ taxonomy ];
				} else {
					this.state.facets[ taxonomy ] = [ termId ];
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 5. Keyword search (debounced) + Clear button
			const searchInput = this.filtersWrap.querySelector( '.gm-filter-search' );
			if ( searchInput ) {
				this.listen( searchInput, 'input', ( e ) => {
					clearTimeout( this.searchTimeout );
					this.searchTimeout = setTimeout( () => {
						this.state.search = e.target.value.trim();
						this.state.page = 1;
						this.syncUrl();
						this.updateActiveFiltersBar();
						this.fetchResults( false );
					}, 350 );
				} );
			}
			this.listen( this.filtersWrap, 'click', ( e ) => {
				const clearSearch = e.target.closest( '.gm-search-clear' );
				if ( ! clearSearch ) return;
				if ( searchInput ) {
					searchInput.value = '';
				}
				this.state.search = '';
				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 6. Dual Range Slider Facets (WooCommerce Price & Numeric Meta Range)
			const bindDualRange = ( facetEl, sels, onChange ) => {
				const minSlider = facetEl.querySelector( sels.minSlider );
				const maxSlider = facetEl.querySelector( sels.maxSlider );
				const minInput = facetEl.querySelector( sels.minInput );
				const maxInput = facetEl.querySelector( sels.maxInput );

				const absMin = parseFloat( facetEl.getAttribute( 'data-min' ) ?? minSlider?.min ?? 0 );
				const absMax = parseFloat( facetEl.getAttribute( 'data-max' ) ?? maxSlider?.max ?? 500 );

				const syncFromSliders = () => {
					let low = parseFloat( minSlider ? minSlider.value : absMin );
					let high = parseFloat( maxSlider ? maxSlider.value : absMax );
					if ( low > high ) {
						const tmp = low;
						low = high;
						high = tmp;
					}
					this.applyDualRangeVisuals( facetEl, sels, low, high );
					onChange( low, high, absMin, absMax );
				};

				const syncFromInputs = () => {
					let low = parseFloat( minInput && minInput.value !== '' ? minInput.value : absMin );
					let high = parseFloat( maxInput && maxInput.value !== '' ? maxInput.value : absMax );
					low = Math.max( absMin, Math.min( absMax, isNaN( low ) ? absMin : low ) );
					high = Math.max( absMin, Math.min( absMax, isNaN( high ) ? absMax : high ) );
					if ( low > high ) {
						low = high;
					}
					this.applyDualRangeVisuals( facetEl, sels, low, high );
					onChange( low, high, absMin, absMax );
				};

				if ( minSlider ) this.listen( minSlider, 'input', syncFromSliders );
				if ( maxSlider ) this.listen( maxSlider, 'input', syncFromSliders );
				if ( minInput ) this.listen( minInput, 'change', syncFromInputs );
				if ( maxInput ) this.listen( maxInput, 'change', syncFromInputs );

				this.applyDualRangeVisuals(
					facetEl,
					sels,
					parseFloat( minSlider?.value ?? absMin ),
					parseFloat( maxSlider?.value ?? absMax )
				);
			};

			const priceSels = { minSlider: '.gm-price-range-min', maxSlider: '.gm-price-range-max', minInput: '.gm-price-input-min', maxInput: '.gm-price-input-max' };
			this.filtersWrap.querySelectorAll( '.gm-facet-price-range' ).forEach( ( priceFacet ) => {
				bindDualRange( priceFacet, priceSels, ( low, high, absMin, absMax ) => {
					this.state.min_price = low <= absMin ? '' : low;
					this.state.max_price = high >= absMax ? '' : high;
					this.state.page = 1;
					this.syncUrl();
					this.updateActiveFiltersBar();
					clearTimeout( this.priceTimeout );
					this.priceTimeout = setTimeout( () => this.fetchResults( false ), 300 );
				} );
			} );

			const metaRangeSels = { minSlider: '.gm-meta-range-min', maxSlider: '.gm-meta-range-max', minInput: '.gm-meta-input-min', maxInput: '.gm-meta-input-max' };
			this.filtersWrap.querySelectorAll( '.gm-facet-meta-range' ).forEach( ( mrFacet ) => {
				const metaKey = mrFacet.getAttribute( 'data-meta-key' );
				if ( ! metaKey ) return;
				bindDualRange( mrFacet, metaRangeSels, ( low, high, absMin, absMax ) => {
					const hasMin = low > absMin;
					const hasMax = high < absMax;
					if ( ! hasMin && ! hasMax ) {
						delete this.state.meta_ranges[ metaKey ];
					} else {
						this.state.meta_ranges[ metaKey ] = {
							min: hasMin ? low : '',
							max: hasMax ? high : '',
						};
					}
					this.state.page = 1;
					this.syncUrl();
					this.updateActiveFiltersBar();
					clearTimeout( this.metaRangeTimeout );
					this.metaRangeTimeout = setTimeout( () => this.fetchResults( false ), 300 );
				} );
			} );

			// 7. WooCommerce Attribute Swatch Filter Buttons (.gm-swatch-filter-btn)
			this.listen( this.filtersWrap, 'click', ( e ) => {
				const swatchBtn = e.target.closest( '.gm-swatch-filter-btn' );
				if ( ! swatchBtn ) return;

				const facetEl = swatchBtn.closest( '.gm-facet, .gm-facet-swatches' );
				const taxonomy = swatchBtn.getAttribute( 'data-taxonomy' ) || facetEl?.getAttribute( 'data-taxonomy' );
				const termId = parseInt( swatchBtn.getAttribute( 'data-term-id' ) || swatchBtn.value, 10 );
				if ( ! taxonomy || isNaN( termId ) ) return;

				const isMulti = facetEl ? facetEl.getAttribute( 'data-multi-select' ) !== '0' : true;

				if ( termId === 0 ) {
					if ( facetEl ) {
						facetEl.querySelectorAll( '.gm-swatch-filter-btn' ).forEach( ( b ) => {
							const isAll = parseInt( b.getAttribute( 'data-term-id' ), 10 ) === 0;
							b.classList.toggle( 'gm-active', isAll );
							b.setAttribute( 'aria-pressed', isAll ? 'true' : 'false' );
						} );
					}
					delete this.state.facets[ taxonomy ];
				} else if ( isMulti ) {
					swatchBtn.classList.toggle( 'gm-active' );
					const isActive = swatchBtn.classList.contains( 'gm-active' );
					swatchBtn.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );

					const current = Array.isArray( this.state.facets[ taxonomy ] ) ? [ ...this.state.facets[ taxonomy ] ] : [];
					const idx = current.indexOf( termId );
					if ( isActive && idx === -1 ) {
						current.push( termId );
					} else if ( ! isActive && idx !== -1 ) {
						current.splice( idx, 1 );
					}

					if ( current.length === 0 ) {
						delete this.state.facets[ taxonomy ];
					} else {
						this.state.facets[ taxonomy ] = current;
					}
				} else {
					const wasActive = swatchBtn.classList.contains( 'gm-active' );
					if ( facetEl ) {
						facetEl.querySelectorAll( '.gm-swatch-filter-btn' ).forEach( ( b ) => {
							b.classList.remove( 'gm-active' );
							b.setAttribute( 'aria-pressed', 'false' );
						} );
					}
					if ( wasActive ) {
						delete this.state.facets[ taxonomy ];
					} else {
						swatchBtn.classList.add( 'gm-active' );
						swatchBtn.setAttribute( 'aria-pressed', 'true' );
						this.state.facets[ taxonomy ] = [ termId ];
					}
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 8. WooCommerce Star Rating Filter Buttons (.gm-rating-filter-btn)
			this.listen( this.filtersWrap, 'click', ( e ) => {
				const ratingBtn = e.target.closest( '.gm-rating-filter-btn' );
				if ( ! ratingBtn ) return;

				const rating = parseInt( ratingBtn.getAttribute( 'data-rating' ) || ratingBtn.value, 10 ) || 0;
				const facetEl = ratingBtn.closest( '.gm-facet, .gm-facet-rating' ) || this.filtersWrap;

				if ( this.state.min_rating === rating || rating === 0 ) {
					this.state.min_rating = 0;
					facetEl.querySelectorAll( '.gm-rating-filter-btn' ).forEach( ( b ) => {
						b.classList.remove( 'gm-active' );
						b.setAttribute( 'aria-pressed', 'false' );
					} );
				} else {
					this.state.min_rating = rating;
					facetEl.querySelectorAll( '.gm-rating-filter-btn' ).forEach( ( b ) => {
						const isMatch = parseInt( b.getAttribute( 'data-rating' ) || b.value, 10 ) === rating;
						b.classList.toggle( 'gm-active', isMatch );
						b.setAttribute( 'aria-pressed', isMatch ? 'true' : 'false' );
					} );
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 9. WooCommerce Status Toggles (.gm-status-toggle-btn)
			this.listen( this.filtersWrap, 'click', ( e ) => {
				const toggleBtn = e.target.closest( '.gm-status-toggle-btn' );
				if ( ! toggleBtn ) return;

				const statusKey = toggleBtn.getAttribute( 'data-status' ) || toggleBtn.getAttribute( 'data-status-key' );
				if ( ! [ 'on_sale', 'in_stock', 'featured' ].includes( statusKey ) ) return;

				const nextVal = ! this.state[ statusKey ];
				this.state[ statusKey ] = nextVal;
				toggleBtn.classList.toggle( 'gm-active', nextVal );
				toggleBtn.setAttribute( 'aria-pressed', nextVal ? 'true' : 'false' );

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 10. WooCommerce Sort Dropdown (.gm-woo-sort-select)
			this.listen( this.filtersWrap, 'change', ( e ) => {
				const sortSelect = e.target.closest( '.gm-woo-sort-select' );
				if ( ! sortSelect ) return;

				this.state.orderby = sortSelect.value || '';
				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 11. Pro Date Range Inputs (.gm-date-from, .gm-date-to)
			this.listen( this.filtersWrap, 'change', ( e ) => {
				const dateFrom = e.target.closest( '.gm-date-from' );
				const dateTo = e.target.closest( '.gm-date-to' );
				if ( ! dateFrom && ! dateTo ) return;

				if ( dateFrom ) {
					this.state.date_from = dateFrom.value || '';
				}
				if ( dateTo ) {
					this.state.date_to = dateTo.value || '';
				}

				this.state.page = 1;
				this.syncUrl();
				this.updateActiveFiltersBar();
				this.fetchResults( false );
			} );

			// 12. Custom fields: text is debounced; choices submit immediately.
			const updateMeta = ( metaInput, debounce ) => {
				const metaKey = metaInput.getAttribute( 'data-meta-key' ) || metaInput.closest( '[data-meta-key]' )?.getAttribute( 'data-meta-key' );
				if ( ! metaKey ) return;
				const val = metaInput.type === 'checkbox'
					? Array.from( metaInput.closest( '.gm-facet-meta' ).querySelectorAll( '.gm-meta-checkbox:checked' ), ( input ) => input.value )
					: metaInput.type === 'text' ? metaInput.value.trim() : metaInput.value;
				if ( Array.isArray( val ) ? val.length > 0 : val !== '' ) {
					this.state.meta[ metaKey ] = val;
				} else {
					delete this.state.meta[ metaKey ];
				}
				this.syncMetaControls( metaKey );
				clearTimeout( this.metaTimeout );
				const submit = () => {
					this.state.page = 1;
					this.syncUrl();
					this.updateActiveFiltersBar();
					this.fetchResults( false );
				};
				if ( debounce ) this.metaTimeout = setTimeout( submit, 300 );
				else submit();
			};
			this.listen( this.filtersWrap, 'input', ( e ) => {
				const input = e.target.closest( 'input.gm-meta-input[type="text"]' );
				if ( input ) updateMeta( input, true );
			} );
			this.listen( this.filtersWrap, 'change', ( e ) => {
				const input = e.target.closest( '.gm-meta-select, .gm-meta-checkbox, .gm-meta-radio' );
				if ( input ) updateMeta( input, false );
			} );

			// 13. Active filter chips and all reset controls share one scoped handler.
			this.listen( this.filtersWrap, 'click', ( e ) => {
				const instructorRetry = e.target.closest( '.gm-instructor-retry' );
				if ( instructorRetry && this.filtersWrap.contains( instructorRetry ) ) {
					e.preventDefault();
					if ( ! this.isLoading ) { this.cancelPendingFilters(); this.fetchResults( false ); }
					return;
				}
				const clearAllBtn = e.target.closest( '.gm-clear-all-filters, .gm-btn-reset' );
				if ( clearAllBtn && this.filtersWrap.contains( clearAllBtn ) ) {
					e.preventDefault();
					this.resetAllFilters();
					return;
				}

				const chipBtn = e.target.closest( '.gm-active-filter-chip' );
				if ( chipBtn ) {
					e.preventDefault();
					const chipType = chipBtn.getAttribute( 'data-chip-type' );
					const chipKey = chipBtn.getAttribute( 'data-chip-key' );
					const chipVal = chipBtn.getAttribute( 'data-chip-val' );

					if ( chipType === 'taxonomy' && chipKey ) {
						const termId = parseInt( chipVal, 10 );
						if ( Array.isArray( this.state.facets[ chipKey ] ) ) {
							this.state.facets[ chipKey ] = this.state.facets[ chipKey ].filter( ( id ) => id !== termId );
							if ( this.state.facets[ chipKey ].length === 0 ) {
								delete this.state.facets[ chipKey ];
							}
						}
						// Sync UI controls for this term
						this.filtersWrap
							.querySelectorAll( `[data-taxonomy="${chipKey}"][data-term-id="${termId}"], [data-taxonomy="${chipKey}"][value="${termId}"]` )
							.forEach( ( ctrl ) => {
								ctrl.classList.remove( 'gm-active' );
								ctrl.setAttribute( 'aria-selected', 'false' );
								ctrl.setAttribute( 'aria-pressed', 'false' );
								if ( ctrl.type === 'checkbox' || ctrl.type === 'radio' ) {
									ctrl.checked = false;
									ctrl.closest( '.gm-pill-option, label' )?.classList.remove( 'gm-active' );
								}
							} );
						const selectCtrl = this.filtersWrap.querySelector( `.gm-filter-select[data-taxonomy="${chipKey}"]` );
						if ( selectCtrl && parseInt( selectCtrl.value, 10 ) === termId ) {
							selectCtrl.value = '0';
						}
						if ( ! this.state.facets[ chipKey ] ) {
							const allBtn = this.filtersWrap.querySelector( `.gm-facet[data-taxonomy="${chipKey}"] .gm-filter-btn[data-term-id="0"]` );
							if ( allBtn ) {
								allBtn.classList.add( 'gm-active' );
								allBtn.setAttribute( 'aria-selected', 'true' );
							}
						}
					} else if ( chipType === 'price' ) {
						this.state.min_price = '';
						this.state.max_price = '';
						this.resetDualRangeUI( '.gm-facet-price-range', { minSlider: '.gm-price-range-min', maxSlider: '.gm-price-range-max', minInput: '.gm-price-input-min', maxInput: '.gm-price-input-max' } );
					} else if ( chipType === 'meta_range' && chipKey ) {
						delete this.state.meta_ranges[ chipKey ];
						this.resetDualRangeUI( `.gm-facet-meta-range[data-meta-key="${chipKey}"]`, { minSlider: '.gm-meta-range-min', maxSlider: '.gm-meta-range-max', minInput: '.gm-meta-input-min', maxInput: '.gm-meta-input-max' } );
					} else if ( chipType === 'rating' ) {
						this.state.min_rating = 0;
						this.filtersWrap.querySelectorAll( '.gm-rating-filter-btn' ).forEach( ( b ) => {
							b.classList.remove( 'gm-active' );
							b.setAttribute( 'aria-pressed', 'false' );
						} );
					} else if ( chipType === 'status' && chipKey ) {
						this.state[ chipKey ] = false;
						this.filtersWrap.querySelectorAll( `.gm-status-toggle-btn[data-status="${chipKey}"], .gm-status-toggle-btn[data-status-key="${chipKey}"]` ).forEach( ( b ) => {
							b.classList.remove( 'gm-active' );
							b.setAttribute( 'aria-pressed', 'false' );
						} );
					} else if ( chipType === 'search' ) {
						this.state.search = '';
						if ( searchInput ) searchInput.value = '';
					} else if ( chipType === 'date' ) {
						this.state.date_from = '';
						this.state.date_to = '';
						this.filtersWrap.querySelectorAll( '.gm-date-from, .gm-date-to' ).forEach( ( d ) => ( d.value = '' ) );
					} else if ( chipType === 'meta' && chipKey ) {
						clearTimeout( this.metaTimeout );
						const current = this.state.meta[ chipKey ];
						const remaining = Array.isArray( current ) ? current.filter( ( value ) => value !== chipVal ) : [];
						if ( remaining.length ) this.state.meta[ chipKey ] = remaining;
						else delete this.state.meta[ chipKey ];
						this.syncMetaControls( chipKey );
					}

					this.state.page = 1;
					this.syncUrl();
					this.updateActiveFiltersBar();
					this.fetchResults( false );
				}
			} );

			// Initial render of active filters bar if present
			this.updateActiveFiltersBar();
		}

		getMetaControls( metaKey ) {
			return Array.from( this.filtersWrap?.querySelectorAll( '.gm-meta-input, .gm-meta-checkbox, .gm-meta-radio' ) || [] )
				.filter( ( input ) => metaKey === undefined || ( input.getAttribute( 'data-meta-key' ) || input.closest( '[data-meta-key]' )?.getAttribute( 'data-meta-key' ) ) === metaKey );
		}

		collectInitialMetaState() {
			this.getMetaControls().forEach( ( input ) => {
				const key = input.getAttribute( 'data-meta-key' ) || input.closest( '[data-meta-key]' )?.getAttribute( 'data-meta-key' );
				if ( ! key || ! input.value || ( [ 'checkbox', 'radio' ].includes( input.type ) && ! input.checked ) ) return;
				if ( input.type === 'checkbox' ) {
					const values = this.state.meta[ key ] || [];
					this.state.meta[ key ] = Array.from( new Set( [ ...values, input.value ] ) );
				} else this.state.meta[ key ] = input.value;
			} );
		}

		syncMetaControls( metaKey ) {
			const current = this.state.meta[ metaKey ];
			const values = Array.isArray( current ) ? current : current === undefined ? [] : [ current ];
			this.getMetaControls( metaKey ).forEach( ( input ) => {
				if ( input.type === 'checkbox' || input.type === 'radio' ) {
					input.checked = values.includes( input.value ) || ( input.type === 'radio' && input.value === '' && ! values.length );
				} else input.value = values[ 0 ] || '';
			} );
		}

		cancelPendingFilters() {
			[ 'searchTimeout', 'priceTimeout', 'metaTimeout', 'metaRangeTimeout' ].forEach( ( key ) => {
				clearTimeout( this[ key ] );
				this[ key ] = null;
			} );
		}

		resetAllFilters() {
			this.cancelPendingFilters();
			this.state = defaultState();
			this.syncFilterControls();
			this.syncUrl();
			this.fetchResults( false );
		}

		syncFilterControls() {
			if ( ! this.filtersWrap ) return;
			const wrap = this.filtersWrap;
			const termsFor = ( control ) => {
				const tax = control.getAttribute( 'data-taxonomy' ) || control.closest( '[data-taxonomy]' )?.getAttribute( 'data-taxonomy' );
				return this.state.facets[ tax ] || [];
			};
			wrap.querySelectorAll( '.gm-filter-btn, .gm-swatch-filter-btn, button.gm-filter-checkbox-pill' ).forEach( ( button ) => {
				const terms = termsFor( button );
				const id = parseInt( button.getAttribute( 'data-term-id' ), 10 );
				const selected = id === 0 ? ! terms.length : terms.includes( id );
				button.classList.toggle( 'gm-active', selected );
				button.setAttribute( button.classList.contains( 'gm-filter-btn' ) ? 'aria-selected' : 'aria-pressed', String( selected ) );
			} );
			wrap.querySelectorAll( '.gm-filter-select' ).forEach( ( select ) => {
				const terms = termsFor( select );
				select.value = String( terms[ 0 ] || 0 );
				if ( select.multiple ) Array.from( select.options ).forEach( ( option ) => {
					option.selected = terms.length ? terms.includes( parseInt( option.value, 10 ) ) : option.value === '0';
				} );
			} );
			wrap.querySelectorAll( 'input.gm-filter-checkbox, input.gm-filter-checkbox-pill, .gm-filter-radio' ).forEach( ( input ) => {
				const terms = termsFor( input );
				const id = parseInt( input.value, 10 );
				input.checked = id === 0 ? ! terms.length : terms.includes( id );
				input.closest( '.gm-pill-option, label' )?.classList.toggle( 'gm-active', input.checked );
			} );
			[ [ '.gm-filter-search', 'search' ], [ '.gm-woo-sort-select', 'orderby' ], [ '.gm-date-from', 'date_from' ], [ '.gm-date-to', 'date_to' ] ].forEach( ( [ selector, key ] ) => {
				wrap.querySelectorAll( selector ).forEach( ( input ) => { input.value = this.state[ key ]; } );
			} );
			wrap.querySelectorAll( '.gm-rating-filter-btn, .gm-status-toggle-btn' ).forEach( ( button ) => {
				const selected = button.classList.contains( 'gm-rating-filter-btn' )
					? parseInt( button.getAttribute( 'data-rating' ) || button.value, 10 ) === this.state.min_rating
					: !! this.state[ button.getAttribute( 'data-status' ) || button.getAttribute( 'data-status-key' ) ];
				button.classList.toggle( 'gm-active', selected );
				button.setAttribute( 'aria-pressed', String( selected ) );
			} );
			this.getMetaControls().forEach( ( input ) => {
				const key = input.getAttribute( 'data-meta-key' ) || input.closest( '[data-meta-key]' )?.getAttribute( 'data-meta-key' );
				this.syncMetaControls( key );
			} );
			[ [ '.gm-facet-price-range', 'price' ], [ '.gm-facet-meta-range', 'meta' ] ].forEach( ( [ selector, kind ] ) => {
				wrap.querySelectorAll( selector ).forEach( ( facet ) => {
					const bounds = kind === 'price' ? { min: this.state.min_price, max: this.state.max_price } : this.state.meta_ranges[ facet.getAttribute( 'data-meta-key' ) ] || {};
					const absMin = parseFloat( facet.getAttribute( 'data-min' ) ?? '0' );
					const absMax = parseFloat( facet.getAttribute( 'data-max' ) ?? '500' );
					const low = bounds.min !== undefined && bounds.min !== '' ? Math.max( absMin, Math.min( absMax, bounds.min ) ) : absMin;
					const high = bounds.max !== undefined && bounds.max !== '' ? Math.max( low, Math.min( absMax, bounds.max ) ) : absMax;
					const sels = kind === 'price'
						? { minSlider: '.gm-price-range-min', maxSlider: '.gm-price-range-max', minInput: '.gm-price-input-min', maxInput: '.gm-price-input-max' }
						: { minSlider: '.gm-meta-range-min', maxSlider: '.gm-meta-range-max', minInput: '.gm-meta-input-min', maxInput: '.gm-meta-input-max' };
					this.applyDualRangeVisuals( facet, sels, low, high );
				} );
			} );
			this.updateActiveFiltersBar();
			this.updateDrawerFilterBadge();
		}

		applyDualRangeVisuals( facetEl, sels, lowVal, highVal ) {
			const minS = facetEl.querySelector( sels.minSlider );
			const maxS = facetEl.querySelector( sels.maxSlider );
			const minI = facetEl.querySelector( sels.minInput );
			const maxI = facetEl.querySelector( sels.maxInput );
			const fill = facetEl.querySelector( '.gm-price-range-fill' );
			const absMin = parseFloat( facetEl.getAttribute( 'data-min' ) ?? minS?.min ?? 0 );
			const absMax = parseFloat( facetEl.getAttribute( 'data-max' ) ?? maxS?.max ?? 500 );
			if ( minS ) minS.value = String( lowVal );
			if ( maxS ) maxS.value = String( highVal );
			if ( minI ) minI.value = String( lowVal );
			if ( maxI ) maxI.value = String( highVal );
			if ( fill ) {
				const span = Math.max( 1, absMax - absMin );
				const leftPct = Math.max( 0, Math.min( 100, ( ( lowVal - absMin ) / span ) * 100 ) );
				const rightPct = Math.max( 0, Math.min( 100, ( ( highVal - absMin ) / span ) * 100 ) );
				fill.style.left = leftPct + '%';
				fill.style.width = Math.max( 0, rightPct - leftPct ) + '%';
			}
		}

		resetDualRangeUI( selector, sels ) {
			if ( ! this.filtersWrap ) return;
			this.filtersWrap.querySelectorAll( selector ).forEach( ( el ) => {
				const absMin = parseFloat( el.getAttribute( 'data-min' ) ?? '0' );
				const absMax = parseFloat( el.getAttribute( 'data-max' ) ?? '500' );
				this.applyDualRangeVisuals( el, sels, absMin, absMax );
			} );
		}

		updateActiveFiltersBar() {
			if ( ! this.filtersWrap ) return;
			const bar = this.filtersWrap.querySelector( '.gm-facet-active-filters' );
			if ( ! bar ) return;

			let listEl = bar.querySelector( '.gm-active-filters-list' );
			if ( ! listEl ) {
				listEl = document.createElement( 'div' );
				listEl.className = 'gm-active-filters-list';
				bar.insertBefore( listEl, bar.firstChild );
			}

			const chips = [];

			// 1. Taxonomy term chips
			Object.keys( this.state.facets ).forEach( ( tax ) => {
				const termIds = this.state.facets[ tax ];
				if ( ! Array.isArray( termIds ) ) return;
				termIds.forEach( ( termId ) => {
					if ( ! termId ) return;
					let label = `#${termId}`;
					const btnEl = this.filtersWrap.querySelector(
						`[data-taxonomy="${tax}"][data-term-id="${termId}"], .gm-swatch-filter-btn[data-taxonomy="${tax}"][data-term-id="${termId}"]`
					);
					const optEl = this.filtersWrap.querySelector( `.gm-filter-select[data-taxonomy="${tax}"] option[value="${termId}"]` );
					const cbEl = this.filtersWrap.querySelector(
						`.gm-filter-checkbox[data-taxonomy="${tax}"][value="${termId}"], .gm-filter-checkbox-pill[data-taxonomy="${tax}"][value="${termId}"]`
					);
					if ( btnEl ) {
						label =
							btnEl.getAttribute( 'data-label' ) ||
							btnEl.querySelector( '.gm-pill-label, .gm-swatch-label' )?.textContent.trim() ||
							btnEl.getAttribute( 'title' ) ||
							btnEl.textContent.trim();
					} else if ( optEl ) {
						label = optEl.textContent.trim();
					} else if ( cbEl ) {
						const parentLabel = cbEl.closest( 'label' );
						label = parentLabel ? parentLabel.textContent.trim() : label;
					}
					chips.push( { type: 'taxonomy', key: tax, val: String( termId ), label } );
				} );
			} );

			// 2. Price range chip
			if ( this.state.min_price !== '' || this.state.max_price !== '' ) {
				const minLabel = this.state.min_price !== '' ? this.state.min_price : '0';
				const maxLabel = this.state.max_price !== '' ? this.state.max_price : '∞';
				chips.push( { type: 'price', key: 'price', val: '1', label: `Price: ${minLabel} – ${maxLabel}` } );
			}

			// 3. Rating chip
			if ( this.state.min_rating > 0 ) {
				chips.push( { type: 'rating', key: 'rating', val: String( this.state.min_rating ), label: `${this.state.min_rating}★ & Up` } );
			}

			// 4. Status toggle chips
			if ( this.state.on_sale ) {
				chips.push( { type: 'status', key: 'on_sale', val: '1', label: 'On Sale' } );
			}
			if ( this.state.in_stock ) {
				chips.push( { type: 'status', key: 'in_stock', val: '1', label: 'In Stock' } );
			}
			if ( this.state.featured ) {
				chips.push( { type: 'status', key: 'featured', val: '1', label: 'Featured' } );
			}

			// 5. Date range chip
			if ( this.state.date_from || this.state.date_to ) {
				chips.push( {
					type: 'date',
					key: 'date',
					val: '1',
					label: `${this.state.date_from || '…'} → ${this.state.date_to || '…'}`,
				} );
			}

			// 6. One chip per selected meta value, using configured labels when available.
			Object.keys( this.state.meta ).forEach( ( metaKey ) => {
				const current = this.state.meta[ metaKey ];
				const values = Array.isArray( current ) ? current : [ current ];
				const controls = this.getMetaControls( metaKey );
				const heading = controls.find( ( input ) => input.getAttribute( 'data-gm-meta-label' ) )?.getAttribute( 'data-gm-meta-label' ) || metaKey;
				values.filter( ( value ) => value !== '' ).forEach( ( value ) => {
					const choice = controls.find( ( input ) => input.value === value && [ 'checkbox', 'radio' ].includes( input.type ) );
					const option = controls.flatMap( ( input ) => Array.from( input.options || [] ) ).find( ( item ) => item.value === value );
					const label = choice?.closest( 'label' )?.textContent.trim() || option?.textContent.trim() || value;
					chips.push( { type: 'meta', key: metaKey, val: value, label: `${heading}: ${label}` } );
				} );
			} );

			// 6b. Numeric Meta Range chips
			Object.keys( this.state.meta_ranges || {} ).forEach( ( mrKey ) => {
				const b = this.state.meta_ranges[ mrKey ];
				if ( b && ( ( b.min !== '' && b.min !== undefined ) || ( b.max !== '' && b.max !== undefined ) ) ) {
					const lo = b.min !== '' && b.min !== undefined ? b.min : '…';
					const hi = b.max !== '' && b.max !== undefined ? b.max : '…';
					chips.push( {
						type: 'meta_range',
						key: mrKey,
						val: `${lo}-${hi}`,
						label: `${mrKey}: ${lo} – ${hi}`,
					} );
				}
			} );

			// 7. Search keyword chip
			if ( this.state.search ) {
				chips.push( { type: 'search', key: 'search', val: this.state.search, label: `"${this.state.search}"` } );
			}

			listEl.innerHTML = '';
			chips.forEach( ( chip ) => {
				const btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'gm-active-filter-chip';
				btn.setAttribute( 'data-chip-type', chip.type );
				btn.setAttribute( 'data-chip-key', chip.key );
				btn.setAttribute( 'data-chip-val', chip.val );
				const textSpan = document.createElement( 'span' );
				textSpan.className = 'gm-chip-label';
				textSpan.textContent = chip.label;
				const removeSpan = document.createElement( 'span' );
				removeSpan.className = 'gm-chip-remove';
				removeSpan.setAttribute( 'aria-hidden', 'true' );
				removeSpan.textContent = '×';
				btn.append( textSpan, removeSpan );
				listEl.appendChild( btn );
			} );

			const clearBtn = bar.querySelector( '.gm-clear-all-filters' );
			if ( clearBtn ) {
				clearBtn.style.display = chips.length > 0 ? '' : 'none';
			}
			bar.classList.toggle( 'has-active-filters', chips.length > 0 );
			this.updateDrawerFilterBadge( chips.length );
		}

		updateDrawerFilterBadge( count ) {
			const badge = this.container.querySelector( '.gm-drawer-count' );
			if ( ! badge ) return;
			let activeCount = typeof count === 'number' ? count : 0;
			if ( typeof count !== 'number' ) {
				Object.keys( this.state.facets || {} ).forEach( ( k ) => {
					if ( Array.isArray( this.state.facets[ k ] ) ) {
						activeCount += this.state.facets[ k ].length;
					}
				} );
				if ( this.state.search ) activeCount++;
				if ( this.state.min_price !== '' || this.state.max_price !== '' ) activeCount++;
				if ( this.state.min_rating > 0 ) activeCount++;
				if ( this.state.on_sale ) activeCount++;
				if ( this.state.in_stock ) activeCount++;
				if ( this.state.featured ) activeCount++;
				if ( this.state.date_from || this.state.date_to ) activeCount++;
				Object.values( this.state.meta || {} ).forEach( ( value ) => {
					activeCount += Array.isArray( value ) ? value.length : 1;
				} );
				activeCount += Object.keys( this.state.meta_ranges || {} ).length;
			}
			badge.textContent = String( activeCount );
			badge.hidden = activeCount === 0;
		}

		initFilterDrawer() {
			const toggleBtn = this.container.querySelector( '.gm-filter-drawer-toggle' );
			const closeBtn = this.container.querySelector( '.gm-filter-drawer-close' );
			const backdrop = this.container.querySelector( '.gm-filters-drawer-backdrop' );
			if ( ! toggleBtn || ! this.filtersWrap ) return;

			const focusableElements = () => {
				const candidates = Array.from( this.filtersWrap.querySelectorAll( 'a[href], button, input, select, textarea, [tabindex]' ) )
					.filter( ( el ) => ! el.matches( ':disabled' ) && el.tabIndex >= 0 && ! el.closest( '[hidden], [inert]' ) && el.getClientRects().length > 0 && window.getComputedStyle( el ).visibility !== 'hidden' );
				// Native Tab visits only the checked (or first) radio in a named group.
				return candidates.filter( ( el ) => {
					const name = el.getAttribute( 'name' );
					if ( el.type !== 'radio' || ! name ) return true;
					const group = candidates.filter( ( input ) => input.type === 'radio' && input.getAttribute( 'name' ) === name && input.form === el.form );
					return el === ( group.find( ( input ) => input.checked ) || group[ 0 ] );
				} ).sort( ( a, b ) => ( a.tabIndex || Infinity ) - ( b.tabIndex || Infinity ) );
			};
			const originalRole = this.filtersWrap.getAttribute( 'role' ) || 'region';
			// Repeated saved grids need unique aria-controls targets too.
			this.filtersWrap.setAttribute( 'id', 'gm-filters-' + this.urlNamespace );
			this.filtersWrap.setAttribute( 'tabindex', '-1' );
			toggleBtn.setAttribute( 'aria-controls', this.filtersWrap.getAttribute( 'id' ) );

			const openDrawer = () => {
				this.filtersWrap.classList.add( 'is-open' );
				this.filtersWrap.setAttribute( 'role', 'dialog' );
				this.filtersWrap.setAttribute( 'aria-modal', 'true' );
				toggleBtn.setAttribute( 'aria-expanded', 'true' );
				if ( backdrop ) backdrop.hidden = false;
				( focusableElements()[ 0 ] || this.filtersWrap ).focus();
			};

			const closeDrawer = () => {
				if ( ! this.filtersWrap.classList.contains( 'is-open' ) ) return;
				this.filtersWrap.classList.remove( 'is-open' );
				this.filtersWrap.setAttribute( 'role', originalRole );
				this.filtersWrap.removeAttribute( 'aria-modal' );
				toggleBtn.setAttribute( 'aria-expanded', 'false' );
				if ( backdrop ) backdrop.hidden = true;
				if ( toggleBtn.isConnected ) toggleBtn.focus();
			};
			this.closeDrawer = closeDrawer;

			this.listen( toggleBtn, 'click', () => {
				if ( this.filtersWrap.classList.contains( 'is-open' ) ) {
					closeDrawer();
				} else {
					openDrawer();
				}
			} );

			if ( closeBtn ) this.listen( closeBtn, 'click', closeDrawer );
			if ( backdrop ) this.listen( backdrop, 'click', closeDrawer );

			this.listen( this.container, 'keydown', ( e ) => {
				if ( ! this.filtersWrap.classList.contains( 'is-open' ) ) return;
				if ( e.key === 'Escape' ) {
					e.preventDefault();
					closeDrawer();
				} else if ( e.key === 'Tab' ) {
					const focusable = focusableElements();
					const first = focusable[ 0 ];
					const last = focusable[ focusable.length - 1 ];
					if ( ! first || ! focusable.includes( document.activeElement ) || ( e.shiftKey ? document.activeElement === first : document.activeElement === last ) ) {
						e.preventDefault();
						( ( e.shiftKey ? last : first ) || this.filtersWrap ).focus();
					}
				}
			} );

			this.updateDrawerFilterBadge();
		}

		updateInstructorOptions( packet ) {
			if ( ! this.filtersWrap ) return;
			const valid = packet && Array.isArray( packet.options ) && packet.options.length <= 100 && packet.options.every( ( option ) => option && typeof option.id === 'string' && /^[1-9][0-9]{0,18}$/.test( option.id ) && typeof option.label === 'string' && option.label.length <= 250 && Number.isSafeInteger( option.count ) && option.count > 0 );
			const unavailable = ! valid || packet.unavailable !== false;
			const current = this.state.meta.gm_tutor_instructor || '';
			const value = String( Array.isArray( current ) ? current[ 0 ] || '' : current );
			this.filtersWrap.querySelectorAll( '[data-gm-facet-type="tutor-instructor"]' ).forEach( ( facet ) => {
				const select = facet.querySelector( 'select.gm-meta-input' );
				if ( ! select ) return;
				const retry = facet.querySelector( '.gm-instructor-retry' );
				const hadFocus = document.activeElement === select || ( retry && document.activeElement === retry );
				const options = [ new Option( select.dataset.allLabel || '', '' ) ];
				if ( ! unavailable ) packet.options.forEach( ( option ) => options.push( new Option( option.label + ' (' + option.count + ')', option.id ) ) );
				if ( value && ! options.some( ( option ) => option.value === value ) ) options.push( new Option( select.dataset.missingLabel || '', value ) );
				select.replaceChildren( ...options );
				select.value = value;
				select.disabled = unavailable;
				const status = facet.querySelector( '.gm-instructor-status' );
				if ( status ) {
					status.textContent = typeof packet?.message === 'string' && packet.message ? packet.message : ( unavailable ? select.dataset.unavailableLabel || '' : '' );
					status.hidden = ! status.textContent;
				}
				if ( retry ) { retry.hidden = ! unavailable; if ( hadFocus ) ( unavailable ? retry : select ).focus(); }
			} );
			this.updateActiveFiltersBar();
		}

		updateFacetCountAvailability( unavailable, message ) {
			if ( ! this.filtersWrap ) return;
			this.filtersWrap.querySelectorAll( '.gm-facet[data-taxonomy]' ).forEach( ( facet ) => {
				if ( ! unavailable.includes( facet.getAttribute( 'data-taxonomy' ) ) ) {
					facet.querySelectorAll( '.gm-term-count, .gm-swatch-count' ).forEach( ( count ) => { count.hidden = false; } );
					return;
				}
				facet.querySelectorAll( '.gm-term-count, .gm-swatch-count' ).forEach( ( count ) => { count.hidden = true; } );
				facet.querySelectorAll( '.gm-term-hidden, .gm-term-empty' ).forEach( ( option ) => option.classList.remove( 'gm-term-hidden', 'gm-term-empty' ) );
				facet.querySelectorAll( 'option' ).forEach( ( option ) => {
					option.dataset.baseLabel ||= option.textContent.replace( /\s*\(\d+\)\s*$/, '' );
					option.textContent = option.dataset.baseLabel;
					option.hidden = false;
					option.disabled = false;
				} );
				facet.querySelectorAll( '.gm-swatch-btn' ).forEach( ( option ) => { option.disabled = false; } );
			} );
			let notice = this.filtersWrap.querySelector( '.gm-facet-count-notice' );
			if ( unavailable.length && ! notice ) {
				notice = document.createElement( 'p' );
				notice.className = 'gm-facet-count-notice';
				notice.setAttribute( 'role', 'status' );
				this.filtersWrap.appendChild( notice );
			}
			if ( notice ) {
				notice.hidden = ! unavailable.length;
				notice.textContent = unavailable.length ? ( message || this.runtimeStrings().countsUnavailableText || 'Some filter counts are unavailable. You can still filter results.' ) : '';
			}
		}

		updateFacetCounts( facetCounts, hideEmptyMap = {} ) {
			if ( ! this.filtersWrap || ! facetCounts || typeof facetCounts !== 'object' ) return;

			Object.keys( facetCounts ).forEach( ( tax ) => {
				const counts = facetCounts[ tax ] || {};
				const hideEmpty = !! hideEmptyMap[ tax ];
				const activeSet = new Set( Array.isArray( this.state.facets[ tax ] ) ? this.state.facets[ tax ] : [] );

				// Checkboxes & Radios
				this.filtersWrap
					.querySelectorAll( `.gm-facet[data-taxonomy="${tax}"] input.gm-filter-checkbox, .gm-facet[data-taxonomy="${tax}"] input.gm-filter-radio` )
					.forEach( ( inp ) => {
						const tid = parseInt( inp.value, 10 );
						if ( ! tid || ! Object.prototype.hasOwnProperty.call( counts, String( tid ) ) ) return;
						const count = parseInt( counts[ String( tid ) ], 10 ) || 0;
						const isActive = activeSet.has( tid ) || inp.checked;
						const label = inp.closest( 'label' );
						if ( label ) {
							const countEl = label.querySelector( '.gm-term-count' );
							if ( countEl ) {
								countEl.textContent = '(' + count + ')';
							}
							label.classList.toggle( 'gm-term-empty', count === 0 );
							label.classList.toggle( 'gm-term-hidden', hideEmpty && count === 0 && ! isActive );
						}
					} );

				// Dropdown options
				this.filtersWrap.querySelectorAll( `select.gm-filter-select[data-taxonomy="${tax}"] option` ).forEach( ( opt ) => {
					const tid = parseInt( opt.value, 10 );
					if ( ! tid || ! Object.prototype.hasOwnProperty.call( counts, String( tid ) ) ) return;
					if ( ! opt.dataset.baseLabel ) {
						opt.dataset.baseLabel = opt.textContent.replace( /\s*\(\d+\)\s*$/, '' ).trim();
					}
					const count = parseInt( counts[ String( tid ) ], 10 ) || 0;
					const isActive = activeSet.has( tid ) || opt.selected;
					opt.textContent = opt.dataset.baseLabel + ' (' + count + ')';
					opt.disabled = count === 0 && ! isActive;
					opt.hidden = hideEmpty && count === 0 && ! isActive;
				} );

				// Multi-select pills
				this.filtersWrap.querySelectorAll( `button.gm-filter-checkbox-pill[data-taxonomy="${tax}"]` ).forEach( ( pill ) => {
					const tid = parseInt( pill.getAttribute( 'data-term-id' ), 10 );
					if ( ! tid || ! Object.prototype.hasOwnProperty.call( counts, String( tid ) ) ) return;
					const count = parseInt( counts[ String( tid ) ], 10 ) || 0;
					const isActive = activeSet.has( tid ) || pill.classList.contains( 'gm-active' );
					const countEl = pill.querySelector( '.gm-pill-count' );
					if ( countEl ) {
						countEl.textContent = String( count );
					}
					pill.classList.toggle( 'gm-term-empty', count === 0 );
					pill.classList.toggle( 'gm-term-hidden', hideEmpty && count === 0 && ! isActive );
					pill.disabled = count === 0 && ! isActive;
				} );

				// Swatches
				this.filtersWrap.querySelectorAll( `.gm-swatch-filter-btn[data-taxonomy="${tax}"]` ).forEach( ( sw ) => {
					const tid = parseInt( sw.getAttribute( 'data-term-id' ), 10 );
					if ( ! tid || ! Object.prototype.hasOwnProperty.call( counts, String( tid ) ) ) return;
					const count = parseInt( counts[ String( tid ) ], 10 ) || 0;
					const isActive = activeSet.has( tid ) || sw.classList.contains( 'gm-active' );
					const countEl = sw.querySelector( '.gm-swatch-count' );
					if ( countEl ) {
						countEl.textContent = '(' + count + ')';
					}
					sw.classList.toggle( 'gm-term-empty', count === 0 );
					sw.classList.toggle( 'gm-term-hidden', hideEmpty && count === 0 && ! isActive );
					sw.disabled = count === 0 && ! isActive;
				} );

				// Tabs
				this.filtersWrap.querySelectorAll( `.gm-facet-tabs[data-taxonomy="${tax}"] .gm-filter-btn[data-term-id]` ).forEach( ( tab ) => {
					const tid = parseInt( tab.getAttribute( 'data-term-id' ), 10 );
					if ( ! tid || ! Object.prototype.hasOwnProperty.call( counts, String( tid ) ) ) return;
					const count = parseInt( counts[ String( tid ) ], 10 ) || 0;
					const isActive = activeSet.has( tid ) || tab.classList.contains( 'gm-active' );
					const countEl = tab.querySelector( '.gm-term-count' );
					if ( countEl ) {
						countEl.textContent = '(' + count + ')';
					}
					tab.classList.toggle( 'gm-term-empty', count === 0 );
					tab.classList.toggle( 'gm-term-hidden', hideEmpty && count === 0 && ! isActive );
				} );
			} );
		}

		initPagination() {
			this.listen( this.container, 'click', ( e ) => {
				// Numbered pagination or prev/next
				const pageBtn = e.target.closest( '.gm-page-btn' );
				if ( pageBtn ) {
					const page = parseInt( pageBtn.getAttribute( 'data-page' ), 10 );
					if ( page && page !== this.state.page ) {
						this.state.page = page;
						this.syncUrl();
						this.fetchResults( false );
						this.container.scrollIntoView( { behavior: 'smooth', block: 'start' } );
					}
					return;
				}

				// Load More button
				const loadMoreBtn = e.target.closest( '.gm-btn-load-more' );
				if ( loadMoreBtn && ! this.isLoading ) {
					const nextPage = parseInt( loadMoreBtn.getAttribute( 'data-page' ), 10 );
					if ( nextPage ) {
						this.state.page = nextPage;
						this.syncUrl();
						this.fetchResults( true ); // Append mode
					}
				}
			} );
		}

		initInfiniteScroll() {
			if ( this.infiniteObserver ) this.infiniteObserver.disconnect();
			const infiniteEl = this.container.querySelector( '.gm-pagination-infinite' );
			if ( ! infiniteEl || ! ( 'IntersectionObserver' in window ) ) return;

			const observer = new IntersectionObserver( ( entries ) => {
				if ( entries[ 0 ].isIntersecting && ! this.isLoading ) {
					const nextPage = parseInt( infiniteEl.getAttribute( 'data-page' ), 10 );
					const maxPages = parseInt( infiniteEl.getAttribute( 'data-max-pages' ), 10 );
					if ( nextPage && nextPage <= maxPages ) {
						this.state.page = nextPage;
						this.fetchResults( true );
					}
				}
			}, { rootMargin: '300px' } );

			observer.observe( infiniteEl );
			this.infiniteObserver = observer;
		}

		fetchResults( append = false ) {
			if ( this.destroyed ) return;
			this.requestedStateSignature = stateSignature( this.state );
			if ( this.activeAbortController ) {
				this.activeAbortController.abort();
			}

			this.activeAbortController = new AbortController();
			const controller = this.activeAbortController;
			this.isLoading = true;
			this.container.querySelector( '.gm-request-error' )?.remove();

			this.setLoadingState( true, append );

			const isPreview = this.container.getAttribute( 'data-preview-mode' ) === '1' || window.__gm_preview_mode;
			const restBase = window.gridmasterV2 ? window.gridmasterV2.restUrl : '/wp-json/gridmaster/v2/';

			let guestBookmarks = [];
			try {
				const rawBookmarks = window.localStorage ? window.localStorage.getItem( 'gm_bookmarks' ) : null;
				if ( rawBookmarks ) {
					const parsed = JSON.parse( rawBookmarks );
					if ( Array.isArray( parsed ) ) {
						guestBookmarks = parsed.map( ( id ) => parseInt( id, 10 ) ).filter( Boolean );
					}
				}
			} catch ( e ) {}
			
			let gridContext = {};
			try {
				const rawCtx = this.container.getAttribute( 'data-context' );
				if ( rawCtx ) {
					const parsedCtx = JSON.parse( rawCtx );
					if ( parsedCtx && typeof parsedCtx === 'object' ) {
						gridContext = parsedCtx;
					}
				}
			} catch ( e ) {}

			let url;
			let language = {};
			try {
				const value = JSON.parse( this.container.getAttribute( 'data-language' ) || '{}' );
				if ( value && typeof value.provider === 'string' && typeof value.code === 'string' ) {
					language = { provider: value.provider, code: value.code };
					if ( typeof value._signature === 'string' && Number.isInteger( value._expires ) ) {
						language._signature = value._signature;
						language._expires = value._expires;
					}
				}
			} catch ( e ) {}
			let payload = {
				page: this.state.page,
				facets: this.state.facets,
				search: this.state.search,
				orderby: this.state.orderby,
				min_price: this.state.min_price,
				max_price: this.state.max_price,
				min_rating: this.state.min_rating,
				on_sale: this.state.on_sale,
				in_stock: this.state.in_stock,
				featured: this.state.featured,
				meta: this.state.meta,
				meta_ranges: this.state.meta_ranges,
				date_from: this.state.date_from,
				date_to: this.state.date_to,
				bookmarks: guestBookmarks,
				context: gridContext,
				language,
			};

			if ( isPreview && window.__gm_preview_data ) {
				url = restBase + 'preview/render';
				payload.config = window.__gm_preview_data.config;
				payload.block_content = window.__gm_preview_data.block_content;
				payload.id = window.__gm_preview_data.id || 0;
			} else {
				const safeId = isNaN( this.gridId ) || ! this.gridId ? 0 : this.gridId;
				url = restBase + 'grids/' + safeId + '/render';
			}

			fetch( url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': window.gridmasterV2 ? window.gridmasterV2.nonce : '',
				},
				body: JSON.stringify( payload ),
				signal: this.activeAbortController.signal,
			} )
				.then( async ( res ) => {
					const data = await res.json();
					if ( ! res.ok || ! data || ! data.html ) {
						throw new Error( data?.message || this.runtimeStrings().errorText || 'Could not load posts. Please retry.' );
					}
					return data;
				} )
				.then( ( data ) => {
					if ( controller.signal.aborted || controller !== this.activeAbortController ) return;
					this.isLoading = false;
					this.setLoadingState( false, append );

					if ( data && data.html ) {
						const temp = document.createElement( 'div' );
						temp.innerHTML = data.html;

						const newItems = temp.querySelectorAll( '.gm-grid-item' );
						const newPagination = temp.querySelector( '.gm-pagination' );

						if ( append ) {
							newItems.forEach( ( item ) => {
								// Prevent duplicate post cards
								const postId = item.getAttribute( 'data-post-id' );
								if ( ! this.itemsContainer.querySelector( `.gm-grid-item[data-post-id="${postId}"]` ) ) {
									this.itemsContainer.appendChild( item );
								}
							} );
						} else {
							this.itemsContainer.innerHTML = '';
							if ( newItems.length > 0 ) {
								newItems.forEach( ( item ) => this.itemsContainer.appendChild( item ) );
							} else {
								const noRes = temp.querySelector( '.gm-no-results, .gm-empty-results' );
								this.itemsContainer.innerHTML = noRes ? noRes.outerHTML : '<div class="gm-no-results"><p>No posts found.</p></div>';
							}
						}

						// Update pagination container
						const currentPagination = this.container.querySelector( '.gm-pagination' );
						if ( currentPagination ) {
							if ( newPagination ) {
								currentPagination.outerHTML = newPagination.outerHTML;
							} else {
								currentPagination.remove();
							}
						} else if ( newPagination ) {
							( this.container.querySelector( '.gm-grid-main' ) || this.container ).appendChild( newPagination );
						}

						// Re-observe if infinite scroll
						this.initInfiniteScroll();
						this.initSlider();
						this.initVerticalReels();
						this.layoutMasonry();

						if ( Object.prototype.hasOwnProperty.call( data, 'tutor_instructor_options' ) ) this.updateInstructorOptions( data.tutor_instructor_options );
						if ( Array.isArray( data.facet_counts_unavailable ) ) {
							this.updateFacetCountAvailability( data.facet_counts_unavailable, data.facet_count_notice );
						}
						if ( data.facet_counts ) {
							this.updateFacetCounts( data.facet_counts, data.facet_hide_empty || {} );
						}

						this.announceResults();

						// Dispatch loaded event for Pro blocks and external widgets
						document.dispatchEvent( new CustomEvent( 'gridmaster_loaded_posts', { detail: { gridId: this.gridId } } ) );
						document.dispatchEvent( new CustomEvent( 'gridmaster:rendered', { detail: { gridId: this.gridId, container: this.container } } ) );
						if ( window.jQuery ) {
							window.jQuery( document ).trigger( 'gridmaster_loaded_posts', [ this.gridId ] );
							window.jQuery( document ).trigger( 'gridmaster_v2_rendered', [ this.container ] );
						}
					}
				} )
				.catch( ( err ) => {
					if ( ! this.destroyed && err.name !== 'AbortError' && controller === this.activeAbortController ) {
						this.isLoading = false;
						this.setLoadingState( false, append );
						const error = document.createElement( 'div' );
						error.className = 'gm-request-error';
						error.setAttribute( 'role', 'alert' );
						const message = document.createElement( 'span' );
						message.textContent = err.message;
						const retry = document.createElement( 'button' );
						retry.type = 'button';
						retry.textContent = this.runtimeStrings().retryText || 'Retry';
						this.listen( retry, 'click', () => this.fetchResults( append ) );
						error.append( message, retry );
						this.container.appendChild( error );
					}
				} );
		}

		setLoadingState( loading, append ) {
			this.filtersWrap?.querySelectorAll( '.gm-instructor-retry' ).forEach( ( button ) => { button.setAttribute( 'aria-disabled', loading ? 'true' : 'false' ); button.setAttribute( 'aria-busy', loading ? 'true' : 'false' ); } );
			if ( loading ) {
				this.container.classList.add( 'gm-loading' );
				if ( ! append ) {
					this.itemsContainer.style.opacity = '0.5';
				} else {
					const loadBtn = this.container.querySelector( '.gm-btn-load-more' );
					if ( loadBtn ) {
						loadBtn.classList.add( 'gm-loading-spinner' );
						const loadText = loadBtn.getAttribute( 'data-loading-text' );
						const textSpan = loadBtn.querySelector( '.gm-btn-text' );
							if ( textSpan && loadText ) {
								loadBtn.dataset.originalText = textSpan.textContent;
								textSpan.textContent = loadText;
							}
					}
				}
			} else {
				this.container.classList.remove( 'gm-loading' );
				this.itemsContainer.style.opacity = '1';
				const loadBtn = this.container.querySelector( '.gm-btn-load-more' );
				if ( loadBtn ) {
					loadBtn.classList.remove( 'gm-loading-spinner' );
					const text = loadBtn.querySelector( '.gm-btn-text' );
					if ( text && loadBtn.dataset.originalText ) text.textContent = loadBtn.dataset.originalText;
				}
			}
		}

		runtimeStrings() {
			const strings = { ...( window.gridmasterV2 || {} ) };
			try {
				const local = JSON.parse( this.container.getAttribute( 'data-runtime-messages' ) || '{}' );
				for ( const key of [ 'errorText', 'retryText', 'countsUnavailableText', 'showingItemText', 'showingItemsText', 'noResultsText' ] ) {
					if ( local && typeof local[ key ] === 'string' && local[ key ].length > 0 && local[ key ].length <= 2048 ) strings[ key ] = local[ key ];
				}
			} catch ( e ) {}
			return strings;
		}

		announceResults() {
			const status = this.container.querySelector( '.gm-sr-status' );
			if ( ! status ) return;
			const count = this.itemsContainer.querySelectorAll( '.gm-grid-item' ).length;
			const strings = this.runtimeStrings();
			status.textContent = count > 0
				? ( count === 1 ? strings.showingItemText || 'Showing %d item.' : strings.showingItemsText || 'Showing %d items.' ).replace( '%d', String( count ) )
				: strings.noResultsText || 'No posts found matching your filters.';
		}

		assignUrlNamespace() {
			const id = String( this.gridId || 0 );
			let namespace = this.container.getAttribute( 'data-url-namespace' );
			const isTaken = ( name ) => namespaceOwners.get( name )?.isConnected;
			if ( ! namespace || ! new RegExp( '^g' + id + '_[1-9]\\d*$' ).test( namespace ) || isTaken( namespace ) ) {
				let occurrence = 0;
				do { namespace = 'g' + id + '_' + ++occurrence; } while ( isTaken( namespace ) );
			}
			namespaceOwners.set( namespace, this.container );
			this.urlNamespace = namespace;
			this.container.setAttribute( 'data-url-namespace', namespace );
			// Native radios also group across wrappers when the saved grid ID repeats.
			this.filtersWrap?.querySelectorAll( '.gm-filter-radio' ).forEach( ( radio ) => {
				const name = radio.getAttribute( 'name' ) || 'gm-radio-' + radio.getAttribute( 'data-taxonomy' );
				radio.setAttribute( 'name', name.replace( /(?:--g\d+_\d+)+$/, '' ) + '--' + namespace );
			} );
		}

		syncUrl() {
			if ( this.isPreviewMode() || this.restoringUrl ) return;
			try {
				const url = new URL( window.location.href );
				const prefix = 'gm_' + this.urlNamespace + '_';
				const params = new URLSearchParams();
				// An explicit empty state must override any preserved legacy gm_* params.
				params.set( prefix + 'state', '1' );
				const set = ( key, value ) => {
					if ( value !== undefined && value !== null && value !== '' ) params.set( prefix + key, String( value ) );
				};
				set( 'q', this.state.search );
				set( 'paged', this.state.page > 1 ? this.state.page : '' );
				set( 'sort', this.state.orderby );
				set( 'min_price', this.state.min_price );
				set( 'max_price', this.state.max_price );
				set( 'rating', this.state.min_rating > 0 ? this.state.min_rating : '' );
				[ [ 'sale', 'on_sale' ], [ 'stock', 'in_stock' ], [ 'featured', 'featured' ] ].forEach( ( [ key, stateKey ] ) => set( key, this.state[ stateKey ] ? '1' : '' ) );
				set( 'from', this.state.date_from );
				set( 'to', this.state.date_to );
				Object.entries( this.state.meta || {} ).forEach( ( [ key, value ] ) => {
					if ( Array.isArray( value ) ) value.forEach( ( item ) => params.append( prefix + 'meta_' + key + '[]', item ) );
					else set( 'meta_' + key, value );
				} );
				Object.entries( this.state.meta_ranges || {} ).forEach( ( [ key, bounds ] ) => {
					if ( ! bounds ) return;
					set( 'meta_min_' + key, bounds.min );
					set( 'meta_max_' + key, bounds.max );
				} );
				Object.entries( this.state.facets || {} ).forEach( ( [ tax, values ] ) => {
					if ( Array.isArray( values ) && values.length ) set( tax, values.join( ',' ) );
				} );
				const previous = new URLSearchParams();
				url.searchParams.forEach( ( value, key ) => { if ( key.startsWith( prefix ) ) previous.append( key, value ); } );
				if ( previous.toString() === params.toString() ) return;
				Array.from( previous.keys() ).forEach( ( key ) => url.searchParams.delete( key ) );
				params.forEach( ( value, key ) => url.searchParams.append( key, value ) );
				if ( url.href !== window.location.href ) window.history.pushState( null, '', url.href );
			} catch ( e ) {}
		}

		readUrlParams() {
			const all = new URLSearchParams( window.location.search );
			const params = new URLSearchParams();
			const prefix = 'gm_' + this.urlNamespace + '_';
			const hasOwn = Array.from( all.keys() ).some( ( key ) => key.startsWith( prefix ) );
			all.forEach( ( value, key ) => {
				if ( hasOwn ) {
					if ( key.startsWith( prefix ) && key !== prefix + 'state' ) params.append( 'gm_' + key.slice( prefix.length ), value );
				} else if ( key.startsWith( 'gm_' ) && ! namespacedParam.test( key ) ) {
					params.append( key, value );
				}
			} );
			return { params, hasOwn };
		}

		hydrateFromUrl( reset = true ) {
			if ( this.isPreviewMode() ) return false;
			const { params, hasOwn } = this.readUrlParams();
			const hasAny = hasOwn || Array.from( params.keys() ).length > 0;
			if ( reset || hasAny ) this.state = defaultState();
			const reserved = new Set( [ 'q', 'paged', 'sort', 'min_price', 'max_price', 'rating', 'sale', 'stock', 'featured', 'from', 'to' ].map( ( key ) => 'gm_' + key ) );
			this.state.search = ( params.get( 'gm_q' ) || '' ).trim();
			this.state.page = Math.max( 1, parseInt( params.get( 'gm_paged' ), 10 ) || 1 );
			this.state.orderby = params.get( 'gm_sort' ) || '';
			[ 'min_price', 'max_price', 'rating' ].forEach( ( key ) => {
				const value = parseFloat( params.get( 'gm_' + key ) );
				if ( Number.isFinite( value ) ) this.state[ key === 'rating' ? 'min_rating' : key ] = key === 'rating' ? Math.max( 0, Math.floor( value ) ) : value;
			} );
			[ [ 'sale', 'on_sale' ], [ 'stock', 'in_stock' ], [ 'featured', 'featured' ] ].forEach( ( [ key, stateKey ] ) => { this.state[ stateKey ] = [ '1', 'true' ].includes( params.get( 'gm_' + key ) ); } );
			this.state.date_from = params.get( 'gm_from' ) || '';
			this.state.date_to = params.get( 'gm_to' ) || '';
			params.forEach( ( value, key ) => {
				if ( reserved.has( key ) || value === '' ) return;
				if ( key.startsWith( 'gm_meta_min_' ) || key.startsWith( 'gm_meta_max_' ) ) {
					const isMin = key.startsWith( 'gm_meta_min_' );
					const metaKey = key.slice( 'gm_meta_min_'.length );
					const number = parseFloat( value );
					if ( metaKey && Number.isFinite( number ) ) {
						this.state.meta_ranges[ metaKey ] ||= { min: '', max: '' };
						this.state.meta_ranges[ metaKey ][ isMin ? 'min' : 'max' ] = number;
					}
				} else if ( key.startsWith( 'gm_meta_' ) ) {
					const metaKey = key.slice( 'gm_meta_'.length ).replace( /\[\]$/, '' );
					if ( ! metaKey ) return;
					const checkbox = this.getMetaControls( metaKey ).some( ( input ) => input.type === 'checkbox' );
					this.state.meta[ metaKey ] = key.endsWith( '[]' ) ? params.getAll( key ).filter( ( item ) => item !== '' ) : checkbox ? [ value ] : value;
				} else {
					const terms = value.split( ',' ).map( ( id ) => parseInt( id, 10 ) ).filter( ( id ) => id > 0 );
					if ( terms.length ) this.state.facets[ key.slice( 3 ) ] = terms;
				}
			} );
			this.syncFilterControls();
			return hasAny;
		}

		restoreFromUrl() {
			this.cancelPendingFilters();
			const previous = stateSignature( this.state );
			this.restoringUrl = true;
			try {
				this.hydrateFromUrl();
				const restored = stateSignature( this.state );
				// A range debounce can leave the URL/state ahead of the last request.
				if ( restored !== previous || restored !== this.requestedStateSignature ) this.fetchResults( false );
			} finally {
				this.restoringUrl = false;
			}
		}

		initSlider() {
			if ( this.sliderCleanup ) {
				this.sliderCleanup();
				this.sliderCleanup = null;
			}

			const handlers = [];
			const delayed = new Set();
			const on = ( target, type, callback, options ) => {
				target.addEventListener( type, callback, options );
				handlers.push( () => target.removeEventListener( type, callback, options ) );
			};
			const defer = ( callback, milliseconds ) => {
				const timer = setTimeout( () => { delayed.delete( timer ); callback(); }, milliseconds );
				delayed.add( timer );
				return timer;
			};

			const isSlider = this.container.classList.contains( 'gm-layout-slider' ) || this.container.getAttribute( 'data-layout' ) === 'slider';
			if ( ! isSlider ) {
				return;
			}

			const track = this.container.querySelector( '.gm-slider-track' );
			if ( ! track ) {
				return;
			}

			const slides = Array.from( track.querySelectorAll( '.gm-slider-slide' ) );
			if ( ! slides.length ) {
				return;
			}

			let cfg = {
				arrows: true,
				dots: true,
				autoplay: false,
				autoplay_speed: 3000,
				pause_on_hover: true,
				infinite: true,
			};

			try {
				const rawCfg = this.container.getAttribute( 'data-slider-config' );
				if ( rawCfg ) {
					cfg = Object.assign( cfg, JSON.parse( rawCfg ) );
				}
			} catch ( e ) {}

			const prevBtn = this.container.querySelector( '.gm-slider-prev' );
			const nextBtn = this.container.querySelector( '.gm-slider-next' );
			const dotsWrap = this.container.querySelector( '.gm-slider-dots' );
			const playPauseBtn = this.container.querySelector( '.gm-slider-playpause' );

			const getLeftMostIndex = () => {
				let bestIdx = 0;
				let minDiff = Infinity;
				const currentScroll = track.scrollLeft;
				slides.forEach( ( slide, idx ) => {
					const slideOffset = slide.offsetLeft - track.offsetLeft;
					const diff = Math.abs( slideOffset - currentScroll );
					if ( diff < minDiff ) {
						minDiff = diff;
						bestIdx = idx;
					}
				} );
				return bestIdx;
			};

			const updateDots = () => {
				if ( ! dotsWrap ) return;
				const cur = getLeftMostIndex();
				const dots = dotsWrap.querySelectorAll( '.gm-slider-dot' );
				dots.forEach( ( dot, idx ) => {
					const isActive = idx === cur;
					dot.classList.toggle( 'is-active', isActive );
					dot.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
					dot.setAttribute( 'tabindex', isActive ? '0' : '-1' );
				} );
			};

			const hideNonVisibleCards = () => {
				const trackRect = track.getBoundingClientRect();
				const trackLeft = trackRect.left;
				const trackRight = trackRect.right;
				const tolerance = 4;

				slides.forEach( ( slide ) => {
					const slideRect = slide.getBoundingClientRect();
					const isVisible = ( slideRect.right > trackLeft + tolerance ) && ( slideRect.left < trackRight - tolerance );

					if ( isVisible ) {
						slide.removeAttribute( 'aria-hidden' );
						const interactives = slide.querySelectorAll( 'a, button, input, select, textarea, [data-gm-orig-tabindex]' );
						interactives.forEach( ( el ) => {
							if ( el.hasAttribute( 'data-gm-orig-tabindex' ) ) {
								const orig = el.getAttribute( 'data-gm-orig-tabindex' );
								if ( orig === 'none' ) {
									el.removeAttribute( 'tabindex' );
								} else {
									el.setAttribute( 'tabindex', orig );
								}
								el.removeAttribute( 'data-gm-orig-tabindex' );
							} else if ( el.getAttribute( 'tabindex' ) === '-1' ) {
								el.removeAttribute( 'tabindex' );
							}
						} );
					} else {
						slide.setAttribute( 'aria-hidden', 'true' );
						const interactives = slide.querySelectorAll( 'a, button, input, select, textarea, [tabindex]' );
						interactives.forEach( ( el ) => {
							if ( ! el.hasAttribute( 'data-gm-orig-tabindex' ) ) {
								el.setAttribute( 'data-gm-orig-tabindex', el.getAttribute( 'tabindex' ) || 'none' );
							}
							el.setAttribute( 'tabindex', '-1' );
						} );
					}
				} );

				updateDots();

				if ( ! cfg.infinite ) {
					if ( prevBtn ) {
						const isStart = track.scrollLeft <= 4;
						prevBtn.disabled = isStart;
						prevBtn.setAttribute( 'aria-disabled', isStart ? 'true' : 'false' );
					}
					if ( nextBtn ) {
						const isEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
						nextBtn.disabled = isEnd;
						nextBtn.setAttribute( 'aria-disabled', isEnd ? 'true' : 'false' );
					}
				}
			};

			const goToSlide = ( index, smooth = true ) => {
				if ( index < 0 ) {
					index = cfg.infinite ? slides.length - 1 : 0;
				} else if ( index >= slides.length ) {
					index = cfg.infinite ? 0 : slides.length - 1;
				}

				const targetSlide = slides[ index ];
				if ( ! targetSlide ) return;

				slides.forEach( ( s ) => s.removeAttribute( 'aria-hidden' ) );

				const targetLeft = targetSlide.offsetLeft - track.offsetLeft;
				track.scrollTo( {
					left: targetLeft,
					behavior: smooth ? 'smooth' : 'auto',
				} );

				defer( hideNonVisibleCards, smooth ? 350 : 50 );
			};

			const nextSlide = () => {
				const cur = getLeftMostIndex();
				if ( cur < slides.length - 1 ) {
					goToSlide( cur + 1 );
				} else if ( cfg.infinite ) {
					goToSlide( 0 );
				}
			};

			const prevSlide = () => {
				const cur = getLeftMostIndex();
				if ( cur > 0 ) {
					goToSlide( cur - 1 );
				} else if ( cfg.infinite ) {
					goToSlide( slides.length - 1 );
				}
			};

			const onPrevClick = () => {
				prevSlide();
				pauseAutoplay();
			};

			const onNextClick = () => {
				nextSlide();
				pauseAutoplay();
			};

			if ( prevBtn ) on( prevBtn, 'click', onPrevClick );
			if ( nextBtn ) on( nextBtn, 'click', onNextClick );

			// Build dots
			if ( dotsWrap && cfg.dots ) {
				dotsWrap.innerHTML = '';
				slides.forEach( ( _, idx ) => {
					const dot = document.createElement( 'button' );
					dot.className = 'gm-slider-dot' + ( idx === 0 ? ' is-active' : '' );
					dot.type = 'button';
					dot.setAttribute( 'role', 'tab' );
					dot.setAttribute( 'aria-label', `Go to slide ${idx + 1}` );
					dot.setAttribute( 'aria-selected', idx === 0 ? 'true' : 'false' );
					dot.setAttribute( 'tabindex', idx === 0 ? '0' : '-1' );
					on( dot, 'click', () => {
						goToSlide( idx );
						pauseAutoplay();
					} );
					dotsWrap.appendChild( dot );
				} );
			}

			// Track keyboard navigation
			const onKeyDown = ( e ) => {
				if ( e.key === 'ArrowRight' || e.key === 'Right' ) {
					e.preventDefault();
					nextSlide();
				} else if ( e.key === 'ArrowLeft' || e.key === 'Left' ) {
					e.preventDefault();
					prevSlide();
				} else if ( e.key === 'Home' ) {
					e.preventDefault();
					goToSlide( 0 );
				} else if ( e.key === 'End' ) {
					e.preventDefault();
					goToSlide( slides.length - 1 );
				}
			};
			on( track, 'keydown', onKeyDown );

			let scrollTimeout = null;
			const onScroll = () => {
				if ( scrollTimeout ) clearTimeout( scrollTimeout );
				scrollTimeout = setTimeout( hideNonVisibleCards, 100 );
			};
			on( track, 'scroll', onScroll, { passive: true } );

			// Dragging / Finger Tap Scrolling & Swiping Gestures
			let isPointerDown = false;
			let isDragging = false;
			let startX = 0;
			let startScrollLeft = 0;
			let startTime = 0;
			let preventClick = false;

			const onPointerDown = ( e ) => {
				// Only accept primary mouse click (0) or touch/pen inputs
				if ( e.button !== undefined && e.button !== 0 ) return;

				isPointerDown = true;
				isDragging = false;
				preventClick = false;
				startX = e.pageX;
				startScrollLeft = track.scrollLeft;
				startTime = Date.now();

				pauseAutoplay();
			};

			const onPointerMove = ( e ) => {
				if ( ! isPointerDown ) return;

				const currentX = e.pageX;
				const walk = currentX - startX;

				if ( ! isDragging && Math.abs( walk ) > 6 ) {
					isDragging = true;
					preventClick = true;
					track.classList.add( 'is-dragging' );
					slides.forEach( ( s ) => s.removeAttribute( 'aria-hidden' ) );
				}

				if ( isDragging ) {
					track.scrollLeft = startScrollLeft - walk;
				}
			};

			const onPointerUp = ( e ) => {
				if ( ! isPointerDown ) return;
				isPointerDown = false;

				if ( isDragging ) {
					track.classList.remove( 'is-dragging' );
					const totalWalk = e.pageX - startX;
					const elapsed = Date.now() - startTime;
					const velocity = Math.abs( totalWalk ) / ( elapsed || 1 );

					// Swiped with drag distance > 40px or flick velocity > 0.35 px/ms
					if ( totalWalk < -40 || ( velocity > 0.35 && totalWalk < -15 ) ) {
						nextSlide();
					} else if ( totalWalk > 40 || ( velocity > 0.35 && totalWalk > 15 ) ) {
						prevSlide();
					} else {
						// Snap back to closest slide
						goToSlide( getLeftMostIndex() );
					}

					defer( () => {
						preventClick = false;
						isDragging = false;
					}, 60 );
				} else {
					resumeAutoplay();
				}
			};

			const onPointerCancel = () => {
				if ( ! isPointerDown ) return;
				isPointerDown = false;
				if ( isDragging ) {
					track.classList.remove( 'is-dragging' );
					goToSlide( getLeftMostIndex() );
					defer( () => {
						preventClick = false;
						isDragging = false;
					}, 60 );
				}
			};

			const onClickCapture = ( e ) => {
				if ( preventClick ) {
					e.preventDefault();
					e.stopPropagation();
					e.stopImmediatePropagation();
					return false;
				}
			};

			on( track, 'pointerdown', onPointerDown );
			on( window, 'pointermove', onPointerMove );
			on( window, 'pointerup', onPointerUp );
			on( window, 'pointercancel', onPointerCancel );
			on( track, 'click', onClickCapture, true );

			// Autoplay logic
			let isPlaying = !! cfg.autoplay && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			let autoplayInterval = null;

			const startAutoplay = () => {
				if ( ! isPlaying || autoplayInterval || this.container.getClientRects().length === 0 ) return;
				autoplayInterval = setInterval( () => {
					if ( this.container.getClientRects().length === 0 ) { stopAutoplay(); return; }
					nextSlide();
				}, Math.max( 1500, cfg.autoplay_speed || 3000 ) );
			};

			const stopAutoplay = () => {
				if ( autoplayInterval ) {
					clearInterval( autoplayInterval );
					autoplayInterval = null;
				}
			};

			const pauseAutoplay = () => {
				stopAutoplay();
			};

			const resumeAutoplay = () => {
				if ( isPlaying ) startAutoplay();
			};

			const onMouseEnter = () => pauseAutoplay();
			const onMouseLeave = () => resumeAutoplay();
			const onFocusIn = () => pauseAutoplay();
			const onFocusOut = () => resumeAutoplay();

			if ( cfg.autoplay ) {
				if ( cfg.pause_on_hover ) {
					on( this.container, 'mouseenter', onMouseEnter );
					on( this.container, 'mouseleave', onMouseLeave );
				}
				on( this.container, 'focusin', onFocusIn );
				on( this.container, 'focusout', onFocusOut );

				if ( playPauseBtn ) {
					on( playPauseBtn, 'click', () => {
						isPlaying = ! isPlaying;
						if ( isPlaying ) {
							playPauseBtn.setAttribute( 'aria-label', 'Pause carousel autoplay' );
							const icon = playPauseBtn.querySelector( '.dashicons' );
							if ( icon ) icon.className = 'dashicons dashicons-controls-pause';
							const sr = playPauseBtn.querySelector( '.screen-reader-text' );
							if ( sr ) sr.textContent = 'Pause autoplay';
							startAutoplay();
						} else {
							playPauseBtn.setAttribute( 'aria-label', 'Start carousel autoplay' );
							const icon = playPauseBtn.querySelector( '.dashicons' );
							if ( icon ) icon.className = 'dashicons dashicons-controls-play';
							const sr = playPauseBtn.querySelector( '.screen-reader-text' );
							if ( sr ) sr.textContent = 'Start autoplay';
							stopAutoplay();
						}
					} );
				}

				startAutoplay();
			}

			this.sliderPause = stopAutoplay;
			this.sliderRefresh = () => {
				hideNonVisibleCards();
				if ( ! this.container.contains( document.activeElement ) && ! ( cfg.pause_on_hover && this.container.matches( ':hover' ) ) ) startAutoplay();
			};
			this.sliderCleanup = () => {
				stopAutoplay();
				clearTimeout( scrollTimeout );
				delayed.forEach( ( timer ) => clearTimeout( timer ) );
				delayed.clear();
				handlers.forEach( ( cleanup ) => cleanup() );
				this.sliderRefresh = null;
				this.sliderPause = null;
			};

			// Initial visibility calculation
			hideNonVisibleCards();
		}

		initVerticalReels() {
			if ( this.reelsCleanup ) {
				this.reelsCleanup();
				this.reelsCleanup = null;
			}

			const isReels = this.container.classList.contains( 'gm-layout-reels' ) || this.container.getAttribute( 'data-layout' ) === 'reels';
			if ( ! isReels ) {
				return;
			}

			const track = this.container.querySelector( '.gm-reels-track' ) || this.container.querySelector( '.gm-grid-items' );
			if ( ! track ) return;

			const prevBtn = this.container.querySelector( '.gm-reels-prev' );
			const nextBtn = this.container.querySelector( '.gm-reels-next' );
			const getSlides = () => Array.from( track.querySelectorAll( '.gm-grid-item' ) );

			const getCurrentIndex = () => {
				const slides = getSlides();
				if ( ! slides.length ) return 0;
				const trackScrollTop = track.scrollTop;
				let closestIdx = 0;
				let minDiff = Infinity;
				slides.forEach( ( slide, idx ) => {
					const diff = Math.abs( ( slide.offsetTop - track.offsetTop ) - trackScrollTop );
					if ( diff < minDiff ) {
						minDiff = diff;
						closestIdx = idx;
					}
				} );
				return closestIdx;
			};

			const scrollToSlide = ( index, smooth = true ) => {
				const slides = getSlides();
				if ( index < 0 || index >= slides.length ) return;
				const target = slides[ index ];
				if ( ! target ) return;
				const top = target.offsetTop - track.offsetTop;
				track.scrollTo( {
					top,
					behavior: smooth ? 'smooth' : 'auto',
				} );
			};

			const nextReel = () => {
				const cur = getCurrentIndex();
				const slides = getSlides();
				if ( cur < slides.length - 1 ) {
					scrollToSlide( cur + 1 );
				}
			};

			const prevReel = () => {
				const cur = getCurrentIndex();
				if ( cur > 0 ) {
					scrollToSlide( cur - 1 );
				}
			};

			if ( prevBtn ) prevBtn.addEventListener( 'click', prevReel );
			if ( nextBtn ) nextBtn.addEventListener( 'click', nextReel );

			// Restart feed handler for "All Caught Up" end slide
			const onRestartClick = ( e ) => {
				const btn = e.target.closest( '.gm-reels-restart-btn' );
				if ( ! btn ) return;
				e.preventDefault();
				scrollToSlide( 0 );
			};
			track.addEventListener( 'click', onRestartClick );

			// Update reels navigation buttons disabled states
			const updateNavState = () => {
				const slides = getSlides();
				const cur = getCurrentIndex();

				if ( prevBtn ) {
					const isStart = cur <= 0;
					prevBtn.disabled = isStart;
					prevBtn.setAttribute( 'aria-disabled', isStart ? 'true' : 'false' );
				}
				if ( nextBtn ) {
					const isEnd = cur >= slides.length - 1;
					nextBtn.disabled = isEnd;
					nextBtn.setAttribute( 'aria-disabled', isEnd ? 'true' : 'false' );
				}
			};

			// Keyboard navigation (ArrowUp / ArrowDown / PageUp / PageDown)
			const onKeyDown = ( e ) => {
				if ( e.key === 'ArrowDown' || e.key === 'PageDown' ) {
					e.preventDefault();
					nextReel();
				} else if ( e.key === 'ArrowUp' || e.key === 'PageUp' ) {
					e.preventDefault();
					prevReel();
				}
			};
			track.addEventListener( 'keydown', onKeyDown );

			// Single-active video coordinator for vertical reels
			const syncActiveVideos = () => {
				if ( this.container.getClientRects().length === 0 ) {
					this.container.querySelectorAll( 'video' ).forEach( ( video ) => video.pause() );
					return;
				}
				const slides = getSlides();
				const activeIdx = getCurrentIndex();

				slides.forEach( ( slide, idx ) => {
					const isActive = ( idx === activeIdx );
					slide.classList.toggle( 'is-active-reel', isActive );

					const vidWrap = slide.querySelector( '.gm-card-video-wrap' );
					if ( ! vidWrap ) return;
					const vid = vidWrap.querySelector( 'video' );

					if ( isActive ) {
						if ( vid ) {
							if ( ! vid.getAttribute( 'src' ) ) {
								vid.src = vid.getAttribute( 'data-src' ) || vidWrap.getAttribute( 'data-video-url' );
								vid.load();
							}
							if ( window.__gmReelsUnmuted ) {
								vid.muted = false;
							} else {
								vid.muted = true;
							}
							const soundBtn = vidWrap.querySelector( '.gm-video-sound-toggle' );
							if ( soundBtn ) {
								const isUnmuted = ! vid.muted;
								soundBtn.setAttribute( 'aria-pressed', isUnmuted ? 'true' : 'false' );
								soundBtn.classList.toggle( 'is-unmuted', isUnmuted );
							}
							const p = vid.play();
							if ( p && p.catch ) p.catch( () => {} );
							vidWrap.classList.add( 'is-playing' );
						}
					} else {
						if ( vid ) {
							try { vid.pause(); } catch ( e ) {}
							vidWrap.classList.remove( 'is-playing' );
						}
					}
				} );

				updateNavState();
			};

			// IntersectionObserver to accurately detect snapped reel
			let reelObserver = null;
			if ( 'IntersectionObserver' in window ) {
				reelObserver = new IntersectionObserver( ( entries ) => {
					entries.forEach( ( entry ) => {
						if ( entry.isIntersecting && entry.intersectionRatio >= 0.55 ) {
							syncActiveVideos();
						}
					} );
				}, {
					root: track,
					threshold: [ 0.55 ],
				} );

				getSlides().forEach( ( slide ) => reelObserver.observe( slide ) );
			}

			// Scroll listener for nav buttons & infinite auto-paging
			let scrollDebounce = null;
			const onScroll = () => {
				if ( scrollDebounce ) clearTimeout( scrollDebounce );
				scrollDebounce = setTimeout( () => {
					updateNavState();

					// Infinite auto-paging within vertical track
					const isNearBottom = ( track.scrollTop + track.clientHeight ) >= ( track.scrollHeight - track.clientHeight * 1.5 );
					if ( isNearBottom && ! this.isLoading ) {
						const infiniteEl = this.container.querySelector( '.gm-pagination-infinite, .gm-load-more-btn, .gm-btn-load-more' );
						if ( infiniteEl ) {
							const nextPage = parseInt( infiniteEl.getAttribute( 'data-page' ), 10 ) || ( this.state.page + 1 );
							const maxPages = parseInt( infiniteEl.getAttribute( 'data-max-pages' ), 10 ) || 0;
							if ( ! maxPages || nextPage <= maxPages ) {
								this.state.page = nextPage;
								this.fetchResults( true );
							}
						}
					}
				}, 40 );
			};

			track.addEventListener( 'scroll', onScroll, { passive: true } );

			// Initial sync on ready
			const initialSync = setTimeout( () => {
				syncActiveVideos();
				if ( prevBtn ) {
					prevBtn.disabled = true;
					prevBtn.setAttribute( 'aria-disabled', 'true' );
				}
			}, 100 );

			this.reelsRefresh = () => { updateNavState(); syncActiveVideos(); };
			this.reelsCleanup = () => {
				clearTimeout( scrollDebounce );
				clearTimeout( initialSync );
				this.reelsRefresh = null;
				if ( prevBtn ) prevBtn.removeEventListener( 'click', prevReel );
				if ( nextBtn ) nextBtn.removeEventListener( 'click', nextReel );
				track.removeEventListener( 'click', onRestartClick );
				track.removeEventListener( 'keydown', onKeyDown );
				track.removeEventListener( 'scroll', onScroll );
				if ( reelObserver ) reelObserver.disconnect();
			};
		}

		initMasonry() {
			const isMasonry = this.container.classList.contains( 'gm-layout-masonry' ) || this.container.getAttribute( 'data-layout' ) === 'masonry';
			if ( ! isMasonry || ! this.itemsContainer ) return;

			this.layoutMasonry();

			if ( ! this.masonryResizeObserver && typeof ResizeObserver !== 'undefined' ) {
				this.masonryResizeObserver = new ResizeObserver( () => this.layoutMasonry() );
				this.masonryResizeObserver.observe( this.itemsContainer );
			}
			this.watchMasonryImages();
		}

		layoutMasonry() {
			if ( this.destroyed ) return;
			const isMasonry = this.container.classList.contains( 'gm-layout-masonry' ) || this.container.getAttribute( 'data-layout' ) === 'masonry';
			if ( ! isMasonry || ! this.itemsContainer ) return;

			const computed = window.getComputedStyle( this.container );
			const rowGap = parseInt( computed.getPropertyValue( '--gm-row-gap' ), 10 ) || 24;

			const items = Array.from( this.itemsContainer.querySelectorAll( '.gm-grid-item' ) );
			items.forEach( ( item ) => {
				item.style.marginBottom = rowGap + 'px';
				item.style.gridRowEnd = 'auto';
			} );

			if ( this.masonryFrame ) window.cancelAnimationFrame( this.masonryFrame );
			this.masonryFrame = window.requestAnimationFrame( () => {
				this.masonryFrame = null;
				if ( this.destroyed ) return;
				items.forEach( ( item ) => {
					const card = item.querySelector( '.gm-card' ) || item;
					const height = Math.ceil( card.getBoundingClientRect().height );
					const span = Math.max( 1, height + rowGap );
					item.style.gridRowEnd = 'span ' + span;
				} );
			} );

			this.watchMasonryImages();
		}
		watchMasonryImages() {
			this.masonryImageCleanups ||= new Map();
			this.masonryImageCleanups.forEach( ( cleanup, image ) => {
				if ( ! this.itemsContainer.contains( image ) ) { cleanup(); this.masonryImageCleanups.delete( image ); }
			} );
			this.itemsContainer.querySelectorAll( 'img' ).forEach( ( image ) => {
				if ( image.complete || this.masonryImageCleanups.has( image ) ) return;
				const onLoad = () => { this.masonryImageCleanups.delete( image ); this.layoutMasonry(); };
				image.addEventListener( 'load', onLoad, { once: true } );
				this.masonryImageCleanups.set( image, () => image.removeEventListener( 'load', onLoad ) );
			} );
		}

	}

	// Host callers may initialize a placement without touching its siblings.
	function initAllGrids( root = document ) {
		root = root && typeof root.querySelectorAll === 'function' ? root : document;
		activeGrids.forEach( ( instance, element ) => { if ( ! element.isConnected ) instance.destroy(); } );
		const elements = [ ...( root.matches?.( '.gm-v2-grid' ) ? [ root ] : [] ), ...root.querySelectorAll( '.gm-v2-grid' ) ];
		elements.forEach( ( element ) => {
			let instance = activeGrids.get( element );
			if ( instance && ( instance.itemsContainer !== element.querySelector( '.gm-grid-items' ) || instance.filtersWrap !== element.querySelector( '.gm-filters-wrap' ) ) ) {
				instance.destroy();
				instance = null;
			}
			if ( ! instance ) activeGrids.set( element, new GridInstance( element ) );
			else instance.refresh();
			if ( ! instance ) document.dispatchEvent( new CustomEvent( 'gridmaster:mounted', { detail: { gridId: parseInt( element.getAttribute( 'data-grid-id' ), 10 ), container: element } } ) );
		} );
	}

	window.gridmasterInitAllSliders = initAllGrids;
	window.gridmasterInitAllReels = initAllGrids;
	window.gridmasterInit = initAllGrids;
	window.gridmasterDestroy = ( root = document ) => {
		activeGrids.forEach( ( instance, element ) => {
			if ( element === root || root.contains?.( element ) ) instance.destroy();
		} );
	};

	// Delegated Copy Link handler for social share
	document.addEventListener( 'click', ( e ) => {
		const btn = e.target.closest( '[data-gm-copy="true"]' );
		if ( ! btn ) return;
		e.preventDefault();

		const url = btn.getAttribute( 'data-url' ) || window.location.href;
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( url ).then( () => {
				const originalTitle = btn.getAttribute( 'title' ) || '';
				btn.setAttribute( 'title', 'Copied to clipboard!' );
				btn.classList.add( 'gm-copied' );
				setTimeout( () => {
					btn.setAttribute( 'title', originalTitle );
					btn.classList.remove( 'gm-copied' );
				}, 2000 );
			} );
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAllGrids );
	} else {
		initAllGrids();
	}
} )();
