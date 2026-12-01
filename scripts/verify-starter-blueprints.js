#!/usr/bin/env node
/**
 * Run: node scripts/verify-starter-blueprints.js [path/to/gridmaster-pro]
 * Requires Node, PHP CLI, the sibling Pro checkout and WordPress core block metadata.
 * WP_BLOCKS_DIR can point to another wp-includes/blocks directory.
 * Executes registration code with offline WP stubs, never block edit/render callbacks.
 */
'use strict';

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const { execFileSync } = require( 'node:child_process' );
const free = path.resolve( __dirname, '..' );
const pro = path.resolve( process.argv[ 2 ] || path.join( free, '../gridmaster-pro' ) );
const builder = fs.readFileSync( path.join( free, 'admin/assets/builder.js' ), 'utf8' );
const read = ( root, file ) => fs.readFileSync( path.join( root, file ), 'utf8' );

function serverRegistry( withPro ) {
	return JSON.parse( execFileSync( process.env.PHP_BINARY || 'php', [
		path.join( free, 'tests/starter-blueprints/registries.php' ),
		...( withPro ? [ pro ] : [] ),
	], { encoding: 'utf8' } ) );
}

function editorRegistry( withPro ) {
	const blocks = {};
	const ready = [];
	const wp = {
		blocks: {
			registerBlockType: ( name, settings ) => { blocks[ name ] = settings.attributes || {}; },
			getBlockType: ( name ) => blocks[ name ],
		},
		element: {}, blockEditor: {}, components: {},
		i18n: { __: ( text ) => text },
		domReady: ( callback ) => ready.push( callback ),
	};
	const context = vm.createContext( { window: { wp } } );
	vm.runInContext( read( free, 'assets/blocks/editor.js' ), context );
	if ( withPro ) vm.runInContext( read( pro, 'assets/js/pro-blocks-editor.js' ), context );
	ready.forEach( ( callback ) => callback() );
	return blocks;
}

// Evaluate the production definitions without mounting React or letting createBlock
// discard unknown names/attributes. Nested blocks and the Card are checked below.
const start = builder.indexOf( '\t\tconst blueprints = [', builder.indexOf( 'function StarterBlueprintsModal(' ) );
const end = builder.indexOf( '\n\t\treturn el(', start );
assert( start !== -1 && end > start, 'Cannot locate starter blueprint definitions' );
const blueprints = vm.runInNewContext( builder.slice( start, end ) + '\nblueprints;', {
	__: ( text ) => text,
	createBlock: ( name, attributes = {}, innerBlocks = [] ) => ( { name, attributes, innerBlocks } ),
} );
assert( blueprints.length > 0, 'No blueprints found' );
const coursePreset = blueprints.find( item => item.id === 'public-tutor-courses' );
assert(coursePreset && !Object.hasOwn(coursePreset.config.query, 'post_type') && !Object.hasOwn(coursePreset.config.query, 'tutor_difficulty'), 'Course preset preserves the reviewed native type and fixed difficulty');

