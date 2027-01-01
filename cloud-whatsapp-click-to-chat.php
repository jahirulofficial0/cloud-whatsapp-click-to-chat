<?php
/**
 * Plugin Name:       Cloud WhatsApp Click-to-Chat
 * Plugin URI:        https://github.com/jahirulofficial0/cloud-whatsapp-click-to-chat
 * Description:       Adds a lightweight floating WhatsApp chat button to your WordPress site. No tracking, no cookies, no external scripts.
 * Version:           1.0.0
 * Author:            Md Jahirul Islam, Cloud Tech Digital
 * Author URI:        https://github.com/jahirulofficial0
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       cloud-whatsapp-click-to-chat
 * Requires at least: 5.8
 * Requires PHP:      7.4
 *
 * @package CloudWhatsAppClickToChat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CWCTC_VERSION', '1.0.0' );
define( 'CWCTC_OPTION', 'cwctc_settings' );

/**
 * Default settings.
 *
 * @return array<string,mixed>
 */
function cwctc_defaults() {
	return array(
		'enabled'      => 1,
		'phone'        => '',
		'message'      => 'Hello! I have a question.',
		'button_text'  => 'Chat with us',
		'position'     => 'right',
		'color'        => '#25d366',
		'display'      => 'both',
		'delay'        => 0,
		'show_tooltip' => 1,
	);
}

/**
 * Keep only digits from a phone number and validate its length.
 *
 * WhatsApp click-to-chat requires the full international number
 * (country code + number) with digits only, 7 to 15 digits total.
 *
 * @param string $phone Raw input, may contain +, spaces, dashes or brackets.
 * @return string Digits-only number, or empty string when invalid.
 */
function cwctc_sanitize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( null === $digits ) {
		return '';
	}
	// Drop a leading international "00" prefix, e.g. 00971... becomes 971...
	if ( 0 === strpos( $digits, '00' ) ) {
		$digits = substr( $digits, 2 );
	}
	$length = strlen( $digits );
	if ( $length < 7 || $length > 15 ) {
		return '';
	}
	return $digits;
}

/**
 * Sanitize the full settings array before it is stored.
 *
 * Used as the register_setting() sanitize callback, so every value
 * coming from the settings form passes through here.
 *
 * @param mixed $input Raw submitted values.
 * @return array<string,mixed> Clean settings merged over the defaults.
 */
function cwctc_sanitize_settings( $input ) {
	$defaults = cwctc_defaults();
	$input    = is_array( $input ) ? $input : array();
	$clean    = $defaults;

	$clean['enabled']      = empty( $input['enabled'] ) ? 0 : 1;
	$clean['show_tooltip'] = empty( $input['show_tooltip'] ) ? 0 : 1;
	$clean['phone']        = cwctc_sanitize_phone( isset( $input['phone'] ) ? $input['phone'] : '' );

	$message              = isset( $input['message'] ) ? sanitize_text_field( wp_unslash( $input['message'] ) ) : '';
	$clean['message']     = '' !== $message ? $message : $defaults['message'];
	$button_text          = isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : '';
	$clean['button_text'] = '' !== $button_text ? $button_text : $defaults['button_text'];

	$position          = isset( $input['position'] ) ? sanitize_key( wp_unslash( $input['position'] ) ) : 'right';
	$clean['position'] = in_array( $position, array( 'left', 'right' ), true ) ? $position : 'right';

	$display          = isset( $input['display'] ) ? sanitize_key( wp_unslash( $input['display'] ) ) : 'both';
	$clean['display'] = in_array( $display, array( 'both', 'mobile', 'desktop' ), true ) ? $display : 'both';

	$color          = isset( $input['color'] ) ? sanitize_hex_color( wp_unslash( $input['color'] ) ) : null;
	$clean['color'] = $color ? $color : $defaults['color'];

	$delay          = isset( $input['delay'] ) ? absint( $input['delay'] ) : 0;
	$clean['delay'] = min( $delay, 60 );

	return $clean;
}

/**
 * Current settings merged over the defaults.
 *
 * @return array<string,mixed>
 */
function cwctc_get_settings() {
	$saved = get_option( CWCTC_OPTION, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), cwctc_defaults() );
}

/**
 * Build the WhatsApp click-to-chat URL.
 *
 * @param string $phone   Digits-only international number.
 * @param string $message Pre-filled message text.
 * @return string URL, or empty string when the number is invalid.
 */
