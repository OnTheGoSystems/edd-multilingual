<?php

class Test_Site {

	/** @var array<string, array<int, array<int, array{0: callable, 1: int}>>> */
	public static $hooks = array();

	/** @var array<int, array> */
	public static $actions = array();

	/** @var array<string, mixed> */
	public static $options = array();

	/** @var array<int, array<string, mixed>> */
	public static $post_meta = array();

	public static function reset() {
		self::$hooks     = array();
		self::$actions   = array();
		self::$options   = array();
		self::$post_meta = array();
	}

	/**
	 * @param string $hook_name
	 *
	 * @return array<int, array>
	 */
	public static function actions_named( $hook_name ) {
		return array_values(
			array_filter(
				self::$actions,
				function ( $action ) use ( $hook_name ) {
					return $action[0] === $hook_name;
				}
			)
		);
	}
}

function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
	Test_Site::$hooks[ $hook_name ][ $priority ][] = array( $callback, $accepted_args );
	ksort( Test_Site::$hooks[ $hook_name ] );

	return true;
}

function add_action( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $hook_name, $callback, $priority, $accepted_args );
}

function apply_filters( $hook_name, $value, ...$args ) {
	if ( empty( Test_Site::$hooks[ $hook_name ] ) ) {
		return $value;
	}

	foreach ( Test_Site::$hooks[ $hook_name ] as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$value = call_user_func_array( $callback[0], array_slice( array_merge( array( $value ), $args ), 0, $callback[1] ) );
		}
	}

	return $value;
}

function do_action( $hook_name, ...$args ) {
	Test_Site::$actions[] = array_merge( array( $hook_name ), $args );

	if ( empty( Test_Site::$hooks[ $hook_name ] ) ) {
		return;
	}

	foreach ( Test_Site::$hooks[ $hook_name ] as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			call_user_func_array( $callback[0], array_slice( $args, 0, $callback[1] ) );
		}
	}
}

function get_option( $option, $default_value = false ) {
	return array_key_exists( $option, Test_Site::$options ) ? apply_filters( "option_{$option}", Test_Site::$options[ $option ] ) : $default_value;
}

function update_option( $option, $value, $autoload = null ) {
	Test_Site::$options[ $option ] = $value;

	return true;
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	return isset( Test_Site::$post_meta[ $post_id ][ $key ] ) ? Test_Site::$post_meta[ $post_id ][ $key ] : '';
}

function update_post_meta( $post_id, $meta_key, $meta_value ) {
	Test_Site::$post_meta[ $post_id ][ $meta_key ] = $meta_value;

	return true;
}

function is_email( $email ) {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
}

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return htmlspecialchars_decode( $text, $quote_style );
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function remove_action( $hook_name, $callback, $priority = 10 ) {
	if ( empty( Test_Site::$hooks[ $hook_name ][ $priority ] ) ) {
		return false;
	}

	Test_Site::$hooks[ $hook_name ][ $priority ] = array_values(
		array_filter(
			Test_Site::$hooks[ $hook_name ][ $priority ],
			function ( $registered ) use ( $callback ) {
				return $registered[0] !== $callback;
			}
		)
	);

	return true;
}
