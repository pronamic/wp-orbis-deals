<?php
/**
 * Archive deals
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

global $wp_query;

/**
 * WordPress query.
 *
 * @var \WP_Query $wp_query
 */

// Organizations of the deals on this page, in one query.
$organization_ids = [];

foreach ( $wp_query->posts ?? [] as $deal_post ) {
	if ( $deal_post instanceof \WP_Post ) {
		$organization_ids[] = ( new Deal( $deal_post->ID ) )->get_organization_id();
	}
}

$organizations = ( new OrganizationRepository() )->find_by_ids( $organization_ids );

$organization_post_ids = [];

foreach ( $organizations as $organization ) {
	$organization_post_ids[] = (int) $organization->post_id;
}

\_prime_post_caches( \array_filter( $organization_post_ids ), false, false );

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

						$deal         = new Deal( (int) \get_the_ID() );
						$deal_status  = $deal->get_status();
						$organization = $organizations[ $deal->get_organization_id() ] ?? null;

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
								<?php echo \esc_html( $deal->get_formatted_price( $money_format ) ); ?>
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
