<?php
/**
 * Plugin Name:       Ventro Server Status for Minecraft
 * Plugin URI:        https://ventrohosting.com/tools/minecraft-server-status
 * Description:       Shows the live status of a Minecraft Java server (online, players, version, MOTD) with a shortcode, a widget or a status badge. Uses the free VentroHosting status API.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            VentroHosting
 * Author URI:        https://ventrohosting.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ventro-server-status-for-minecraft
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
		return new WP_Error( 'invalid', __( 'Invalid server address.', 'ventro-server-status-for-minecraft' ) );
	}
	$key    = 'mcssw_' . md5( $address );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return is_array( $cached ) ? $cached : new WP_Error( 'unavailable', __( 'Status is currently unavailable.', 'ventro-server-status-for-minecraft' ) );
	}
	$response = wp_remote_get(
		add_query_arg( 'adresse', rawurlencode( $address ), MCSSW_API ),
		array(
			'timeout'    => 8,
			'user-agent' => 'ventro-server-status-for-minecraft/' . MCSSW_VERSION . '; ' . home_url(),
			'headers'    => array( 'Accept' => 'application/json' ),
		)
	);
	$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || empty( $body['ok'] ) ) {
		set_transient( $key, 'fail', MINUTE_IN_SECONDS );
		return new WP_Error( 'unavailable', __( 'Status is currently unavailable.', 'ventro-server-status-for-minecraft' ) );
	}
	$players = isset( $body['players'] ) && is_numeric( $body['players'] ) ? (int) $body['players'] : null;
	$max     = isset( $body['max'] ) && is_numeric( $body['max'] ) ? (int) $body['max'] : null;
	$lines   = array();
	if ( isset( $body['motdText'] ) && is_string( $body['motdText'] ) ) {
		foreach ( preg_split( '/\R/', $body['motdText'] ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$lines[] = $line;
			}
		}
	}
	$data = array(
		'online'  => ! empty( $body['online'] ),
		'players' => $players,
		'max'     => $max,
		'percent' => ( null !== $players && $max ) ? min( 100, max( 0, (int) round( $players / $max * 100 ) ) ) : null,
		'version' => isset( $body['version'] ) && is_string( $body['version'] ) ? trim( preg_replace( '/^Requires\s+/i', '', $body['version'] ) ) : '',
		'motd'    => implode( "\n", $lines ),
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
		return current_user_can( 'edit_posts' ) ? '<p class="vmcs-note">' . esc_html__( 'Minecraft Server Status: please set a valid address, for example play.example.com.', 'ventro-server-status-for-minecraft' ) . '</p>' : '';
	}
	$label = '' !== $args['name'] ? $args['name'] : $address;
	if ( $args['badge'] ) {
		$out = '<div class="vmcs-badgewrap"><img class="vmcs-badge" src="' . esc_url( MCSSW_BADGE . rawurlencode( $address ) . '.svg' ) . '" alt="' . esc_attr( sprintf( /* translators: %s: server name */ __( 'Status of %s', 'ventro-server-status-for-minecraft' ), $label ) ) . '" loading="lazy" /></div>';
	} else {
		$s      = mcssw_get_status( $address );
		$online = ! is_wp_error( $s ) && $s['online'];
		$out    = '<div class="vmcs ' . ( $online ? 'vmcs--online' : 'vmcs--offline' ) . '"><div class="vmcs-head"><span class="vmcs-dot" aria-hidden="true"></span><span class="vmcs-name">' . esc_html( $label ) . '</span>';
		if ( ! is_wp_error( $s ) ) {
			$out .= '<span class="vmcs-state">' . esc_html( $s['online'] ? __( 'Online', 'ventro-server-status-for-minecraft' ) : __( 'Offline', 'ventro-server-status-for-minecraft' ) ) . '</span>';
		}
		$out .= '</div>';
		if ( is_wp_error( $s ) ) {
			$out .= '<p class="vmcs-note">' . esc_html( $s->get_error_message() ) . '</p>';
		} elseif ( $s['online'] ) {
			if ( null !== $s['players'] ) {
				$out .= '<div class="vmcs-players"><span class="vmcs-count"><b>' . esc_html( number_format_i18n( $s['players'] ) ) . '</b>' . ( null !== $s['max'] ? ' / ' . esc_html( number_format_i18n( $s['max'] ) ) : '' ) . '</span><span class="vmcs-label">' . esc_html__( 'Players', 'ventro-server-status-for-minecraft' ) . '</span></div>';
				if ( null !== $s['percent'] ) {
					$out .= '<div class="vmcs-bar" role="presentation"><i style="width:' . (int) $s['percent'] . '%"></i></div>';
				}
			}
			if ( '' !== $s['version'] ) {
				$out .= '<div class="vmcs-meta"><span class="vmcs-chip">' . esc_html( sprintf( /* translators: %s: Minecraft version */ __( 'Version: %s', 'ventro-server-status-for-minecraft' ), $s['version'] ) ) . '</span></div>';
			}
			if ( $args['motd'] && '' !== $s['motd'] ) {
				$out .= '<pre class="vmcs-motd">' . esc_html( $s['motd'] ) . '</pre>';
			}
		}
		$out .= '</div>';
	}
	if ( $args['credit'] ) {
		$out .= '<p class="vmcs-note"><a href="https://ventrohosting.com/tools/minecraft-server-status" target="_blank" rel="noopener">' . esc_html__( 'Server status by VentroHosting', 'ventro-server-status-for-minecraft' ) . '</a></p>';
	}
	return $out;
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
