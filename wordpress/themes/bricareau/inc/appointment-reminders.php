<?php
/**
 * Reminder email to Bricareau before each appointment (dates and times chosen in the
 * "Demande de consultation" and "Planifier un test d'eau" forms, see inc/appointments.php).
 *
 * Set in Réglages > Demandes du site: on/off, how long before the appointment (1 h by
 * default) and who receives it (the requests address when empty). A WP-Cron event checks
 * every 5 minutes; each appointment gets one reminder, and a new one if its date or time
 * is changed in the entry.
 */

defined( 'ABSPATH' ) || exit;

const BRICAREAU_REMINDER_HOOK = 'bricareau_appointment_reminders';
const BRICAREAU_REMINDER_SENT = 'bricareau_appointment_reminders_sent';
const BRICAREAU_REMINDER_LAST = 'bricareau_appointment_reminders_last_run';

/** Choices of the "Délai" setting, in minutes. */
function bricareau_reminder_delays() {
	return array( 15, 30, 45, 60, 90, 120, 180, 240, 1440 );
}

function bricareau_reminder_defaults() {
	return array(
		'enabled' => '1',
		'delay'   => '60',
		'email'   => '',
	);
}

function bricareau_reminder_settings() {
	return array_merge( bricareau_reminder_defaults(), array_filter( (array) get_option( 'bricareau_appointment_reminder', array() ), 'is_string' ) );
}

/** Recipients: the reminder address, else the requests address (Réglages > Demandes du site). */
function bricareau_reminder_recipients() {
	$list = bricareau_reminder_settings()['email'] ?: bricareau_requests_email();
	return array_values( array_filter( array_map( 'trim', explode( ',', $list ) ) ) );
}

/** "15 min", "1 h", "1 h 30", "24 h". */
function bricareau_reminder_delay_label( $minutes ) {
	$minutes = (int) $minutes;
	if ( $minutes < 60 ) {
		return $minutes . ' min';
	}
	$rest = $minutes % 60;
	return intdiv( $minutes, 60 ) . ' h' . ( $rest ? ' ' . sprintf( '%02d', $rest ) : '' );
}

/** Start of an appointment as a timestamp (site timezone), or 0 without a time. */
function bricareau_appointment_start( $appointment ) {
	if ( '' === $appointment['time'] ) {
		return 0;
	}
	try {
		return ( new DateTimeImmutable( $appointment['date'] . ' ' . $appointment['time'], wp_timezone() ) )->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

// Every 5 minutes, while the theme is active.
add_filter(
	'cron_schedules',
	static function ( $schedules ) {
		$schedules['bricareau_five_minutes'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => 'Toutes les 5 minutes (Bricareau)',
		);
		return $schedules;
	}
);

add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( BRICAREAU_REMINDER_HOOK ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'bricareau_five_minutes', BRICAREAU_REMINDER_HOOK );
		}
	}
);

add_action( 'switch_theme', static fn() => wp_clear_scheduled_hook( BRICAREAU_REMINDER_HOOK ) );

add_action( BRICAREAU_REMINDER_HOOK, 'bricareau_send_appointment_reminders' );

/**
 * Sends the reminders that are due: appointments starting within the delay, not yet reminded.
 *
 * @return int Number of reminders sent.
 */
function bricareau_send_appointment_reminders() {
	// Proof that the cron runs, shown in the settings (bricareau_reminder_cron_status()).
	update_option( BRICAREAU_REMINDER_LAST, time(), false );
	$settings = bricareau_reminder_settings();
	if ( '1' !== $settings['enabled'] || ! function_exists( 'bricareau_get_appointments' ) ) {
		return 0;
	}
	$now    = time();
	$window = (int) $settings['delay'] * MINUTE_IN_SECONDS;
	$sent   = (array) get_option( BRICAREAU_REMINDER_SENT, array() );
	$count  = 0;

	// Forget reminders of appointments that are over (the list only needs to cover upcoming ones).
	$sent = array_filter( $sent, static fn( $start ) => (int) $start > $now - DAY_IN_SECONDS );

	foreach ( bricareau_get_appointments( wp_date( 'Y-m-d', $now - DAY_IN_SECONDS ) ) as $appointment ) {
		$start = bricareau_appointment_start( $appointment );
		if ( ! $start || $start <= $now || $start - $now > $window ) {
			continue;
		}
		// Keyed by entry and date/time, so a moved appointment is reminded again.
		$key = $appointment['id'] . '|' . $appointment['date'] . ' ' . $appointment['time'];
		if ( isset( $sent[ $key ] ) ) {
			continue;
		}
		if ( bricareau_send_appointment_reminder( $appointment, $start ) ) {
			$sent[ $key ] = $start;
			++$count;
		}
	}

	update_option( BRICAREAU_REMINDER_SENT, $sent, false );
	return $count;
}

