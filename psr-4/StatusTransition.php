<?php
/**
 * Status transition
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Status transition class
 *
 * Fires the actions for status changes, shared by the admin and the abilities.
 */
final class StatusTransition {
	/**
	 * Fire the status actions of a published deal, if the status changed.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $status_old Old status.
	 * @param string $status_new New status.
	 * @return void
	 */
	public static function notify( int $post_id, string $status_old, string $status_new ): void {
		if ( $status_old === $status_new ) {
			return;
		}

		/**
		 * Fires when the status of a published deal changes from a specific status to another specific status.
		 *
		 * @param int $post_id Post ID.
		 */
		\do_action( 'orbis_deal_status_' . $status_old . '_to_' . $status_new, $post_id );

		/**
		 * Fires when the status of a published deal changes.
		 *
		 * @param int    $post_id    Post ID.
		 * @param string $status_old Old status.
		 * @param string $status_new New status.
		 */
		\do_action( 'orbis_deal_status_update', $post_id, $status_old, $status_new );
	}
}
