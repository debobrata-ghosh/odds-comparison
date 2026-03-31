<?php
/**
 * Shared behavior for bookmaker implementations.
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Bookmakers;

use OddsComparison\Scraping\HtmlScraper;

/**
 * Base class with encapsulation helpers; subclasses override fetch logic.
 */
abstract class BaseBookmaker implements BookmakerInterface {

	protected string $id;

	protected string $label;

	public function __construct( string $id, string $label ) {
		$this->id    = $id;
		$this->label = $label;
	}

	public function get_id(): string {
		return $this->id;
	}

	public function get_label(): string {
		return $this->label;
	}

	/**
	 * Optional hook point for remote HTTP; default no-op for demo sources.
	 *
	 * @param string $url Full URL.
	 * @return string|\WP_Error
	 */
	protected function remote_get( string $url ) {
		return wp_remote_get(
			$url,
			array(
				'timeout' => 12,
				'headers' => array(
					'User-Agent' => 'OddsComparisonPlugin/' . ODDS_COMPARISON_VERSION . '; ' . home_url( '/' ),
				),
			)
		);
	}

	/**
	 * Optional helper: scrape a decimal odds value from an HTML page.
	 *
	 * @param string $url URL to fetch.
	 * @param string $odds_xpath XPath to a node containing the odds text.
	 */
	protected function scrape_decimal_odds( string $url, string $odds_xpath ): ?float {
		if ( $url === '' || $odds_xpath === '' ) {
			return null;
		}

		$scraper = new HtmlScraper();
		$html    = $scraper->fetch_html( $url );
		if ( null === $html ) {
			return null;
		}

		$text = $scraper->xpath_first_text( $html, $odds_xpath );
		if ( null === $text ) {
			return null;
		}

		// Accept "2.30" or "2,30" styles.
		$text = str_replace( ',', '.', $text );
		if ( ! preg_match( '/\\b(\\d+(?:\\.\\d+)?)\\b/', $text, $m ) ) {
			return null;
		}

		$val = (float) $m[1];
		return $val > 1.0 ? $val : null;
	}
}
