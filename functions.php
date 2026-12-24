<?php
/**
 * Template tags
 *
 * These global functions are used by Orbis themes.
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Deals
 */

declare(strict_types=1);

use Pronamic\Orbis\Deals\Deal;
use Pronamic\Orbis\Deals\Status;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the labels of the available statuses.
 *
 * @return array<string, string>
 */
function orbis_deal_get_statuses() {
	$statuses = [];

	foreach ( Status::cases() as $status ) {
		$statuses[ $status->value ] = $status->label();
	}

	return $statuses;
}

/**
 * Get the label of a status.
 *
 * @param string|null $status Status.
 * @return string|null
 */
function orbis_deal_get_status_label( $status ) {
	return Status::tryFrom( (string) $status )?->label();
}

/**
 * Get the organization name of the current deal.
 *
 * @return string|null
 */
function orbis_deal_get_the_organization_name() {
	return ( new Deal( (int) \get_the_ID() ) )->get_organization()?->name;
}

/**
 * Display the organization name of the current deal.
 *
 * @return void
 */
function orbis_deal_the_organization_name() {
	echo \esc_html( (string) \orbis_deal_get_the_organization_name() );
}

/**
 * Get the price of the current deal.
 *
 * @return string
 */
function orbis_deal_get_the_price() {
	return ( new Deal( (int) \get_the_ID() ) )->get_price();
}

/**
 * Display the formatted price of the current deal.
 *
 * @return void
 */
function orbis_deal_the_price() {
	echo \esc_html( ( new Deal( (int) \get_the_ID() ) )->get_formatted_price() );
}

/**
 * Get the status of the current deal.
 *
 * @param bool $get_as_key Whether to return the key instead of the label.
 * @return string|null
 */
function orbis_deal_get_the_status( $get_as_key = false ) {
	$deal = new Deal( (int) \get_the_ID() );

	return $get_as_key ? $deal->get_status_value() : $deal->get_status()?->label();
}

/**
 * Display the status of the current deal.
 *
 * @param bool $get_as_key Whether to display the key instead of the label.
 * @return void
 */
function orbis_deal_the_status( $get_as_key = false ) {
	echo \esc_html( (string) \orbis_deal_get_the_status( $get_as_key ) );
}
