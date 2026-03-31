<?php
/**
 * Odds format conversions (decimal, fractional, American).
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Odds;

/**
 * Pure conversion helpers for interview-visible logic.
 */
final class OddsConverter {

	/**
	 * Convert fractional string "5/1" or "5/2" to decimal.
	 */
	public static function fractional_to_decimal( string $fractional ): ?float {
		$fractional = trim( $fractional );
		if ( ! preg_match( '/^(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)$/', $fractional, $m ) ) {
			return null;
		}
		$num = (float) $m[1];
		$den = (float) $m[2];
		if ( $den <= 0.0 ) {
			return null;
		}
		return round( ( $num / $den ) + 1.0, 4 );
	}

	public static function decimal_to_fractional( float $decimal ): string {
		if ( $decimal < 1.0 ) {
			return '0/1';
		}
		$profit = $decimal - 1.0;
		// Simple rational approximation with denominator cap for display.
		$best_num = 0;
		$best_den = 1;
		$best_err = PHP_FLOAT_MAX;
		for ( $den = 1; $den <= 20; $den++ ) {
			$num = round( $profit * $den );
			$err = abs( ( $num / $den ) - $profit );
			if ( $err < $best_err ) {
				$best_err = $err;
				$best_num = (int) $num;
				$best_den = $den;
			}
		}
		$g = self::gcd( abs( $best_num ), $best_den );
		$best_num /= $g;
		$best_den /= $g;
		return $best_num . '/' . $best_den;
	}

	public static function decimal_to_american( float $decimal ): int {
		if ( $decimal < 1.0 ) {
			return 0;
		}
		if ( $decimal >= 2.0 ) {
			return (int) round( ( $decimal - 1.0 ) * 100 );
		}
		return (int) round( -100 / ( $decimal - 1.0 ) );
	}

	public static function american_to_decimal( int $american ): float {
		if ( $american > 0 ) {
			return round( ( $american / 100.0 ) + 1.0, 4 );
		}
		if ( $american < 0 ) {
			return round( ( 100.0 / abs( $american ) ) + 1.0, 4 );
		}
		return 1.0;
	}

	private static function gcd( int $a, int $b ): int {
		return $b === 0 ? $a : self::gcd( $b, $a % $b );
	}
}