function cwctc_build_url( $phone, $message ) {
	$digits = cwctc_sanitize_phone( $phone );
	if ( '' === $digits ) {
		return '';
	}
	$url = 'https://wa.me/' . $digits;
	$message = trim( (string) $message );
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

/**
 * Decide whether the button should render for a given visitor device.
 *
 * @param array<string,mixed> $settings Plugin settings.
 * @param bool                $is_mobile Whether the visitor is on a mobile device.
 * @return bool
 */
function cwctc_should_show( $settings, $is_mobile ) {
	if ( empty( $settings['enabled'] ) ) {
		return false;
	}
	if ( '' === cwctc_sanitize_phone( isset( $settings['phone'] ) ? $settings['phone'] : '' ) ) {
		return false;
	}
	$display = isset( $settings['display'] ) ? $settings['display'] : 'both';
	if ( 'mobile' === $display ) {
		return (bool) $is_mobile;
	}
	if ( 'desktop' === $display ) {
		return ! $is_mobile;
	}
	return true;
}

/**
 * Register the setting and the settings page.
 */
function cwctc_register_settings() {
	register_setting(
		'cwctc_group',
		CWCTC_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'cwctc_sanitize_settings',
			'default'           => cwctc_defaults(),
		)
	);
}
add_action( 'admin_init', 'cwctc_register_settings' );

/**
 * Add the settings page under Settings.
 */
function cwctc_add_settings_page() {
	add_options_page(
		__( 'Cloud WhatsApp Click-to-Chat', 'cloud-whatsapp-click-to-chat' ),
		__( 'WhatsApp Chat', 'cloud-whatsapp-click-to-chat' ),
		'manage_options',
		'cloud-whatsapp-click-to-chat',
		'cwctc_render_settings_page'
	);
}
add_action( 'admin_menu', 'cwctc_add_settings_page' );

/**
 * Render the settings page.
 *
 * Access is limited to users who can manage options, and the form is
 * protected by the nonce that settings_fields() outputs.
 */
