<?php
/**
 * Factory for bookmaker instances.
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Factory;

use OddsComparison\Bookmakers\Bet365;
use OddsComparison\Bookmakers\Betfair;
use OddsComparison\Bookmakers\Betfred;
use OddsComparison\Bookmakers\BetVictor;
use OddsComparison\Bookmakers\BookmakerInterface;
use OddsComparison\Bookmakers\Coral;
use OddsComparison\Bookmakers\Ladbrokes;
use OddsComparison\Bookmakers\PaddyPower;
use OddsComparison\Bookmakers\Skybet;
use OddsComparison\Bookmakers\Unibet;
use OddsComparison\Bookmakers\WilliamHill;

/**
 * Creates bookmakers by slug. Register new classes here when extending.
 */
final class BookmakerFactory {

	/**
	 * @return array<string, class-string<BookmakerInterface>>
	 */
	public static function registry(): array {
		return array(
			'bet365'      => Bet365::class,
			'betfair'     => Betfair::class,
			'skybet'      => Skybet::class,
			'williamhill' => WilliamHill::class,
			'paddypower'  => PaddyPower::class,
			'ladbrokes'   => Ladbrokes::class,
			'coral'       => Coral::class,
			'unibet'      => Unibet::class,
			'betvictor'   => BetVictor::class,
			'betfred'     => Betfred::class,
		);
	}

	public static function create( string $id ): ?BookmakerInterface {
		$map = self::registry();
		if ( ! isset( $map[ $id ] ) ) {
			return null;
		}
		$class = $map[ $id ];
		return new $class();
	}

	/**
	 * @param string[] $ids
	 * @return BookmakerInterface[]
	 */
	public static function create_many( array $ids ): array {
		$out = array();
		foreach ( $ids as $id ) {
			$b = self::create( $id );
			if ( $b ) {
				$out[] = $b;
			}
		}
		return $out;
	}
}
