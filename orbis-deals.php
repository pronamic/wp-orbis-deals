<?php
/**
 * Orbis Deals
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 *
 * @wordpress-plugin
 * Plugin Name:       Orbis Deals
 * Plugin URI:        https://wp.pronamic.directory/plugins/orbis-deals/
 * Description:       The Orbis Deals plugin extends your Orbis environment with the option to add deals.
 * Version:           1.0.0
 * Requires at least: 7.1
 * Requires PHP:      8.3
 * Author:            Pronamic
 * Author URI:        https://www.pronamic.eu/
 * Text Domain:       orbis-deals
 * Domain Path:       /languages/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://wp.pronamic.directory/plugins/orbis-deals/
 * GitHub URI:        https://github.com/pronamic/wp-orbis-deals
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Deals;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	$autoload_path = __DIR__ . '/vendor/autoload_packages.php';

	if ( \file_exists( $autoload_path ) ) {
		require_once $autoload_path;
	}

	require_once __DIR__ . '/functions.php';

	Plugin::instance( __FILE__ );
} )();