const registries = [ false, true ].map( ( withPro ) => ( {
	server: serverRegistry( withPro ), editor: editorRegistry( withPro ),
} ) );
// Rendering-only security changes still verify every card registration touchpoint.
const allowed = read( free, 'assets/blocks/editor.js' ).split( 'const defaultAllowedBlocks = [' )[ 1 ].split( '];' )[ 0 ];
const proAllowed = read( pro, 'assets/js/pro-blocks-editor.js' ).split( 'const proBlocks = [' )[ 1 ].split( '];' )[ 0 ];
const catalog = builder.slice( builder.indexOf( 'const defaultCategories' ), builder.indexOf( 'const blockMetaMap' ) );
const metadata = builder.split( 'const blockMetaMap = {' )[ 1 ].split( '\n\t\t};' )[ 0 ];
for ( const name of [ 'gridmaster/featured-image', 'gridmaster/post-meta', 'gridmaster/badge', 'gridmaster-pro/card-video', 'gridmaster-pro/video-lightbox', 'gridmaster-pro/product-price', 'gridmaster-pro/edd-price', 'gridmaster-pro/job-detail', 'gridmaster-pro/tutor-detail', 'gridmaster-pro/tutor-price', 'gridmaster-pro/add-to-cart', 'gridmaster-pro/product-rating', 'gridmaster-pro/stock-status', 'gridmaster-pro/sale-countdown', 'gridmaster-pro/product-meta', 'gridmaster-pro/badge', 'gridmaster-pro/action-bar', 'gridmaster-pro/variation-swatches', 'gridmaster-pro/product-compare', 'gridmaster-pro/request-quote', 'gridmaster-pro/quick-view', 'gridmaster-pro/bookmark-button' ] ) {
	const index = name.startsWith( 'gridmaster-pro/' ) ? 1 : 0;
	assert( registries[ index ].server.blocks[ name ] && registries[ index ].editor[ name ], `${ name }: PHP/editor registration` );
	if ( ! index ) {
		assert.equal( registries[ index ].server.blocks[ name ].fieldId.type, 'string', `${ name }: PHP typed field reference` );
		assert.equal( registries[ index ].editor[ name ].fieldId.type, 'string', `${ name }: editor typed field reference` );
	}
	assert( allowed.includes( `'${ name }'` ), `${ name }: card whitelist` );
	if ( index ) assert( proAllowed.includes( `'${ name }'` ), `${ name }: Pro whitelist` );
	assert( catalog.includes( `name: '${ name }'` ), `${ name }: inserter catalog` );
	assert( metadata.includes( `'${ name }':` ), `${ name }: outline metadata` );
}
for ( const name of [ 'gridmaster-pro/product-price', 'gridmaster-pro/add-to-cart' ] ) assert( registries[0].server.blocks[name] && registries[0].editor[name], `${name}: Free-only registration` );
assert.equal(registries[1].server.blocks['gridmaster-pro/tutor-price'].showRegularPrice.type, 'boolean');
assert.equal(registries[1].editor['gridmaster-pro/tutor-price'].showRegularPrice.default, true);
assert(!registries[0].server.blocks['gridmaster-pro/tutor-price'] && !registries[0].editor['gridmaster-pro/tutor-price']);
assert.equal(registries[1].server.blocks['gridmaster-pro/tutor-detail'].field.type, 'string');
assert.equal(registries[1].editor['gridmaster-pro/tutor-detail'].field.default, 'difficulty');
assert.equal(registries[1].server.blocks['gridmaster-pro/tutor-detail'].linkProfiles.type, 'boolean');
assert.equal(registries[1].editor['gridmaster-pro/tutor-detail'].linkProfiles.default, false);
assert(!registries[0].server.blocks['gridmaster-pro/tutor-detail'] && !registries[0].editor['gridmaster-pro/tutor-detail'], 'Native course details remain a Pro registration');
assert.equal(registries[1].server.blocks['gridmaster-pro/job-detail'].field.type, 'string');
assert.equal(registries[1].editor['gridmaster-pro/job-detail'].field.default, 'company');
assert(!registries[0].server.blocks['gridmaster-pro/job-detail'] && !registries[0].editor['gridmaster-pro/job-detail'], 'Native job details remain a Pro registration');
assert.equal(registries[1].server.blocks['gridmaster-pro/edd-price'].variableFormat.type, 'string');
assert.equal(registries[1].editor['gridmaster-pro/edd-price'].variableFormat.default, 'range');
assert(!registries[0].server.blocks['gridmaster-pro/edd-price'] && !registries[0].editor['gridmaster-pro/edd-price'], 'Native EDD pricing remains a Pro registration');
assert( builder.includes( "addBlock( 'gridmaster/featured-image'" ) && builder.includes( 'gm-quick-video-btn' ), 'Primary image/video quick-add controls' );
console.log( 'PASS rendering-only card changes: six registration touchpoints retained' );
const coreDir = process.env.WP_BLOCKS_DIR || path.resolve( free, '../../../wp-includes/blocks' );
const layoutSource = read( path.dirname( coreDir ), 'block-supports/layout.php' );

