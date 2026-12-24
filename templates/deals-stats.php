<?php
/**
 * Deals stats
 *
 * Expects `$money_format`, a format for `Money::format_i18n()`.
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

use Pronamic\WordPress\Money\Money;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Money format.
 *
 * @var string $money_format
 */

$date_query = [
	[
		'column' => 'post_date_gmt',
		'after'  => '1 year ago',
	],
];

$date = \filter_input( INPUT_GET, 'date', FILTER_UNSAFE_RAW ); // phpcs:ignore WordPressVIPMinimum.Security.PHPFilterFunctions.RestrictedFilter -- Sanitized below.
$date = \is_string( $date ) ? \sanitize_text_field( \wp_unslash( $date ) ) : '';

$date_parts = \array_map( intval( ... ), \explode( '-', $date ) );

$period_label = \__( 'Last 12 months', 'orbis-deals' );

if ( 3 === \count( $date_parts ) && \checkdate( $date_parts[1], $date_parts[2], $date_parts[0] ) ) {
	$date_format = \get_option( 'date_format' );

	$period_label = \sprintf(
		/* translators: %s: Date. */
		\__( 'Since %s', 'orbis-deals' ),
		\date_i18n( \is_string( $date_format ) ? $date_format : 'Y-m-d', \gmmktime( 0, 0, 0, $date_parts[1], $date_parts[2], $date_parts[0] ) )
	);

	$date_query = [
		[
			'after'     => [
				'year'  => $date_parts[0],
				'month' => $date_parts[1],
				'day'   => $date_parts[2],
			],
			'inclusive' => true,
		],
	];
}

$get_deal_ids = static function ( Status $status ) use ( $date_query ): array {
	$query = new \WP_Query(
		[
			'post_type'              => 'orbis_deal',
			'fields'                 => 'ids',
			'nopaging'               => true, // phpcs:ignore WordPressVIPMinimum.Performance.NoPaging.nopaging_nopaging
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'date_query'             => $date_query,
			'meta_query'             => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'   => '_orbis_deal_status',
					'value' => $status->value,
				],
			],
		]
	);

	return \array_filter( $query->posts ?? [], \is_int( ... ) );
};

$pending_deal_ids = $get_deal_ids( Status::Pending );

$pending_deals = \count( $pending_deal_ids );
$won_deals     = \count( $get_deal_ids( Status::Won ) );
$lost_deals    = \count( $get_deal_ids( Status::Lost ) );

$total_deals = $pending_deals + $won_deals + $lost_deals;

$percentage = ( $total_deals > 0 ) ? \round( $won_deals / $total_deals * 100 ) : 0;

\update_postmeta_cache( $pending_deal_ids );

$total_amount = 0.0;

foreach ( $pending_deal_ids as $pending_deal_id ) {
	$deal_price = \get_post_meta( $pending_deal_id, '_orbis_deal_price', true );

	if ( \is_numeric( $deal_price ) ) {
		$total_amount += (float) $deal_price;
	}
}

$total_amount = new Money( $total_amount, 'EUR' );

$bars = [
	[
		'label' => \__( 'Won deals', 'orbis-deals' ),
		'count' => $won_deals,
		'color' => Status::Won->color(),
	],
	[
		'label' => \__( 'Pending deals', 'orbis-deals' ),
		'count' => $pending_deals,
		'color' => Status::Pending->color(),
	],
	[
		'label' => \__( 'Lost deals', 'orbis-deals' ),
		'count' => $lost_deals,
		'color' => Status::Lost->color(),
	],
];

$tiles = [];

foreach ( $bars as $bar ) {
	$tiles[] = [
		'label' => $bar['label'],
		'value' => \number_format_i18n( $bar['count'] ),
		'color' => $bar['color'],
	];
}

$tiles[] = [
	'label' => \__( 'Total amount open', 'orbis-deals' ),
	'value' => $total_amount->format_i18n( $money_format ),
	'color' => '',
];

?>
<div class="card mb-4">
	<div class="card-body">
		<div class="d-flex flex-wrap align-items-baseline gap-2 mb-2">
			<span class="display-6 fw-semibold"><?php echo \esc_html( \number_format_i18n( $percentage ) . '%' ); ?></span>
			<span class="text-body-secondary"><?php \esc_html_e( 'of the deals have been won', 'orbis-deals' ); ?></span>
			<span class="small text-body-secondary ms-auto"><?php echo \esc_html( $period_label ); ?></span>
		</div>

		<div class="progress-stacked mb-4" style="height: 0.75rem;">
			<?php

			foreach ( $bars as $bar ) :
				$bar_percentage = ( $total_deals > 0 ) ? $bar['count'] / $total_deals * 100 : 0;
				$bar_label      = $bar['label'] . ': ' . \number_format_i18n( $bar_percentage ) . '%';

				?>
				<div class="progress" role="progressbar" style="height: 0.75rem; width: <?php echo \esc_attr( (string) \round( $bar_percentage, 2 ) ); ?>%;" aria-label="<?php echo \esc_attr( $bar_label ); ?>" aria-valuenow="<?php echo \esc_attr( (string) \round( $bar_percentage ) ); ?>" aria-valuemin="0" aria-valuemax="100" title="<?php echo \esc_attr( $bar_label ); ?>">
					<div class="progress-bar bg-<?php echo \esc_attr( $bar['color'] ); ?>"></div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="row g-3">
			<?php foreach ( $tiles as $tile ) : ?>

				<div class="col-6 col-md-3">
					<div class="small text-body-secondary d-flex align-items-center gap-2">
						<?php if ( '' !== $tile['color'] ) : ?>
							<span class="d-inline-block rounded-circle bg-<?php echo \esc_attr( $tile['color'] ); ?>" style="width: 0.625rem; height: 0.625rem;" aria-hidden="true"></span>
						<?php endif; ?>

						<?php echo \esc_html( $tile['label'] ); ?>
					</div>

					<div class="fs-3 fw-semibold"><?php echo \esc_html( $tile['value'] ); ?></div>
				</div>

			<?php endforeach; ?>
		</div>
	</div>
</div>