/** Sends one reminder email. */
function bricareau_send_appointment_reminder( $appointment, $start, $is_test = false ) {
	$recipients = bricareau_reminder_recipients();
	if ( ! $recipients ) {
		return false;
	}
	$time    = wp_date( 'H:i', $start );
	$day     = wp_date( 'l j F Y', $start );
	$minutes = max( 1, (int) round( ( $start - time() ) / MINUTE_IN_SECONDS ) );
	$title   = sprintf( 'Rendez-vous à %s', $time );
	$subject = sprintf( '%sRappel : rendez-vous à %s avec %s (%s)', $is_test ? '[Test] ' : '', $time, $appointment['name'], $appointment['label'] );

	$rows = array(
		'Type'      => esc_html( $appointment['label'] ),
		'Client'    => esc_html( $appointment['name'] ),
		'Date'      => esc_html( ucfirst( $day ) ),
		'Heure'     => esc_html( $time ),
		'Téléphone' => $appointment['phone'] ? '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $appointment['phone'] ) ) . '" style="color:#18448F;">' . esc_html( $appointment['phone'] ) . '</a>' : '',
		'Courriel'  => $appointment['email'] ? '<a href="mailto:' . esc_attr( $appointment['email'] ) . '" style="color:#18448F;">' . esc_html( $appointment['email'] ) . '</a>' : '',
		'Adresse'   => esc_html( $appointment['address'] ),
		'Trousses'  => esc_html( $appointment['details'] ),
	);
	$table = '';
	foreach ( array_filter( $rows ) as $label => $value ) {
		$table .= '<tr>'
			. '<th align="left" valign="top" style="width:38%;padding:9px 12px 9px 0;border-bottom:1px solid #eef2f7;font:13px/1.5 Arial,Helvetica,sans-serif;color:#64748b;font-weight:normal;">' . esc_html( $label ) . '</th>'
			. '<td valign="top" style="padding:9px 0;border-bottom:1px solid #eef2f7;font:bold 14px/1.5 Arial,Helvetica,sans-serif;color:#0f172a;word-break:break-word;">' . $value . '</td>'
			. '</tr>';
	}

	$body = bricareau_email_open( 'Rappel', $title, bricareau_default_lang() )
		. '<p style="margin:0 0 14px;font:15px/1.6 Arial,Helvetica,sans-serif;color:#475569;">'
		. esc_html( sprintf( 'Votre rendez-vous commence dans environ %s.', bricareau_reminder_delay_label( $minutes ) ) )
		. ( $is_test ? ' <strong style="color:#0f172a;">Ceci est un courriel de test, avec un rendez-vous fictif.</strong>' : '' )
		. '</p>'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 22px;">' . $table . '</table>'
		. ( $appointment['url'] ? '<p style="margin:0 0 6px;"><a href="' . esc_url( $appointment['url'] ) . '" style="display:inline-block;padding:12px 22px;border-radius:999px;background:#18448F;color:#ffffff;font:bold 14px Arial,Helvetica,sans-serif;text-decoration:none;">Voir la demande</a></p>' : '' )
		. bricareau_email_close();

	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $appointment['email'] && is_email( $appointment['email'] ) ) {
		$headers[] = 'Reply-To: ' . $appointment['name'] . ' <' . $appointment['email'] . '>';
	}
	return wp_mail( $recipients, $subject, $body, $headers );
}

/**
 * Whether the 5-minute check really runs: state (ok, late, never), message and advice.
 */
function bricareau_reminder_cron_status() {
	$last     = (int) get_option( BRICAREAU_REMINDER_LAST, 0 );
	$age      = $last ? time() - $last : 0;
	$disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;

	if ( ! $last ) {
		$state   = 'never';
		$message = 'Aucune vérification n’a encore eu lieu.';
	} elseif ( $age <= 15 * MINUTE_IN_SECONDS ) {
		$state   = 'ok';
		$message = sprintf( 'Le cron fonctionne : dernière vérification il y a %s (%s).', human_time_diff( $last ), wp_date( 'H:i', $last ) );
	} else {
		$state   = 'late';
		$message = sprintf( 'Le cron est en retard : dernière vérification il y a %s (%s). Les rappels risquent de partir trop tard.', human_time_diff( $last ), wp_date( 'j M H:i', $last ) );
	}

	if ( $disabled ) {
		$source = 'ok' === $state
			? 'WP-Cron est désactivé pour les visiteurs (DISABLE_WP_CRON) : la tâche cron du serveur est donc bien configurée.'
			: 'WP-Cron est désactivé pour les visiteurs (DISABLE_WP_CRON) : ajoutez ou corrigez la tâche cron du serveur, sinon aucun rappel ne part.';
	} else {
		$source = 'WP-Cron se lance aussi aux visites du site : un « fonctionne » peut venir des visiteurs. Pour être sûr que la tâche cron du serveur marche, ajoutez define( \'DISABLE_WP_CRON\', true ); dans wp-config.php : l’indicateur ne dépendra plus que d’elle.';
	}

	return array( 'state' => $state, 'message' => $message, 'source' => $source, 'disabled' => $disabled );
}

