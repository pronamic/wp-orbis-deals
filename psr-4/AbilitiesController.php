<?php
/**
 * Abilities controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

use Pronamic\WordPress\Money\Money;
use WP_Error;
use WP_Post;

/**
 * Abilities controller class
 *
 * @link https://developer.wordpress.org/news/2025/11/introducing-the-wordpress-abilities-api/
 */
final readonly class AbilitiesController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_categories_init', $this->register_ability_categories( ... ) );
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );

		\add_filter( 'orbis_mcp_server_tools', $this->mcp_server_tools( ... ) );
	}

	/**
	 * Add abilities to the Orbis MCP server tools.
	 *
	 * @link https://github.com/pronamic/orbis-mcp-server
	 * @param string[] $tools Ability names.
	 * @return string[]
	 */
	private function mcp_server_tools( array $tools ): array {
		$tools[] = 'orbis-deals/search';
		$tools[] = 'orbis-deals/get';
		$tools[] = 'orbis-deals/create';
		$tools[] = 'orbis-deals/update';

		return $tools;
	}

	/**
	 * Register ability categories.
	 *
	 * @return void
	 */
	private function register_ability_categories(): void {
		\wp_register_ability_category(
			'orbis-deals',
			[
				'label'       => \__( 'Orbis Deals', 'orbis-deals' ),
				'description' => \__( 'Abilities for working with Orbis deals.', 'orbis-deals' ),
			]
		);
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$deal_schema = $this->get_deal_schema();

		$identifiers = [
			'post_id' => [
				'type'        => 'integer',
				'description' => \__( 'Post ID of the deal, the post_id in the orbis-deals/search output.', 'orbis-deals' ),
				'minimum'     => 1,
			],
			'url'     => [
				'type'        => 'string',
				'description' => \__( 'URL of the Orbis page of the deal, for example a link the user pasted.', 'orbis-deals' ),
				'minLength'   => 1,
			],
		];

		$fields = $this->get_input_fields();

		$change_schema = [
			'type'       => 'object',
			'properties' => [
				'deal'    => $deal_schema,
				'comment' => AuditTrail::get_output_schema(),
			],
		];

		$read_meta = [
			'show_in_rest' => true,
			'annotations'  => [
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			],
		];

		\wp_register_ability(
			'orbis-deals/search',
			[
				'label'               => \__( 'Search deals', 'orbis-deals' ),
				'description'         => \__( 'Searches the published Orbis deals and returns the matching deals with their organization, price and status. Without a search term all deals are returned, newest first. Example: the open deals of an organization are status "pending" with the organization_post_id. Use orbis-deals/get for the full description, the deal lines and the connected organizations and persons of a deal, and orbis/search-comments for the comments of a deal.', 'orbis-deals' ),
				'category'            => 'orbis-deals',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [
						'search'               => [
							'type'        => 'string',
							'description' => \__( 'Search term, matched against the title and description of the deal and the organization name.', 'orbis-deals' ),
						],
						'status'               => [
							'type'        => 'string',
							'description' => \__( 'Limit the results to pending, won or lost deals, or any deal.', 'orbis-deals' ),
							'enum'        => [ ...$this->get_status_values(), 'any' ],
							'default'     => 'any',
						],
						'organization_post_id' => [
							'type'        => 'integer',
							'description' => \__( 'Limit the results to deals of this organization: the post_id in the orbis-organizations/search output.', 'orbis-deals' ),
							'minimum'     => 1,
						],
						'orderby'              => [
							'type'        => 'string',
							'description' => \__( 'Sort the deals by creation date, modification date, title or price.', 'orbis-deals' ),
							'enum'        => [ 'created', 'modified', 'title', 'price' ],
							'default'     => 'created',
						],
						'order'                => [
							'type'        => 'string',
							'description' => \__( 'Sort order. Defaults to ascending for the title and descending for the dates and the price.', 'orbis-deals' ),
							'enum'        => [ 'asc', 'desc' ],
						],
						'per_page'             => [
							'type'        => 'integer',
							'description' => \__( 'Maximum number of deals to return.', 'orbis-deals' ),
							'minimum'     => 1,
							'maximum'     => 100,
							'default'     => 50,
						],
						'page'                 => [
							'type'        => 'integer',
							'description' => \__( 'Page of results to return.', 'orbis-deals' ),
							'minimum'     => 1,
							'default'     => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'total'    => [ 'type' => 'integer' ],
						'page'     => [ 'type' => 'integer' ],
						'per_page' => [ 'type' => 'integer' ],
						'deals'    => [
							'type'  => 'array',
							'items' => $deal_schema,
						],
					],
				],
				'execute_callback'    => $this->search_deals( ... ),
				'permission_callback' => static fn (): bool => \current_user_can( 'edit_posts' ),
				'meta'                => $read_meta,
			]
		);

		\wp_register_ability(
			'orbis-deals/get',
			[
				'label'               => \__( 'Get deal', 'orbis-deals' ),
				'description'         => \__( 'Returns a single published Orbis deal with the full description, the deal lines and the connected organizations and persons. Pass exactly one of post_id or url: a link to an Orbis deal page that the user pastes can be passed as url.', 'orbis-deals' ),
				'category'            => 'orbis-deals',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => $identifiers,
					'additionalProperties' => false,
				],
				'output_schema'       => $deal_schema,
				'execute_callback'    => $this->get_deal( ... ),
				'permission_callback' => static fn (): bool => \current_user_can( 'edit_posts' ),
				'meta'                => $read_meta,
			]
		);

		\wp_register_ability(
			'orbis-deals/create',
			[
				'label'               => \__( 'Create deal', 'orbis-deals' ),
				'description'         => \__( 'Creates an Orbis deal and publishes it immediately. Every call creates a new deal: use orbis-deals/search first to check that the deal does not exist yet. Look up the organization with orbis-organizations/search and pass its post_id as organization_post_id. Only pass the details the user gave, do not make up a price or deal lines. A comment with the details is added to the deal, with the AI provider and model. AI assistants must always pass their AI provider and model in the ai input.', 'orbis-deals' ),
				'category'            => 'orbis-deals',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'title', 'ai' ],
					'properties'           => \array_replace_recursive( $fields, [ 'status' => [ 'default' => Status::Pending->value ] ] ) + AuditTrail::get_input_properties(),
					'additionalProperties' => false,
				],
				'output_schema'       => $change_schema,
				'execute_callback'    => $this->create_deal( ... ),
				'permission_callback' => static fn (): bool => \current_user_can( 'publish_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-deals/update',
			[
				'label'               => \__( 'Update deal', 'orbis-deals' ),
				'description'         => \__( 'Updates a published Orbis deal, for example to mark it as won or lost. Pass exactly one of post_id or url. Only the fields in the input are changed, so only pass the fields the user asked to change. Get the deal with orbis-deals/get first and pass its modified as expected_modified. The deal lines are replaced as a whole, so also pass the lines that stay the same. A comment with the old and new values is added to the deal, with the AI provider and model. AI assistants must always pass their AI provider and model in the ai input.', 'orbis-deals' ),
				'category'            => 'orbis-deals',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'ai' ],
					'properties'           => $identifiers + $fields + [
						'expected_modified' => [
							'type'        => 'string',
							'description' => \__( 'The modified date from orbis-deals/get. The update is refused when there was a change in the meantime.', 'orbis-deals' ),
						],
					] + AuditTrail::get_input_properties(),
					'additionalProperties' => false,
				],
				'output_schema'       => $change_schema,
				'execute_callback'    => $this->update_deal( ... ),
				'permission_callback' => static fn (): bool => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);
	}

	/**
	 * Get the JSON schema of a deal in ability output.
	 *
	 * @return array<string, mixed>
	 */
	private function get_deal_schema(): array {
		$link = [
			'type'       => 'object',
			'properties' => [
				'href'  => [ 'type' => 'string' ],
				'title' => [ 'type' => 'string' ],
				'type'  => [
					'type'        => 'string',
					'description' => \__( 'Media type of the link target, for example "text/html".', 'orbis-deals' ),
				],
			],
		];

		$connected_posts = [
			'type'  => 'array',
			'items' => [
				'type'       => 'object',
				'properties' => [
					'post_id' => [ 'type' => 'integer' ],
					'name'    => [ 'type' => 'string' ],
					'url'     => [ 'type' => 'string' ],
				],
			],
		];

		return [
			'type'       => 'object',
			'properties' => [
				'_links'                  => [
					'type'        => 'object',
					'description' => \__( 'HAL links of the deal. Each link has an href and a title that describes what the link is for.', 'orbis-deals' ),
					'properties'  => [
						'self' => $link,
						'edit' => $link,
					],
				],
				'post_id'                 => [ 'type' => 'integer' ],
				'title'                   => [ 'type' => 'string' ],
				'content'                 => [
					'type'        => 'string',
					'description' => \__( 'Description of the deal. In orbis-deals/search results this is shortened to a plain text excerpt without markup.', 'orbis-deals' ),
				],
				'organization'            => [
					'type'        => [ 'object', 'null' ],
					'description' => \__( 'Organization of the deal, null if not set.', 'orbis-deals' ),
					'properties'  => [
						'id'      => [
							'type'        => 'integer',
							'description' => \__( 'ID of the organization in the Orbis organizations table.', 'orbis-deals' ),
						],
						'post_id' => [ 'type' => [ 'integer', 'null' ] ],
						'name'    => [ 'type' => 'string' ],
						'url'     => [ 'type' => [ 'string', 'null' ] ],
					],
				],
				'currency'                => [
					'type'        => 'string',
					'description' => \__( 'Currency of the price and the amounts of the deal lines.', 'orbis-deals' ),
				],
				'price'                   => [
					'type'        => [ 'number', 'null' ],
					'description' => \__( 'Price of the deal, null if not set. The price is entered separately and can differ from the total of the deal lines.', 'orbis-deals' ),
				],
				'status'                  => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Status of the deal: pending, won or lost. Null if not set.', 'orbis-deals' ),
				],
				'author'                  => [ 'type' => 'string' ],
				'created'                 => [ 'type' => 'string' ],
				'modified'                => [ 'type' => 'string' ],
				'comment_count'           => [ 'type' => 'integer' ],
				'lines'                   => [
					'type'        => 'array',
					'description' => \__( 'Lines of the deal. Not included in orbis-deals/search results.', 'orbis-deals' ),
					'items'       => [
						'type'       => 'object',
						'properties' => [
							'quantity'    => [ 'type' => 'integer' ],
							'description' => [ 'type' => 'string' ],
							'link'        => [ 'type' => 'string' ],
							'amount'      => [
								'type'        => 'number',
								'description' => \__( 'Amount per unit.', 'orbis-deals' ),
							],
							'recurrence'  => [ 'type' => 'string' ],
						],
					],
				],
				'connected_organizations' => [
					'description' => \__( 'Organizations connected to the deal, in addition to the organization of the deal. Not included in orbis-deals/search results.', 'orbis-deals' ),
				] + $connected_posts,
				'connected_persons'       => [
					'description' => \__( 'Persons connected to the deal. Not included in orbis-deals/search results.', 'orbis-deals' ),
				] + $connected_posts,
			],
		];
	}

	/**
	 * Get the JSON schema of the deal fields in ability input.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_input_fields(): array {
		return [
			'title'                => [
				'type'        => 'string',
				'description' => \__( 'Title of the deal.', 'orbis-deals' ),
				'minLength'   => 1,
			],
			'content'              => [
				'type'        => 'string',
				'description' => \__( 'Description of the deal. It can contain HTML. It replaces the whole description, an empty string clears it.', 'orbis-deals' ),
			],
			'organization_post_id' => [
				'type'        => [ 'integer', 'null' ],
				'description' => \__( 'Organization of the deal: the post_id in the orbis-organizations/search output. Null removes the organization.', 'orbis-deals' ),
				'minimum'     => 1,
			],
			'price'                => [
				'type'        => [ 'number', 'null' ],
				'description' => \__( 'Price of the deal in euros, rounded to 2 decimals. Null clears the price.', 'orbis-deals' ),
				'minimum'     => 0,
			],
			'status'               => [
				'type'        => 'string',
				'description' => \__( 'Status of the deal: pending, won or lost.', 'orbis-deals' ),
				'enum'        => $this->get_status_values(),
			],
			'lines'                => [
				'type'        => 'array',
				'description' => \__( 'All lines of the deal, shown as a table below the description. An empty list removes all lines.', 'orbis-deals' ),
				'items'       => [
					'type'                 => 'object',
					'required'             => [ 'quantity', 'description', 'amount' ],
					'properties'           => [
						'quantity'    => [
							'type'        => 'integer',
							'description' => \__( 'Quantity.', 'orbis-deals' ),
							'minimum'     => 1,
						],
						'description' => [
							'type'        => 'string',
							'description' => \__( 'Description.', 'orbis-deals' ),
							'minLength'   => 1,
						],
						'link'        => [
							'type'        => 'string',
							'description' => \__( 'URL of a page with more information, the description links to it.', 'orbis-deals' ),
						],
						'amount'      => [
							'type'        => 'number',
							'description' => \__( 'Amount per unit in euros, rounded to 2 decimals.', 'orbis-deals' ),
							'minimum'     => 0,
						],
						'recurrence'  => [
							'type'        => 'string',
							'description' => \__( 'Whether the amount is charged once (none), every year (annual) or every month (monthly).', 'orbis-deals' ),
							'enum'        => [ 'none', 'annual', 'monthly' ],
							'default'     => 'none',
						],
					],
					'additionalProperties' => false,
				],
			],
		];
	}

	/**
	 * Search deals.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>
	 */
	private function search_deals( mixed $input = [] ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$input = \is_array( $input ) ? $input : [];

		$search = \is_string( $input['search'] ?? null ) ? \trim( $input['search'] ) : '';
		$like   = '' === $search ? '' : '%' . $wpdb->esc_like( $search ) . '%';

		$status = \is_string( $input['status'] ?? null ) ? $input['status'] : 'any';

		$organization_post_id = \is_int( $input['organization_post_id'] ?? null ) ? $input['organization_post_id'] : 0;

		$orderby = \is_string( $input['orderby'] ?? null ) ? $input['orderby'] : 'created';
		$order   = \is_string( $input['order'] ?? null ) ? $input['order'] : ( 'title' === $orderby ? 'asc' : 'desc' );
		$order   = 'asc' === $order ? 'ASC' : 'DESC';

		$order_sql = match ( $orderby ) {
			'modified' => "post.post_modified $order, post.ID $order",
			'title'    => "post.post_title $order, post.ID $order",
			'price'    => "CAST( price.meta_value AS DECIMAL( 15, 2 ) ) $order, post.ID $order",
			default    => "post.post_date $order, post.ID $order",
		};

		$per_page = \is_int( $input['per_page'] ?? null ) ? \max( 1, \min( 100, $input['per_page'] ) ) : 50;
		$page     = \is_int( $input['page'] ?? null ) ? \max( 1, $input['page'] ) : 1;

		$from_where = <<<'SQL'
			FROM
				%i AS post
					LEFT JOIN
				%i AS price
						ON price.post_id = post.ID AND price.meta_key = '_orbis_deal_price'
					LEFT JOIN
				%i AS deal_status
						ON deal_status.post_id = post.ID AND deal_status.meta_key = '_orbis_deal_status'
					LEFT JOIN
				%i AS deal_organization
						ON deal_organization.post_id = post.ID AND deal_organization.meta_key = '_orbis_deal_organization_id'
					LEFT JOIN
				%i AS organization
						ON organization.id = deal_organization.meta_value
			WHERE
				post.post_type = 'orbis_deal'
					AND
				post.post_status = 'publish'
					AND
				( %s = '' OR post.post_title LIKE %s OR post.post_content LIKE %s OR organization.name LIKE %s )
					AND
				( %s = 'any' OR deal_status.meta_value = %s )
					AND
				( %d = 0 OR organization.post_id = %d )
			SQL;

		$args = [
			$wpdb->posts,
			$wpdb->postmeta,
			$wpdb->postmeta,
			$wpdb->postmeta,
			$wpdb->prefix . 'orbis_organizations',
			$like,
			$like,
			$like,
			$like,
			$status,
			$status,
			$organization_post_id,
			$organization_post_id,
		];

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- The interpolated SQL only contains literals from this method, the arguments are unpacked.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT( DISTINCT post.ID ) $from_where;", ...$args ) );

		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				<<<SQL
				SELECT
					post.ID
				$from_where
				GROUP BY
					post.ID
				ORDER BY
					$order_sql
				LIMIT
					%d
				OFFSET
					%d;
				SQL,
				...[ ...$args, $per_page, ( $page - 1 ) * $per_page ]
			)
		);
		// phpcs:enable

		$post_ids = \array_map( \intval( ... ), $post_ids );

		\_prime_post_caches( $post_ids, false, true );

		$posts = \array_filter(
			\array_map( \get_post( ... ), $post_ids ),
			static fn ( ?WP_Post $post ): bool => null !== $post && \current_user_can( 'read_post', $post->ID )
		);

		// Organizations of the deals on this page, in one query.
		$organizations = ( new OrganizationRepository() )->find_by_ids(
			\array_map( static fn ( WP_Post $post ): int => ( new Deal( $post->ID ) )->get_organization_id(), \array_values( $posts ) )
		);

		return [
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
			'deals'    => \array_map(
				function ( WP_Post $post ) use ( $organizations ): array {
					$data = $this->format_deal( $post, $organizations[ ( new Deal( $post->ID ) )->get_organization_id() ] ?? null );

					$data['content'] = \wp_html_excerpt( \wp_strip_all_tags( $post->post_content ), 500, '…' );

					return $data;
				},
				\array_values( $posts )
			),
		];
	}

	/**
	 * Get deal.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_deal( mixed $input = [] ): array|WP_Error {
		$post = $this->get_deal_post( \is_array( $input ) ? $input : [] );

		return $post instanceof WP_Error ? $post : $this->format_deal_details( $post );
	}

	/**
	 * Create deal.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function create_deal( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$attribution = AuditTrail::get_meta( 'orbis-deals/create', $input );

		if ( $attribution instanceof WP_Error ) {
			return $attribution;
		}

		// The title is required, a missing title gives the same error as an empty title.
		$values = $this->get_values( $input + [ 'title' => '' ] );

		if ( $values instanceof WP_Error ) {
			return $values;
		}

		$values['status'] ??= Status::Pending->value;

		$values = \array_filter( $values, static fn ( string $value ): bool => '' !== $value );

		$meta  = [];
		$lines = [];

		foreach ( $this->get_meta_keys() as $key => $meta_key ) {
			if ( \array_key_exists( $key, $values ) ) {
				$meta[ $meta_key ] = $values[ $key ];

				$lines[] = AuditTrail::get_value_line( $this->get_field_label( $key ), $this->format_value( $key, $values[ $key ] ) );
			}
		}

		$post_id = \wp_insert_post(
			\wp_slash(
				[
					'post_type'    => 'orbis_deal',
					'post_status'  => 'publish',
					'post_title'   => $values['title'] ?? '',
					'post_content' => $values['content'] ?? '',
					'post_author'  => \get_current_user_id(),
					'meta_input'   => $meta,
				]
			),
			true
		);

		if ( $post_id instanceof WP_Error ) {
			return $post_id;
		}

		$comment = AuditTrail::add( $post_id, \__( 'Deal created.', 'orbis-deals' ), $lines, $input, $attribution );

		// Same as in the WordPress admin, where a new deal changes from no status to a status.
		StatusTransition::notify( $post_id, '', $values['status'] );

		return $this->get_change_output( $post_id, $comment );
	}

	/**
	 * Update deal.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_deal( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$attribution = AuditTrail::get_meta( 'orbis-deals/update', $input );

		if ( $attribution instanceof WP_Error ) {
			return $attribution;
		}

		$post = $this->get_deal_post( $input );

		if ( $post instanceof WP_Error ) {
			return $post;
		}

		if ( ! \current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'orbis_deals_cannot_edit', \__( 'You are not allowed to edit this deal.', 'orbis-deals' ), [ 'status' => 403 ] );
		}

		$expected_modified = $input['expected_modified'] ?? null;

		if ( \is_string( $expected_modified ) && $expected_modified !== $post->post_modified ) {
			return new WP_Error(
				'orbis_deals_modified',
				\sprintf(
					/* translators: 1: expected modification date, 2: current modification date */
					\__( 'There was a change after %1$s (last change: %2$s). Get the current version again and apply the change to that version.', 'orbis-deals' ),
					$expected_modified,
					$post->post_modified
				),
				[ 'status' => 409 ]
			);
		}

		$values = $this->get_values( $input );

		if ( $values instanceof WP_Error ) {
			return $values;
		}

		if ( [] === $values ) {
			return new WP_Error( 'orbis_deals_nothing_to_update', \__( 'No fields to update, pass at least one field.', 'orbis-deals' ), [ 'status' => 400 ] );
		}

		$current = $this->get_current_values( $post );

		$values = \array_filter( $values, static fn ( string $value, string $key ): bool => $value !== $current[ $key ], \ARRAY_FILTER_USE_BOTH );

		if ( [] === $values ) {
			return $this->get_change_output( $post->ID, null );
		}

		// Save the current title and description first, older deals have no revisions.
		\wp_save_post_revision( $post->ID );

		// Also updates the modified date of the post when only meta changes.
		$postarr = [ 'ID' => $post->ID ];

		if ( \array_key_exists( 'title', $values ) ) {
			$postarr['post_title'] = $values['title'];
		}

		if ( \array_key_exists( 'content', $values ) ) {
			$postarr['post_content'] = $values['content'];
		}

		$result = \wp_update_post( \wp_slash( $postarr ), true );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		foreach ( \array_intersect_key( $this->get_meta_keys(), $values ) as $key => $meta_key ) {
			if ( '' === $values[ $key ] ) {
				\delete_metadata( 'post', $post->ID, $meta_key );
			} else {
				\update_post_meta( $post->ID, $meta_key, \wp_slash( $values[ $key ] ) );
			}
		}

		$lines = [];

		foreach ( $values as $key => $value ) {
			$label = $this->get_field_label( $key );

			$lines[] = 'content' === $key
				? AuditTrail::get_changed_line( $label )
				: AuditTrail::get_change_line( $label, $this->format_value( $key, $current[ $key ] ), $this->format_value( $key, $value ) );
		}

		$comment = AuditTrail::add( $post->ID, \__( 'Deal updated.', 'orbis-deals' ), $lines, $input, $attribution );

		if ( \array_key_exists( 'status', $values ) ) {
			StatusTransition::notify( $post->ID, $current['status'], $values['status'] );
		}

		return $this->get_change_output( $post->ID, $comment );
	}

	/**
	 * Get the deal values from the input, as they are stored. An empty string clears a value.
	 *
	 * @param array<mixed> $input Input.
	 * @return array<string, string>|WP_Error
	 */
	private function get_values( array $input ): array|WP_Error {
		$values = [];

		if ( \is_string( $input['title'] ?? null ) ) {
			$values['title'] = $this->sanitize_post_value( 'post_title', \sanitize_text_field( $input['title'] ) );

			if ( '' === $values['title'] ) {
				return new WP_Error( 'orbis_deals_invalid_title', \__( 'The title of the deal is required.', 'orbis-deals' ), [ 'status' => 400 ] );
			}
		}

		if ( \is_string( $input['content'] ?? null ) ) {
			$values['content'] = $this->sanitize_post_value( 'post_content', $input['content'] );
		}

		if ( \array_key_exists( 'organization_post_id', $input ) ) {
			$organization_post_id = $input['organization_post_id'];

			$values['organization'] = '';

			if ( null !== $organization_post_id ) {
				$organization_id = \is_int( $organization_post_id ) ? ( new OrganizationRepository() )->find_id_by_post_id( $organization_post_id ) : null;

				if ( null === $organization_id ) {
					return new WP_Error( 'orbis_deals_organization_not_found', \__( 'Organization not found, pass the post_id from the orbis-organizations/search output as organization_post_id.', 'orbis-deals' ), [ 'status' => 400 ] );
				}

				$values['organization'] = (string) $organization_id;
			}
		}

		if ( \array_key_exists( 'price', $input ) ) {
			$price = $input['price'];

			$values['price'] = \is_int( $price ) || \is_float( $price ) ? \number_format( (float) $price, 2, '.', '' ) : '';
		}

		if ( \is_string( $input['status'] ?? null ) ) {
			$status = Status::tryFrom( $input['status'] );

			if ( null === $status ) {
				return new WP_Error( 'orbis_deals_invalid_status', \__( 'Unknown deal status.', 'orbis-deals' ), [ 'status' => 400 ] );
			}

			$values['status'] = $status->value;
		}

		if ( \is_array( $input['lines'] ?? null ) ) {
			$lines = $this->get_lines( $input['lines'] );

			if ( $lines instanceof WP_Error ) {
				return $lines;
			}

			$values['lines'] = $this->encode_lines( $lines );
		}

		return $values;
	}

	/**
	 * Sanitize a post field the way WordPress does when it saves the post, so the value can be compared with the stored value.
	 *
	 * @param string $field Post field.
	 * @param string $value Value.
	 * @return string
	 */
	private function sanitize_post_value( string $field, string $value ): string {
		$value = \sanitize_post_field( $field, \wp_slash( $value ), 0, 'db' );

		return \is_string( $value ) ? \wp_unslash( $value ) : '';
	}

	/**
	 * Get the deal lines from the input.
	 *
	 * @param array<mixed> $items Items.
	 * @return array<DealLine>|WP_Error
	 */
	private function get_lines( array $items ): array|WP_Error {
		$lines = [];

		foreach ( $items as $item ) {
			$line = DealLine::from_array( (array) $item );

			$link = \sanitize_url( \trim( $line->link ), [ 'http', 'https' ] );

			if ( '' !== \trim( $line->link ) && '' === $link ) {
				return new WP_Error( 'orbis_deals_invalid_link', \__( 'The link of a deal line must be a valid http or https URL.', 'orbis-deals' ), [ 'status' => 400 ] );
			}

			$lines[] = new DealLine(
				$line->quantity,
				\sanitize_text_field( $line->description ),
				$link,
				\round( $line->amount, 2 ),
				$line->recurrence
			);
		}

		return $lines;
	}

	/**
	 * Encode deal lines, as they are stored in the post meta.
	 *
	 * @param array<DealLine> $lines Lines.
	 * @return string An empty string if there are no lines.
	 */
	private function encode_lines( array $lines ): string {
		return [] === $lines ? '' : (string) \wp_json_encode( $lines );
	}

	/**
	 * Get the current deal values, in the same format as the values from the input.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, string>
	 */
	private function get_current_values( WP_Post $post ): array {
		$deal = new Deal( $post->ID );

		$price = $deal->get_price();

		return [
			'title'        => $post->post_title,
			'content'      => $post->post_content,
			'organization' => 0 === $deal->get_organization_id() ? '' : (string) $deal->get_organization_id(),
			'price'        => \is_numeric( $price ) ? \number_format( (float) $price, 2, '.', '' ) : '',
			'status'       => $deal->get_status_value(),
			'lines'        => $this->encode_lines( $deal->get_lines() ),
		];
	}

	/**
	 * Get the meta keys of the deal fields.
	 *
	 * @return array<string, string>
	 */
	private function get_meta_keys(): array {
		return [
			'organization' => '_orbis_deal_organization_id',
			'price'        => '_orbis_deal_price',
			'status'       => '_orbis_deal_status',
			'lines'        => '_orbis_deal_lines',
		];
	}

	/**
	 * Get the label of a deal field.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	private function get_field_label( string $key ): string {
		return match ( $key ) {
			'title'        => \__( 'Title', 'orbis-deals' ),
			'content'      => \__( 'Description', 'orbis-deals' ),
			'organization' => \__( 'Organization', 'orbis-deals' ),
			'price'        => \__( 'Price', 'orbis-deals' ),
			'status'       => \__( 'Status', 'orbis-deals' ),
			'lines'        => \__( 'Deal Lines', 'orbis-deals' ),
			default        => $key,
		};
	}

	/**
	 * Format a deal value for the log comment.
	 *
	 * @param string $key   Field key.
	 * @param string $value Value.
	 * @return string
	 */
	private function format_value( string $key, string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		return match ( $key ) {
			'organization' => ( new OrganizationRepository() )->find_by_ids( [ (int) $value ] )[ (int) $value ]->name ?? $value,
			'price'        => ( new Money( $value, 'EUR' ) )->format_i18n(),
			'status'       => Status::tryFrom( $value )?->label() ?? $value,
			'lines'        => $this->format_lines( $value ),
			default        => $value,
		};
	}

	/**
	 * Format encoded deal lines for the log comment.
	 *
	 * @param string $value Encoded lines.
	 * @return string
	 */
	private function format_lines( string $value ): string {
		$items = \json_decode( $value, true );

		return \implode(
			'; ',
			\array_map(
				static function ( mixed $item ): string {
					$line = DealLine::from_array( (array) $item );

					$text = \sprintf(
						'%s × %s, %s',
						\number_format_i18n( $line->quantity ),
						$line->description,
						( new Money( $line->amount, 'EUR' ) )->format_i18n()
					);

					$recurrence = match ( $line->recurrence ) {
						'none'    => '',
						'annual'  => \__( 'Annual', 'orbis-deals' ),
						'monthly' => \__( 'Monthly', 'orbis-deals' ),
						default   => $line->recurrence,
					};

					$details = \array_filter( [ $recurrence, $line->link ], static fn ( string $detail ): bool => '' !== $detail );

					return [] === $details ? $text : $text . ' (' . \implode( ', ', $details ) . ')';
				},
				\is_array( $items ) ? $items : []
			)
		);
	}

	/**
	 * Get the output of a change, the deal and the comment that logs the change.
	 *
	 * @param int                                $post_id Post ID.
	 * @param array<string, mixed>|WP_Error|null $comment Comment that logs the change.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_change_output( int $post_id, array|WP_Error|null $comment ): array|WP_Error {
		if ( $comment instanceof WP_Error ) {
			return $comment;
		}

		$deal = $this->get_deal( [ 'post_id' => $post_id ] );

		if ( $deal instanceof WP_Error ) {
			return new WP_Error(
				'orbis_deals_output_failed',
				/* translators: %d: post ID */
				\sprintf( \__( 'Deal %d was saved, but it could not be retrieved. Do not repeat the change.', 'orbis-deals' ), $post_id ),
				[ 'status' => 500 ]
			);
		}

		return [
			'deal'    => $deal,
			'comment' => $comment,
		];
	}

	/**
	 * Get the published deal in the input that the current user can read.
	 *
	 * @param array<mixed> $input Input with a post_id or url.
	 * @return WP_Post|WP_Error
	 */
	private function get_deal_post( array $input ): WP_Post|WP_Error {
		$post_id = \is_int( $input['post_id'] ?? null ) ? $input['post_id'] : 0;
		$url     = \is_string( $input['url'] ?? null ) ? \trim( $input['url'] ) : '';

		if ( ( $post_id > 0 ) === ( '' !== $url ) ) {
			return new WP_Error( 'orbis_deals_invalid_identifier', \__( 'Pass exactly one of post_id or url.', 'orbis-deals' ), [ 'status' => 400 ] );
		}

		$post = '' === $url ? \get_post( $post_id ) : $this->get_post_by_url( $url );

		if (
			! $post instanceof WP_Post
				||
			'orbis_deal' !== $post->post_type
				||
			'publish' !== $post->post_status
				||
			! \current_user_can( 'read_post', $post->ID )
		) {
			return new WP_Error(
				'orbis_deals_deal_not_found',
				/* translators: %s: post ID or URL */
				\sprintf( \__( 'Deal %s not found.', 'orbis-deals' ), '' === $url ? (string) $post_id : $url ),
				[ 'status' => 404 ]
			);
		}

		return $post;
	}

	/**
	 * Get the deal post by URL.
	 *
	 * When WordPress cannot resolve the URL, for example because the
	 * URL uses another host, the last segment of the path is used as slug.
	 *
	 * @param string $url URL.
	 * @return WP_Post|null
	 */
	private function get_post_by_url( string $url ): ?WP_Post {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.url_to_postid_url_to_postid -- Not a VIP site.
		$post_id = \url_to_postid( $url );

		if ( $post_id > 0 && 'orbis_deal' === \get_post_type( $post_id ) ) {
			return \get_post( $post_id );
		}

		$path = \wp_parse_url( $url, \PHP_URL_PATH );

		$slug = \is_string( $path ) ? \basename( $path ) : '';

		if ( '' === $slug ) {
			return null;
		}

		$post = \get_page_by_path( \sanitize_title( \urldecode( $slug ) ), \OBJECT, 'orbis_deal' );

		return $post instanceof WP_Post ? $post : null;
	}

	/**
	 * Format deal for ability output, without the details.
	 *
	 * @param WP_Post                                                     $post         Post.
	 * @param object{id: string, name: string, post_id: string|null}|null $organization Organization.
	 * @return array<string, mixed>
	 */
	private function format_deal( WP_Post $post, ?object $organization ): array {
		$deal = new Deal( $post->ID );

		$price = $deal->get_price();

		$links = [
			'self' => [
				'href'  => (string) \get_permalink( $post ),
				'title' => \__( 'Orbis page of this deal. Show this link to the user so they can open the deal directly.', 'orbis-deals' ),
				'type'  => 'text/html',
			],
		];

		$edit_link = \get_edit_post_link( $post, 'raw' );

		if ( null !== $edit_link ) {
			$links['edit'] = [
				'href'  => $edit_link,
				'title' => \__( 'WordPress admin page to edit this deal.', 'orbis-deals' ),
				'type'  => 'text/html',
			];
		}

		$organization_post_id = (int) $organization?->post_id;

		return [
			'_links'        => $links,
			'post_id'       => $post->ID,
			'title'         => $post->post_title,
			'content'       => $post->post_content,
			'organization'  => null === $organization ? null : [
				'id'      => (int) $organization->id,
				'post_id' => 0 === $organization_post_id ? null : $organization_post_id,
				'name'    => $organization->name,
				'url'     => 0 === $organization_post_id ? null : (string) \get_permalink( $organization_post_id ),
			],
			'currency'      => 'EUR',
			'price'         => \is_numeric( $price ) ? (float) $price : null,
			'status'        => $deal->get_status()?->value,
			'author'        => \get_the_author_meta( 'display_name', (int) $post->post_author ),
			'created'       => $post->post_date,
			'modified'      => $post->post_modified,
			'comment_count' => (int) $post->comment_count,
		];
	}

	/**
	 * Format deal for ability output, with the details.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	private function format_deal_details( WP_Post $post ): array {
		$deal = new Deal( $post->ID );

		return $this->format_deal( $post, $deal->get_organization() ) + [
			'lines'                   => \array_map( \get_object_vars( ... ), $deal->get_lines() ),
			'connected_organizations' => $this->get_connected_posts( $post->ID, 'orbis_organization', 'orbis_deals_to_organizations' ),
			'connected_persons'       => $this->get_connected_posts( $post->ID, 'orbis_person', 'orbis_deals_to_persons' ),
		];
	}

	/**
	 * Get the posts that are connected to the deal.
	 *
	 * @param int    $post_id         Deal post ID.
	 * @param string $post_type       Post type of the connected posts.
	 * @param string $connection_type Posts 2 Posts connection type.
	 * @return array<array{post_id: int, name: string, url: string}>
	 */
	private function get_connected_posts( int $post_id, string $post_type, string $connection_type ): array {
		// Without the connection type the query would return all posts.
		if ( ! \function_exists( 'p2p_type' ) || false === \p2p_type( $connection_type ) ) {
			return [];
		}

		$query = new \WP_Query(
			[
				'post_type'       => $post_type,
				'connected_type'  => $connection_type,
				'connected_items' => $post_id,
				'post_status'     => 'publish',
				'nopaging'        => true, // phpcs:ignore WordPressVIPMinimum.Performance.NoPaging.nopaging_nopaging -- A deal only has a few connections.
				'no_found_rows'   => true,
			]
		);

		$posts = \array_filter( $query->posts ?? [], static fn ( mixed $post ): bool => $post instanceof WP_Post );

		return \array_map(
			static fn ( WP_Post $post ): array => [
				'post_id' => $post->ID,
				'name'    => $post->post_title,
				'url'     => (string) \get_permalink( $post ),
			],
			\array_values( $posts )
		);
	}

	/**
	 * Get the values of the statuses.
	 *
	 * @return list<string>
	 */
	private function get_status_values(): array {
		return \array_column( Status::cases(), 'value' );
	}
}
