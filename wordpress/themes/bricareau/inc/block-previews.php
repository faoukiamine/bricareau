<?php
/**
 * Block previews in the editor's block library: hovering a Bricareau block shows a screenshot
 * of it, assets/block-previews/<block>.webp.
 *
 * The screenshots are made by wordpress/bin/block-previews.sh, from real pages: with
 * ?bricareau_block_preview=<block>, a page shows only the first instance of that block
 * (no header, footer or other sections), and `wp bricareau block-preview-urls` lists a page
 * using each block.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Screenshot URL of each block that has one, keyed by short name ("tile-grid").
 *
 * @return array<string, string>
 */
function bricareau_block_previews() {
	static $previews = null;
	if ( null !== $previews ) {
		return $previews;
	}
	$previews = array();
	foreach ( glob( BRICAREAU_DIR . '/assets/block-previews/*.webp' ) as $file ) {
		$name              = basename( $file, '.webp' );
		$previews[ $name ] = BRICAREAU_URI . '/assets/block-previews/' . $name . '.webp?ver=' . filemtime( $file );
	}
	return $previews;
}

// The inserter shows a block's "example": a flag the editor draws as the screenshot.
add_filter(
	'register_block_type_args',
	function ( $args, $name ) {
		if ( ! str_starts_with( $name, 'bricareau/' ) ) {
			return $args;
		}
		$args['attributes']['bricareauPreview'] = array(
			'type'    => 'boolean',
			'default' => false,
		);
		if ( isset( bricareau_block_previews()[ substr( $name, strlen( 'bricareau/' ) ) ] ) ) {
			$args['example'] = array(
				'attributes'    => array( 'bricareauPreview' => true ),
				'viewportWidth' => 1280,
			);
		}
		return $args;
	},
	10,
	2
);

/** Block shown alone by ?bricareau_block_preview=<block>, or ''. */
function bricareau_block_preview_target() {
	$name = isset( $_GET['bricareau_block_preview'] ) ? sanitize_key( wp_unslash( $_GET['bricareau_block_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return $name && WP_Block_Type_Registry::get_instance()->is_registered( 'bricareau/' . $name ) ? 'bricareau/' . $name : '';
}

// Keeps the first rendered instance of the target block.
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( ! isset( $GLOBALS['bricareau_block_preview_html'] ) && bricareau_block_preview_target() === ( $block['blockName'] ?? '' ) ) {
			$GLOBALS['bricareau_block_preview_html'] = $html;
		}
		return $html;
	},
	99,
	2
);

// The page's template is rendered as usual (same context, same styles), then only the block is printed.
add_filter(
	'template_include',
	function ( $template ) {
		if ( ! bricareau_block_preview_target() ) {
			return $template;
		}
		add_filter( 'show_admin_bar', '__return_false' );
		return BRICAREAU_DIR . '/inc/block-preview-template.php';
	},
	99
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Lists "<block> <url>": a page showing each Bricareau block, for bin/block-previews.sh.
	 */
	WP_CLI::add_command(
		'bricareau block-preview-urls',
		function () {
			$pages = get_posts(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'numberposts' => -1,
					'orderby'     => 'menu_order',
					'order'       => 'ASC',
					'lang'        => function_exists( 'pll_default_language' ) ? pll_default_language() : '',
				)
			);
			$article  = get_posts( array( 'numberposts' => 1, 'lang' => function_exists( 'pll_default_language' ) ? pll_default_language() : '' ) );
			$category = $article ? get_the_category( $article[0]->ID ) : array();

			// Blocks of the theme templates, which need their own context.
			$special = array(
				'site-header'    => home_url( '/' ),
				'site-footer'    => home_url( '/' ),
				'not-found'      => home_url( '/bricareau-apercu-introuvable/' ),
				'search-results' => home_url( '/?s=eau' ),
				'article'        => $article ? get_permalink( $article[0] ) : '',
				'blog-category'  => $category ? get_category_link( $category[0] ) : '',
			);

			foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
				if ( ! str_starts_with( $name, 'bricareau/' ) ) {
					continue;
				}
				$short = substr( $name, strlen( 'bricareau/' ) );
				$url   = $special[ $short ] ?? '';
				foreach ( $url ? array() : $pages as $page ) {
					if ( has_block( $name, $page ) ) {
						$url = get_permalink( $page );
						break;
					}
				}
				if ( $url ) {
					WP_CLI::line( $short . ' ' . $url );
				} else {
					WP_CLI::warning( "$short : aucune page ne l'utilise, pas d'aperçu." );
				}
			}
		}
	);
}
