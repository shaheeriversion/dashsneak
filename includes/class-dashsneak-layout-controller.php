<?php
/**
 * Layout controller for the Dashsneak analytics dashboard.
 *
 * Handles reading and writing the widget layout order per user
 * via WordPress user meta.
 *
 * @package    Dashsneak
 * @subpackage Dashsneak/includes
 */

class Dashsneak_Layout_Controller {

	/**
	 * User meta key for storing the widget layout.
	 *
	 * @var string
	 */
	const META_KEY = 'wp_analytics_dashboard_layout';

	/**
	 * User meta key for storing the widget visibility map.
	 *
	 * @var string
	 */
	const VISIBILITY_META_KEY = 'wp_analytics_dashboard_visibility';

	/**
	 * Known widget IDs in default order.
	 *
	 * @var array
	 */
	const KNOWN_WIDGET_IDS = array(
		'realtime',
		'page-search',
		'file-downloads',
		'country',
		'landing-webinars',
		'landing-publications',
		'landing-blogs',
		'landing-ta-guide',
		'landing-inclusion-resources',
		'landing-perception-study',
		'landing-press-releases',
		'assets-webinar-replays',
		'assets-publications',
		'assets-blogs',
		'assets-ta-guide',
		'assets-inclusion-resources',
		'assets-perception-study',
		'assets-press-releases',
		'highlights-top-publications',
		'highlights-top-blogs',
		'highlights-top-press-releases',
		'highlights-traffic-sources',
		'strategic-insight-summary',
	);

	/**
	 * Get the widget layout for a given user.
	 *
	 * Reads the layout from user meta. Returns the default order
	 * if no layout is saved or the stored value is invalid.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array Array of widget ID strings in display order.
	 */
	public function get_layout( int $user_id ) : array {
		$raw = get_user_meta( $user_id, self::META_KEY, true );

		if ( empty( $raw ) ) {
			return self::KNOWN_WIDGET_IDS;
		}

		$decoded = json_decode( $raw, true );

		if ( ! is_array( $decoded ) ) {
			return self::KNOWN_WIDGET_IDS;
		}

		// Validate that all IDs in the decoded array are known widget IDs.
		$known_set = array_flip( self::KNOWN_WIDGET_IDS );
		$filtered  = array();
		foreach ( $decoded as $id ) {
			if ( isset( $known_set[ $id ] ) ) {
				$filtered[] = $id;
			}
		}

		// Append any known widget IDs that are missing from the saved layout
		// (e.g. new cards added after the user last saved their layout).
		$saved_set = array_flip( $filtered );
		foreach ( self::KNOWN_WIDGET_IDS as $id ) {
			if ( ! isset( $saved_set[ $id ] ) ) {
				$filtered[] = $id;
			}
		}

		return $filtered;
	}

	/**
	 * Save the widget layout for a given user.
	 *
	 * Validates that all provided widget IDs are in the known set.
	 * The layout may be any valid subset of the known widget IDs.
	 *
	 * @param int   $user_id    WordPress user ID.
	 * @param array $widget_ids Array of widget ID strings.
	 * @return bool True on success, false if validation fails.
	 */
	public function save_layout( int $user_id, array $widget_ids ) : bool {
		if ( empty( $widget_ids ) ) {
			return false;
		}

		// Validate all IDs are in the known set (no duplicates allowed).
		$known_set = array_flip( self::KNOWN_WIDGET_IDS );
		$seen      = array();
		foreach ( $widget_ids as $id ) {
			if ( ! isset( $known_set[ $id ] ) ) {
				return false;
			}
			if ( isset( $seen[ $id ] ) ) {
				return false;
			}
			$seen[ $id ] = true;
		}

		$json = wp_json_encode( $widget_ids );

		update_user_meta( $user_id, self::META_KEY, $json );

		return true;
	}

	/**
	 * Get the widget visibility map for a given user.
	 *
	 * Reads the visibility map from user meta. Returns the default
	 * visibility (all known widget IDs mapped to true) if absent or invalid.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array Associative array of widget ID => bool.
	 */
	public function get_visibility( int $user_id ) : array {
		$raw = get_user_meta( $user_id, self::VISIBILITY_META_KEY, true );

		if ( ! empty( $raw ) ) {
			$decoded = json_decode( $raw, true );

			if ( is_array( $decoded ) ) {
				return $decoded;
			}
		}

		// Return default: all known widget IDs mapped to true.
		return array_fill_keys( self::KNOWN_WIDGET_IDS, true );
	}

	/**
	 * Save the widget visibility map for a given user.
	 *
	 * Validates that all keys are known widget IDs and all values are booleans.
	 *
	 * @param int   $user_id        WordPress user ID.
	 * @param array $visibility_map Associative array of widget ID => bool.
	 * @return bool True on success, false if validation fails.
	 */
	public function save_visibility( int $user_id, array $visibility_map ) : bool {
		$known_set = array_flip( self::KNOWN_WIDGET_IDS );

		foreach ( $visibility_map as $widget_id => $visible ) {
			if ( ! isset( $known_set[ $widget_id ] ) ) {
				return false;
			}

			if ( ! is_bool( $visible ) ) {
				return false;
			}
		}

		update_user_meta( $user_id, self::VISIBILITY_META_KEY, wp_json_encode( $visibility_map ) );

		return true;
	}
}
