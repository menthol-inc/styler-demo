<?php
/**
 * Plugin Name: Styler Live Preview
 * Opens the homepage with its header and footer around it, a heading selected and its Text settings showing in the Styler tab.
 * Only exists on the demo site.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_register_script( 'styler-demo', false, array( 'wp-data', 'wp-dom-ready', 'wp-preferences', 'wp-notices' ), '1', true );
		wp_enqueue_script( 'styler-demo' );
		wp_add_inline_script( 'styler-demo', 'var stylerDemoTheme = ' . wp_json_encode( get_stylesheet() ) . ';' );
		wp_add_inline_script( 'styler-demo', <<<'JS'
wp.domReady( function () {
	var data = wp.data, store = data.select( 'core/block-editor' ), isHome = /[?&]post=100(&|$)/.test( location.search ), modes = {};
	modes[ stylerDemoTheme ] = { page: isHome ? 'template-locked' : 'post-only' }; // On the homepage, the header and footer show around the content.
	data.dispatch( 'core/preferences' ).set( 'core', 'renderingModes', modes );
	data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false );
	data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'fullscreenMode', true );
	if ( ! isHome ) {
		return;
	}
	data.dispatch( 'core/notices' ).createInfoNotice(
		'This is a live demo, so change anything you like. Click a block to restyle it in the Styler tab, or press Add a section at the top.',
		{ id: 'styler-demo', isDismissible: true }
	);
	function byText( selector, text ) {
		return Array.from( document.querySelectorAll( selector ) ).find( function ( el ) {
			return 0 === el.textContent.trim().indexOf( text );
		} );
	}
	// Selects the heading, opens the Styler tab and its Text section, and closes the one-time hint that covers the settings.
	// It checks the result each time, because WordPress returns to the Block tab while the header and footer load.
	var waited = 0, tries = 0, steady = 0;
	var timer = setInterval( function () {
		var heading = store.getBlocksByName( 'core/heading' )[ 0 ], selected = store.getSelectedBlockClientId();
		if ( ! heading ) {
			if ( ++waited > 300 ) {
				clearInterval( timer );
			}
			return;
		}
		if ( steady > 5 || ++tries > 40 || ( selected && selected !== heading ) ) {
			clearInterval( timer ); // Done, or the visitor has clicked something else.
			return;
		}
		var next = byText( '[role="tab"][aria-selected="false"]', 'Styler' ) ||
			byText( '.components-panel__body-toggle[aria-expanded="false"]', 'Text' ) ||
			byText( 'button', 'Got it' );
		if ( ! selected ) {
			data.dispatch( 'core/block-editor' ).selectBlock( heading, null );
		} else if ( next ) {
			next.click();
		}
		steady = selected && ! next ? steady + 1 : 0;
	}, 200 );

	// Workaround for Styler 1.2.0: a new section lands inside the selected block's column, and nowhere when nothing is selected
	// while the header and footer show. So "Add a section" first selects the whole section around the selection, or the last one.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( 'button' );
		if ( ! button || 0 !== button.textContent.trim().indexOf( 'Add a section' ) ) {
			return;
		}
		var sections = store.getBlockOrder( store.getBlocksByName( 'core/post-content' )[ 0 ] );
		var selected = store.getSelectedBlockClientId();
		var around = selected ? store.getBlockParents( selected ).concat( selected ) : [];
		var section = sections.find( function ( id ) {
			return -1 !== around.indexOf( id );
		} ) || sections[ sections.length - 1 ];
		if ( section ) {
			data.dispatch( 'core/block-editor' ).selectBlock( section, null );
		}
	}, true );
} );
JS
		);
	}
);