function cwctc_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'cloud-whatsapp-click-to-chat' ) );
	}
	$settings = cwctc_get_settings();
	$preview  = cwctc_build_url( $settings['phone'], $settings['message'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Cloud WhatsApp Click-to-Chat', 'cloud-whatsapp-click-to-chat' ); ?></h1>
		<p><?php esc_html_e( 'Add your WhatsApp number in full international format, for example +971 50 123 4567. The button only appears when a valid number is saved.', 'cloud-whatsapp-click-to-chat' ); ?></p>
		<?php if ( '' === $preview && '' !== (string) $settings['phone'] ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'The saved number is not valid, so the button is hidden. Use 7 to 15 digits including the country code.', 'cloud-whatsapp-click-to-chat' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'cwctc_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable button', 'cloud-whatsapp-click-to-chat' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[enabled]" value="1" <?php checked( 1, (int) $settings['enabled'] ); ?> /> <?php esc_html_e( 'Show the floating WhatsApp button', 'cloud-whatsapp-click-to-chat' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="cwctc-phone"><?php esc_html_e( 'WhatsApp number', 'cloud-whatsapp-click-to-chat' ); ?></label></th>
					<td>
						<input type="tel" id="cwctc-phone" class="regular-text" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[phone]" value="<?php echo esc_attr( $settings['phone'] ); ?>" placeholder="+971501234567" autocomplete="off" />
						<p class="description"><?php esc_html_e( 'Country code + number. Spaces, dashes and a leading + are fine; only digits are stored.', 'cloud-whatsapp-click-to-chat' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cwctc-message"><?php esc_html_e( 'Pre-filled message', 'cloud-whatsapp-click-to-chat' ); ?></label></th>
					<td><input type="text" id="cwctc-message" class="regular-text" maxlength="300" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[message]" value="<?php echo esc_attr( $settings['message'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cwctc-button-text"><?php esc_html_e( 'Button label', 'cloud-whatsapp-click-to-chat' ); ?></label></th>
					<td><input type="text" id="cwctc-button-text" class="regular-text" maxlength="60" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[button_text]" value="<?php echo esc_attr( $settings['button_text'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Position', 'cloud-whatsapp-click-to-chat' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[position]" value="right" <?php checked( 'right', $settings['position'] ); ?> /> <?php esc_html_e( 'Bottom right', 'cloud-whatsapp-click-to-chat' ); ?></label>
						&nbsp;
						<label><input type="radio" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[position]" value="left" <?php checked( 'left', $settings['position'] ); ?> /> <?php esc_html_e( 'Bottom left', 'cloud-whatsapp-click-to-chat' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cwctc-color"><?php esc_html_e( 'Button colour', 'cloud-whatsapp-click-to-chat' ); ?></label></th>
					<td><input type="color" id="cwctc-color" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[color]" value="<?php echo esc_attr( $settings['color'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Show on', 'cloud-whatsapp-click-to-chat' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( CWCTC_OPTION ); ?>[display]">
							<option value="both" <?php selected( 'both', $settings['display'] ); ?>><?php esc_html_e( 'Mobile and desktop', 'cloud-whatsapp-click-to-chat' ); ?></option>
							<option value="mobile" <?php selected( 'mobile', $settings['display'] ); ?>><?php esc_html_e( 'Mobile only', 'cloud-whatsapp-click-to-chat' ); ?></option>
							<option value="desktop" <?php selected( 'desktop', $settings['display'] ); ?>><?php esc_html_e( 'Desktop only', 'cloud-whatsapp-click-to-chat' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cwctc-delay"><?php esc_html_e( 'Show delay (seconds)', 'cloud-whatsapp-click-to-chat' ); ?></label></th>
					<td><input type="number" id="cwctc-delay" min="0" max="60" step="1" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[delay]" value="<?php echo esc_attr( (string) (int) $settings['delay'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tooltip label', 'cloud-whatsapp-click-to-chat' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( CWCTC_OPTION ); ?>[show_tooltip]" value="1" <?php checked( 1, (int) $settings['show_tooltip'] ); ?> /> <?php esc_html_e( 'Show the button label next to the icon', 'cloud-whatsapp-click-to-chat' ); ?></label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php if ( '' !== $preview ) : ?>
			<p>
				<?php esc_html_e( 'Test link:', 'cloud-whatsapp-click-to-chat' ); ?>
				<a href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $preview ); ?></a>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Enqueue the front-end assets only when the button will render.
 */
function cwctc_enqueue_assets() {
	$settings = cwctc_get_settings();
	if ( ! cwctc_should_show( $settings, wp_is_mobile() ) ) {
		return;
	}
	wp_enqueue_style(
		'cwctc-button',
		plugins_url( 'assets/button.css', __FILE__ ),
		array(),
		CWCTC_VERSION
	);
	wp_enqueue_script(
		'cwctc-button',
		plugins_url( 'assets/button.js', __FILE__ ),
		array(),
		CWCTC_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'cwctc_enqueue_assets' );

/**
 * Print the floating button in the footer.
 */
function cwctc_render_button() {
	$settings = cwctc_get_settings();
	if ( ! cwctc_should_show( $settings, wp_is_mobile() ) ) {
		return;
	}
	$url = cwctc_build_url( $settings['phone'], $settings['message'] );
	if ( '' === $url ) {
		return;
	}
	$classes = 'cwctc-button cwctc-' . $settings['position'];
	if ( (int) $settings['delay'] > 0 ) {
		$classes .= ' cwctc-hidden';
	}
	?>
	<a class="<?php echo esc_attr( $classes ); ?>"
		href="<?php echo esc_url( $url ); ?>"
		target="_blank"
		rel="noopener noreferrer"
		data-delay="<?php echo esc_attr( (string) (int) $settings['delay'] ); ?>"
		style="--cwctc-color: <?php echo esc_attr( $settings['color'] ); ?>;"
		aria-label="<?php echo esc_attr( $settings['button_text'] ); ?>">
		<svg class="cwctc-icon" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 3C9.4 3 4 8.4 4 15c0 2.4.7 4.7 2 6.7L4 29l7.5-2c1.4.7 2.9 1 4.5 1 6.6 0 12-5.4 12-12S22.6 3 16 3zm0 21.8c-1.5 0-2.9-.4-4.2-1.1l-.3-.2-3.1.8.8-3-.2-.3c-.8-1.3-1.2-2.7-1.2-4.2 0-4.5 3.7-8.2 8.2-8.2s8.2 3.7 8.2 8.2-3.7 8.2-8.2 8.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.2-.6.8-.8 1-.1.2-.3.2-.5.1-2.3-1.1-3.8-2-5.3-4.5-.4-.6.4-.6 1.1-2 .1-.2 0-.4 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.9.9-1.1 2.2-.2 3.9 1.1 2.2 2.5 3.9 4.6 5.2 1.7 1.1 2.4 1.2 3.2 1 .5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2 0-.1-.2-.2-.4-.3z"/></svg>
		<?php if ( ! empty( $settings['show_tooltip'] ) ) : ?>
			<span class="cwctc-label"><?php echo esc_html( $settings['button_text'] ); ?></span>
		<?php endif; ?>
	</a>
	<?php
}
add_action( 'wp_footer', 'cwctc_render_button' );
