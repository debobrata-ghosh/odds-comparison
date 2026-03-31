<?php
/**
 * Contract for a bookmaker odds source.
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Bookmakers;

/**
 * Polymorphic interface: each bookmaker implements fetch with its own logic.
 */
interface BookmakerInterface {

	public function get_id(): string;

	public function get_label(): string;

	/**
	 * Fetch decimal odds for a market + event identifier.
	 *
	 * @param string $market   e.g. football, cricket.
	 * @param string $event_key Stable key for the fixture (slug).
	 * @return float|null Decimal odds or null if unavailable.
	 */
	public function fetch_decimal_odds( string $market, string $event_key ): ?float;
}
