<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MCSSW_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'mcssw_widget',
			__( 'Minecraft Server Status', 'ventro-server-status-for-minecraft' ),
			array( 'description' => __( 'Shows whether your Minecraft server is online and how many players are on it.', 'ventro-server-status-for-minecraft' ) )
		);
	}

	public function widget( $args, $instance ) {
		wp_enqueue_style( 'mcssw' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $instance['title'] ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo mcssw_render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside mcssw_render().
			array(
				'address' => isset( $instance['address'] ) ? $instance['address'] : '',
				'name'    => isset( $instance['name'] ) ? $instance['name'] : '',
				'motd'    => ! empty( $instance['motd'] ),
				'badge'   => ! empty( $instance['badge'] ),
				'credit'  => ! empty( $instance['credit'] ),
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$instance = wp_parse_args( (array) $instance, array( 'title' => '', 'address' => '', 'name' => '', 'motd' => 1, 'badge' => 0, 'credit' => 0 ) );
		$fields   = array(
			'title'   => __( 'Title', 'ventro-server-status-for-minecraft' ),
			'address' => __( 'Server address (play.example.com or play.example.com:25566)', 'ventro-server-status-for-minecraft' ),
			'name'    => __( 'Display name (optional)', 'ventro-server-status-for-minecraft' ),
		);
		foreach ( $fields as $key => $label ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s" /></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_html( $label ),
				esc_attr( $this->get_field_name( $key ) ),
				esc_attr( $instance[ $key ] )
			);
		}
		$checks = array(
			'motd'   => __( 'Show the MOTD', 'ventro-server-status-for-minecraft' ),
			'badge'  => __( 'Show a status badge image instead of text', 'ventro-server-status-for-minecraft' ),
			'credit' => __( 'Show a small "Server status by VentroHosting" link (off by default)', 'ventro-server-status-for-minecraft' ),
		);
		foreach ( $checks as $key => $label ) {
			printf(
				'<p><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> <label for="%1$s">%4$s</label></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_attr( $this->get_field_name( $key ) ),
				checked( ! empty( $instance[ $key ] ), true, false ),
				esc_html( $label )
			);
		}
	}

	public function update( $new_instance, $old_instance ) {
		return array(
			'title'   => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ),
			'address' => mcssw_clean_address( isset( $new_instance['address'] ) ? $new_instance['address'] : '' ),
			'name'    => sanitize_text_field( isset( $new_instance['name'] ) ? $new_instance['name'] : '' ),
			'motd'    => empty( $new_instance['motd'] ) ? 0 : 1,
			'badge'   => empty( $new_instance['badge'] ) ? 0 : 1,
			'credit'  => empty( $new_instance['credit'] ) ? 0 : 1,
		);
	}
}
