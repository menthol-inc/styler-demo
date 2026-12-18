<?php
/**
 * Live Preview content. Runs once, when the demo site is created.
 * Pages come from the installed plugin's own library, so the demo always matches the released version.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

use Neurogenesis\Core\Blocks\PageTemplates;
use Neurogenesis\Core\Blocks\PatternCatalog;

// Styler only writes a page's public CSS when the current user can edit it.
wp_set_current_user( 1 );

update_option( 'blogname', 'Northline' );
update_option( 'blogdescription', 'One desk for every release' );
wp_delete_post( 1, true );
wp_delete_post( 2, true );

// Posts for the Blog page, with pictures from the library.
$media = WP_PLUGIN_DIR . '/neurogenesis-styler/assets/library/media/';
$posts = array(
	array( 'What the trace line keeps', 'content-left-media-right/trace-line2x-1024x683.webp', 'Every release names the change, the check it passed and the person who signed it off.', 'Months later, nobody remembers why a Tuesday release went out on a Wednesday. The trace line does. It keeps the change, the check that passed and the name of the person who signed off, in that order.' ),
	array( 'An hour that nobody notices', 'cta-copy-shot/release-hour2x-1024x576.webp', 'A good release hour is a quiet one. Here is how we plan ours.', 'We pick the hour before we pick the change. Two people are at the desk, the check path is already green, and the contract has been read by somebody who did not write it.' ),
	array( 'Why we ship on Fridays', 'hero-split-dual-action/friday-week2x-1024x819.webp', 'Friday is only a risky day when the week before it was.', 'We used to keep Fridays empty. Then we looked at what went wrong on other days, and most of it came from changes that had waited too long. Now Friday is a day like any other.' ),
);
foreach ( $posts as $i => $post ) {
	list( $title, $file, $excerpt, $text ) = $post;
	$date = gmdate( 'Y-m-d 09:00:00', time() - ( count( $posts ) - $i ) * 6 * DAY_IN_SECONDS );
	$id   = wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $title,
				'post_excerpt'  => $excerpt,
				'post_date'     => $date,
				'post_date_gmt' => $date,
				'post_content'  => '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->',
			)
		)
	);
	if ( is_file( $media . $file ) ) {
		$copy = wp_upload_bits( basename( $file ), null, file_get_contents( $media . $file ) );
		if ( empty( $copy['error'] ) ) {
			$image = wp_insert_attachment( array( 'post_title' => $title, 'post_mime_type' => $copy['type'], 'post_status' => 'inherit' ), $copy['file'], $id );
			wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $copy['file'] ) );
			set_post_thumbnail( $id, $image );
		}
	}
}

// Pages. The homepage always gets ID 100, because the blueprint opens that ID in the editor.
$library = array_column( PatternCatalog::get_pages_for_editor(), null, 'pageType' );
$pages   = array(
	'home'    => 'Home',
	'about'   => 'About',
	'blog'    => 'Blog',
	'contact' => 'Contact',
);
$links   = '';
foreach ( $pages as $type => $title ) {
	$layout  = $library[ $type ] ?? array();
	$content = $layout['content'] ?? '<!-- wp:heading --><h2 class="wp-block-heading">' . $title . '</h2><!-- /wp:heading -->';
	$id      = wp_insert_post(
		wp_slash(
			array(
				'import_id'    => 'home' === $type ? 100 : 0,
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $type,
				'post_content' => $content,
			)
		)
	);
	if ( ! empty( $layout['template'] ) && ! is_wp_error( PageTemplates::ensure( $layout['template'] ) ) ) {
		update_post_meta( $id, '_wp_page_template', $layout['template'] );
	}
	if ( 'home' !== $type ) {
		$links .= '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $title, 'type' => 'page', 'id' => $id, 'url' => get_permalink( $id ), 'kind' => 'post-type' ) ) . ' /-->';
	}
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', 100 );

// The header and footer, from the library: Logo and Actions, Centered Nav.
// Their menus are named here, so the sample menus that Styler 1.2.0 publishes can't replace them.
$menu = static function ( $title, $links ) {
	return wp_insert_post( wp_slash( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $links ) ) );
};
$legal = '';
foreach ( array( 'Privacy Policy', 'Terms of Service' ) as $label ) {
	$legal .= '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'url' => '#', 'kind' => 'custom' ) ) . ' /-->';
}
$main  = $menu( 'Main menu', $links );
$legal = $menu( 'Legal', $legal );

// Gives each Navigation block its menu, in order.
$name_menus = static function ( $blocks, &$menus ) use ( &$name_menus ) {
	foreach ( $blocks as &$block ) {
		if ( 'core/navigation' === $block['blockName'] ) {
			unset( $block['attrs']['neuroMenu'] );
			$block['attrs']['ref'] = array_shift( $menus );
			$block['innerBlocks']  = array();
			$block['innerContent'] = array();
		}
		$block['innerBlocks'] = $name_menus( $block['innerBlocks'], $menus );
	}
	return $blocks;
};

$sections = array_column( PatternCatalog::get_patterns_for_editor()['patterns'], 'content', 'name' );
$parts    = array(
	'header' => array( 'neurogenesis/header-logo-actions', array( $main ) ),
	'footer' => array( 'neurogenesis/footer-centered-nav', array( $main, $legal ) ),
);
foreach ( $parts as $area => $part ) {
	list( $name, $menus ) = $part;
	if ( empty( $sections[ $name ] ) ) {
		continue; // The theme's own header or footer shows instead.
	}
	$content = serialize_blocks( $name_menus( parse_blocks( $sections[ $name ] ), $menus ) );
	$content = str_replace( '<a href="#">Northline</a>', '<a href="' . esc_url( home_url( '/' ) ) . '">Northline</a>', $content );
	wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
				'post_title'   => ucfirst( $area ),
				'post_name'    => $area,
				'post_content' => $content,
				'tax_input'    => array(
					'wp_theme'              => array( get_stylesheet() ),
					'wp_template_part_area' => array( $area ),
				),
			)
		)
	);
}
