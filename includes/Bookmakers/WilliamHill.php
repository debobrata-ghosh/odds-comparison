<?php
/**
 * William Hill bookmaker adapter (demo deterministic odds).
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Bookmakers;

use OddsComparison\Odds\OddsService;

final class WilliamHill extends BaseBookmaker {

	public function __construct() {
		parent::__construct( 'williamhill', 'William Hill' );
	}

	public function fetch_decimal_odds( string $market, string $event_key ): ?float {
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
		$base = 1.48 + ( ( $seed % 420 ) / 100 );
		return round( $base, 2 );
	}
}
