<?php
/**
 * Bet365 bookmaker adapter (demo deterministic odds).
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Bookmakers;

use OddsComparison\Odds\OddsService;

/**
 * Replace fetch_decimal_odds() with real API/scrape integration.
 */
final class Bet365 extends BaseBookmaker {

	public function __construct() {
		parent::__construct( 'bet365', 'Bet365' );
	}

	public function fetch_decimal_odds( string $market, string $event_key ): ?float {
		// If admin configured live scraping, attempt it; otherwise fall back to demo odds.
		$service = new OddsService();
		if ( $service->is_live_mode() ) {
			$url   = $service->build_source_url( $this->id, $market, $event_key );
			$xpath = $service->odds_xpath();
			$live  = $this->scrape_decimal_odds( $url, $xpath );
			if ( null !== $live ) {
				return round( $live, 2 );
			}
		}

		$seed = crc32( $this->id . '|' . $market . '|' . $event_key );
		$base = 1.5 + ( ( $seed % 350 ) / 100 );
		return round( $base, 2 );
	}
}
