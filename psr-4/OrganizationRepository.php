<?php
/**
 * Organization repository
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Organization repository class
 *
 * Reads the organizations from the table of the Orbis Organizations plugin.
 */
final class OrganizationRepository {
	/**
	 * Find organizations by their Orbis IDs.
	 *
	 * @param array<int> $ids Orbis organization IDs.
	 * @return array<int, object{id: string, name: string, post_id: string|null}> Organizations by Orbis ID.
	 */
	public function find_by_ids( array $ids ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$ids = \array_values( \array_unique( \array_filter( $ids ) ) );

		if ( [] === $ids ) {
			return [];
		}

		$placeholders = \implode( ', ', \array_fill( 0, \count( $ids ), '%d' ) );

		/**
		 * Organizations.
		 *
		 * @var array<object{id: string, name: string, post_id: string|null}>|null $results
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$results = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The IDs are unpacked.
			$wpdb->prepare(
				"SELECT id, name, post_id FROM %i WHERE id IN ( $placeholders );", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Only contains `%d` placeholders.
				$wpdb->prefix . 'orbis_organizations',
				...$ids
			)
		);

		$organizations = [];

		foreach ( $results ?? [] as $organization ) {
			$organizations[ (int) $organization->id ] = $organization;
		}

		return $organizations;
	}
}
