<?php
/**
 * Deal line
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Deal line class
 */
final readonly class DealLine {
	/**
	 * Construct.
	 *
	 * @param int    $quantity    Quantity.
	 * @param string $description Description.
	 * @param string $link        Link.
	 * @param float  $amount      Amount.
	 * @param string $recurrence  Recurrence: `none`, `annual` or `monthly`.
	 */
	public function __construct(
		public int $quantity = 0,
		public string $description = '',
		public string $link = '',
		public float $amount = 0.0,
		public string $recurrence = 'none'
	) {
	}

	/**
	 * Create a deal line from an array.
	 *
	 * @param array<mixed> $data Data.
	 * @return self
	 */
	public static function from_array( array $data ): self {
		$get_string = static function ( string $key, string $fallback = '' ) use ( $data ): string {
			$value = $data[ $key ] ?? null;

			return \is_scalar( $value ) ? (string) $value : $fallback;
		};

		$recurrence = $get_string( 'recurrence', 'none' );

		return new self(
			(int) $get_string( 'quantity' ),
			$get_string( 'description' ),
			$get_string( 'link' ),
			(float) $get_string( 'amount' ),
			'' === $recurrence ? 'none' : $recurrence
		);
	}

	/**
	 * Check whether the line is empty, the recurrence is ignored.
	 *
	 * @return bool
	 */
	public function is_empty(): bool {
		return 0 === $this->quantity
			&& '' === $this->description
			&& '' === $this->link
			&& 0.0 === $this->amount;
	}
}
