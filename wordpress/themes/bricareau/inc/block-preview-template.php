<?php
/**
 * ?bricareau_block_preview=<block>: the first instance of the block alone, for the block
 * library screenshots (inc/block-previews.php).
 */

defined( 'ABSPATH' ) || exit;

// Renders the page's block template so the block gets its real context; only its HTML is kept.
get_the_block_template_html();
// Every image loads at once: the screenshot is taken without scrolling.
$bricareau_preview = str_replace( array( 'loading="lazy"', 'decoding="async"' ), array( 'loading="eager"', 'decoding="sync"' ), $GLOBALS['bricareau_block_preview_html'] ?? '' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<?php wp_head(); ?>
	<style>
		html, body { background: transparent !important; margin: 0 !important; }
		/* Overlays that are not part of the block (cookie banner, chat and WhatsApp buttons). */
		[data-cookie-consent], body > :not(.bricareau-preview):not(script):not(style):not(link) { display: none !important; }
		/* The fixed header would cover the block; it is only shown when it is the target. */
		body > .bricareau-preview > header, body > .bricareau-preview > [class*="fixed"] { position: relative !important; }
	</style>
</head>
<body <?php body_class(); ?>>
<div class="bricareau-preview"><?php echo $bricareau_preview; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered block HTML. ?></div>
<?php wp_footer(); ?>
</body>
</html>
