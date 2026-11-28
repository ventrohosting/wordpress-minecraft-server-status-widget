<?php
/**
 * Plugin Name:       Minecraft Server Status Widget
 * Plugin URI:        https://ventrohosting.com/tools/minecraft-server-status
 * Description:       Shows the live status of a Minecraft Java server (online, players, version, MOTD) with a shortcode, a widget or a status badge. Uses the free VentroHosting status API.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            VentroHosting
 * Author URI:        https://ventrohosting.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       minecraft-server-status-widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCSSW_VERSION', '1.0.0' );
define( 'MCSSW_API', 'https://ventrohosting.com/api/tools/minecraft-status' );
define( 'MCSSW_BADGE', 'https://ventrohosting.com/badge/' );

/**
 * Valid "host" or "host:port" (letters, digits, dots, hyphens; port 1-65535). Empty string if not valid.
 */
function mcssw_clean_address( $address ) {
	$address = strtolower( trim( (string) $address ) );
	if ( ! preg_match( '/^[a-z0-9]([a-z0-9.\-]{0,251}[a-z0-9])?(:\d{1,5})?$/', $address ) ) {
		return '';
	}
	if ( strpos( $address, ':' ) !== false ) {
		$port = (int) substr( strrchr( $address, ':' ), 1 );
		if ( $port < 1 || $port > 65535 ) {
			return '';
		}
	}
	return $address;
}

/**
 * Status data from the API, cached for 5 minutes (also failures, for 1 minute). Returns array or WP_Error.
 */
function mcssw_get_status( $address ) {
	$address = mcssw_clean_address( $address );
	if ( '' === $address ) {
		return new WP_Error( 'invalid', __( 'Invalid server address.', 'minecraft-server-status-widget' ) );
	}
	$key    = 'mcssw_' . md5( $address );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return is_array( $cached ) ? $cached : new WP_Error( 'unavailable', __( 'Status is currently unavailable.', 'minecraft-server-status-widget' ) );
	}
	$response = wp_remote_get(
		add_query_arg( 'adresse', rawurlencode( $address ), MCSSW_API ),
		array(
			'timeout'    => 8,
			'user-agent' => 'minecraft-server-status-widget/' . MCSSW_VERSION . '; ' . home_url(),
			'headers'    => array( 'Accept' => 'application/json' ),
		)
	);
	$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || empty( $body['ok'] ) ) {
		set_transient( $key, 'fail', MINUTE_IN_SECONDS );
		return new WP_Error( 'unavailable', __( 'Status is currently unavailable.', 'minecraft-server-status-widget' ) );
	}
	$data = array(
		'online'  => ! empty( $body['online'] ),
		'players' => isset( $body['players'] ) && is_numeric( $body['players'] ) ? (int) $body['players'] : null,
		'max'     => isset( $body['max'] ) && is_numeric( $body['max'] ) ? (int) $body['max'] : null,
		'version' => isset( $body['version'] ) && is_string( $body['version'] ) ? $body['version'] : '',
		'motd'    => isset( $body['motdText'] ) && is_string( $body['motdText'] ) ? $body['motdText'] : '',
		'latency' => isset( $body['latencyMs'] ) && is_numeric( $body['latencyMs'] ) ? (int) $body['latencyMs'] : null,
	);
	set_transient( $key, $data, 5 * MINUTE_IN_SECONDS );
	return $data;
}

/**
 * HTML of the status box. $args: address, name, motd (bool), badge (bool), credit (bool).
 */
