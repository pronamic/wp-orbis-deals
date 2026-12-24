<?php
/**
 * Search form
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

$archive_url    = (string) \get_post_type_archive_link( 'orbis_deal' );
$search_query   = (string) \get_search_query( false );
$current_status = \get_query_var( 'orbis_deal_status' );
$current_status = \is_string( $current_status ) ? $current_status : '';

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$current_orderby = ( isset( $_GET['orderby'] ) && \is_string( $_GET['orderby'] ) ) ? \sanitize_key( \wp_unslash( $_GET['orderby'] ) ) : '';
$current_order   = ( isset( $_GET['order'] ) && \is_string( $_GET['order'] ) ) ? \strtoupper( \sanitize_key( \wp_unslash( $_GET['order'] ) ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$sort_options = [
	[
		'label'   => \__( 'Newest first', 'orbis-deals' ),
		'orderby' => 'date',
		'order'   => 'DESC',
	],
	[
		'label'   => \__( 'Oldest first', 'orbis-deals' ),
		'orderby' => 'date',
		'order'   => 'ASC',
	],
	[
		'label'   => \__( 'Recently modified', 'orbis-deals' ),
		'orderby' => 'modified',
		'order'   => 'DESC',
	],
	[
		'label'   => \__( 'Title', 'orbis-deals' ),
		'orderby' => 'title',
		'order'   => 'ASC',
	],
	[
		'label'   => \__( 'Author', 'orbis-deals' ),
		'orderby' => 'author',
		'order'   => 'ASC',
	],
];

$current_sort = null;

foreach ( $sort_options as $sort_option ) {
	if ( $sort_option['orderby'] === $current_orderby && $sort_option['order'] === $current_order ) {
		$current_sort = $sort_option;
	}
}

$filter_args = \array_filter(
	[
		's'                 => \rawurlencode( $search_query ),
		'orbis_deal_status' => \rawurlencode( $current_status ),
	]
);

?>
<div class="card-body">
	<form method="get" action="<?php echo \esc_url( $archive_url ); ?>">
		<?php if ( null !== $current_sort ) : ?>
			<input type="hidden" name="orderby" value="<?php echo \esc_attr( $current_sort['orderby'] ); ?>">
			<input type="hidden" name="order" value="<?php echo \esc_attr( $current_sort['order'] ); ?>">
		<?php endif; ?>

		<div class="d-flex flex-wrap justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<label for="orbis_search_query" class="visually-hidden"><?php \esc_html_e( 'Search', 'orbis-deals' ); ?></label>

				<input id="orbis_search_query" type="search" class="form-control" name="s" placeholder="<?php \esc_attr_e( 'Search', 'orbis-deals' ); ?>" value="<?php echo \esc_attr( $search_query ); ?>">

				<button type="submit" class="btn btn-secondary"><?php \esc_html_e( 'Search', 'orbis-deals' ); ?></button>
			</div>

			<div class="d-flex flex-wrap align-items-center gap-2">
				<div class="dropdown">
					<button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
						<?php echo \esc_html( null === $current_sort ? \__( 'Sort by…', 'orbis-deals' ) : $current_sort['label'] ); ?>
					</button>

					<ul class="dropdown-menu">
						<?php foreach ( $sort_options as $sort_option ) : ?>

							<?php

							$sort_url = \add_query_arg(
								$filter_args + [
									'orderby' => $sort_option['orderby'],
									'order'   => $sort_option['order'],
								],
								$archive_url
							);

							?>
							<li>
								<a class="dropdown-item <?php echo \esc_attr( $sort_option === $current_sort ? 'active' : '' ); ?>" href="<?php echo \esc_url( $sort_url ); ?>"><?php echo \esc_html( $sort_option['label'] ); ?></a>
							</li>

						<?php endforeach; ?>
					</ul>
				</div>

				<label for="orbis_deal_status" class="visually-hidden"><?php \esc_html_e( 'Status', 'orbis-deals' ); ?></label>

				<select id="orbis_deal_status" name="orbis_deal_status" class="form-select w-auto">
					<option value=""><?php \esc_html_e( '— Select Status —', 'orbis-deals' ); ?></option>

					<?php foreach ( Status::cases() as $deal_status ) : ?>

						<option value="<?php echo \esc_attr( $deal_status->value ); ?>" <?php \selected( $deal_status->value, $current_status ); ?>><?php echo \esc_html( $deal_status->label() ); ?></option>

					<?php endforeach; ?>
				</select>

				<button type="submit" class="btn btn-secondary"><?php \esc_html_e( 'Filter', 'orbis-deals' ); ?></button>
			</div>
		</div>
	</form>
</div>
