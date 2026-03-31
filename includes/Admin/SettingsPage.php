<?php
/**
 * Admin settings UI (Settings API).
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Admin;

use OddsComparison\Factory\BookmakerFactory;

/**
 * Encapsulates wp-admin configuration for markets, bookmakers, and affiliate URLs.
 */
final class SettingsPage {

	private const OPTION_GROUP = 'odds_comparison_settings_group';

	private const OPTION_NAME = 'odds_comparison_options';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function add_menu(): void {
		add_menu_page(
			__( 'Odds Comparison', 'odds-comparison' ),
			__( 'Odds Comparison', 'odds-comparison' ),
			'manage_options',
			'odds-comparison',
			array( $this, 'render_page' ),
			'dashicons-chart-line',
			58
		);
	}

	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'odds_comparison_main',
			__( 'Bookmakers & markets', 'odds-comparison' ),
			function () {
				echo '<p>' . esc_html__( 'Choose which bookmakers to include and which sports markets you support.', 'odds-comparison' ) . '</p>';
			},
			'odds-comparison'
		);

		add_settings_field(
			'enabled_bookmakers',
			__( 'Enabled bookmakers', 'odds-comparison' ),
			array( $this, 'field_bookmakers' ),
			'odds-comparison',
			'odds_comparison_main'
		);

		add_settings_field(
			'markets',
			__( 'Markets', 'odds-comparison' ),
			array( $this, 'field_markets' ),
			'odds-comparison',
			'odds_comparison_main'
		);

		add_settings_field(
			'cache_ttl',
			__( 'Cache duration (seconds)', 'odds-comparison' ),
			array( $this, 'field_cache_ttl' ),
			'odds-comparison',
			'odds_comparison_main'
		);

		add_settings_section(
			'odds_comparison_source',
			__( 'Live odds source (scraping)', 'odds-comparison' ),
			function () {
				echo '<p>' . esc_html__( 'Optional: configure scraping for a source page (e.g. Oddschecker). If not configured, the plugin uses demo odds.', 'odds-comparison' ) . '</p>';
				echo '<p>' . esc_html__( 'This uses wp_remote_get() and DOMXPath to extract an odds value from fetched HTML.', 'odds-comparison' ) . '</p>';
			},
			'odds-comparison'
		);

		add_settings_field(
			'source_mode',
			__( 'Source mode', 'odds-comparison' ),
			array( $this, 'field_source_mode' ),
			'odds-comparison',
			'odds_comparison_source'
		);

		add_settings_field(
			'source_url',
			__( 'Source URL template', 'odds-comparison' ),
			array( $this, 'field_source_url' ),
			'odds-comparison',
			'odds_comparison_source'
		);

		add_settings_field(
			'odds_xpath',
			__( 'Odds XPath', 'odds-comparison' ),
			array( $this, 'field_odds_xpath' ),
			'odds-comparison',
			'odds_comparison_source'
		);

		add_settings_section(
			'odds_comparison_aff',
			__( 'Affiliate links', 'odds-comparison' ),
			function () {
				echo '<p>' . esc_html__( 'Optional tracking URLs per bookmaker (shown as outbound links from the block).', 'odds-comparison' ) . '</p>';
			},
			'odds-comparison'
		);

		add_settings_field(
			'affiliate_links',
			__( 'URLs', 'odds-comparison' ),
			array( $this, 'field_affiliate_links' ),
			'odds-comparison',
			'odds_comparison_aff'
		);
	}

	/**
	 * @param mixed $input Raw option.
	 * @return array<string, mixed>
	 */
	public function sanitize_options( $input ): array {
		$out = array(
			'enabled_bookmakers' => array(),
			'markets'            => array(),
			'affiliate_links'    => array(),
			'cache_ttl'          => 300,
			'source_mode'        => 'demo',
			'source_url'         => '',
			'odds_xpath'         => '',
		);

		if ( ! is_array( $input ) ) {
			return $out;
		}

		if ( isset( $input['enabled_bookmakers'] ) && is_array( $input['enabled_bookmakers'] ) ) {
			$registry = BookmakerFactory::registry();
			foreach ( $input['enabled_bookmakers'] as $id ) {
				$id = sanitize_key( (string) $id );
				if ( isset( $registry[ $id ] ) ) {
					$out['enabled_bookmakers'][] = $id;
				}
			}
		}

		if ( isset( $input['markets'] ) && is_string( $input['markets'] ) ) {
			$parts = preg_split( '/[\s,]+/', $input['markets'] ) ?: array();
			foreach ( $parts as $p ) {
				$p = sanitize_title( $p );
				if ( $p !== '' ) {
					$out['markets'][] = $p;
				}
			}
		}

		if ( isset( $input['cache_ttl'] ) ) {
			$out['cache_ttl'] = max( 30, (int) $input['cache_ttl'] );
		}

		if ( isset( $input['source_mode'] ) && is_string( $input['source_mode'] ) ) {
			$out['source_mode'] = $input['source_mode'] === 'live' ? 'live' : 'demo';
		}

		if ( isset( $input['source_url'] ) && is_string( $input['source_url'] ) ) {
			$out['source_url'] = esc_url_raw( trim( $input['source_url'] ) );
		}

		if ( isset( $input['odds_xpath'] ) && is_string( $input['odds_xpath'] ) ) {
			$out['odds_xpath'] = trim( $input['odds_xpath'] );
		}

		if ( isset( $input['affiliate_links'] ) && is_array( $input['affiliate_links'] ) ) {
			foreach ( $input['affiliate_links'] as $bid => $url ) {
				$bid = sanitize_key( (string) $bid );
				$url = esc_url_raw( trim( (string) $url ) );
				if ( $bid !== '' && $url !== '' ) {
					$out['affiliate_links'][ $bid ] = $url;
				}
			}
		}

		return $out;
	}

	public function field_bookmakers(): void {
		$opts     = get_option( self::OPTION_NAME, array() );
		$enabled  = isset( $opts['enabled_bookmakers'] ) && is_array( $opts['enabled_bookmakers'] ) ? $opts['enabled_bookmakers'] : array_keys( BookmakerFactory::registry() );
		$registry = BookmakerFactory::registry();

		foreach ( $registry as $id => $_class ) {
			$factory = BookmakerFactory::create( $id );
			$label   = $factory ? $factory->get_label() : $id;
			printf(
				'<label style="display:inline-block;margin-right:12px;margin-bottom:8px;"><input type="checkbox" name="%s[enabled_bookmakers][]" value="%s" %s /> %s</label>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $id ),
				checked( in_array( $id, $enabled, true ), true, false ),
				esc_html( $label )
			);
		}
	}

	public function field_markets(): void {
		$opts    = get_option( self::OPTION_NAME, array() );
		$markets = isset( $opts['markets'] ) && is_array( $opts['markets'] ) ? implode( ', ', $opts['markets'] ) : 'football, cricket';
		printf(
			'<input type="text" class="regular-text" name="%s[markets]" value="%s" placeholder="football, cricket" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $markets )
		);
		echo '<p class="description">' . esc_html__( 'Comma-separated slugs used when requesting odds.', 'odds-comparison' ) . '</p>';
	}

	public function field_cache_ttl(): void {
		$opts = get_option( self::OPTION_NAME, array() );
		$ttl  = isset( $opts['cache_ttl'] ) ? (int) $opts['cache_ttl'] : 300;
		printf(
			'<input type="number" min="30" step="1" name="%s[cache_ttl]" value="%d" />',
			esc_attr( self::OPTION_NAME ),
			(int) $ttl
		);
	}

	public function field_source_mode(): void {
		$opts = get_option( self::OPTION_NAME, array() );
		$val  = isset( $opts['source_mode'] ) && $opts['source_mode'] === 'live' ? 'live' : 'demo';
		printf(
			'<select name="%s[source_mode]"><option value="demo" %s>%s</option><option value="live" %s>%s</option></select>',
			esc_attr( self::OPTION_NAME ),
			selected( $val, 'demo', false ),
			esc_html__( 'Demo (no external requests)', 'odds-comparison' ),
			selected( $val, 'live', false ),
			esc_html__( 'Live (scrape HTML)', 'odds-comparison' )
		);
		echo '<p class="description">' . esc_html__( 'Live mode is implemented for the Bet365 adapter as a reference; extend other bookmakers similarly.', 'odds-comparison' ) . '</p>';
	}

	public function field_source_url(): void {
		$opts = get_option( self::OPTION_NAME, array() );
		$val  = isset( $opts['source_url'] ) ? (string) $opts['source_url'] : '';
		printf(
			'<input type="url" class="large-text" name="%s[source_url]" value="%s" placeholder="https://www.example.com/{market}/{event}" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $val )
		);
		echo '<p class="description">' . esc_html__( 'Placeholders: {market}, {event}, {bookmaker}.', 'odds-comparison' ) . '</p>';
	}

	public function field_odds_xpath(): void {
		$opts = get_option( self::OPTION_NAME, array() );
		$val  = isset( $opts['odds_xpath'] ) ? (string) $opts['odds_xpath'] : '';
		printf(
			'<input type="text" class="large-text" name="%s[odds_xpath]" value="%s" placeholder="//span[1]" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $val )
		);
		echo '<p class="description">' . esc_html__( 'XPath that selects a node containing a decimal odds value (e.g. 2.30).', 'odds-comparison' ) . '</p>';
	}

	public function field_affiliate_links(): void {
		$opts     = get_option( self::OPTION_NAME, array() );
		$links    = isset( $opts['affiliate_links'] ) && is_array( $opts['affiliate_links'] ) ? $opts['affiliate_links'] : array();
		$registry = BookmakerFactory::registry();

		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Bookmaker', 'odds-comparison' ) . '</th><th>' . esc_html__( 'Affiliate URL', 'odds-comparison' ) . '</th></tr></thead><tbody>';
		foreach ( array_keys( $registry ) as $id ) {
			$factory = BookmakerFactory::create( $id );
			$label   = $factory ? $factory->get_label() : $id;
			$val     = isset( $links[ $id ] ) ? (string) $links[ $id ] : '';
			printf(
				'<tr><td><strong>%s</strong></td><td><input type="url" class="large-text" name="%s[affiliate_links][%s]" value="%s" placeholder="https://..." /></td></tr>',
				esc_html( $label ),
				esc_attr( self::OPTION_NAME ),
				esc_attr( $id ),
				esc_attr( $val )
			);
		}
		echo '</tbody></table>';
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( 'odds-comparison' );
				submit_button( __( 'Save settings', 'odds-comparison' ) );
				?>
			</form>
		</div>
		<?php
	}
}