function mcssw_render( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'address' => '',
			'name'    => '',
			'motd'    => true,
			'badge'   => false,
			'credit'  => false,
		)
	);
	$address = mcssw_clean_address( $args['address'] );
	if ( '' === $address ) {
		return current_user_can( 'edit_posts' ) ? '<p class="mcssw mcssw-error">' . esc_html__( 'Minecraft Server Status: please set a valid address, for example play.example.com.', 'minecraft-server-status-widget' ) . '</p>' : '';
	}
	$label = '' !== $args['name'] ? $args['name'] : $address;
	$out   = '<div class="mcssw">';
	if ( $args['badge'] ) {
		$out .= '<img class="mcssw-badge" src="' . esc_url( MCSSW_BADGE . rawurlencode( $address ) . '.svg' ) . '" alt="' . esc_attr( sprintf( /* translators: %s: server name */ __( 'Status of %s', 'minecraft-server-status-widget' ), $label ) ) . '" loading="lazy" />';
	} else {
		$s = mcssw_get_status( $address );
		if ( is_wp_error( $s ) ) {
			$out .= '<p class="mcssw-line"><strong>' . esc_html( $label ) . '</strong>: ' . esc_html( $s->get_error_message() ) . '</p>';
		} else {
			$state = $s['online'] ? __( 'Online', 'minecraft-server-status-widget' ) : __( 'Offline', 'minecraft-server-status-widget' );
			$out  .= '<p class="mcssw-line"><span class="mcssw-dot mcssw-' . ( $s['online'] ? 'on' : 'off' ) . '" aria-hidden="true"></span><strong>' . esc_html( $label ) . '</strong> <span class="mcssw-state">' . esc_html( $state ) . '</span></p>';
			if ( $s['online'] ) {
				$bits = array();
				if ( null !== $s['players'] ) {
					$bits[] = esc_html( sprintf( /* translators: 1: players online, 2: max players */ __( 'Players: %1$s / %2$s', 'minecraft-server-status-widget' ), number_format_i18n( $s['players'] ), null !== $s['max'] ? number_format_i18n( $s['max'] ) : '?' ) );
				}
				if ( '' !== $s['version'] ) {
					$bits[] = esc_html( sprintf( /* translators: %s: Minecraft version */ __( 'Version: %s', 'minecraft-server-status-widget' ), $s['version'] ) );
				}
				if ( $bits ) {
					$out .= '<p class="mcssw-meta">' . implode( ' · ', $bits ) . '</p>';
				}
				if ( $args['motd'] && '' !== $s['motd'] ) {
					$out .= '<p class="mcssw-motd">' . nl2br( esc_html( preg_replace( '/\s+\n/', "\n", trim( $s['motd'] ) ) ) ) . '</p>';
				}
			}
		}
	}
	if ( $args['credit'] ) {
		$out .= '<p class="mcssw-credit"><a href="https://ventrohosting.com/tools/minecraft-server-status" target="_blank" rel="noopener">' . esc_html__( 'Server status by VentroHosting', 'minecraft-server-status-widget' ) . '</a></p>';
	}
	return $out . '</div>';
}

function mcssw_boolish( $v ) {
	return in_array( strtolower( (string) $v ), array( '1', 'true', 'yes', 'on' ), true );
}

/** [minecraft_status address="play.example.com" name="My Server" motd="yes" badge="no" credit="no"] */
function mcssw_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'address' => '',
			'name'    => '',
			'motd'    => 'yes',
			'badge'   => 'no',
			'credit'  => 'no',
		),
		$atts,
		'minecraft_status'
	);
	wp_enqueue_style( 'mcssw' );
	return mcssw_render(
		array(
			'address' => $atts['address'],
			'name'    => sanitize_text_field( $atts['name'] ),
			'motd'    => mcssw_boolish( $atts['motd'] ),
			'badge'   => mcssw_boolish( $atts['badge'] ),
			'credit'  => mcssw_boolish( $atts['credit'] ),
		)
	);
}
add_shortcode( 'minecraft_status', 'mcssw_shortcode' );

function mcssw_register_assets() {
	wp_register_style( 'mcssw', plugins_url( 'style.css', __FILE__ ), array(), MCSSW_VERSION );
}
add_action( 'wp_enqueue_scripts', 'mcssw_register_assets' );

require_once __DIR__ . '/class-mcssw-widget.php';
function mcssw_register_widget() {
	register_widget( 'MCSSW_Widget' );
}
add_action( 'widgets_init', 'mcssw_register_widget' );