function checkAttributes( attributes, schema, location ) {
	for ( const [ key, value ] of Object.entries( attributes ) ) {
		assert( Object.hasOwn( schema, key ), `${ location }: unknown attribute ${ key }` );
		const type = Array.isArray( value ) ? 'array' : typeof value;
		assert( [ schema[ key ].type ].flat().includes( type ), `${ location }.${ key }: invalid type ${ type }` );
		if ( schema[ key ].enum ) assert( schema[ key ].enum.includes( value ), `${ location }.${ key }: invalid value` );
	}
}

let blockCount = 0;
let facetCount = 0;
for ( const bp of blueprints ) {
	const applicableRegistries = bp.requiresPro ? [ registries[ 1 ] ] : registries;
	let needsPro = false;
	function checkBlock( block ) {
		const location = `${ bp.id } / ${ block.name }`;
		if ( block.name.startsWith( 'core/' ) ) {
			const metadata = JSON.parse( read( coreDir, `${ block.name.slice( 5 ) }/block.json` ) );
			assert.equal( metadata.name, block.name, location );
			const schema = { ...metadata.attributes };
			if ( metadata.supports?.layout ) schema.layout = { type: 'object' };
			checkAttributes( block.attributes, schema, location );
			for ( const key of Object.keys( block.attributes.layout || {} ) ) {
				assert( new RegExp( `\\$layout[^\\n]*\\[\\s*'${ key }'\\s*\\]` ).test( layoutSource ), `${ location }: unknown layout property ${ key }` );
			}
		} else {
			for ( const registry of applicableRegistries ) {
				for ( const [ side, blocks ] of Object.entries( { server: registry.server.blocks, editor: registry.editor } ) ) {
					const schema = blocks[ block.name ];
					assert( schema, `${ location }: unregistered ${ side } block` );
					checkAttributes( block.attributes, schema, `${ location } (${ side })` );
				}
			}
			needsPro ||= ! registries[ 0 ].server.blocks[ block.name ] || ! registries[ 0 ].editor[ block.name ];
		}
		blockCount++;
		block.innerBlocks.forEach( checkBlock );
	}
	checkBlock( { name: 'gridmaster/card', attributes: bp.cardAttrs, innerBlocks: bp.getBlocks() } );
	for ( const facet of bp.config.facets ) {
		const location = `${ bp.id } / ${ facet.type }`;
		for ( const registry of applicableRegistries ) {
			const properties = registry.server.facets[ facet.type ];
			assert( properties, `${ location }: unregistered facet` );
			for ( const key of Object.keys( facet ) ) {
				if ( [ 'id', 'type' ].includes( key ) ) continue;
				assert( properties.includes( key ), `${ location }: renderer ignores ${ key }` );
				assert( builder.includes( `facet.${ key }` ), `${ location }: Builder does not read ${ key }` );
			}
		}
		if ( facet.type === 'taxonomy-tabs' ) {
			const controls = builder.slice( builder.indexOf( "label: __( 'Tabs Display Style'" ), builder.indexOf( "label: __( 'Allow Multiple Active Tabs'" ) );
			assert( controls.includes( `value: '${ facet.style }'` ), `${ location }: unsupported tab style` );
		}
		needsPro ||= ! registries[ 0 ].server.facets[ facet.type ];
		facetCount++;
	}
	assert.equal( bp.requiresPro, needsPro, `${ bp.id }: incorrect requiresPro flag` );
	console.log( `PASS ${ bp.id } (${ bp.requiresPro ? 'Free + Pro' : 'Free and Free + Pro' })` );
}
console.log( `Verified ${ blueprints.length } blueprints, ${ blockCount } blocks (including Cards/nested blocks), ${ facetCount } facets against PHP and editor registries.` );
