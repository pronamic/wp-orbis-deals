<?php
/**
 * Archive deals
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

use Pronamic\Orbis\Deals\Status;
use Pronamic\WordPress\Money\Money;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb, $wp_query;

// Organizations of the deals on this page, in one query.
$organization_ids = [];

foreach ( $wp_query->posts as $deal_post ) {
	$organization_ids[] = (int) \get_post_meta( $deal_post->ID, '_orbis_deal_organization_id', true );
}

$organization_ids = \array_values( \array_unique( \array_filter( $organization_ids ) ) );

$organizations = [];

if ( [] !== $organization_ids ) {
	$organizations = $wpdb->get_results(
		$wpdb->prepare(
			\sprintf(
				'SELECT id, name, post_id FROM %%i WHERE id IN ( %s );',
				\implode( ', ', \array_fill( 0, \count( $organization_ids ), '%d' ) )
			),
			\array_merge( [ $wpdb->prefix . 'orbis_organizations' ], $organization_ids )
		),
		OBJECT_K
	);

	\_prime_post_caches( \array_filter( \array_map( 'intval', \wp_list_pluck( $organizations, 'post_id' ) ) ), false, false );
}

// Euro sign and amount, separated by a non-breaking space.
$money_format = "%1\$s\u{00A0}%2\$s";

\get_header();

require __DIR__ . '/deals-stats.php';

?>
<div class="card">
	<?php require __DIR__ . '/search-form.php'; ?>

	<?php if ( \have_posts() ) : ?>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th scope="col"><?php \esc_html_e( 'Date', 'orbis-deals' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Organization', 'orbis-deals' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Title', 'orbis-deals' ); ?></th>
						<th scope="col" class="text-end"><?php \esc_html_e( 'Price', 'orbis-deals' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Status', 'orbis-deals' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Author', 'orbis-deals' ); ?></th>
						<th scope="col"><span class="visually-hidden"><?php \esc_html_e( 'Actions', 'orbis-deals' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php

					while ( \have_posts() ) :
						\the_post();

						$deal_status  = Status::tryFrom( (string) \orbis_deal_get_the_status( true ) );
						$deal_price   = \orbis_deal_get_the_price();
						$organization = $organizations[ (int) \get_post_meta( \get_the_ID(), '_orbis_deal_organization_id', true ) ] ?? null;

						?>

						<tr id="post-<?php \the_ID(); ?>" <?php \post_class(); ?>>
							<td class="text-nowrap">
								<?php echo \esc_html( (string) \get_the_date() ); ?>
							</td>
							<td>
								<?php if ( null === $organization ) : ?>
									—
								<?php elseif ( empty( $organization->post_id ) ) : ?>
									<?php echo \esc_html( $organization->name ); ?>
								<?php else : ?>
									<a href="<?php echo \esc_url( (string) \get_permalink( (int) $organization->post_id ) ); ?>"><?php echo \esc_html( $organization->name ); ?></a>
								<?php endif; ?>
							</td>
							<td>
								<a href="<?php \the_permalink(); ?>"><?php \the_title(); ?></a>

								<?php \get_template_part( 'templates/table-cell-comments' ); ?>
							</td>
							<td class="text-end text-nowrap">
								<?php echo \esc_html( '' === $deal_price ? '' : ( new Money( $deal_price, 'EUR' ) )->format_i18n( $money_format ) ); ?>
							</td>
							<td>
								<?php if ( null === $deal_status ) : ?>
									—
								<?php else : ?>
									<span class="badge <?php echo \esc_attr( $deal_status->badge_class() ); ?>"><?php echo \esc_html( $deal_status->label() ); ?></span>
								<?php endif; ?>
							</td>
							<td class="text-nowrap">
								<?php \the_author(); ?>
							</td>
							<td class="text-end">
								<?php \get_template_part( 'templates/table-cell-actions' ); ?>
							</td>
						</tr>

					<?php endwhile; ?>
				</tbody>
			</table>
		</div>

	<?php else : ?>

		<?php \get_template_part( 'templates/content-none' ); ?>

	<?php endif; ?>
</div>

<?php

if ( \function_exists( 'orbis_content_nav' ) ) {
	\orbis_content_nav();
} else {
	\the_posts_pagination();
}

\get_footer();
