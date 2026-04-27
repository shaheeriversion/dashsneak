<?php

namespace Tests\Unit;

use Tests\TestCase;
use Brain\Monkey\Functions;

/**
 * Unit tests for dashsneak_user_has_access().
 */
class RoleAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/../../includes/dashsneak-helpers.php';
    }

    /**
     * Test that administrator role always grants access regardless of permitted roles.
     */
    public function test_administrator_always_has_access(): void
    {
        $user = (object) [ 'roles' => [ 'administrator' ] ];

        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 1 )
            ->andReturn( $user );

        Functions\expect( 'get_option' )
            ->never();

        $this->assertTrue( dashsneak_user_has_access( 1 ) );
    }

    /**
     * Test that a user with a permitted role gets access.
     */
    public function test_user_with_permitted_role_has_access(): void
    {
        $user = (object) [ 'roles' => [ 'editor' ] ];

        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 2 )
            ->andReturn( $user );

        Functions\expect( 'get_option' )
            ->once()
            ->with( 'dashsneak_permitted_roles', [] )
            ->andReturn( [ 'editor', 'author' ] );

        $this->assertTrue( dashsneak_user_has_access( 2 ) );
    }

    /**
     * Test that a user without a permitted role is denied access.
     */
    public function test_user_without_permitted_role_denied(): void
    {
        $user = (object) [ 'roles' => [ 'subscriber' ] ];

        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 3 )
            ->andReturn( $user );

        Functions\expect( 'get_option' )
            ->once()
            ->with( 'dashsneak_permitted_roles', [] )
            ->andReturn( [ 'editor' ] );

        $this->assertFalse( dashsneak_user_has_access( 3 ) );
    }

    /**
     * Test that an invalid user ID returns false.
     */
    public function test_invalid_user_returns_false(): void
    {
        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 999 )
            ->andReturn( false );

        $this->assertFalse( dashsneak_user_has_access( 999 ) );
    }

    /**
     * Test that zero user_id defaults to get_current_user_id().
     */
    public function test_defaults_to_current_user(): void
    {
        $user = (object) [ 'roles' => [ 'administrator' ] ];

        Functions\expect( 'get_current_user_id' )
            ->once()
            ->andReturn( 5 );

        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 5 )
            ->andReturn( $user );

        $this->assertTrue( dashsneak_user_has_access() );
    }

    /**
     * Test that zero current user ID returns false (not logged in).
     */
    public function test_not_logged_in_returns_false(): void
    {
        Functions\expect( 'get_current_user_id' )
            ->once()
            ->andReturn( 0 );

        $this->assertFalse( dashsneak_user_has_access() );
    }

    /**
     * Test that empty permitted roles denies non-admin users.
     */
    public function test_empty_permitted_roles_denies_non_admin(): void
    {
        $user = (object) [ 'roles' => [ 'editor' ] ];

        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 4 )
            ->andReturn( $user );

        Functions\expect( 'get_option' )
            ->once()
            ->with( 'dashsneak_permitted_roles', [] )
            ->andReturn( [] );

        $this->assertFalse( dashsneak_user_has_access( 4 ) );
    }

    /**
     * Test that non-array permitted roles option is handled gracefully.
     */
    public function test_non_array_permitted_roles_handled(): void
    {
        $user = (object) [ 'roles' => [ 'editor' ] ];

        Functions\expect( 'get_userdata' )
            ->once()
            ->with( 6 )
            ->andReturn( $user );

        Functions\expect( 'get_option' )
            ->once()
            ->with( 'dashsneak_permitted_roles', [] )
            ->andReturn( 'not-an-array' );

        $this->assertFalse( dashsneak_user_has_access( 6 ) );
    }
}
