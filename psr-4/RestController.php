<?php
/**
 * REST controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * REST controller class
 */
final class RestController {
	/**
	 * Construct.
	 */
	public function __construct() {
		\add_action( 'rest_api_init', $this->rest_api_init( ... ) );
	}

	/**
	 * REST API initialize.
	 *
	 * @link https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/
	 * @return void
	 */
	private function rest_api_init(): void {
		\register_rest_route(
			'orbis/v1',
			'deals/(?P<post_id>[\d]+)',
			[
				'methods'             => 'GET',
				'callback'            => $this->get_deal( ... ),
				'permission_callback' => '__return_true',
				'args'                => [
					'post_id' => [
						'description' => \__( 'Deal post ID.', 'orbis-deals' ),
						'type'        => 'integer',
					],
				],
			]
		);

		\register_rest_route(
			'orbis/v1',
			'deals/(?P<post_id>[\d]+)',
			[
				'methods'             => 'POST',
				'callback'            => $this->update_deal( ... ),
				'permission_callback' => '__return_true',
				'args'                => [
					'post_id' => [
						'description' => \__( 'Deal post ID.', 'orbis-deals' ),
						'type'        => 'integer',
					],
					'lines'   => [
						'description' => \__( 'Contains the deal lines.', 'orbis-deals' ),
						'type'        => 'array',
						'items'       => [
							'type'       => 'object',
							'properties' => [
								'quantity'    => [
									'description' => \__( 'Quantity.', 'orbis-deals' ),
									'type'        => 'integer',
									'required'    => false,
								],
								'description' => [
									'description' => \__( 'Description.', 'orbis-deals' ),
									'type'        => 'string',
									'required'    => false,
								],
								'link'        => [
									'description' => \__( 'Link.', 'orbis-deals' ),
									'type'        => 'string',
									'format'      => 'uri',
									'required'    => false,
								],
								'amount'      => [
									'description' => \__( 'Amount.', 'orbis-deals' ),
									'type'        => 'number',
									'required'    => false,
								],
								'recurrence'  => [
									'description' => \__( 'Recurrence.', 'orbis-deals' ),
									'type'        => 'string',
									'enum'        => [
										'none',
										'annual',
										'monthly',
									],
									'required'    => false,
								],
							],
						],
					],
				],
			]
		);
	}

	/**
	 * Get deal.
	 *
	 * @param \WP_REST_Request $request WordPress REST API request object.
	 * @return array<string, mixed>
	 */
	private function get_deal( \WP_REST_Request $request ): array {
		$post_id = $this->get_post_id( $request );

		$author_id = (int) \get_post_field( 'post_author', $post_id );

		return [
			'post_id'   => $post_id,
			'reference' => \sprintf( 'Deal %s', $post_id ),
			'hash'      => \wp_hash( (string) $post_id ),
			'customer'  => $this->get_customer( $post_id ),
			'supplier'  => [
				'name'  => \get_the_author_meta( 'display_name', $author_id ),
				'email' => \get_the_author_meta( 'user_email', $author_id ),
			],
			'lines'     => ( new Deal( $post_id ) )->get_lines(),
		];
	}

	/**
	 * Get post ID.
	 *
	 * @param \WP_REST_Request $request WordPress REST API request object.
	 * @return int
	 */
	private function get_post_id( \WP_REST_Request $request ): int {
		$post_id = $request->get_param( 'post_id' );

		return \is_int( $post_id ) ? $post_id : 0;
	}

	/**
	 * Get customer.
	 *
	 * @param int $post_id Deal post ID.
	 * @return array<string, mixed>
	 */
	private function get_customer( int $post_id ): array {
		$customer = [
			'first_name'    => '',
			'last_name'     => '',
			'company_name'  => '',
			'kvk_number'    => '',
			'vat_number'    => '',
			'address'       => '',
			'postal_code'   => '',
			'city'          => '',
			'invoice_email' => '',
		];

		$organization = $this->get_connected_post( $post_id, 'orbis_organization', 'orbis_deals_to_organizations' );

		if ( null !== $organization ) {
			$customer['company_name']  = \get_the_title( $organization );
			$customer['kvk_number']    = \get_post_meta( $organization->ID, '_orbis_kvk_number', true );
			$customer['vat_number']    = \get_post_meta( $organization->ID, '_orbis_vat_number', true );
			$customer['address']       = \get_post_meta( $organization->ID, '_orbis_address', true );
			$customer['postal_code']   = \get_post_meta( $organization->ID, '_orbis_postcode', true );
			$customer['city']          = \get_post_meta( $organization->ID, '_orbis_city', true );
			$customer['invoice_email'] = \get_post_meta( $organization->ID, '_orbis_invoice_email', true );
		}

		$person = $this->get_connected_post( $post_id, 'orbis_person', 'orbis_deals_to_persons' );

		if ( null !== $person ) {
			$names = \explode( ' ', \get_the_title( $person ) );

			$customer['first_name'] = \array_shift( $names );
			$customer['last_name']  = \implode( ' ', $names );
		}

		return $customer;
	}

	/**
	 * Get the first post that is connected to the deal.
	 *
	 * @param int    $post_id         Deal post ID.
	 * @param string $post_type       Post type of the connected post.
	 * @param string $connection_type Posts 2 Posts connection type.
	 * @return \WP_Post|null
	 */
	private function get_connected_post( int $post_id, string $post_type, string $connection_type ): ?\WP_Post {
		$query = new \WP_Query(
			[
				'post_type'           => $post_type,
				'connected_type'      => $connection_type,
				'connected_items'     => $post_id,
				'posts_per_page'      => 1,
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			]
		);

		$post = $query->posts[0] ?? null;

		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * Update deal.
	 *
	 * @param \WP_REST_Request $request WordPress REST API request object.
	 * @return void
	 */
	private function update_deal( \WP_REST_Request $request ): void {
		$param = $request->get_param( 'lines' );

		$lines = [];

		foreach ( \is_array( $param ) ? $param : [] as $item ) {
			$line = DealLine::from_array( (array) $item );

			if ( ! $line->is_empty() ) {
				$lines[] = $line;
			}
		}

		\update_post_meta( $this->get_post_id( $request ), '_orbis_deal_lines', \wp_slash( (string) \wp_json_encode( $lines ) ) );
	}
}