// Settings: Réglages > Demandes du site.
add_action(
	'admin_init',
	static function () {
		register_setting(
			'bricareau_requests',
			'bricareau_appointment_reminder',
			array(
				'type'              => 'array',
				'sanitize_callback' => static function ( $value ) {
					$value = (array) $value;
					$delay = (int) ( $value['delay'] ?? 60 );
					return array(
						'enabled' => empty( $value['enabled'] ) ? '0' : '1',
						'delay'   => (string) ( in_array( $delay, bricareau_reminder_delays(), true ) ? $delay : 60 ),
						'email'   => bricareau_sanitize_email_list( $value['email'] ?? '' ),
					);
				},
				'default'           => bricareau_reminder_defaults(),
			)
		);
	}
);

add_action(
	'bricareau_requests_settings',
	static function () {
		$settings = bricareau_reminder_settings();
		$test     = wp_nonce_url( admin_url( 'admin-post.php?action=bricareau_test_reminder' ), 'bricareau_test_reminder' );
		$next     = wp_next_scheduled( BRICAREAU_REMINDER_HOOK );
		?>
		<h2 id="rappels">Rappels de rendez-vous</h2>
		<p>Un courriel vous rappelle chaque rendez-vous pris avec les formulaires « Demande de consultation » et « Planifier un test d'eau », avant l'heure choisie par le client.</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">Rappels</th>
				<td><label><input name="bricareau_appointment_reminder[enabled]" type="checkbox" value="1" <?php checked( $settings['enabled'], '1' ); ?>> M'envoyer un rappel avant chaque rendez-vous</label></td>
			</tr>
			<tr>
				<th scope="row"><label for="bricareau_reminder_delay">Délai</label></th>
				<td>
					<select name="bricareau_appointment_reminder[delay]" id="bricareau_reminder_delay">
						<?php foreach ( bricareau_reminder_delays() as $minutes ) : ?>
							<option value="<?php echo esc_attr( $minutes ); ?>" <?php selected( (int) $settings['delay'], $minutes ); ?>><?php echo esc_html( bricareau_reminder_delay_label( $minutes ) . ' avant' ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">Le rappel part au plus tard 5 minutes après ce moment.</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="bricareau_reminder_email">Courriel du rappel</label></th>
				<td>
					<input name="bricareau_appointment_reminder[email]" id="bricareau_reminder_email" type="text" class="regular-text" value="<?php echo esc_attr( $settings['email'] ); ?>" placeholder="<?php echo esc_attr( bricareau_requests_email() ); ?>">
					<p class="description">Séparez plusieurs adresses par une virgule. Vide : le courriel de réception des demandes est utilisé.</p>
					<p><a class="button button-secondary" href="<?php echo esc_url( $test ); ?>">Envoyer un rappel de test</a></p>
				</td>
			</tr>
		</table>
		<?php
		$status = bricareau_reminder_cron_status();
		$colors = array( 'ok' => 'success', 'late' => 'error', 'never' => 'warning' );
		$cron   = site_url( 'wp-cron.php?doing_wp_cron' );
		?>
		<h3>Tâche planifiée (cron)</h3>
		<div class="notice notice-<?php echo esc_attr( $colors[ $status['state'] ] ); ?> inline"><p><strong><?php echo esc_html( $status['message'] ); ?></strong><?php echo $next ? esc_html( ' Prochaine vérification prévue : ' . wp_date( 'H:i', $next ) . '.' ) : ''; ?></p></div>
		<p class="description"><?php echo esc_html( $status['source'] ); ?></p>
		<p>Les rendez-vous à venir sont vérifiés toutes les 5 minutes. Sur l'hébergement (cPanel &gt; Tâches cron, ou <code>crontab -e</code>), ajoutez&nbsp;:</p>
		<p><code>*/5 * * * * curl -s "<?php echo esc_html( $cron ); ?>" &gt;/dev/null 2&gt;&amp;1</code></p>
		<p class="description">Après l'avoir ajoutée, revenez sur cette page une dizaine de minutes plus tard : l'indicateur doit être vert.</p>
		<?php
	}
);

// "Envoyer un rappel de test": a made-up appointment one delay from now.
add_action(
	'admin_post_bricareau_test_reminder',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'bricareau_test_reminder' );
		$start = time() + (int) bricareau_reminder_settings()['delay'] * MINUTE_IN_SECONDS;
		$sent  = bricareau_send_appointment_reminder(
			array(
				'label'   => 'Consultation',
				'name'    => 'Client exemple',
				'phone'   => BRICAREAU_PHONE_DISPLAY,
				'email'   => '',
				'address' => '123, rue Principale, Montréal',
				'details' => '',
				'url'     => admin_url( 'admin.php?page=bricareau-rendez-vous' ),
			),
			$start,
			true
		);
		wp_safe_redirect( add_query_arg( array( 'page' => 'bricareau-demandes', 'bricareau_test' => $sent ? 'ok' : 'fail' ), admin_url( 'options-general.php' ) ) . '#rappels' );
		exit;
	}
);
