<?php
/**
 * Standalone tests for the pure helper functions.
 *
 * No WordPress install needed: the few WordPress functions the plugin
 * calls at load time are stubbed below. Run with:
 *
 *     php tests/test-plugin.php
 *
 * Exits with code 0 when every check passes, 1 otherwise.
 */

error_reporting( E_ALL );

define( 'ABSPATH', __DIR__ . '/' );

// --- Minimal WordPress stubs (load-time + sanitize helpers only) ---
$GLOBALS['cwctc_test_option'] = array();
function add_action() {}
function get_option( $key, $default = false ) {
	return isset( $GLOBALS['cwctc_test_option'][ $key ] ) ? $GLOBALS['cwctc_test_option'][ $key ] : $default;
}
function wp_parse_args( $args, $defaults ) {
	return array_merge( $defaults, is_array( $args ) ? $args : array() );
}
function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}
function sanitize_text_field( $value ) {
	return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $value ) ) );
}
function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $value ) );
}
function sanitize_hex_color( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ? $value : null;
}
function absint( $value ) {
	return abs( (int) $value );
}

require dirname( __DIR__ ) . '/cloud-whatsapp-click-to-chat.php';

$passed = 0;
$failed = 0;
function check( $label, $actual, $expected ) {
	global $passed, $failed;
	if ( $actual === $expected ) {
		$passed++;
		echo "PASS  {$label}\n";
	} else {
		$failed++;
		echo "FAIL  {$label}\n";
		echo '      expected: ' . var_export( $expected, true ) . "\n";
		echo '      actual:   ' . var_export( $actual, true ) . "\n";
	}
}

// Phone sanitizing.
check( 'phone: + and spaces stripped', cwctc_sanitize_phone( '+971 50 123 4567' ), '971501234567' );
check( 'phone: dashes and brackets stripped', cwctc_sanitize_phone( '(880) 1712-345678' ), '8801712345678' );
check( 'phone: 00 prefix dropped', cwctc_sanitize_phone( '00971501234567' ), '971501234567' );
check( 'phone: too short rejected', cwctc_sanitize_phone( '12345' ), '' );
check( 'phone: too long rejected', cwctc_sanitize_phone( '1234567890123456' ), '' );
check( 'phone: letters only rejected', cwctc_sanitize_phone( 'call-me' ), '' );
check( 'phone: empty rejected', cwctc_sanitize_phone( '' ), '' );

// URL building.
check(
	'url: number + encoded message',
	cwctc_build_url( '+971 50 123 4567', 'Hello! Price please?' ),
	'https://wa.me/971501234567?text=Hello%21%20Price%20please%3F'
);
check( 'url: no message', cwctc_build_url( '971501234567', '' ), 'https://wa.me/971501234567' );
check( 'url: invalid number gives empty', cwctc_build_url( '123', 'hi' ), '' );

// Settings sanitizing (security: bad values fall back to safe defaults).
$clean = cwctc_sanitize_settings(
	array(
		'enabled'      => '1',
		'phone'        => '+971 50 123 4567',
		'message'      => '  <b>Hi</b>   there ',
		'button_text'  => '',
		'position'     => 'top"><script>',
		'color'        => 'red; background:url(evil)',
		'display'      => 'everywhere',
		'delay'        => '999',
		'show_tooltip' => '0',
	)
);
check( 'settings: enabled cast', $clean['enabled'], 1 );
check( 'settings: phone cleaned', $clean['phone'], '971501234567' );
check( 'settings: message tags stripped', $clean['message'], 'Hi there' );
check( 'settings: empty label falls back', $clean['button_text'], 'Chat with us' );
check( 'settings: bad position falls back', $clean['position'], 'right' );
check( 'settings: bad colour falls back', $clean['color'], '#25d366' );
check( 'settings: bad display falls back', $clean['display'], 'both' );
check( 'settings: delay capped at 60', $clean['delay'], 60 );
check( 'settings: tooltip off', $clean['show_tooltip'], 0 );

$clean2 = cwctc_sanitize_settings(
	array(
		'position' => 'left',
		'color'    => '#128c7e',
		'display'  => 'mobile',
		'delay'    => '-5',
	)
);
check( 'settings: left kept', $clean2['position'], 'left' );
check( 'settings: valid colour kept', $clean2['color'], '#128c7e' );
check( 'settings: mobile kept', $clean2['display'], 'mobile' );
check( 'settings: negative delay becomes 5 via absint', $clean2['delay'], 5 );
check( 'settings: missing enabled means off', $clean2['enabled'], 0 );
check( 'settings: non-array input safe', cwctc_sanitize_settings( 'junk' )['position'], 'right' );

// Display decision.
$base = cwctc_defaults();
$base['phone'] = '971501234567';
check( 'show: both on mobile', cwctc_should_show( $base, true ), true );
check( 'show: both on desktop', cwctc_should_show( $base, false ), true );

$mobile_only            = $base;
$mobile_only['display'] = 'mobile';
check( 'show: mobile-only on mobile', cwctc_should_show( $mobile_only, true ), true );
check( 'show: mobile-only on desktop', cwctc_should_show( $mobile_only, false ), false );

$desktop_only            = $base;
$desktop_only['display'] = 'desktop';
check( 'show: desktop-only on desktop', cwctc_should_show( $desktop_only, false ), true );
check( 'show: desktop-only on mobile', cwctc_should_show( $desktop_only, true ), false );

$disabled            = $base;
$disabled['enabled'] = 0;
check( 'show: disabled hides', cwctc_should_show( $disabled, true ), false );

$no_phone          = $base;
$no_phone['phone'] = '';
check( 'show: no number hides', cwctc_should_show( $no_phone, true ), false );

echo "\n{$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
