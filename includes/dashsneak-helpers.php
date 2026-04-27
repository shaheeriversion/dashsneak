<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Helper functions for the Dashsneak plugin.
 *
 * @package Dashsneak
 */

/**
 * Check whether a user has access to the analytics dashboard.
 *
 * Returns true if the user holds the administrator role or any role
 * listed in the dashsneak_permitted_roles option.
 *
 * @param int $user_id Optional. User ID to check. Defaults to current user.
 * @return bool True if the user has access, false otherwise.
 */
function dashsneak_user_has_access( int $user_id = 0 ) : bool {
    if ( 0 === $user_id ) {
        $user_id = get_current_user_id();
    }

    if ( 0 === $user_id ) {
        return false;
    }

    $user = get_userdata( $user_id );

    if ( ! $user ) {
        return false;
    }

    $roles = (array) $user->roles;

    // Administrators always have access.
    if ( in_array( 'administrator', $roles, true ) ) {
        return true;
    }

    $permitted_roles = get_option( 'dashsneak_permitted_roles', [] );

    if ( ! is_array( $permitted_roles ) ) {
        $permitted_roles = [];
    }

    foreach ( $roles as $role ) {
        if ( in_array( $role, $permitted_roles, true ) ) {
            return true;
        }
    }

    return false;
}
