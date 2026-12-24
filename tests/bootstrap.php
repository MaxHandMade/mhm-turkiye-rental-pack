<?php
/**
 * PHPUnit bootstrap: the real MHM Rentiva, then this plugin.
 */

declare(strict_types=1);

$mhmrentiva_tr_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';

if ( ! file_exists( $mhmrentiva_tr_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Could not find {$mhmrentiva_tr_tests_dir}/includes/functions.php, have you run bin/install-wp-tests.sh?" . PHP_EOL );
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );

require_once $mhmrentiva_tr_tests_dir . '/includes/functions.php';

/**
 * A plugin's main file: beside this one, or in the test core's plugins.
 */
function mhmrentiva_tr_locate( string $file ): ?string {
	foreach ( array( dirname( __DIR__, 2 ), rtrim( (string) ABSPATH, '/' ) . '/wp-content/plugins' ) as $root ) {
		if ( is_readable( $root . '/' . $file ) ) {
			return $root . '/' . $file;
		}
	}

	return null;
}

// Nothing in a test may ask api.wordpress.org.
tests_add_filter(
	'pre_http_request',
	static fn () => array(
		'headers'  => array(),
		'body'     => '{"offers":[],"translations":[],"plugins":{},"themes":{},"no_update":{}}',
		'response' => array(
			'code'    => 200,
			'message' => 'OK',
		),
		'cookies'  => array(),
		'filename' => null,
	)
);

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		add_filter( 'mhmrentiva_skip_dependency_check', '__return_true', 1 );

		$rentiva = mhmrentiva_tr_locate( 'mhm-rentiva/mhm-rentiva.php' );
		if ( null === $rentiva ) {
			fwrite( STDERR, 'MHM Rentiva is not installed beside this plugin; the suite tests against the real one.' . PHP_EOL );
			exit( 1 );
		}

		$woocommerce = mhmrentiva_tr_locate( 'woocommerce/woocommerce.php' );
		if ( null !== $woocommerce ) {
			require_once $woocommerce;
		}
		require_once $rentiva;
		require_once dirname( __DIR__ ) . '/mhm-turkiye-rental-pack.php';

		// What WordPress does for an active plugin before it loads it.
		$GLOBALS['wp_textdomain_registry']->set_custom_path( 'mhm-turkiye-rental-pack', dirname( __DIR__ ) . '/languages' );
	}
);

require $mhmrentiva_tr_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/ProfileState.php';
