<?php
defined( 'ABSPATH' ) || exit;

/**
 * Sanitize an array of text fields.
 *
 * @param mixed $array
 * @return array
 */
function spp_sanitize_array( $array ) {
	if ( ! is_array( $array ) ) {
		return [];
	}
	return array_map( 'sanitize_text_field', $array );
}
