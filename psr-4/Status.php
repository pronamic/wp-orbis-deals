<?php
/**
 * Status
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

/**
 * Status enum
 *
 * The value is stored in the `_orbis_deal_status` post meta.
 *
 * phpcs:disable PHPCompatibility.Variables.ForbiddenThisUseContexts.OutsideObjectContext -- False positive, `$this` is the enum case.
 */
enum Status: string {
	case Pending = 'pending';

	case Won = 'won';

	case Lost = 'lost';

	/**
	 * Get the label.
	 *
	 * @return string
	 */
	public function label(): string {
		return match ( $this ) {
			self::Pending => \__( 'Pending', 'orbis-deals' ),
			self::Won     => \__( 'Won', 'orbis-deals' ),
			self::Lost    => \__( 'Lost', 'orbis-deals' ),
		};
	}

	/**
	 * Get the Bootstrap theme color.
	 *
	 * @link https://getbootstrap.com/docs/5.3/customize/color/#theme-colors
	 * @return string
	 */
	public function color(): string {
		return match ( $this ) {
			self::Pending => 'warning',
			self::Won     => 'success',
			self::Lost    => 'danger',
		};
	}

	/**
	 * Get the Bootstrap badge class.
	 *
	 * @return string
	 */
	public function badge_class(): string {
		return 'text-bg-' . $this->color();
	}
}
