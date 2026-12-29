<?php
/**
 * Plugin
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Plugin class
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Return instance of this class.
	 *
	 * @param string $plugin_file The plugin file.
	 * @return self A single instance of this class.
	 */
	public static function instance( string $plugin_file ): self {
		self::$instance ??= new self( $plugin_file );

		return self::$instance;
	}

	/**
	 * Construct.
	 *
	 * @param string $plugin_file The plugin file.
	 */
	private function __construct(
		/**
		 * Plugin file.
		 */
		private readonly string $plugin_file
	) {
		\register_activation_hook( $this->plugin_file, $this->activate( ... ) );

		\add_action( 'init', $this->init( ... ), 0 );

		\add_action( 'p2p_init', $this->p2p_init( ... ) );

		new QueryController();
		new StatusCommentController();
		new RestController();
		new TemplateController();
		new MailingsController();

		( new AbilitiesController() )->setup();

		if ( \is_admin() ) {
			new AdminController();
		}
	}

	/**
	 * Initialize.
	 *
	 * @return void
	 */
	private function init(): void {
		\register_post_type(
			'orbis_deal',
			[
				'label'         => \__( 'Deals', 'orbis-deals' ),
				'labels'        => [
					'name'               => \_x( 'Deals', 'post type general name', 'orbis-deals' ),
					'singular_name'      => \_x( 'Deal', 'post type singular name', 'orbis-deals' ),
					'add_new'            => \__( 'Add New', 'orbis-deals' ),
					'add_new_item'       => \__( 'Add New Deal', 'orbis-deals' ),
					'edit_item'          => \__( 'Edit Deal', 'orbis-deals' ),
					'new_item'           => \__( 'New Deal', 'orbis-deals' ),
					'view_item'          => \__( 'View Deal', 'orbis-deals' ),
					'search_items'       => \__( 'Search Deals', 'orbis-deals' ),
					'not_found'          => \__( 'No deals found', 'orbis-deals' ),
					'not_found_in_trash' => \__( 'No deals found in Trash', 'orbis-deals' ),
					'parent_item_colon'  => \__( 'Parent Deals:', 'orbis-deals' ),
					'menu_name'          => \__( 'Deals', 'orbis-deals' ),
				],
				'public'        => true,
				'menu_position' => 30,
				'menu_icon'     => 'dashicons-format-aside',
				'supports'      => [
					'title',
					'editor',
					'author',
					'comments',
					'revisions',
				],
				'has_archive'   => true,
				'rewrite'       => [
					'slug' => \_x( 'deals', 'slug', 'orbis-deals' ),
				],
			]
		);
	}

	/**
	 * Posts 2 Posts initialize.
	 *
	 * @return void
	 */
	private function p2p_init(): void {
		$deal_labels = [
			'singular_name' => \__( 'Deal', 'orbis-deals' ),
			'search_items'  => \__( 'Search deal', 'orbis-deals' ),
			'not_found'     => \__( 'No deals found.', 'orbis-deals' ),
			'create'        => \__( 'Add Deal', 'orbis-deals' ),
			'new_item'      => \__( 'New Deal', 'orbis-deals' ),
			'add_new_item'  => \__( 'Add New Deal', 'orbis-deals' ),
		];

		\p2p_register_connection_type(
			[
				'name'        => 'orbis_deals_to_organizations',
				'from'        => 'orbis_deal',
				'to'          => 'orbis_organization',
				'sortable'    => 'to',
				'title'       => [
					'from' => \__( 'Organizations', 'orbis-deals' ),
					'to'   => \__( 'Deals', 'orbis-deals' ),
				],
				'from_labels' => $deal_labels,
				'to_labels'   => [
					'singular_name' => \__( 'Organization', 'orbis-deals' ),
					'search_items'  => \__( 'Search organization', 'orbis-deals' ),
					'not_found'     => \__( 'No organizations found.', 'orbis-deals' ),
					'create'        => \__( 'Add Organization', 'orbis-deals' ),
					'new_item'      => \__( 'New Organization', 'orbis-deals' ),
					'add_new_item'  => \__( 'Add New Organization', 'orbis-deals' ),
				],
			]
		);

		\p2p_register_connection_type(
			[
				'name'        => 'orbis_deals_to_persons',
				'from'        => 'orbis_deal',
				'to'          => 'orbis_person',
				'sortable'    => 'to',
				'title'       => [
					'from' => \__( 'Persons', 'orbis-deals' ),
					'to'   => \__( 'Deals', 'orbis-deals' ),
				],
				'from_labels' => $deal_labels,
				'to_labels'   => [
					'singular_name' => \__( 'Person', 'orbis-deals' ),
					'search_items'  => \__( 'Search person', 'orbis-deals' ),
					'not_found'     => \__( 'No persons found.', 'orbis-deals' ),
					'create'        => \__( 'Add Person', 'orbis-deals' ),
					'new_item'      => \__( 'New Person', 'orbis-deals' ),
					'add_new_item'  => \__( 'Add New Person', 'orbis-deals' ),
				],
			]
		);
	}

	/**
	 * Activate.
	 *
	 * @return void
	 */
	private function activate(): void {
		\delete_option( 'rewrite_rules' );
	}
}
