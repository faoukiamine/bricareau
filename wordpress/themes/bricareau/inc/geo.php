<?php
/**
 * GEO (generative engine optimization): what AI assistants (ChatGPT, Claude, Perplexity,
 * Gemini, Copilot…) need to find, understand and cite the site.
 *
 * - Réglages > Fiche entreprise: the company facts (name, address, phone, hours, profiles),
 *   kept identical everywhere they are published.
 * - JSON-LD: an Organization / LocalBusiness entity, Service nodes on the service and city
 *   pages, and articles published by the company instead of the WordPress user. Added to
 *   Yoast's graph when Yoast is active, printed by the theme otherwise.
 * - robots.txt: AI search and assistant crawlers explicitly allowed.
 * - /llms.txt and /llms-full.txt: a plain-text map of the site for language models.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Company facts.
 */

function bricareau_business_defaults() {
	return array(
		'name'        => 'Bricareau Water Specialist',
		'alternate'   => 'Bricareau',
		'description' => "Bricareau est une entreprise québécoise spécialisée dans le traitement de l'eau : analyses d'eau, adoucisseurs, filtration, désinfection UV, osmose inverse et fontaines, pour les résidences, les bureaux, les industries, les hôtels et les restaurants. Plus de 20 000 foyers et entreprises protégés.",
		'phone'       => BRICAREAU_PHONE_DISPLAY,
		'email'       => 'info@bricareau.com',
		'street'      => '',
		'city'        => '',
		'region'      => 'QC',
		'postal_code' => '',
		'country'     => 'CA',
		'hours'       => '',
		'founded'     => '',
		'area'        => 'Québec',
		'same_as'     => '',
	);
}

/**
 * The company facts: saved values over the defaults. 'same_as' is a list of profile URLs
 * (the footer's social links when none are saved).
 */
function bricareau_business() {
	$saved    = array_filter( (array) get_option( 'bricareau_business', array() ), fn( $value ) => is_string( $value ) && '' !== $value );
	$business = array_merge( bricareau_business_defaults(), $saved );

	$profiles = preg_split( '/\s+/', trim( $business['same_as'] ), -1, PREG_SPLIT_NO_EMPTY );
	if ( ! $profiles && function_exists( 'bricareau_social_links' ) ) {
		$profiles = array_column( bricareau_social_links(), 2 );
	}
	$business['same_as'] = array_values( array_unique( array_map( fn( $url ) => set_url_scheme( $url, 'https' ), array_filter( $profiles, 'wp_http_validate_url' ) ) ) );
	return $business;
}

