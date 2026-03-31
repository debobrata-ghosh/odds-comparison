<?php
/**
 * Singleton bootstrap for the plugin.
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison;

use OddsComparison\Admin\SettingsPage;
use OddsComparison\Block\BlockRegistrar;
use OddsComparison\Odds\OddsService;
use OddsComparison\REST\OddsRestController;

/**
 * Main plugin class (Singleton).
 */
final class Plugin {

	private static ?self $instance = null;

	private function __construct() {}

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function boot(): void {
		add_action( 'init', array( $this, 'on_init' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest' ) );
	}

	public function on_init(): void {
		( new SettingsPage() )->register();
		( new BlockRegistrar( new OddsService() ) )->register();
	}

	public function register_rest(): void {
		( new OddsRestController( new OddsService() ) )->register_routes();
	}
}
