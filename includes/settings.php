<?php
/**
 * Settings → Glannexa Connect. Uses the WordPress Settings API, so saving is protected by a nonce
 * (settings_fields) and the manage_options capability (options.php).
 *
 * The page makes no requests to Glannexa. It only shows links the owner can click.
 *
 * @package GlannexaConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the option with its sanitize callback.
 */
function glannexa_connect_register_settings(): void {
	register_setting(
		'glannexa_connect',
		GLANNEXA_CONNECT_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'glannexa_connect_sanitize_settings',
			'default'           => array(
				'site'        => '',
				'environment' => 'production',
			),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'glannexa_connect_register_settings' );

/**
 * Keeps only a valid salon subdomain and a known environment. An invalid address is rejected with a
 * message and the previous value is kept.
 *
 * @param mixed $input Submitted value.
 * @return array{site: string, environment: string}
 */
function glannexa_connect_sanitize_settings( $input ): array {
	$current = glannexa_connect_settings();
	$input   = is_array( $input ) ? $input : array();

	$raw_site = isset( $input['site'] ) ? sanitize_text_field( wp_unslash( (string) $input['site'] ) ) : '';
	$site     = glannexa_connect_normalize_site( $raw_site );
	if ( '' !== $raw_site && '' === $site ) {
		add_settings_error( GLANNEXA_CONNECT_OPTION, 'glannexa_connect_site', __( 'That salon address is not valid. Use the name in your Glannexa address, for example "braidsbyamy" from braidsbyamy.glannexa.com.', 'glannexa-connect' ) );
		$site = $current['site'];
	}

	$environment = isset( $input['environment'] ) ? sanitize_key( (string) $input['environment'] ) : 'production';
	if ( ! array_key_exists( $environment, glannexa_connect_origins() ) ) {
		$environment = 'production';
	}

	return array(
		'site'        => $site,
		'environment' => $environment,
	);
}

/**
 * Adds the page under Settings.
 */
function glannexa_connect_add_settings_page(): void {
	add_options_page(
		__( 'Glannexa Connect', 'glannexa-connect' ),
		__( 'Glannexa Connect', 'glannexa-connect' ),
		'manage_options',
		'glannexa-connect',
		'glannexa_connect_settings_page'
	);
}
add_action( 'admin_menu', 'glannexa_connect_add_settings_page' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function glannexa_connect_action_links( array $links ): array {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=glannexa-connect' ) ) . '">' . esc_html__( 'Settings', 'glannexa-connect' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( GLANNEXA_CONNECT_FILE ), 'glannexa_connect_action_links' );

/**
 * Loads the settings page script (copy buttons, preview) only on this plugin's page.
 *
 * @param string $hook Current admin page.
 */
function glannexa_connect_admin_assets( string $hook ): void {
	if ( 'settings_page_glannexa-connect' !== $hook ) {
		return;
	}
	wp_enqueue_script( 'glannexa-connect' );
	wp_enqueue_script( 'glannexa-connect-admin', GLANNEXA_CONNECT_URL . 'assets/js/admin.js', array(), GLANNEXA_CONNECT_VERSION, array( 'in_footer' => true ) );
	wp_localize_script(
		'glannexa-connect-admin',
		'glannexaConnectAdmin',
		array(
			'copied'     => __( 'Copied!', 'glannexa-connect' ),
			'copy'       => __( 'Copy', 'glannexa-connect' ),
			'copyFailed' => __( 'Select the shortcode and copy it.', 'glannexa-connect' ),
			'loading'    => __( 'Loading the widget from Glannexa…', 'glannexa-connect' ),
			'showing'    => __( 'This is what visitors will see. If a widget is not included in the salon\'s plan, Glannexa shows a button to your Glannexa website in its place.', 'glannexa-connect' ),
			'notShowing' => __( 'This widget is not showing. It may be switched off, not included in the salon\'s plan, or not set up yet (for example no services or team). Visitors see a link to your Glannexa page instead. Glannexa decides this on its side.', 'glannexa-connect' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'glannexa_connect_admin_assets' );

/**
 * "Check my salon address": one request to the public booking widget page, only when the owner clicks
 * the button. It says whether the address answers. It does not log in, and does not prove who owns the
 * salon or which plan it has.
 */
function glannexa_connect_handle_check(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'glannexa-connect' ), 403 );
	}
	check_admin_referer( 'glannexa_connect_check' );

	$settings = glannexa_connect_settings();
	$result   = array(
		'site'        => $settings['site'],
		'environment' => $settings['environment'],
		'status'      => 'invalid',
		'detail'      => '',
	);

	$url = glannexa_connect_widget_url( $settings['site'], 'book' );
	if ( '' !== $url ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'redirection'         => 0,
				'limit_response_size' => 65536,
				'user-agent'          => 'Glannexa Connect for WordPress/' . GLANNEXA_CONNECT_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			$result['status'] = 'unreachable';
			$result['detail'] = $response->get_error_message();
		} else {
			$code             = (int) wp_remote_retrieve_response_code( $response );
			$result['status'] = 200 === $code ? 'found' : ( 404 === $code ? 'not_found' : 'unreachable' );
			$result['detail'] = 'HTTP ' . $code;
		}
	}

	set_transient( 'glannexa_connect_check_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'options-general.php?page=glannexa-connect#glannexa-connect-check' ) );
	exit;
}
add_action( 'admin_post_glannexa_connect_check', 'glannexa_connect_handle_check' );

/**
 * The last check result for this user, if it still matches the saved settings.
 *
 * @return array{status: string, detail: string}|null
 */
function glannexa_connect_last_check(): ?array {
	$result   = get_transient( 'glannexa_connect_check_' . get_current_user_id() );
	$settings = glannexa_connect_settings();
	if ( ! is_array( $result ) || ( $result['site'] ?? '' ) !== $settings['site'] || ( $result['environment'] ?? '' ) !== $settings['environment'] ) {
		return null;
	}
	return array(
		'status' => (string) $result['status'],
		'detail' => (string) $result['detail'],
	);
}

/**
 * The settings page.
 */
function glannexa_connect_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = glannexa_connect_settings();
	$site     = $settings['site'];
	$labels   = array(
		'production' => __( 'Glannexa (glannexa.com)', 'glannexa-connect' ),
		'staging'    => __( 'Glannexa staging (testing only)', 'glannexa-connect' ),
		'local'      => __( 'Local development copy', 'glannexa-connect' ),
	);
	$name     = GLANNEXA_CONNECT_OPTION;
	$check    = glannexa_connect_last_check();
	$messages = array(
		'found'       => array( 'success', __( 'Glannexa answered for this salon address. Your widgets can load. Use Preview below to see each one. This check only looks at the public widget page: it does not sign in to your Glannexa account or check your plan.', 'glannexa-connect' ) ),
		'not_found'   => array( 'error', __( 'Glannexa has no published salon at this address. Check the spelling of your salon address.', 'glannexa-connect' ) ),
		'unreachable' => array( 'warning', __( 'Glannexa could not be reached from this website right now. Try again in a few minutes. Visitors still see a link to your booking page.', 'glannexa-connect' ) ),
		'invalid'     => array( 'error', __( 'Save a valid salon address first.', 'glannexa-connect' ) ),
	);
	$plans    = array(
		'all'  => __( 'All plans. On Free, the widget shows "Powered by Glannexa".', 'glannexa-connect' ),
		'paid' => __( 'Professional and Premium. On Free, visitors see a button to your Glannexa website instead.', 'glannexa-connect' ),
		'link' => __( 'All plans. A simple link to your Glannexa booking page.', 'glannexa-connect' ),
	);
	$titles   = array(
		'glannexa_booking'  => __( 'Booking widget', 'glannexa-connect' ),
		'glannexa_services' => __( 'Services and prices', 'glannexa-connect' ),
		'glannexa_gallery'  => __( 'Hairstyle gallery', 'glannexa-connect' ),
		'glannexa_book_now' => __( 'Book Now button', 'glannexa-connect' ),
	);
	$options  = array(
		'glannexa_booking'  => __( 'No options.', 'glannexa-connect' ),
		'glannexa_services' => __( 'layout="list" or "cards" · photos="yes" or "no" · book="yes" or "no"', 'glannexa-connect' ),
		'glannexa_gallery'  => __( 'columns="2", "3" or "4" · limit="1" to "60" · book="yes" or "no"', 'glannexa-connect' ),
		'glannexa_book_now' => __( 'label="Book Now" (up to 40 characters)', 'glannexa-connect' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Glannexa Connect', 'glannexa-connect' ); ?></h1>
		<p><?php esc_html_e( 'Show your Glannexa online booking, services and gallery on this website. Your services, prices, availability, bookings and plan stay in your Glannexa account.', 'glannexa-connect' ); ?></p>

		<div class="glannexa-connect-onboarding" style="display:flex;flex-wrap:wrap;gap:16px;margin:16px 0">
			<div class="card" style="flex:1 1 320px;max-width:none;margin:0">
				<h2><?php esc_html_e( 'New to Glannexa?', 'glannexa-connect' ); ?></h2>
				<p><?php esc_html_e( 'Create a free Glannexa salon account. No card needed. The Free plan includes online booking, your client calendar and a free salon address like yourname.glannexa.com.', 'glannexa-connect' ); ?></p>
				<p><a class="button button-primary" id="glannexa-connect-signup" href="<?php echo esc_url( glannexa_connect_origin() . '/signup' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create a Free Glannexa Account', 'glannexa-connect' ); ?></a></p>
				<ol>
					<li><?php esc_html_e( 'Sign up with your email or Google (it opens in a new tab).', 'glannexa-connect' ); ?></li>
					<li><?php esc_html_e( 'Follow the setup: your services and prices, your opening hours, then publish your salon.', 'glannexa-connect' ); ?></li>
					<li><?php esc_html_e( 'In your Glannexa dashboard, make sure online booking is on and note your salon address (yourname.glannexa.com).', 'glannexa-connect' ); ?></li>
					<li><?php esc_html_e( 'Come back to this page, type your salon address below and save.', 'glannexa-connect' ); ?></li>
				</ol>
			</div>
			<div class="card" style="flex:1 1 320px;max-width:none;margin:0">
				<h2><?php esc_html_e( 'Already have a Glannexa account?', 'glannexa-connect' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Type your salon address below and save.', 'glannexa-connect' ); ?></li>
					<li><?php esc_html_e( 'Click "Check my salon address", then Preview your widgets.', 'glannexa-connect' ); ?></li>
					<li><?php esc_html_e( 'Add a widget to a page: in the block editor, add a Glannexa block (search "Glannexa"); in the classic editor, paste a shortcode; in Elementor, drag a Glannexa widget from the Glannexa Connect category (search "Glannexa").', 'glannexa-connect' ); ?></li>
				</ol>
				<p class="description"><?php esc_html_e( 'Your salon address is public, like a link to your booking page. Entering it does not sign in to Glannexa and does not prove who owns the salon. Web designers can set this up for a salon that already has a Glannexa account.', 'glannexa-connect' ); ?></p>
			</div>
		</div>

		<div class="notice notice-info inline glannexa-connect-domain-note"><p>
			<strong><?php esc_html_e( 'Keep your own website and domain.', 'glannexa-connect' ); ?></strong>
			<?php esc_html_e( 'The booking widget and Book Now button work on this website, with your own domain (for example www.royalbraids.com), on every Glannexa plan, Free included. You don\'t need to move your website or change any DNS settings. This is different from Glannexa\'s paid "own domain" option, which puts a website hosted by Glannexa on your domain.', 'glannexa-connect' ); ?>
		</p></div>

		<h3><?php esc_html_e( 'What each Glannexa plan shows here', 'glannexa-connect' ); ?></h3>
		<ul style="list-style:disc;padding-left:20px">
			<li><?php esc_html_e( 'Free: booking widget (with "Powered by Glannexa") and Book Now button.', 'glannexa-connect' ); ?></li>
			<li><?php esc_html_e( 'Professional and Premium: everything in Free, plus the services and prices widget and the hairstyle gallery widget.', 'glannexa-connect' ); ?></li>
		</ul>

		<form action="options.php" method="post">
			<?php settings_fields( 'glannexa_connect' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="glannexa-connect-site"><?php esc_html_e( 'Salon address', 'glannexa-connect' ); ?></label></th>
					<td>
						<input name="<?php echo esc_attr( $name ); ?>[site]" id="glannexa-connect-site" type="text" class="regular-text" value="<?php echo esc_attr( $site ); ?>" placeholder="braidsbyamy" autocomplete="off" spellcheck="false" />
						<p class="description"><?php esc_html_e( 'The name in your Glannexa website address. For braidsbyamy.glannexa.com, type braidsbyamy. You can also paste the whole address.', 'glannexa-connect' ); ?></p>
					</td>
				</tr>
				<?php if ( count( glannexa_connect_origins() ) > 1 ) : ?>
				<tr>
					<th scope="row"><label for="glannexa-connect-environment"><?php esc_html_e( 'Glannexa server', 'glannexa-connect' ); ?></label></th>
					<td>
						<select name="<?php echo esc_attr( $name ); ?>[environment]" id="glannexa-connect-environment">
							<?php foreach ( glannexa_connect_origins() as $key => $origin ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['environment'], $key ); ?>><?php echo esc_html( ( $labels[ $key ] ?? $key ) . ' — ' . $origin ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Keep "Glannexa (glannexa.com)" unless Glannexa support asks you to test.', 'glannexa-connect' ); ?></p>
					</td>
				</tr>
				<?php endif; ?>
			</table>
			<?php submit_button(); ?>
		</form>

		<?php if ( '' !== $site ) : ?>
		<h2 id="glannexa-connect-check"><?php esc_html_e( 'Check your salon address', 'glannexa-connect' ); ?></h2>
		<?php if ( $check && isset( $messages[ $check['status'] ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $messages[ $check['status'] ][0] ); ?> inline glannexa-connect-check-result" data-status="<?php echo esc_attr( $check['status'] ); ?>"><p><?php echo esc_html( $messages[ $check['status'] ][1] ); ?><?php if ( 'unreachable' === $check['status'] && '' !== $check['detail'] ) : ?> <code><?php echo esc_html( $check['detail'] ); ?></code><?php endif; ?></p></div>
		<?php endif; ?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="glannexa_connect_check" />
			<?php wp_nonce_field( 'glannexa_connect_check' ); ?>
			<p><?php esc_html_e( 'Asks Glannexa once whether your booking widget page answers. Nothing is sent except your salon address.', 'glannexa-connect' ); ?></p>
			<?php submit_button( __( 'Check my salon address', 'glannexa-connect' ), 'secondary', 'glannexa-connect-check-button', false ); ?>
		</form>

		<h2><?php esc_html_e( 'Your shortcodes', 'glannexa-connect' ); ?></h2>
		<p><?php esc_html_e( 'Copy a shortcode and paste it into any page or post. You can use several on the same page.', 'glannexa-connect' ); ?></p>
		<table class="widefat striped glannexa-connect-shortcodes">
			<thead><tr>
				<th><?php esc_html_e( 'Widget', 'glannexa-connect' ); ?></th>
				<th><?php esc_html_e( 'Shortcode', 'glannexa-connect' ); ?></th>
				<th><?php esc_html_e( 'Available on', 'glannexa-connect' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php foreach ( glannexa_connect_shortcodes() as $tag => $code ) : ?>
				<?php
				$preview = 'book_now' === $code['widget'] ? '' : glannexa_connect_widget_url( $site, $code['widget'] );
				$height  = 'book_now' === $code['widget'] ? 0 : glannexa_connect_widgets()[ $code['widget'] ];
				?>
				<tr>
					<td><strong><?php echo esc_html( $titles[ $tag ] ); ?></strong><br /><span class="description"><?php echo esc_html( $options[ $tag ] ); ?></span></td>
					<td><code class="glannexa-connect-code">[<?php echo esc_html( $tag ); ?>]</code></td>
					<td><?php echo esc_html( $plans[ $code['plans'] ] ); ?></td>
					<td style="white-space:nowrap">
						<button type="button" class="button glannexa-connect-copy" data-copy="<?php echo esc_attr( '[' . $tag . ']' ); ?>"><?php esc_html_e( 'Copy', 'glannexa-connect' ); ?></button>
						<?php if ( '' !== $preview ) : ?>
							<button type="button" class="button glannexa-connect-preview" data-src="<?php echo esc_url( $preview ); ?>" data-height="<?php echo (int) $height; ?>" data-title="<?php echo esc_attr( $titles[ $tag ] ); ?>"><?php esc_html_e( 'Preview', 'glannexa-connect' ); ?></button>
						<?php else : ?>
							<a class="button" href="<?php echo esc_url( glannexa_connect_booking_page_url( $site ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open link', 'glannexa-connect' ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Plan rules are applied by Glannexa every time a widget loads, so changing plan never needs changes here.', 'glannexa-connect' ); ?></p>

		<div id="glannexa-connect-preview-box" hidden>
			<h2 id="glannexa-connect-preview-title"></h2>
			<p id="glannexa-connect-preview-status" class="description" role="status"></p>
			<div class="glannexa-connect" style="max-width:900px;border:1px solid #dcdcde;background:#fff">
				<iframe id="glannexa-connect-preview" class="glannexa-connect__frame" title="" style="width:100%;height:700px;border:0;display:block"></iframe>
			</div>
		</div>
		<?php else : ?>
		<h2><?php esc_html_e( 'Your shortcodes', 'glannexa-connect' ); ?></h2>
		<p><?php esc_html_e( 'Save your salon address first. Then your shortcodes, a check and a preview appear here.', 'glannexa-connect' ); ?></p>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Privacy', 'glannexa-connect' ); ?></h2>
		<p><?php esc_html_e( 'Widgets are loaded from Glannexa in your visitors\' browsers, only on pages where you add them. This plugin stores only your salon address. Your server contacts Glannexa only when you click "Check my salon address". No tracking is added.', 'glannexa-connect' ); ?></p>
	</div>
	<?php
}
