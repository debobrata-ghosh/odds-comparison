<?php
/**
 * Minimal HTML scraper helper (wp_remote_get + DOMXPath).
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Scraping;

/**
 * Note: DOMXPath uses XPath, not CSS selectors.
 */
final class HtmlScraper {

	/**
	 * Fetch HTML from a URL.
	 *
	 * @return string|null HTML body, or null on failure.
	 */
	public function fetch_html( string $url ): ?string {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 12,
				'headers' => array(
					'User-Agent' => 'OddsComparisonPlugin/' . ODDS_COMPARISON_VERSION . '; ' . home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return null;
		}

		$body = (string) wp_remote_retrieve_body( $response );
		return $body !== '' ? $body : null;
	}

	/**
	 * Extract a single string value via XPath.
	 */
	public function xpath_first_text( string $html, string $xpath_expr ): ?string {
		$doc = new \DOMDocument();

		// Avoid warnings on invalid HTML.
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$xpath = new \DOMXPath( $doc );
		$nodes = $xpath->query( $xpath_expr );
		if ( ! $nodes || $nodes->length < 1 ) {
			return null;
		}

		$value = trim( (string) $nodes->item( 0 )?->textContent );
		return $value !== '' ? $value : null;
	}
}

