<?php

use Pronamic\Orbis\Deals\Status;

/**
 * Get array of available statuses.
 *
 * @return array
 */
function orbis_deal_get_statuses() {
	$statuses = array();

	foreach ( Status::cases() as $status ) {
		$statuses[ $status->value ] = $status->label();
	}

	return $statuses;
}

function orbis_deal_get_status_label( $status ) {
	$statuses = orbis_deal_get_statuses();

	$label = null;

	if ( isset( $statuses[ $status ] ) ) {
		$label = $statuses[ $status ];
	}

	return $label;
}
