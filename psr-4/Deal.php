<?php
/**
 * Deal
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

use Pronamic\WordPress\Money\Money;

/**
 * Deal class
 *
 * Reads the data of a deal post.
 */
final readonly class Deal {
	/**
	 * Construct.
	 *
	 * @param int $post_id Post ID.
	 */
	public function __construct(
		/**
		 * Post ID.
		 */
		public int $post_id
	) {
	}

	/**
	 * Get the Orbis organization ID.
	 *
	 * @return int
	 */
	public function get_organization_id(): int {
		return (int) $this->get_meta( '_orbis_deal_organization_id' );
	}

	/**
	 * Get the organization.
	 *
	 * @return object{id: string, name: string, post_id: string|null}|null
	 */
	public function get_organization(): ?object {
		$organization_id = $this->get_organization_id();

		return ( new OrganizationRepository() )->find_by_ids( [ $organization_id ] )[ $organization_id ] ?? null;
	}

	/**
	 * Get the price as stored, an empty string if the deal has no price.
	 *
	 * @return string
	 */
	public function get_price(): string {
		return $this->get_meta( '_orbis_deal_price' );
	}

	/**
	 * Get the formatted price, an empty string if the deal has no price.
	 *
	 * @param string|null $format Format for `Money::format_i18n()`.
	 * @return string
	 */
	public function get_formatted_price( ?string $format = null ): string {
		$price = $this->get_price();

		if ( ! \is_numeric( $price ) ) {
			return '';
		}

		return ( new Money( $price, 'EUR' ) )->format_i18n( $format );
	}

	/**
	 * Get the status as stored, an empty string if the deal has no status.
	 *
	 * @return string
	 */
	public function get_status_value(): string {
		return $this->get_meta( '_orbis_deal_status' );
	}

	/**
	 * Get the status.
	 *
	 * @return Status|null
	 */
	public function get_status(): ?Status {
		return Status::tryFrom( $this->get_status_value() );
	}

	/**
	 * Get the lines.
	 *
	 * @return array<DealLine>
	 */
	public function get_lines(): array {
		$lines = \json_decode( $this->get_meta( '_orbis_deal_lines' ), true );

		if ( ! \is_array( $lines ) ) {
			return [];
		}

		return \array_map( DealLine::from_array( ... ), \array_values( \array_filter( $lines, \is_array( ... ) ) ) );
	}

	/**
	 * Get meta.
	 *
	 * @param string $key Meta key.
	 * @return string
	 */
	private function get_meta( string $key ): string {
		$value = \get_post_meta( $this->post_id, $key, true );

		return \is_string( $value ) ? $value : '';
	}
}
