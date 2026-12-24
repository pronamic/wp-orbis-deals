<?php
/**
 * Admin controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Admin controller class
 */
final class AdminController {
	/**
	 * Construct.
	 */
	public function __construct() {
		\add_action( 'add_meta_boxes', $this->add_meta_boxes( ... ) );

		\add_action( 'save_post_orbis_deal', $this->save_deal( ... ), 10, 2 );

		\add_filter( 'manage_orbis_deal_posts_columns', $this->columns( ... ) );

		\add_action( 'manage_orbis_deal_posts_custom_column', $this->custom_column( ... ), 10, 2 );
	}

	/**
	 * Add meta boxes.
	 *
	 * @return void
	 */
	private function add_meta_boxes(): void {
		\add_meta_box(
			'orbis_deal_details',
			\__( 'Deal Details', 'orbis-deals' ),
			$this->meta_box_deal_details( ... ),
			'orbis_deal',
			'normal',
			'high'
		);
	}

	/**
	 * Meta box deal details.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	private function meta_box_deal_details( \WP_Post $post ): void {
		$deal = new Deal( $post->ID );

		include __DIR__ . '/../admin/meta-box-deal-details.php';
	}

	/**
	 * Save deal.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @phpstan-param positive-int $post_id
	 * @return void
	 */
	private function save_deal( int $post_id, \WP_Post $post ): void {
		if ( \defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$nonce = \sanitize_text_field( $this->get_input( 'orbis_deal_details_meta_box_nonce' ) );

		if ( false === \wp_verify_nonce( $nonce, 'orbis_save_deal_details' ) ) {
			return;
		}

		if ( ! \current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$status_old = ( new Deal( $post_id ) )->get_status_value();
		$status_new = (string) Status::tryFrom( \sanitize_text_field( $this->get_input( '_orbis_deal_status' ) ) )?->value;

		$data = [
			'_orbis_deal_organization_id' => \absint( $this->get_input( '_orbis_deal_organization_id' ) ),
			'_orbis_deal_price'           => \filter_var(
				\sanitize_text_field( $this->get_input( '_orbis_deal_price' ) ),
				FILTER_VALIDATE_FLOAT,
				[
					'flags'   => FILTER_FLAG_ALLOW_THOUSAND,
					'options' => [ 'decimal' => ',' ],
				]
			),
			'_orbis_deal_status'          => $status_new,
		];

		foreach ( $data as $key => $value ) {
			if ( empty( $value ) ) {
				\delete_post_meta( $post_id, $key );
			} else {
				\update_post_meta( $post_id, $key, $value );
			}
		}

		$this->save_lines( $post_id );

		if ( 'publish' === $post->post_status && $status_old !== $status_new ) {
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

	/**
	 * Save lines.
	 *
	 * Uses the REST API route, which validates and sanitizes the lines.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private function save_lines( int $post_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce is verified by the caller and the values are sanitized below.
		$input = \wp_unslash( $_POST['orbis_deal_lines'] ?? [] );

		$lines = [];

		foreach ( \is_array( $input ) ? $input : [] as $item ) {
			if ( ! \is_array( $item ) ) {
				continue;
			}

			$get_value = static function ( string $key, string $fallback ) use ( $item ): string {
				$value = $item[ $key ] ?? '';
				$value = \is_string( $value ) ? $value : '';
				$value = 'link' === $key ? \sanitize_url( $value ) : \sanitize_text_field( $value );

				return '' === $value ? $fallback : $value;
			};

			$lines[] = [
				'quantity'    => (int) $get_value( 'quantity', '0' ),
				'description' => $get_value( 'description', '' ),
				'link'        => $get_value( 'link', '' ),
				'amount'      => $get_value( 'amount', '0' ),
				'recurrence'  => $get_value( 'recurrence', 'none' ),
			];
		}

		$request = new \WP_REST_Request( 'POST', '/orbis/v1/deals/' . $post_id );

		$request->set_param( 'lines', $lines );

		\rest_do_request( $request );
	}

	/**
	 * Get input.
	 *
	 * Returns the unslashed `$_POST` value, the caller sanitizes it.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private function get_input( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce is verified and the value is sanitized by the caller.
		$value = $_POST[ $key ] ?? '';

		return \is_string( $value ) ? \wp_unslash( $value ) : '';
	}

	/**
	 * Columns.
	 *
	 * @return array<string, string>
	 */
	private function columns(): array {
		return [
			'cb'                      => '<input type="checkbox" />',
			'title'                   => \__( 'Title', 'orbis-deals' ),
			'orbis_deal_organization' => \__( 'Organization', 'orbis-deals' ),
			'orbis_deal_price'        => \__( 'Price', 'orbis-deals' ),
			'orbis_deal_status'       => \__( 'Status', 'orbis-deals' ),
			'author'                  => \__( 'Author', 'orbis-deals' ),
			'comments'                => \__( 'Comments', 'orbis-deals' ),
			'date'                    => \__( 'Date', 'orbis-deals' ),
		];
	}

	/**
	 * Custom column.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	private function custom_column( string $column, int $post_id ): void {
		$deal = new Deal( $post_id );

		switch ( $column ) {
			case 'orbis_deal_organization':
				echo \esc_html( (string) $deal->get_organization()?->name );

				break;
			case 'orbis_deal_price':
				// Euro sign and amount, separated by a non-breaking space.
				echo \esc_html( $deal->get_formatted_price( "%1\$s\u{00A0}%2\$s" ) );

				break;
			case 'orbis_deal_status':
				echo \esc_html( (string) $deal->get_status()?->label() );

				break;
		}
	}
}
