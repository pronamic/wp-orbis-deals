<?php
/**
 * Status comment controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Status comment controller class
 *
 * Logs status changes as comments on the deal.
 */
final class StatusCommentController {
	/**
	 * Construct.
	 */
	public function __construct() {
		\add_action( 'orbis_deal_status_update', $this->add_comment( ... ), 10, 3 );
	}

	/**
	 * Add comment.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $status_old Old status.
	 * @param string $status_new New status.
	 * @return void
	 */
	private function add_comment( $post_id, $status_old, $status_new ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- The parameters are defined by the action.
		$status = Status::tryFrom( $status_new );

		$comment_type = match ( $status ) {
			Status::Won  => 'orbis_deal_won',
			Status::Lost => 'orbis_deal_lost',
			default      => 'orbis_comment',
		};

		$comment_content = \sprintf(
			/* translators: 1: title of the deal, 2: status (won, lost), 3: name of the user */
			\__( "The deal '%1\$s' was marked '%2\$s' by %3\$s.", 'orbis-deals' ),
			\get_the_title( $post_id ),
			(string) $status?->label(),
			\wp_get_current_user()->display_name
		);

		\wp_insert_comment(
			[
				'comment_post_ID' => $post_id,
				'comment_content' => $comment_content,
				'comment_author'  => 'Orbis',
				'comment_type'    => $comment_type,
			]
		);
	}
}
