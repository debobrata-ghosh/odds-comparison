<?php
/**
 * Public REST API for odds (block async / headless use).
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\REST;

use OddsComparison\Factory\BookmakerFactory;
use OddsComparison\Odds\OddsService;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Read-only odds endpoint with caching handled in OddsService.
 */
final class OddsRestController {

	private OddsService $odds_service;

	public function __construct( OddsService $odds_service ) {
		$this->odds_service = $odds_service;
	}

	public function register_routes(): void {
		register_rest_route(
			'odds-comparison/v1',
			'/odds',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_odds' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'market'     => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_title',
					),
					'event'      => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_title',
					),
					'format'     => array(
						'required' => false,
						'type'     => 'string',
						'default'  => 'decimal',
						'enum'     => array( 'decimal', 'fractional', 'american' ),
					),
					'bookmakers' => array(
						'required' => false,
						'type'     => 'string',
						'description' => 'Comma-separated bookmaker ids.',
					),
				),
			)
		);

		register_rest_route(
			'odds-comparison/v1',
			'/bookmakers',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_bookmakers' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function get_odds( WP_REST_Request $request ) {
		$market    = (string) $request->get_param( 'market' );
		$event     = (string) $request->get_param( 'event' );
		$format    = (string) $request->get_param( 'format' );
		$books_raw = $request->get_param( 'bookmakers' );

		$bookmakers = null;
		if ( is_string( $books_raw ) && $books_raw !== '' ) {
			$parts      = array_map( 'trim', explode( ',', $books_raw ) );
			$bookmakers = array_values( array_filter( array_map( 'sanitize_key', $parts ) ) );
		}

		$rows = $this->odds_service->get_comparison_rows( $market, $event, $bookmakers );

		$decimals = array();
		foreach ( $rows as $r ) {
			if ( isset( $r['decimal'] ) && is_float( $r['decimal'] ) ) {
				$decimals[] = $r['decimal'];
			}
		}

		$out = array();
		foreach ( $rows as $row ) {
			$fmt       = $this->odds_service->format_display( $row, $format, $decimals );
			$out[]     = array(
				'bookmaker_id'  => $row['bookmaker_id'],
				'label'         => $row['label'],
				'decimal'       => $row['decimal'],
				'display'       => $fmt['display'],
				'best'          => $fmt['best'],
				'affiliate_url' => $row['affiliate_url'],
			);
		}

		$data = apply_filters( 'odds_comparison_rest_payload', $out, $market, $event );

		return new WP_REST_Response(
			array(
				'market' => $market,
				'event'  => $event,
				'rows'   => $data,
			),
			200
		);
	}

	public function get_bookmakers(): WP_REST_Response {
		$opts     = $this->odds_service->get_options();
		$enabled  = isset( $opts['enabled_bookmakers'] ) && is_array( $opts['enabled_bookmakers'] ) ? $opts['enabled_bookmakers'] : array();
		$registry = BookmakerFactory::registry();

		$out = array();
		foreach ( array_keys( $registry ) as $id ) {
			$b      = BookmakerFactory::create( $id );
			$label  = $b ? $b->get_label() : $id;
			$out[]  = array(
				'id'      => $id,
				'label'   => $label,
				'enabled' => in_array( $id, $enabled, true ),
			);
		}

		$data = apply_filters( 'odds_comparison_bookmakers', $out );

		return new WP_REST_Response(
			array(
				'bookmakers' => $data,
			),
			200
		);
	}
}
