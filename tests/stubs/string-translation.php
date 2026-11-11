<?php

class Test_Strings {

	/** @var array<int, array{context: string, name: string, value: string}> */
	public static $strings = array();

	/** @var array<int, array<string, array{value: string, status: int}>> */
	public static $translations = array();

	public static function reset() {
		self::$strings      = array();
		self::$translations = array();
	}

	/**
	 * @param string $context
	 * @param string $name
	 * @param string $value
	 *
	 * @return int
	 */
	public static function add( $context, $name, $value ) {
		$id                   = count( self::$strings ) + 1;
		self::$strings[ $id ] = compact( 'context', 'name', 'value' );

		return $id;
	}
}

function icl_get_string_id( $string, $context, $name = false ) {
	foreach ( Test_Strings::$strings as $id => $registered ) {
		if ( $registered['value'] === $string && $registered['context'] === $context && $registered['name'] === $name ) {
			return $id;
		}
	}

	return 0;
}

function icl_get_string_translations_by_id( $string_id ) {
	return isset( Test_Strings::$translations[ $string_id ] ) ? Test_Strings::$translations[ $string_id ] : array();
}

function icl_add_string_translation( $string_id, $language, $value = null, $status = false ) {
	Test_Strings::$translations[ $string_id ][ $language ] = array(
		'value'  => $value,
		'status' => $status,
	);

	return $string_id;
}
