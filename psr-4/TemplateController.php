<?php
/**
 * Template controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Template controller class
 */
final class TemplateController {
	/**
	 * Construct.
	 */
	public function __construct() {
		\add_filter( 'template_include', $this->template_include( ... ) );

		\add_filter( 'the_content', $this->add_deal_lines( ... ) );

		\add_action( 'orbis_before_side_content', $this->maybe_include_deal_details( ... ) );
	}

	/**
	 * Template include.
	 *
	 * Uses the archive template of this plugin, unless the theme has one.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include( $template ) {
		if ( ! \is_post_type_archive( 'orbis_deal' ) ) {
			return $template;
		}

		if ( '' !== \locate_template( 'archive-orbis_deal.php' ) ) {
			return $template;
		}

		return __DIR__ . '/../templates/archive-orbis_deal.php';
	}

	/**
	 * Add the deal lines to the content.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	private function add_deal_lines( $content ) {
		$post = \get_post();

		if ( null === $post || 'orbis_deal' !== $post->post_type ) {
			return $content;
		}

		$deal = new Deal( $post->ID );

		\ob_start();

		include __DIR__ . '/../templates/deal-lines.php';

		return $content . \ob_get_clean();
	}

	/**
	 * Maybe include deal details.
	 *
	 * @return void
	 */
	private function maybe_include_deal_details(): void {
		if ( ! \is_singular( 'orbis_deal' ) ) {
			return;
		}

		include __DIR__ . '/../templates/deal-details.php';
	}
}
