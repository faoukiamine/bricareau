<?php
/**
 * Site footer. The newsletter signup is the seeded "infolettre" Fluent Forms form.
 */

// The default texts are in the translation file, so __() translates them while they are unchanged.
// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralText
$eyebrow     = trim( __( $attributes['ctaEyebrow'] ?? '', 'bricareau' ) );
$title       = trim( __( $attributes['ctaTitle'] ?? '', 'bricareau' ) );
$description = trim( __( $attributes['description'] ?? '', 'bricareau' ) );
// phpcs:enable
$wrapper     = bricareau_block_wrapper( $attributes, array( 'class' => 'bg-[#18448F] text-white pt-14 md:pt-[72px] pb-8' ) );
?>
<footer <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="container mx-auto px-4">
		<?php // Call to action: eyebrow, headline, service and phone buttons. ?>
		<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8 lg:gap-12 pb-12 md:pb-14 border-b border-white/15">
			<div class="flex flex-col gap-4 max-w-3xl">
				<?php if ( '' !== $eyebrow ) : ?>
					<span class="text-xs md:text-[13px] font-bold uppercase tracking-[0.16em] text-[#8CC63F]"><?php echo esc_html( $eyebrow ); ?></span>
				<?php endif; ?>
				<h2 class="m-0 text-white text-3xl md:text-5xl font-bold leading-[1.08] tracking-tight"><?php echo bricareau_format_title( $title, 'text-[#8CC63F]', 'br' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
			</div>
			<div class="flex flex-col sm:flex-row gap-3 shrink-0">
				<a href="<?php echo bricareau_url( '/contact-form' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-cta class="group inline-flex items-center justify-center gap-2.5 h-14 px-7 rounded-full bg-[#8CC63F] text-[#0E2A5C] text-sm font-extrabold uppercase tracking-wider hover:bg-white transition-colors">
					<?php esc_html_e( 'Demandez un service', 'bricareau' ); ?>
					<?php echo bricareau_icon( 'arrow-right', 'w-[18px] h-[18px] transition-transform group-hover:translate-x-1', array( 'stroke-width' => 2.2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
				<a href="<?php echo esc_attr( BRICAREAU_PHONE_HREF ); ?>" class="inline-flex items-center justify-center gap-2.5 h-14 px-6 rounded-full border-[1.5px] border-white/50 text-white text-[15px] font-bold hover:bg-white hover:text-[#18448F] transition-colors">
					<?php echo bricareau_icon( 'phone', 'w-[18px] h-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo esc_html( BRICAREAU_PHONE_DISPLAY ); ?>
				</a>
			</div>
		</div>

		<?php // Tablets (md to xl): brand row, menu columns row, newsletter row. Desktop: 12 columns, brand 3, menus 2 each, newsletter 3. ?>
		<div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-12 gap-x-8 xl:gap-x-12 gap-y-10 py-12 md:py-14">
			<div class="flex flex-col gap-5 md:col-span-3 xl:col-span-3">
				<img
					src="<?php echo esc_url( BRICAREAU_URI . '/assets/images/logo.webp' ); ?>"
					class="h-12 w-auto self-start brightness-0 invert"
					alt="<?php esc_attr_e( "Bricareau Water Specialist - Spécialiste du traitement d'eau au Canada", 'bricareau' ); ?>"
					loading="lazy" width="277" height="144"
				>
				<?php if ( '' !== $description ) : ?>
					<p class="m-0 text-sm text-white/80 leading-relaxed max-w-md"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
				<div class="flex gap-2.5">
					<?php foreach ( bricareau_social_links() as [ $icon, $label, $href ] ) : ?>
						<a href="<?php echo esc_url( $href ); ?>" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-full bg-white/10 hover:bg-[#8CC63F] hover:text-[#0E2A5C] text-white flex items-center justify-center transition-colors" aria-label="<?php echo esc_attr( $label ); ?>">
							<?php echo bricareau_icon( $icon, 'h-[18px] w-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<?php foreach ( bricareau_footer_columns() as $column ) : ?>
				<div class="xl:col-span-2">
					<h3 class="mb-5 text-white font-bold text-[13px] uppercase tracking-[0.12em]">
						<a href="<?php echo bricareau_url( $column['href'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="hover:text-[#8CC63F] transition-colors"><?php echo esc_html( $column['title'] ); ?></a>
					</h3>
					<ul class="space-y-3 text-sm">
						<?php foreach ( $column['links'] as [ $label, $href ] ) : ?>
							<li><a href="<?php echo bricareau_url( $href ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="text-white/80 hover:text-white transition-colors"><?php echo esc_html( $label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<div class="md:col-span-3 xl:col-span-3 flex flex-col gap-4">
				<h3 class="text-white font-bold text-[13px] uppercase tracking-[0.12em]"><?php esc_html_e( 'Restez informé', 'bricareau' ); ?></h3>
				<p class="m-0 text-sm text-white/80 leading-relaxed"><?php esc_html_e( 'Conseils et offres exclusives, une fois par mois.', 'bricareau' ); ?></p>
				<?php
				$forms      = get_option( 'bricareau_seeded_forms', array() );
				$newsletter = (int) ( 'en' === bricareau_lang() && ! empty( $forms['infolettre-en'] ) ? $forms['infolettre-en'] : ( $forms['infolettre'] ?? 0 ) );
				?>
				<?php if ( $newsletter && shortcode_exists( 'fluentform' ) ) : ?>
					<div class="bricareau-newsletter md:max-w-md xl:max-w-none"><?php echo do_shortcode( '[fluentform id="' . $newsletter . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
				<p class="text-[11px] text-white/60 leading-tight"><?php esc_html_e( "En m'inscrivant, j'accepte la", 'bricareau' ); ?> <a href="<?php echo bricareau_url( '/politique-de-confidentialite' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="underline hover:text-white"><?php esc_html_e( 'politique de confidentialité', 'bricareau' ); ?></a>.</p>
			</div>
		</div>

		<?php // Bottom bar: copyright, legal links, agency credit. ?>
		<div class="flex flex-col lg:flex-row justify-between items-center gap-6 pt-7 border-t border-white/15 text-[13px] text-white/70 text-center lg:text-left">
			<div class="flex flex-col items-center lg:items-start gap-2">
				<p class="m-0 text-[13px] leading-normal text-white/70"><?php echo esc_html( str_replace( '{annee}', wp_date( 'Y' ), __( $attributes['copyright'] ?? '', 'bricareau' ) /* phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the default text is in the translation file. */ ) ); ?></p>
				<nav class="flex flex-wrap justify-center lg:justify-start gap-x-5 gap-y-1" aria-label="<?php esc_attr_e( 'Liens légaux', 'bricareau' ); ?>">
					<?php foreach ( bricareau_footer_legal_links() as [ $label, $href ] ) : ?>
						<a href="<?php echo bricareau_url( $href ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="hover:text-white transition-colors"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
					<a href="<?php echo bricareau_url( '/desabonnement' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="hover:text-white transition-colors"><?php esc_html_e( 'se désabonner', 'bricareau' ); ?></a>
				</nav>
			</div>
			<a href="https://hacoding.com" target="_blank" rel="noopener" class="group inline-flex shrink-0 items-center gap-3 whitespace-nowrap text-white/70 hover:text-white transition-colors">
				<span class="text-[11px] uppercase tracking-[0.15em]"><?php esc_html_e( 'Conception et développement par', 'bricareau' ); ?></span>
				<img
					src="<?php echo esc_url( BRICAREAU_URI . '/assets/images/hacoding-logo.png' ); ?>"
					class="h-7 w-auto brightness-0 invert opacity-80 group-hover:opacity-100 transition-opacity"
					alt="H &amp; A Coding"
					loading="lazy" width="167" height="55"
				>
			</a>
		</div>
	</div>
</footer>

<div data-cookie-consent hidden class="fixed bottom-0 left-0 sm:bottom-4 sm:left-4 z-[9999] p-4 w-full sm:max-w-[800px]" role="dialog" aria-label="<?php esc_attr_e( 'Témoins', 'bricareau' ); ?>">
	<div class="bg-white/95 backdrop-blur-md w-full rounded-2xl shadow-2xl overflow-hidden border border-slate-200/50 p-5 md:p-6 relative">
		<div class="flex flex-col md:flex-row items-center md:items-start gap-5">
			<span class="hidden md:flex w-12 h-12 bg-[#18448F]/10 text-[#18448F] rounded-full items-center justify-center shrink-0"><?php echo bricareau_icon( 'shield-check', 'w-6 h-6' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<div class="flex-1 text-center md:text-left space-y-2">
				<p class="text-xl font-medium text-slate-900"><?php esc_html_e( 'Nous respectons votre vie privée', 'bricareau' ); ?></p>
				<p class="text-slate-600 text-[15px] leading-snug max-w-2xl"><?php esc_html_e( "Nous utilisons des témoins pour améliorer votre expérience de navigation, diffuser des publicités ou des contenus personnalisés et analyser notre trafic. En cliquant sur Tout accepter, vous consentez à l'utilisation de nos témoins.", 'bricareau' ); ?> <a href="<?php echo bricareau_url( '/politique-de-confidentialite' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="text-[#18448F] hover:underline font-medium inline-block"><?php esc_html_e( 'En savoir plus', 'bricareau' ); ?></a>.</p>
			</div>
			<div class="flex flex-row md:flex-col lg:flex-row gap-2 w-full md:w-auto shrink-0 self-center">
				<button type="button" data-cookie-choice="accepted" class="flex-1 md:w-32 bg-[#18448F] hover:bg-[#18448F]/90 text-white h-11 text-sm font-semibold rounded-lg transition-all"><?php esc_html_e( 'Accepter tout', 'bricareau' ); ?></button>
				<button type="button" data-cookie-choice="declined" class="flex-1 md:w-32 border border-slate-200 text-slate-800 hover:bg-slate-50 h-11 text-sm font-semibold rounded-lg transition-all"><?php esc_html_e( 'Refuser tout', 'bricareau' ); ?></button>
			</div>
		</div>
		<button type="button" data-cookie-close class="absolute top-2 right-2 p-1 text-slate-400 hover:text-slate-600 transition-colors" aria-label="<?php esc_attr_e( 'Fermer', 'bricareau' ); ?>"><?php echo bricareau_icon( 'x', 'w-4 h-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
</div>
