<?php
/**
 * Query controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Query controller class
 */
final class QueryController {
	/**
	 * Construct.
	 */
	public function __construct() {
		\add_filter( 'query_vars', $this->query_vars( ... ) );

		\add_action( 'pre_get_posts', $this->pre_get_posts( ... ) );
	}

	/**
	 * Query vars.
	 *
	 * @param array<string> $query_vars Query vars.
	 * @return array<string>
	 */
	private function query_vars( array $query_vars ): array {
		$query_vars[] = 'orbis_deal_status';

		return $query_vars;
	}

	/**
	 * Pre get posts.
	 *
	 * Filters the deals by the `orbis_deal_status` query var.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	private function pre_get_posts( \WP_Query $query ): void {
		if ( 'orbis_deal' !== $query->get( 'post_type' ) ) {
			return;
		}

		$status = $query->get( 'orbis_deal_status' );

		if ( empty( $status ) ) {
			return;
		}

		$meta_query = $query->get( 'meta_query' );

		if ( ! \is_array( $meta_query ) ) {
			$meta_query = [];
		}

		$meta_query[] = [
			'key'   => '_orbis_deal_status',
			'value' => $status,
		];

		$query->set( 'meta_query', $meta_query );
	}
}
