<?php
/** Local PSR-4 loader; no runtime Composer dependency. */
defined( 'ABSPATH' ) || exit;
spl_autoload_register( static function ( $class ) {
	$prefix = 'InferenceWorks\\CategoryMerchandising\\';
	if ( 0 === strpos( $class, $prefix ) ) {
		$relative = substr( $class, strlen( $prefix ) );
		if ( preg_match( '/^[A-Za-z0-9_\\\\]+$/D', $relative ) ) {
			$file = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_file( $file ) ) {
				require_once $file;
			}
		}
	}
} );
