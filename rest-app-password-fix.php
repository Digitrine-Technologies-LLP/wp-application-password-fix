<?php
/**
 * Plugin Name: REST Application Password Fix
 * Description: Makes WordPress application passwords work: (1) checks them on every REST API request (incl. the MCP endpoint) even if another plugin checks the current user early, and (2) keeps generated application passwords letters/digits only, even if another plugin adds symbols to generated passwords.
 * Version: 1.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix 1: always treat /wp-json/ and ?rest_route= requests as API requests,
 * so WordPress checks application passwords on them.
 */
add_filter(
	'application_password_is_api_request',
	function ( $is_api_request ) {
		if ( $is_api_request ) {
			return true;
		}

		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$prefix = '/' . trim( rest_get_url_prefix(), '/' ) . '/';
		if ( strpos( $uri, $prefix ) !== false ) {
			return true;
		}

		if ( isset( $_GET['rest_route'] ) ) {
			return true;
		}

		return false;
	}
);

/**
 * Fix 2: when WordPress asks for a password WITHOUT special characters
 * (as it does for application passwords), make sure no plugin adds symbols.
 * WordPress strips symbols before checking an application password, so a
 * generated password containing symbols can never match.
 */
add_filter(
	'random_password',
	function ( $password, $length = 12, $special_chars = true, $extra_special_chars = false ) {
		if ( $special_chars || $extra_special_chars ) {
			return $password;
		}
		if ( preg_match( '/^[a-zA-Z0-9]+$/', (string) $password ) && strlen( $password ) === (int) $length ) {
			return $password;
		}
		$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
		$max   = strlen( $chars ) - 1;
		$out   = '';
		for ( $i = 0; $i < (int) $length; $i++ ) {
			$out .= $chars[ random_int( 0, $max ) ];
		}
		return $out;
	},
	PHP_INT_MAX,
	4
);
