<?php
/**
 * Orchestrates fetching, caching, and formatting odds.
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Odds;

use OddsComparison\Bookmakers\BookmakerInterface;
use OddsComparison\Factory\BookmakerFactory;

/**
 * Applies filters for extensibility (Observer / WP hooks pattern).
 */
final class OddsService {

	private const OPTION_KEY = 'odds_comparison_options';

	private const CACHE_TTL = 300;

	public function get_options(): array {
		$defaults = array(
			'enabled_bookmakers' => array_keys( BookmakerFactory::registry() ),
			'markets'            => array( 'football', 'cricket' ),
			'affiliate_links'    => array(),
			'cache_ttl'          => self::CACHE_TTL,
			'source_mode'        => 'demo',
			'source_url'         => '',
			'odds_xpath'         => '',
		);
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$merged = wp_parse_args( $stored, $defaults );
		if ( empty( $merged['enabled_bookmakers'] ) ) {
			$merged['enabled_bookmakers'] = $defaults['enabled_bookmakers'];
		}
		if ( empty( $merged['markets'] ) ) {
			$merged['markets'] = $defaults['markets'];
		}
		return $merged;
	}

	/**
	 * Build a scrape URL from settings template.
	 *
	 * Supported placeholders: {market}, {event}, {bookmaker}
	 */
	public function build_source_url( string $bookmaker_id, string $market, string $event_key ): string {
		$opts = $this->get_options();
		$t    = isset( $opts['source_url'] ) ? (string) $opts['source_url'] : '';
		if ( $t === '' ) {
			return '';
		}
		$url = strtr(
			$t,
			array(
				'{market}'    => rawurlencode( $market ),
				'{event}'     => rawurlencode( $event_key ),
				'{bookmaker}' => rawurlencode( $bookmaker_id ),
			)
		);
		return esc_url_raw( $url );
	}

	public function is_live_mode(): bool {
		$opts = $this->get_options();
		return ( $opts['source_mode'] ?? 'demo' ) === 'live';
	}

	public function odds_xpath(): string {
		$opts = $this->get_options();
		return isset( $opts['odds_xpath'] ) ? (string) $opts['odds_xpath'] : '';
	}

	/**
	 * @return array<int, array{bookmaker_id: string, label: string, decimal: float|null, affiliate_url: string}>
	 */
	public function get_comparison_rows( string $market, string $event_key, ?array $bookmaker_ids = null, ?int $cache_ttl = null ): array {
		$opts           = $this->get_options();
		$ids            = $bookmaker_ids ?? (array) ( $opts['enabled_bookmakers'] ?? array() );
		$ids            = array_values( array_filter( array_map( 'sanitize_key', $ids ) ) );
		$ttl            = $cache_ttl ?? (int) ( $opts['cache_ttl'] ?? self::CACHE_TTL );
		$affiliate_map  = is_array( $opts['affiliate_links'] ?? null ) ? $opts['affiliate_links'] : array();
		$cache_key_data = array(
			'v'     => 1,
			'm'     => $market,
			'e'     => $event_key,
			'books' => $ids,
		);
		$transient_key = 'odds_cmp_' . md5( wp_json_encode( $cache_key_data ) );

		$cached = get_transient( $transient_key );
		if ( is_array( $cached ) && isset( $cached['rows'] ) ) {
			return apply_filters( 'odds_comparison_rows', $cached['rows'], $market, $event_key, $ids );
		}

		$bookmakers = BookmakerFactory::create_many( $ids );
		$rows       = array();

		foreach ( $bookmakers as $b ) {
			$rows[] = $this->row_from_bookmaker( $b, $market, $event_key, $affiliate_map );
		}

		$data = array(
			'rows' => $rows,
		);
		set_transient( $transient_key, $data, max( 30, $ttl ) );

		return apply_filters( 'odds_comparison_rows', $rows, $market, $event_key, $ids );
	}

	/**
	 * @param array<string, string> $affiliate_map
	 */
	private function row_from_bookmaker( BookmakerInterface $b, string $market, string $event_key, array $affiliate_map ): array {
		$decimal = $b->fetch_decimal_odds( $market, $event_key );
		$id      = $b->get_id();
		$url     = isset( $affiliate_map[ $id ] ) ? esc_url_raw( (string) $affiliate_map[ $id ] ) : '';

		return array(
			'bookmaker_id'  => $id,
			'label'         => $b->get_label(),
			'decimal'       => $decimal,
			'affiliate_url' => $url,
		);
	}

	/**
	 * @param array<int, array{bookmaker_id: string, label: string, decimal: float|null, affiliate_url: string}> $rows
	 * @return array{display: string, best: bool}
	 */
	public function format_display( array $row, string $format, array $all_decimals ): array {
		$d = $row['decimal'];
		if ( null === $d ) {
			return array(
				'display' => '—',
				'best'    => false,
			);
		}
		$valid = array_values(
			array_filter(
				$all_decimals,
				static function ( $v ) {
					return null !== $v && is_float( $v );
				}
			)
		);
		$max   = ! empty( $valid ) ? max( $valid ) : null;
		$best  = null !== $max && abs( $d - (float) $max ) < 0.0005;

		switch ( $format ) {
			case 'fractional':
				$display = OddsConverter::decimal_to_fractional( $d );
				break;
			case 'american':
				$am      = OddsConverter::decimal_to_american( $d );
				$display = ( $am > 0 ? '+' : '' ) . (string) $am;
				break;
			case 'decimal':
			default:
				$display = number_format( $d, 2, '.', '' );
				break;
		}

		return array(
			'display' => $display,
			'best'    => $best,
		);
	}
}
