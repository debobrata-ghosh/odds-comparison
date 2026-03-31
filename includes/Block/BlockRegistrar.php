<?php
/**
 * Registers the Gutenberg block and server-side render.
 *
 * @package OddsComparison
 */

declare(strict_types=1);

namespace OddsComparison\Block;

use OddsComparison\Odds\OddsService;

/**
 * Wires block.json (built assets) to WordPress.
 */
final class BlockRegistrar {

	private OddsService $odds_service;

	public function __construct( OddsService $odds_service ) {
		$this->odds_service = $odds_service;
	}

	public function register(): void {
		// Called from Plugin::on_init() which already runs on 'init', so register immediately.
		$this->register_block();
		add_action( 'admin_notices', array( $this, 'maybe_build_notice' ) );
	}

	public function register_block(): void {
		$path = ODDS_COMPARISON_PATH . 'build/odds-comparison/block.json';
		if ( ! is_readable( $path ) ) {
			return;
		}

		register_block_type_from_metadata(
			$path,
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	public function maybe_build_notice(): void {
		$path = ODDS_COMPARISON_PATH . 'build/odds-comparison/block.json';
		if ( is_readable( $path ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Odds Comparison: run npm install && npm run build inside the plugin folder to compile the block.', 'odds-comparison' );
		echo '</p></div>';
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Inner blocks (unused).
	 * @param \WP_Block            $block      Block instance.
	 */
	public function render_block( array $attributes, string $content, \WP_Block $block ): string {
		$market     = isset( $attributes['market'] ) ? sanitize_title( (string) $attributes['market'] ) : 'football';
		$event_key  = isset( $attributes['eventKey'] ) ? sanitize_title( (string) $attributes['eventKey'] ) : 'demo-match';
		$format     = isset( $attributes['displayFormat'] ) ? (string) $attributes['displayFormat'] : 'decimal';
		$format     = in_array( $format, array( 'decimal', 'fractional', 'american' ), true ) ? $format : 'decimal';
		$bookmakers = null;
		if ( isset( $attributes['bookmakerIds'] ) && is_array( $attributes['bookmakerIds'] ) ) {
			$bookmakers = array_map( 'sanitize_key', $attributes['bookmakerIds'] );
			$bookmakers = array_values( array_filter( $bookmakers ) );
			if ( empty( $bookmakers ) ) {
				$bookmakers = null;
			}
		}

		$rows = $this->odds_service->get_comparison_rows( $market, $event_key, $bookmakers );
		$rows = apply_filters( 'odds_comparison_block_rows', $rows, $attributes );

		$decimals = array();
		foreach ( $rows as $r ) {
			if ( isset( $r['decimal'] ) && is_float( $r['decimal'] ) ) {
				$decimals[] = $r['decimal'];
			}
		}

		ob_start();
		?>
		<div
			class="wp-block-odds-comparison-odds-comparison odds-comparison-table-wrap"
			data-market="<?php echo esc_attr( $market ); ?>"
			data-event="<?php echo esc_attr( $event_key ); ?>"
			data-format="<?php echo esc_attr( $format ); ?>"
			data-rest-url="<?php echo esc_url( rest_url( 'odds-comparison/v1/odds' ) ); ?>"
		>
			<table class="odds-comparison-table">
				<caption class="screen-reader-text"><?php echo esc_html__( 'Odds comparison', 'odds-comparison' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html__( 'Bookmaker', 'odds-comparison' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Odds', 'odds-comparison' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$fmt   = $this->odds_service->format_display( $row, $format, $decimals );
						$class = $fmt['best'] ? 'odds-comparison-row is-best' : 'odds-comparison-row';
						?>
						<tr class="<?php echo esc_attr( $class ); ?>">
							<td>
								<?php if ( ! empty( $row['affiliate_url'] ) ) : ?>
									<a href="<?php echo esc_url( $row['affiliate_url'] ); ?>" rel="nofollow sponsored noopener" target="_blank"><?php echo esc_html( $row['label'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $row['label'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $fmt['display'] ); ?><?php echo $fmt['best'] ? ' <span class="odds-comparison-badge">' . esc_html__( 'Best', 'odds-comparison' ) . '</span>' : ''; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
