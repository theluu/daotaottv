<?php
/**
 * #ddev-generated: Automatically generated WordPress settings file.
 * ddev manages this file and may delete or overwrite the file unless this comment is removed.
 * It is recommended that you leave this file alone.
 *
 * @package ddevapp
 */

@ini_set('upload_max_size', '100M');
@ini_set('post_max_size', '100M');
@ini_set('max_execution_time', '300');

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/** Authentication Unique Keys and Salts. */
define( 'AUTH_KEY', 'RxgjEtTdiqLmnRhvCriYkzMbDkjOyxetqAViOSxsJwvHukNbTVBWkhOpSnNHioOI' );
define( 'SECURE_AUTH_KEY', 'lROdkSQbNwNVSxgOWEpTkhfcaGQHHZdNTscLldkHkMuMhWpMVrSzznOlextXYtat' );
define( 'LOGGED_IN_KEY', 'GgXVTvOxUioRYEPOMDzAXSLBoVCIEehRJBsAvbJklBivsdgzMHdTyyxLIRmIPhCI' );
define( 'NONCE_KEY', 'bKlkRGsfmYpRYHCBEWmSeNgNWHGOCGjXQBNtaFzShGhZTxuNjeYGnVOOgamjxXMC' );
define( 'AUTH_SALT', 'qpNGQnvinZGZNuMaHWyKGaswFWHglVUMIQPYgJiyfjebtbkHYUzQqsSEtXyhtqwD' );
define( 'SECURE_AUTH_SALT', 'iQSehNXSeBPIRkziEqrclfTfCyRPOalwIJndNsncthTQfbsLoqxsZwBEQSOdQqPG' );
define( 'LOGGED_IN_SALT', 'AdnhasajOxyAVPuTuARYFReZjxZrIxOhRyFbviIbiOXDTzHPstyAeIQGonVAGMxQ' );
define( 'NONCE_SALT', 'UhqBHYNVxsjdVmZeZKmywmFkhuwUwAdOpaplTyUGlzwXtfCJEvbCFawYaebhopId' );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
defined( 'ABSPATH' ) || define( 'ABSPATH', dirname( __FILE__ ) . '/' );

// Include for settings managed by ddev.
$ddev_settings = __DIR__ . '/wp-config-ddev.php';
if ( ! defined( 'DB_USER' ) && getenv( 'IS_DDEV_PROJECT' ) == 'true' && is_readable( $ddev_settings ) ) {
	require_once( $ddev_settings );
}

/** Include wp-settings.php */
if ( file_exists( ABSPATH . '/wp-settings.php' ) ) {
	require_once ABSPATH . '/wp-settings.php';
}
