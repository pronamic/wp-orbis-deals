<?php
/**
 * Meta box deal details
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

/**
 * Deal.
 *
 * @var Deal $deal
 */

$price = $deal->get_price();

\wp_nonce_field( 'orbis_save_deal_details', 'orbis_deal_details_meta_box_nonce' );

?>
<table class="form-table">
	<tr valign="top">
		<th scope="row">
			<label for="orbis_deal_organization"><?php \esc_html_e( 'Organization ID', 'orbis-deals' ); ?></label>
		</th>
		<td>
			<select id="orbis_deal_organization" name="_orbis_deal_organization_id" class="orbis-id-control orbis-organization-id-control regular-text">
				<option id="orbis_select2_default" value="<?php echo \esc_attr( 0 === $deal->get_organization_id() ? '' : (string) $deal->get_organization_id() ); ?>">
					<?php echo \esc_html( (string) $deal->get_organization()?->name ); ?>
				</option>
			</select>
		</td>
	</tr>
	<tr valign="top">
		<th scope="row">
			<label for="orbis_deal_price"><?php \esc_html_e( 'Price', 'orbis-deals' ); ?></label>
		</th>
		<td>
			<input id="orbis_deal_price" name="_orbis_deal_price" value="<?php echo \esc_attr( \is_numeric( $price ) ? \number_format( (float) $price, 2, ',', '.' ) : '' ); ?>" type="text" class="regular-text" />
		</td>
	</tr>
	<tr valign="top">
		<th scope="row">
			<label for="orbis_deal_status"><?php \esc_html_e( 'Status', 'orbis-deals' ); ?></label>
		</th>
		<td>
			<select id="orbis_deal_status" name="_orbis_deal_status">
				<?php

				foreach ( Status::cases() as $deal_status ) {
					\printf(
						'<option value="%s" %s>%s</option>',
						\esc_attr( $deal_status->value ),
						\selected( $deal_status->value, $deal->get_status_value(), false ),
						\esc_html( $deal_status->label() )
					);
				}

				?>
			</select>
		</td>
	</tr>
</table>

<?php

$lines = $deal->get_lines();

\array_push( $lines, ...\array_fill( 0, 5, new DealLine() ) );

$recurrence_options = [
	'none'    => \__( 'None', 'orbis-deals' ),
	'annual'  => \__( 'Annual', 'orbis-deals' ),
	'monthly' => \__( 'Monthly', 'orbis-deals' ),
];

?>
<table>
	<thead>
		<tr>
			<th scope="col"><?php \esc_html_e( 'Quantity', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Description', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Link', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Amount', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Recurrence', 'orbis-deals' ); ?></th>
		</tr>
	</thead>

	<tbody>

		<?php foreach ( $lines as $key => $line ) : ?>

			<tr>
				<td>
					<input type="number" name="orbis_deal_lines[<?php echo \esc_attr( (string) $key ); ?>][quantity]" value="<?php echo \esc_attr( $line->is_empty() ? '' : (string) $line->quantity ); ?>">
				</td>
				<td>
					<input type="text" name="orbis_deal_lines[<?php echo \esc_attr( (string) $key ); ?>][description]" value="<?php echo \esc_attr( $line->description ); ?>">
				</td>
				<td>
					<input type="url" name="orbis_deal_lines[<?php echo \esc_attr( (string) $key ); ?>][link]" value="<?php echo \esc_attr( $line->link ); ?>">
				</td>
				<td>
					<input type="number" name="orbis_deal_lines[<?php echo \esc_attr( (string) $key ); ?>][amount]" min="0" step="0.01" value="<?php echo \esc_attr( $line->is_empty() ? '' : (string) $line->amount ); ?>">
				</td>
				<td>
					<select name="orbis_deal_lines[<?php echo \esc_attr( (string) $key ); ?>][recurrence]">
						<?php

						foreach ( $recurrence_options as $value => $label ) {
							\printf(
								'<option value="%s" %s>%s</option>',
								\esc_attr( $value ),
								\selected( $value, $line->recurrence, false ),
								\esc_html( $label )
							);
						}

						?>
					</select>
				</td>
			</tr>

		<?php endforeach; ?>

	</tbody>
</table>
