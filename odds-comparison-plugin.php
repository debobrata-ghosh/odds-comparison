<?php
/**
 * Plugin Name: Odds Comparison
 * Description: Compare betting odds from multiple bookmakers with a Gutenberg block and admin settings.
 * Version: 1.0.0
 * Author: Odds Comparison
 * Text Domain: odds-comparison
 * Requires at least: 6.2
 * Requires PHP: 7.4
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison;

defined( 'ABSPATH' ) || exit;

define( 'ODDS_COMPARISON_VERSION', '1.0.0' );
define( 'ODDS_COMPARISON_FILE', __FILE__ );
define( 'ODDS_COMPARISON_PATH', plugin_dir_path( __FILE__ ) );
define( 'ODDS_COMPARISON_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		if ( strpos( $class, 'OddsComparison\\' ) !== 0 ) {
			return;
		}
		$rel  = str_replace( '\\', '/', substr( $class, strlen( 'OddsComparison\\' ) ) );
		$path = ODDS_COMPARISON_PATH . 'includes/' . $rel . '.php';
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

require_once ODDS_COMPARISON_PATH . 'includes/Plugin.php';

register_activation_hook(
	ODDS_COMPARISON_FILE,
	static function (): void {
		$defaults = array(
			'enabled_bookmakers' => array_keys( \OddsComparison\Factory\BookmakerFactory::registry() ),
			'markets'            => array( 'football', 'cricket' ),
			'affiliate_links'    => array(),
			'cache_ttl'          => 300,
			'source_mode'        => 'demo',
			'source_url'         => '',
			'odds_xpath'         => '',
		);
		if ( false === get_option( 'odds_comparison_options', false ) ) {
			add_option( 'odds_comparison_options', $defaults );
		}
	}
);

Plugin::instance()->boot();