function bricareau_sanitize_business( $value ) {
	$value = (array) $value;
	$clean = array();
	foreach ( array_keys( bricareau_business_defaults() ) as $key ) {
		$raw = (string) ( $value[ $key ] ?? '' );
		if ( in_array( $key, array( 'description', 'hours' ), true ) ) {
			$clean[ $key ] = sanitize_textarea_field( $raw );
		} elseif ( 'same_as' === $key ) {
			$clean[ $key ] = implode( "\n", array_filter( array_map( 'esc_url_raw', preg_split( '/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY ) ) ) );
		} elseif ( 'email' === $key ) {
			$clean[ $key ] = sanitize_email( $raw );
		} else {
			$clean[ $key ] = sanitize_text_field( $raw );
		}
	}
	return $clean;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'bricareau_business',
			'bricareau_business',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'bricareau_sanitize_business',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Fiche entreprise', 'Fiche entreprise', 'manage_options', 'bricareau-entreprise', 'bricareau_business_page' );
	}
);

function bricareau_business_page() {
	$saved    = (array) get_option( 'bricareau_business', array() );
	$defaults = bricareau_business_defaults();
	$fields   = array(
		'name'        => array( "Nom de l'entreprise", '' ),
		'alternate'   => array( 'Autre nom', 'Nom court ou commercial.' ),
		'description' => array( 'Description', "Deux ou trois phrases factuelles : ce que fait l'entreprise, pour qui, où. Les assistants IA la reprennent telle quelle." ),
		'phone'       => array( 'Téléphone', '' ),
		'email'       => array( 'Courriel', '' ),
		'street'      => array( 'Adresse (rue)', "Vide : l'entreprise est décrite comme se déplaçant chez le client, sans adresse publique." ),
		'city'        => array( 'Ville', '' ),
		'region'      => array( 'Province', 'Code de deux lettres, ex. QC.' ),
		'postal_code' => array( 'Code postal', '' ),
		'country'     => array( 'Pays', 'Code de deux lettres, ex. CA.' ),
		'hours'       => array( "Heures d'ouverture", 'Une ligne par plage, au format schema.org : Mo-Fr 08:00-17:00, Sa 09:00-12:00.' ),
		'founded'     => array( 'Année de fondation', 'Ex. 1999.' ),
		'area'        => array( 'Territoire desservi', 'Ex. Québec. Les villes des pages /traitement-eau/ sont ajoutées automatiquement.' ),
		'same_as'     => array( 'Profils officiels', 'Une adresse par ligne : fiche Google Business, Facebook, LinkedIn, Instagram, YouTube, annuaires (RBQ, Pages Jaunes…). Vide : les liens sociaux du pied de page.' ),
	);
	?>
	<div class="wrap">
		<h1>Fiche entreprise</h1>
		<p>Ces informations décrivent l'entreprise aux moteurs de recherche et aux assistants IA (ChatGPT, Claude, Perplexity, Gemini) : données structurées de chaque page et fichier <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank">llms.txt</a>. Gardez-les identiques à celles de la fiche Google Business et des annuaires.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'bricareau_business' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $fields as $key => [ $label, $help ] ) : ?>
					<?php $id = 'bricareau_business_' . $key; ?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td>
							<?php if ( in_array( $key, array( 'description', 'hours', 'same_as' ), true ) ) : ?>
								<textarea name="bricareau_business[<?php echo esc_attr( $key ); ?>]" id="<?php echo esc_attr( $id ); ?>" rows="4" class="large-text" placeholder="<?php echo esc_attr( $defaults[ $key ] ); ?>"><?php echo esc_textarea( $saved[ $key ] ?? '' ); ?></textarea>
							<?php else : ?>
								<input name="bricareau_business[<?php echo esc_attr( $key ); ?>]" id="<?php echo esc_attr( $id ); ?>" type="text" class="regular-text" value="<?php echo esc_attr( $saved[ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $defaults[ $key ] ); ?>">
							<?php endif; ?>
							<?php if ( $help ) : ?>
								<p class="description"><?php echo esc_html( $help ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr>
		<?php bricareau_llms_files_status(); ?>
	</div>
	<?php
}

/*
 * Structured data (JSON-LD).
 */

function bricareau_organization_id() {
	return trailingslashit( get_option( 'home' ) ) . '#organization';
}

/**
 * The company entity: Organization and LocalBusiness (HomeAndConstructionBusiness), with its
 * address when one is set, otherwise as a service-area business.
 */
function bricareau_organization_schema() {
	$business = bricareau_business();
	$home     = trailingslashit( get_option( 'home' ) );
	$logo     = BRICAREAU_URI . '/assets/images/logo.png';

	$node = array(
		'@type'       => array( 'Organization', 'HomeAndConstructionBusiness' ),
		'@id'         => bricareau_organization_id(),
		'name'        => $business['name'],
		'url'         => $home,
		'description' => $business['description'],
		'telephone'   => $business['phone'],
		'logo'        => array(
			'@type'      => 'ImageObject',
			'@id'        => $home . '#logo',
			'url'        => $logo,
			'contentUrl' => $logo,
			'caption'    => $business['name'],
		),
		'image'       => array( '@id' => $home . '#logo' ),
		'areaServed'  => array( '@type' => 'AdministrativeArea', 'name' => $business['area'] ),
		'knowsAbout'  => array(
			"Traitement de l'eau",
			"Adoucisseurs d'eau",
			"Filtration d'eau",
			'Désinfection UV',
			'Osmose inverse',
			"Analyse de la qualité de l'eau",
			"Eau de puits",
			"Fontaines d'eau",
		),
		'contactPoint' => array(
			'@type'             => 'ContactPoint',
			'telephone'         => $business['phone'],
			'contactType'       => 'customer service',
			'areaServed'        => 'CA',
			'availableLanguage' => array( 'French', 'English' ),
		),
	);
	if ( $business['alternate'] ) {
		$node['alternateName'] = $business['alternate'];
	}
	if ( $business['email'] ) {
		$node['email']                        = $business['email'];
		$node['contactPoint']['email']        = $business['email'];
	}
	if ( $business['street'] ) {
		$node['address'] = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $business['street'],
			'addressLocality' => $business['city'],
			'addressRegion'   => $business['region'],
			'postalCode'      => $business['postal_code'],
			'addressCountry'  => $business['country'],
		);
	} else {
		$node['address'] = array( '@type' => 'PostalAddress', 'addressRegion' => $business['region'], 'addressCountry' => $business['country'] );
	}
	$hours = preg_split( '/[\r\n,]+/', $business['hours'], -1, PREG_SPLIT_NO_EMPTY );
	if ( $hours ) {
		$node['openingHours'] = array_map( 'trim', $hours );
	}
	if ( $business['founded'] ) {
		$node['foundingDate'] = $business['founded'];
	}
	if ( $business['same_as'] ) {
		$node['sameAs'] = $business['same_as'];
	}
	$services = bricareau_service_links();
	if ( $services ) {
		$node['hasOfferCatalog'] = array(
			'@type'           => 'OfferCatalog',
			'name'            => "Solutions de traitement d'eau",
			'itemListElement' => array_map(
				fn( $service ) => array(
					'@type'       => 'Offer',
					'itemOffered' => array( '@type' => 'Service', 'name' => $service['title'], 'url' => $service['url'] ),
				),
				$services
			),
		);
	}
	return $node;
}

/**
 * The service pages: the header menu's card links (Résidentiel, Bureaux, Industriel…),
 * each with its segment, title, description and absolute URL, without duplicates.
 *
 * @return array<int, array{segment: string, title: string, description: string, url: string}>
 */
function bricareau_service_links() {
	$services = array();
	foreach ( function_exists( 'bricareau_header_menu' ) ? bricareau_header_menu() : array() as $tab ) {
		foreach ( 'cards' === ( $tab['type'] ?? '' ) ? $tab['cards'] : array() as $card ) {
			foreach ( $card['links'] ?? array() as $link ) {
				$url = bricareau_plain_url( $link['href'] );
				$key = strtok( $url, '?#' );
				// Pages answer at their address with the slash; without it, a redirect.
				if ( $key && str_starts_with( $key, home_url() ) && ! pathinfo( (string) wp_parse_url( $key, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) {
					$key = user_trailingslashit( untrailingslashit( $key ), 'page' );
				}
				if ( '' === $url || isset( $services[ $key ] ) ) {
					continue;
				}
				$services[ $key ] = array(
					'segment'     => wp_strip_all_tags( $card['title'] ),
					'title'       => wp_strip_all_tags( $link['title'] ),
					'description' => wp_strip_all_tags( $link['description'] ?? '' ),
					'url'         => $key,
				);
			}
		}
	}
	return array_values( $services );
}

/** An absolute site URL in the current language, unescaped (for JSON and plain text). */
function bricareau_plain_url( $url ) {
	$url = html_entity_decode( bricareau_url( $url ), ENT_QUOTES );
	return '#' === $url ? '' : $url;
}

/** Description of a post: the SEO description, else its excerpt. */
function bricareau_post_description( $post ) {
	$post        = get_post( $post );
	$description = get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) ?: get_post_meta( $post->ID, 'bricareau_seo_description', true ) ?: $post->post_excerpt;
	// The site-wide description says nothing about this page.
	if ( BRICAREAU_DEFAULT_DESCRIPTION === $description ) {
		return '';
	}
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( bricareau_city_text( (string) $description ) ) ) );
}

/**
 * A Service node for the page shown, when it is a service page or a city page.
 */
function bricareau_service_schema( $page_url ) {
	if ( ! is_page() ) {
		return null;
	}
	$city = bricareau_current_city();
	$base = array(
		'@type'    => 'Service',
		'@id'      => $page_url . '#service',
		'provider' => array( '@id' => bricareau_organization_id() ),
		'url'      => $page_url,
	);
	if ( $city ) {
		return $base + array(
			'name'        => bricareau_city_text( "Traitement de l'eau à {ville}" ),
			'serviceType' => "Traitement de l'eau",
			'description' => bricareau_post_description( get_queried_object() ),
			'areaServed'  => array( '@type' => 'City', 'name' => $city['name'], 'containedInPlace' => array( '@type' => 'AdministrativeArea', 'name' => 'Québec' ) ),
		);
	}
	foreach ( bricareau_service_links() as $service ) {
		if ( untrailingslashit( $service['url'] ) === untrailingslashit( $page_url ) ) {
			return $base + array(
				'name'        => $service['title'],
				'serviceType' => $service['title'],
				'category'    => $service['segment'],
				'description' => bricareau_post_description( get_queried_object() ) ?: $service['description'],
				'areaServed'  => array( '@type' => 'AdministrativeArea', 'name' => bricareau_business()['area'] ),
			);
		}
	}
	return null;
}

// With Yoast: the company joins its graph, and articles are published by it.
add_filter(
	'wpseo_schema_graph',
	function ( $graph ) {
		if ( ! is_array( $graph ) ) {
			return $graph;
		}
		$org_id   = bricareau_organization_id();
		$page_url = '';
		$persons  = array();

		foreach ( $graph as $index => &$node ) {
			$types = (array) ( $node['@type'] ?? array() );
			// Ours replaces Yoast's own Organization node, if it outputs one.
			if ( in_array( 'Organization', $types, true ) && ! in_array( 'WebSite', $types, true ) ) {
				unset( $graph[ $index ] );
				continue;
			}
			if ( in_array( 'WebSite', $types, true ) ) {
				$node['publisher'] = array( '@id' => $org_id );
			}
			if ( array_intersect( $types, array( 'WebPage', 'CollectionPage', 'ItemPage', 'FAQPage', 'AboutPage', 'ContactPage' ) ) ) {
				$page_url = $page_url ?: (string) ( $node['url'] ?? '' );
				if ( is_front_page() ) {
					$node['about'] = array( '@id' => $org_id );
				}
			}
			if ( array_intersect( $types, array( 'Article', 'BlogPosting', 'NewsArticle' ) ) ) {
				$persons[]         = $node['author']['@id'] ?? '';
				$node['author']    = array( '@id' => $org_id );
				$node['publisher'] = array( '@id' => $org_id );
			}
		}
		unset( $node );

		// The WordPress user Yoast describes as the author ("admin") is not a real author.
		$persons = array_filter( $persons );
		$graph   = array_values( array_filter( $graph, fn( $node ) => ! in_array( $node['@id'] ?? '', $persons, true ) ) );

		$graph[] = bricareau_organization_schema();
		$service = $page_url ? bricareau_service_schema( $page_url ) : null;
		if ( $service ) {
			$graph[] = $service;
		}
		return $graph;
	},
	20 // After the city filter (inc/cities.php) has rewritten the URLs.
);

// Without an SEO plugin: the theme prints the company, the page's service and the article.
add_action(
	'wp_head',
	function () {
		if ( bricareau_seo_plugin_active() || is_admin() ) {
			return;
		}
		$graph = array( bricareau_organization_schema() );
		$url   = is_singular() ? ( bricareau_current_city() ? bricareau_city_url( bricareau_current_city()['slug'] ) : get_permalink() ) : '';
		if ( $url && ( $service = bricareau_service_schema( $url ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$graph[] = $service;
		}
		if ( is_singular( 'post' ) ) {
			$post    = get_queried_object();
			$graph[] = array(
				'@type'            => 'BlogPosting',
				'@id'              => $url . '#article',
				'headline'         => get_the_title( $post ),
				'description'      => bricareau_post_description( $post ),
				'datePublished'    => get_the_date( 'c', $post ),
				'dateModified'     => get_the_modified_date( 'c', $post ),
				'inLanguage'       => get_bloginfo( 'language' ),
				'mainEntityOfPage' => $url,
				'image'            => get_the_post_thumbnail_url( $post, 'large' ) ?: null,
				'author'           => array( '@id' => bricareau_organization_id() ),
				'publisher'        => array( '@id' => bricareau_organization_id() ),
			);
		}
		$schema = array( '@context' => 'https://schema.org', '@graph' => array_map( 'array_filter', $graph ) );
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
);

/*
 * robots.txt: AI crawlers.
 */

/**
 * AI crawlers allowed explicitly. Search/assistant bots fetch pages to cite them in answers;
 * training bots (GPTBot, ClaudeBot, Google-Extended…) put the site in the models' own knowledge.
 */
function bricareau_ai_crawlers() {
	return apply_filters(
		'bricareau_ai_crawlers',
		array(
			'OAI-SearchBot', 'ChatGPT-User', 'GPTBot',                      // OpenAI.
			'Claude-SearchBot', 'Claude-User', 'ClaudeBot',                 // Anthropic.
			'PerplexityBot', 'Perplexity-User',                             // Perplexity.
			'Google-Extended', 'Bingbot', 'Applebot', 'Applebot-Extended',  // Gemini, Copilot, Apple Intelligence.
			'DuckAssistBot', 'MistralAI-User', 'meta-externalagent', 'Amazonbot', 'CCBot',
		)
	);
}

add_filter(
	'robots_txt',
	function ( $output, $is_public ) {
		if ( ! $is_public ) {
			return $output; // Site hidden from search engines (Réglages > Lecture): leave it so.
		}
		$rules = "\n# AI search engines and assistants (theme: inc/geo.php)\n";
		foreach ( bricareau_ai_crawlers() as $agent ) {
			$rules .= "User-agent: {$agent}\n";
		}
		$rules .= "Allow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /?s=\nDisallow: /search/\n";
		foreach ( BRICAREAU_NOINDEX_PAGES as $slug ) {
			$rules .= "Disallow: /{$slug}\nDisallow: /en/{$slug}\n";
		}
		return rtrim( $output ) . "\n" . $rules . "\n# Plain-text site guide for language models: " . home_url( '/llms.txt' ) . "\n";
	},
	100000, // After Yoast's block (99999).
	2
);

/*
 * /llms.txt and /llms-full.txt (https://llmstxt.org).
 */

// Before redirect_canonical(), which would send the unknown address elsewhere.
add_action(
	'template_redirect',
	function () {
		$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = untrailingslashit( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ) );
		$file = ltrim( substr( $path, strlen( $base ) ), '/' );
		if ( ! str_starts_with( $path, $base . '/' ) || ! in_array( $file, array( 'llms.txt', 'llms-full.txt' ), true ) ) {
			return;
		}
		$full = 'llms-full.txt' === $file;
		$key  = 'bricareau_' . ( $full ? 'llms_full' : 'llms' );
		$text = get_transient( $key );
		if ( false === $text ) {
			$text = bricareau_llms_txt( $full );
			set_transient( $key, $text, DAY_IN_SECONDS );
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' ); // A guide for models, not a page for search results.
		header( 'Cache-Control: public, max-age=3600' );
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	},
	0
);

function bricareau_flush_llms_txt() {
	delete_transient( 'bricareau_llms' );
	delete_transient( 'bricareau_llms_full' );
	// Rewritten a minute later, once for several saves in a row.
	if ( ! wp_next_scheduled( 'bricareau_write_llms_files' ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'bricareau_write_llms_files' );
	}
}

/*
 * The same texts as files at the site root. Many servers (nginx in production) serve .txt
 * addresses themselves and never pass a missing one to WordPress, so the route above alone
 * would answer 404 there. A file is only replaced when it is missing, was written by the
 * theme, or is Yoast's own once its llms.txt option is off: a file made by hand is kept.
 */

const BRICAREAU_LLMS_FILES = array( 'llms.txt' => false, 'llms-full.txt' => true );

// The server sends these files as text/plain without a charset: the byte order mark tells
// browsers they are UTF-8, so accents display right. Hashes are of the text without it.
const BRICAREAU_UTF8_BOM = "\xEF\xBB\xBF";

function bricareau_yoast_llms_enabled() {
	return class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'enable_llms_txt', false );
}

/**
 * State of a root file: 'missing', 'theme' (written by the theme), 'yoast', 'other' (made by
 * someone else, kept).
 */
function bricareau_llms_file_state( $name ) {
	$path = ABSPATH . $name;
	if ( ! file_exists( $path ) ) {
		return 'missing';
	}
	$content = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$content = str_starts_with( $content, BRICAREAU_UTF8_BOM ) ? substr( $content, strlen( BRICAREAU_UTF8_BOM ) ) : $content;
	$hashes  = (array) get_option( 'bricareau_llms_hashes', array() );
	if ( ( $hashes[ $name ] ?? '' ) === md5( $content ) ) {
		return 'theme';
	}
	return str_contains( $content, 'Generated by Yoast SEO' ) ? 'yoast' : 'other';
}

/**
 * Writes llms.txt and llms-full.txt at the site root where allowed.
 *
 * @return array<string, string> File name => result ('written', 'yoast', 'other', 'unwritable').
 */
function bricareau_write_llms_files() {
	$results = array();
	$hashes  = (array) get_option( 'bricareau_llms_hashes', array() );
	foreach ( BRICAREAU_LLMS_FILES as $name => $full ) {
		$state = bricareau_llms_file_state( $name );
		if ( 'other' === $state || ( 'yoast' === $state && bricareau_yoast_llms_enabled() ) ) {
			$results[ $name ] = $state;
			continue;
		}
		$text = bricareau_llms_txt( $full );
		if ( false === @file_put_contents( ABSPATH . $name, BRICAREAU_UTF8_BOM . $text ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			$results[ $name ] = 'unwritable';
			continue;
		}
		$hashes[ $name ]  = md5( $text );
		$results[ $name ] = 'written';
	}
	update_option( 'bricareau_llms_hashes', $hashes, false );
	update_option( 'bricareau_llms_version', BRICAREAU_VERSION, false );
	return $results;
}
add_action( 'bricareau_write_llms_files', 'bricareau_write_llms_files' );

// After a theme update, and when Yoast's llms.txt option is turned off.
add_action(
	'admin_init',
	function () {
		if ( get_option( 'bricareau_llms_version' ) !== BRICAREAU_VERSION ) {
			bricareau_write_llms_files();
		}
	}
);
add_action(
	'update_option_wpseo',
	function ( $old, $new ) {
		if ( ! empty( $old['enable_llms_txt'] ) && empty( $new['enable_llms_txt'] ) ) {
			bricareau_flush_llms_txt();
		}
	},
	10,
	2
);

// "Régénérer" button of Réglages > Fiche entreprise.
add_action(
	'admin_post_bricareau_llms_files',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.' );
		}
		check_admin_referer( 'bricareau_llms_files' );
		bricareau_flush_llms_txt();
		wp_clear_scheduled_hook( 'bricareau_write_llms_files' );
		bricareau_write_llms_files();
		wp_safe_redirect( admin_url( 'options-general.php?page=bricareau-entreprise&llms=1' ) );
		exit;
	}
);

function bricareau_llms_files_status() {
	$labels = array(
		'missing' => 'absent : il sera créé.',
		'theme'   => 'à jour, généré par le thème.',
		'yoast'   => 'fichier de Yoast SEO. Désactivez son option (Yoast SEO > Réglages > Fonctionnalités du site > llms.txt), puis cliquez sur Régénérer.',
		'other'   => 'fichier ajouté à la main, conservé. Supprimez-le du serveur pour que le thème le remplace.',
	);
	?>
	<h2>Fichiers pour les assistants IA</h2>
	<?php if ( isset( $_GET['llms'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-info inline"><p>Génération terminée. Videz le cache du serveur ou de Cloudflare si l'ancien fichier s'affiche encore.</p></div>
	<?php endif; ?>
	<ul>
		<?php foreach ( array_keys( BRICAREAU_LLMS_FILES ) as $name ) : ?>
			<?php
			$state    = bricareau_llms_file_state( $name );
			$writable = file_exists( ABSPATH . $name ) ? wp_is_writable( ABSPATH . $name ) : wp_is_writable( ABSPATH );
			?>
			<li><a href="<?php echo esc_url( home_url( '/' . $name ) ); ?>" target="_blank"><code><?php echo esc_html( $name ); ?></code></a> :
				<?php echo esc_html( $labels[ $state ] ); ?>
				<?php if ( ! $writable && 'other' !== $state ) : ?>
					<strong>Le dossier du site n'est pas accessible en écriture : le fichier ne peut pas être enregistré.</strong>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bricareau_llms_files">
		<?php wp_nonce_field( 'bricareau_llms_files' ); ?>
		<?php submit_button( 'Régénérer llms.txt et llms-full.txt', 'secondary', 'submit', false ); ?>
	</form>
	<p class="description">Les fichiers se mettent aussi à jour seuls une minute après chaque modification d'une page, d'un article, d'un menu ou de cette fiche.</p>
	<?php
}
add_action( 'save_post', 'bricareau_flush_llms_txt' );
add_action( 'deleted_post', 'bricareau_flush_llms_txt' );
add_action( 'wp_update_nav_menu', 'bricareau_flush_llms_txt' );
add_action( 'update_option_bricareau_business', 'bricareau_flush_llms_txt' );

/** One line of text, for a Markdown list. */
function bricareau_llms_line( $text ) {
	return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES ) ) );
}

/** Published posts or pages in the default language. */
function bricareau_llms_posts( $type, $args = array() ) {
	$lang = function_exists( 'pll_default_language' ) ? array( 'lang' => bricareau_default_lang() ) : array();
	return get_posts(
		$args + $lang + array(
			'post_type'   => $type,
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'menu_order date',
			'order'       => 'ASC',
		)
	);
}

/**
 * The llms.txt text: company summary, key facts, services, other pages, articles, cities
 * served. $full adds every FAQ answer and the text of every article.
 */
function bricareau_llms_txt( $full = false ) {
	$business = bricareau_business();
	$home     = trailingslashit( get_option( 'home' ) );
	$out      = array();

	$out[] = '# ' . $business['name'];
	$out[] = '';
	$out[] = '> ' . bricareau_llms_line( $business['description'] );
	$out[] = '';
	$out[] = "Site en français (Québec), avec une version anglaise sous {$home}en/.";
	$out[] = '';
	$out[] = '## Faits clés';
	$out[] = '';
	$facts = array(
		'Nom'                => $business['name'] . ( $business['alternate'] ? " ({$business['alternate']})" : '' ),
		'Site web'           => $home,
		'Téléphone'          => $business['phone'],
		'Courriel'           => $business['email'],
		'Adresse'            => $business['street'] ? implode( ', ', array_filter( array( $business['street'], $business['city'], trim( $business['region'] . ' ' . $business['postal_code'] ), $business['country'] ) ) ) : '',
		'Territoire'         => $business['area'] . ( bricareau_city_template_pages() ? ' (' . count( bricareau_cities() ) . ' villes et régions, liste plus bas)' : '' ),
		"Heures d'ouverture" => implode( ', ', preg_split( '/[\r\n]+/', $business['hours'], -1, PREG_SPLIT_NO_EMPTY ) ),
		'Fondée en'          => $business['founded'],
		'Clientèles'         => 'résidentiel, bureaux et entreprises, industriel, hôtels et restaurants',
		'Consultation'       => bricareau_plain_url( '/consultation/' ),
		'Profils officiels'  => implode( ', ', $business['same_as'] ),
	);
	foreach ( array_filter( $facts ) as $label => $value ) {
		$out[] = "- {$label} : {$value}";
	}

	$listed  = array( untrailingslashit( $home ) );
	$by_card = array();
	foreach ( bricareau_service_links() as $service ) {
		$by_card[ $service['segment'] ][] = $service;
	}
	foreach ( $by_card as $segment => $services ) {
		$out[] = '';
		$out[] = '## Services — ' . mb_strtoupper( mb_substr( $segment, 0, 1 ) ) . mb_strtolower( mb_substr( $segment, 1 ) );
		$out[] = '';
		foreach ( $services as $service ) {
			$listed[] = untrailingslashit( $service['url'] );
			$out[]    = "- [{$service['title']}]({$service['url']})" . ( $service['description'] ? ': ' . bricareau_llms_line( $service['description'] ) : '' );
		}
	}

	// Other pages: company, segments, FAQ, contact… (not the legal, unsubscribe or city template pages).
	$skip  = array_merge( BRICAREAU_NOINDEX_PAGES, array_values( BRICAREAU_CITY_PAGES ), array( 'politique-de-confidentialite', 'conditions-generales-utilisation' ) );
	$pages = array();
	foreach ( bricareau_llms_posts( 'page' ) as $page ) {
		$url = get_permalink( $page );
		if ( in_array( $page->post_name, $skip, true ) || in_array( untrailingslashit( $url ), $listed, true ) || (int) get_option( 'page_on_front' ) === $page->ID ) {
			continue;
		}
		$description = bricareau_post_description( $page );
		$pages[]     = '- [' . bricareau_llms_line( get_the_title( $page ) ) . "]({$url})" . ( $description ? ': ' . $description : '' );
	}
	if ( $pages ) {
		$out[] = '';
		$out[] = "## L'entreprise et autres pages";
		$out[] = '';
		array_push( $out, ...$pages );
	}

	$articles = bricareau_llms_posts( 'post', array( 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( $articles ) {
		$out[] = '';
		$out[] = "## Guides et articles sur l'eau";
		$out[] = '';
		foreach ( $articles as $article ) {
			$description = bricareau_post_description( $article );
			$out[]       = '- [' . bricareau_llms_line( get_the_title( $article ) ) . '](' . get_permalink( $article ) . ')' . ( $description ? ': ' . $description : '' );
		}
	}

	if ( bricareau_city_template_pages() ) {
		$out[] = '';
		$out[] = '## Villes et régions desservies';
		$out[] = '';
		$out[] = "Chaque ville a sa page : {$home}" . bricareau_city_base( bricareau_default_lang() ) . '/<ville>/ (ex. ' . bricareau_city_url( BRICAREAU_DEFAULT_CITY, bricareau_default_lang() ) . ').';
		$out[] = '';
		if ( $full ) {
			foreach ( bricareau_cities() as $slug => $name ) {
				$out[] = "- [{$name}](" . bricareau_city_url( $slug, bricareau_default_lang() ) . ')';
			}
		} else {
			$out[] = implode( ', ', bricareau_cities() ) . '.';
		}
	}

	if ( $full ) {
		$faqs = function_exists( 'bricareau_get_faqs' ) ? bricareau_get_faqs() : array();
		if ( $faqs ) {
			$out[] = '';
			$out[] = '## Foire aux questions';
			foreach ( $faqs as $group ) {
				$out[] = '';
				$out[] = '### ' . bricareau_llms_line( $group['title'] );
				foreach ( $group['items'] as $item ) {
					$out[] = '';
					$out[] = '**' . bricareau_llms_line( $item['q'] ) . '**';
					$out[] = bricareau_llms_line( $item['a'] );
				}
			}
		}
		foreach ( $articles as $article ) {
			$out[] = '';
			$out[] = '---';
			$out[] = '';
			$out[] = '## ' . bricareau_llms_line( get_the_title( $article ) );
			$out[] = '';
			$out[] = 'Source : ' . get_permalink( $article ) . ' — publié le ' . get_the_date( 'Y-m-d', $article ) . ', mis à jour le ' . get_the_modified_date( 'Y-m-d', $article );
			$out[] = '';
			$out[] = bricareau_html_to_text( apply_filters( 'the_content', $article->post_content ) );
		}
	} else {
		$out[] = '';
		$out[] = '## Optional';
		$out[] = '';
		$out[] = "- [Version complète]({$home}llms-full.txt): toutes les réponses de la FAQ et le texte intégral des articles";
		$out[] = "- [English site]({$home}en/): the same content in English";
	}

	return implode( "\n", $out ) . "\n";
}

/** Rendered HTML as Markdown-like text: headings, list items and paragraphs kept apart. */
function bricareau_html_to_text( $html ) {
	$html = preg_replace( '#<(script|style|svg|figure|nav)\b.*?</\1>#is', '', $html );
	$html = preg_replace_callback( '#<h([2-4])[^>]*>(.*?)</h\1>#is', fn( $m ) => "\n\n" . str_repeat( '#', (int) $m[1] + 1 ) . ' ' . bricareau_llms_line( $m[2] ) . "\n\n", $html );
	$html = preg_replace( '#<li[^>]*>#i', "\n- ", $html );
	$html = preg_replace( '#</(p|div|ul|ol|table|tr|blockquote)>|<br\s*/?>#i', "\n\n", $html );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES );
	$text = preg_replace( '/[ \t]+/', ' ', $text );
	$text = preg_replace( '/ *\n */', "\n", $text );
	return trim( preg_replace( "/\n{3,}/", "\n\n", $text ) );
}
