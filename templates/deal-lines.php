<?php
/**
 * Deal lines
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
 * Deal.
 *
 * @var Deal $deal
 */

$deal_lines = $deal->get_lines();

if ( [] === $deal_lines ) {
	return;
}

$total = new Money();

// Euro sign and amount, separated by a non-breaking space.
$money_format = "%1\$s\u{00A0}%2\$s";

?>
<table class="table table-striped table-sm">
	<thead>
		<tr>
			<th scope="col"><?php \esc_html_e( 'Description', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Quantity', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Amount', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Total', 'orbis-deals' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Recurrence', 'orbis-deals' ); ?></th>
		</tr>
	</thead>

	<tbody>

		<?php foreach ( $deal_lines as $line ) : ?>

			<tr>
				<?php

				$line_amount = new Money( $line->amount );
				$line_total  = $line_amount->multiply( $line->quantity );
				$total       = $total->add( $line_total );

				?>
				<td>
					<?php 

					if ( '' === $line->link ) {
						echo \esc_html( $line->description );
					}

					if ( '' !== $line->link ) {
						\printf(
							'<a href="%s">%s</a>',
							\esc_url( $line->link ),
							\esc_html( $line->description )
						);
					}

					?>
				</td>
				<td>
					<?php echo \esc_html( \number_format_i18n( $line->quantity ) ); ?> ×
				</td>
				<td>
					<?php echo \esc_html( $line_amount->format_i18n( $money_format ) ); ?>
				</td>
				<td>
					<?php echo \esc_html( $line_total->format_i18n( $money_format ) ); ?>
				</td>
				<td>
					<?php

					switch ( $line->recurrence ) {
						case 'annual':
							\esc_html_e( 'Annual', 'orbis-deals' );

							break;
						case 'monthly':
							\esc_html_e( 'Monthly', 'orbis-deals' );

							break;
						case 'none':
							\esc_html_e( 'One-time', 'orbis-deals' );

							break;
						default:
							echo \esc_html( $line->recurrence );

							break;
					}

					?>
				</td>
			</tr>

		<?php endforeach; ?>

	</tbody>

	<tfoot>
		<tr>
			<td></td>
			<td></td>
			<td></td>
			<td>
				<?php echo \esc_html( $total->format_i18n( $money_format ) ); ?>
			</td>
			<td></td>
		</tr>
	</tfoot>
</table>
