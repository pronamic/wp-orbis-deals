<?php
/**
 * Mailings controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Mailings controller class
 *
 * Integration with the Orbis Mailings plugin.
 */
final class MailingsController {
	/**
	 * Construct.
	 */
	public function __construct() {
		\add_filter( 'orbis_mailings_recent_posts_columns', $this->recent_posts_columns( ... ), 10, 2 );
	}

	/**
	 * Add the price to the recent deals table.
	 *
	 * @param array<string, array{label: string, render: callable(\WP_Post): string}> $columns   Columns.
	 * @param string                                                                  $post_type Post type.
	 * @return array<string, array{label: string, render: callable(\WP_Post): string}>
	 */
	private function recent_posts_columns( array $columns, string $post_type ): array {
		if ( 'orbis_deal' !== $post_type ) {
			return $columns;
		}

		$columns['price'] = [
			'label'  => \__( 'Price', 'orbis-deals' ),
			'render' => static fn ( \WP_Post $post ): string => \esc_html( ( new Deal( $post->ID ) )->get_formatted_price() ),
		];

		return $columns;
	}
}
