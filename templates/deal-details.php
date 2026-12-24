<?php
/**
 * Deal details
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

$deal_post = \get_post();

if ( null === $deal_post ) {
	return;
}

$deal = new Deal( $deal_post->ID );

$deal_organization = $deal->get_organization();

if ( \function_exists( 'p2p_type' ) ) {
	foreach ( [
		'orbis_deals_to_organizations' => 'organizations',
		'orbis_deals_to_persons'       => 'persons',
	] as $connection_type => $property ) {
		$connection = \p2p_type( $connection_type );

		if ( false !== $connection ) {
			$connection->each_connected( $wp_query, [], $property );
		}
	}
}

/**
 * Connected organizations, set by Posts 2 Posts.
 *
 * @var array<\WP_Post> $connected_organizations
 */
$connected_organizations = $deal_post->organizations ?? [];

/**
 * Connected persons, set by Posts 2 Posts.
 *
 * @var array<\WP_Post> $connected_persons
 */
$connected_persons = $deal_post->persons ?? [];

// Euro sign and amount, separated by a non-breaking space.
$money_format = "%1\$s\u{00A0}%2\$s";

$url_agreement_form = \add_query_arg(
	[
		'orbis_deal_id'   => $deal->post_id,
		'orbis_deal_hash' => \wp_hash( (string) $deal->post_id ),
	],
	'https://www.pronamic.nl/akkoordformulier/'
);

?>
<div class="card mb-3">
	<div class="card-header"><?php \esc_html_e( 'Deal Details', 'orbis-deals' ); ?></div>

	<div class="card-body">
		<div class="content">
			<dl>
				<dt><?php \esc_html_e( 'Organization', 'orbis-deals' ); ?></dt>
				<dd>
					<?php if ( null === $deal_organization ) : ?>
						—
					<?php elseif ( empty( $deal_organization->post_id ) ) : ?>
						<?php echo \esc_html( $deal_organization->name ); ?>
					<?php else : ?>
						<a href="<?php echo \esc_url( (string) \get_permalink( (int) $deal_organization->post_id ) ); ?>"><?php echo \esc_html( $deal_organization->name ); ?></a>
					<?php endif; ?>
				</dd>

				<dt><?php \esc_html_e( 'Agreement Form', 'orbis-deals' ); ?></dt>
				<dd>
					<i class="fas fa-handshake"></i> <a href="<?php echo \esc_url( $url_agreement_form ); ?>"><?php \esc_html_e( 'Agreement Form', 'orbis-deals' ); ?></a>
				</dd>

				<dt><?php \esc_html_e( 'Price', 'orbis-deals' ); ?></dt>
				<dd>
					<?php echo \esc_html( $deal->get_formatted_price( $money_format ) ); ?>
				</dd>

				<dt><?php \esc_html_e( 'Status', 'orbis-deals' ); ?></dt>
				<dd>
					<?php echo \esc_html( (string) $deal->get_status()?->label() ); ?>
				</dd>
			</dl>
		</div>
	</div>
</div>

<?php if ( [] !== $connected_organizations ) : ?>

	<div class="card mb-3">
		<div class="card-header"><?php \esc_html_e( 'Organizations', 'orbis-deals' ); ?></div>

		<ul class="list">

			<?php foreach ( $connected_organizations as $connected_organization ) : ?>

				<li>
					<a href="<?php echo \esc_url( (string) \get_permalink( $connected_organization ) ); ?>"><?php echo \esc_html( \get_the_title( $connected_organization ) ); ?></a>
				</li>

			<?php endforeach; ?>

		</ul>
	</div>

<?php endif; ?>

<?php if ( [] !== $connected_persons ) : ?>

	<div class="card mb-3">
		<div class="card-header"><?php \esc_html_e( 'Persons', 'orbis-deals' ); ?></div>

		<ul class="list">

			<?php foreach ( $connected_persons as $connected_person ) : ?>

				<li>
					<a href="<?php echo \esc_url( (string) \get_permalink( $connected_person ) ); ?>"><?php echo \esc_html( \get_the_title( $connected_person ) ); ?></a>
				</li>

			<?php endforeach; ?>

		</ul>
	</div>

<?php endif; ?>
