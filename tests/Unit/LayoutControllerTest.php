<?php

namespace Tests\Unit;

use Tests\TestCase;
use Brain\Monkey\Functions;
use Dashsneak_Layout_Controller;

/**
 * Unit tests for Dashsneak_Layout_Controller.
 */
class LayoutControllerTest extends TestCase
{
    /**
     * @var Dashsneak_Layout_Controller
     */
    private $controller;

    /**
     * Default widget order (all known widget IDs).
     *
     * @var array
     */
    private $default_order = [
        'realtime',
        'page-views',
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
    ];

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/../../includes/class-dashsneak-layout-controller.php';
        $this->controller = new Dashsneak_Layout_Controller();
    }

    /**
     * Test get_layout returns default order when no meta exists.
     */
    public function test_get_layout_returns_default_when_no_meta(): void
    {
        Functions\expect('get_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_layout', true)
            ->andReturn('');

        $this->assertSame($this->default_order, $this->controller->get_layout(1));
    }

    /**
     * Test get_layout returns default order when meta is empty string.
     */
    public function test_get_layout_returns_default_when_empty_string(): void
    {
        Functions\expect('get_user_meta')
            ->once()
            ->with(2, 'wp_analytics_dashboard_layout', true)
            ->andReturn('');

        $this->assertSame($this->default_order, $this->controller->get_layout(2));
    }

    /**
     * Test get_layout returns default order when meta is invalid JSON.
     */
    public function test_get_layout_returns_default_when_invalid_json(): void
    {
        Functions\expect('get_user_meta')
            ->once()
            ->with(3, 'wp_analytics_dashboard_layout', true)
            ->andReturn('not-valid-json');

        $this->assertSame($this->default_order, $this->controller->get_layout(3));
    }

    /**
     * Test get_layout returns saved order when valid (subset of known IDs).
     */
    public function test_get_layout_returns_default_when_wrong_length(): void
    {
        // A subset of valid IDs is now accepted — this should return the saved subset.
        $subset = ['realtime', 'page-views'];

        Functions\expect('get_user_meta')
            ->once()
            ->with(4, 'wp_analytics_dashboard_layout', true)
            ->andReturn(json_encode($subset));

        $this->assertSame($subset, $this->controller->get_layout(4));
    }

    /**
     * Test get_layout returns default when stored array has unknown IDs.
     */
    public function test_get_layout_returns_default_when_unknown_ids(): void
    {
        Functions\expect('get_user_meta')
            ->once()
            ->with(5, 'wp_analytics_dashboard_layout', true)
            ->andReturn(json_encode(['realtime', 'page-views', 'page-search', 'file-downloads', 'unknown']));

        $this->assertSame($this->default_order, $this->controller->get_layout(5));
    }

    /**
     * Test get_layout returns saved order when valid.
     */
    public function test_get_layout_returns_saved_order(): void
    {
        $custom_order = ['country', 'realtime', 'page-search', 'file-downloads', 'page-views'];

        Functions\expect('get_user_meta')
            ->once()
            ->with(6, 'wp_analytics_dashboard_layout', true)
            ->andReturn(json_encode($custom_order));

        $this->assertSame($custom_order, $this->controller->get_layout(6));
    }

    /**
     * Test save_layout succeeds with a subset of valid widget IDs.
     */
    public function test_save_layout_succeeds_with_valid_permutation(): void
    {
        $new_order = ['country', 'realtime', 'page-search', 'file-downloads', 'page-views'];

        Functions\expect('wp_json_encode')
            ->once()
            ->with($new_order)
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_layout', json_encode($new_order));

        $this->assertTrue($this->controller->save_layout(1, $new_order));
    }

    /**
     * Test save_layout succeeds with a partial subset of known widget IDs.
     */
    public function test_save_layout_succeeds_with_subset(): void
    {
        $subset = ['realtime', 'landing-webinars', 'strategic-insight-summary'];

        Functions\expect('wp_json_encode')
            ->once()
            ->with($subset)
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_layout', json_encode($subset));

        $this->assertTrue($this->controller->save_layout(1, $subset));
    }

    /**
     * Test save_layout fails when array length doesn't match (now: fails only on unknown IDs or duplicates).
     */
    public function test_save_layout_fails_with_wrong_length(): void
    {
        // Two valid IDs — this should now SUCCEED (subset is allowed).
        $subset = ['realtime', 'page-views'];

        Functions\expect('wp_json_encode')
            ->once()
            ->with($subset)
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_layout', json_encode($subset));

        $this->assertTrue($this->controller->save_layout(1, $subset));
    }

    /**
     * Test save_layout fails with unknown widget IDs.
     */
    public function test_save_layout_fails_with_unknown_ids(): void
    {
        $this->assertFalse($this->controller->save_layout(1, [
            'realtime', 'page-views', 'page-search', 'file-downloads', 'unknown',
        ]));
    }

    /**
     * Test save_layout fails with duplicate IDs.
     */
    public function test_save_layout_fails_with_duplicates(): void
    {
        $this->assertFalse($this->controller->save_layout(1, [
            'realtime', 'realtime', 'page-search', 'file-downloads', 'country',
        ]));
    }

    /**
     * Test save_layout fails with empty array.
     */
    public function test_save_layout_fails_with_empty_array(): void
    {
        $this->assertFalse($this->controller->save_layout(1, []));
    }

    /**
     * Test save_layout with default order succeeds.
     */
    public function test_save_layout_with_default_order(): void
    {
        Functions\expect('wp_json_encode')
            ->once()
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_layout', json_encode($this->default_order));

        $this->assertTrue($this->controller->save_layout(1, $this->default_order));
    }

    /**
     * Test get_visibility returns default (all true) when no meta exists.
     */
    public function test_get_visibility_returns_default_when_no_meta(): void
    {
        Functions\expect('get_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_visibility', true)
            ->andReturn('');

        $result = $this->controller->get_visibility(1);

        $this->assertIsArray($result);
        foreach (Dashsneak_Layout_Controller::KNOWN_WIDGET_IDS as $id) {
            $this->assertArrayHasKey($id, $result);
            $this->assertTrue($result[$id]);
        }
    }

    /**
     * Test get_visibility returns default when meta is invalid JSON.
     */
    public function test_get_visibility_returns_default_when_invalid_json(): void
    {
        Functions\expect('get_user_meta')
            ->once()
            ->with(2, 'wp_analytics_dashboard_visibility', true)
            ->andReturn('not-valid-json');

        $result = $this->controller->get_visibility(2);

        $this->assertIsArray($result);
        $this->assertCount(count(Dashsneak_Layout_Controller::KNOWN_WIDGET_IDS), $result);
    }

    /**
     * Test get_visibility returns saved map when valid.
     */
    public function test_get_visibility_returns_saved_map(): void
    {
        $map = ['realtime' => true, 'page-views' => false];

        Functions\expect('get_user_meta')
            ->once()
            ->with(3, 'wp_analytics_dashboard_visibility', true)
            ->andReturn(json_encode($map));

        $this->assertSame($map, $this->controller->get_visibility(3));
    }

    /**
     * Test save_visibility succeeds with valid map.
     */
    public function test_save_visibility_succeeds_with_valid_map(): void
    {
        $map = ['realtime' => true, 'page-views' => false, 'landing-webinars' => true];

        Functions\expect('wp_json_encode')
            ->once()
            ->with($map)
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_visibility', json_encode($map));

        $this->assertTrue($this->controller->save_visibility(1, $map));
    }

    /**
     * Test save_visibility fails with unknown widget ID key.
     */
    public function test_save_visibility_fails_with_unknown_key(): void
    {
        $map = ['realtime' => true, 'unknown-widget' => false];

        $this->assertFalse($this->controller->save_visibility(1, $map));
    }

    /**
     * Test save_visibility fails when a value is not boolean.
     */
    public function test_save_visibility_fails_with_non_boolean_value(): void
    {
        $map = ['realtime' => 1, 'page-views' => false];

        $this->assertFalse($this->controller->save_visibility(1, $map));
    }

    /**
     * Test save_visibility succeeds with empty map (no entries to validate).
     */
    public function test_save_visibility_succeeds_with_empty_map(): void
    {
        Functions\expect('wp_json_encode')
            ->once()
            ->with([])
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_visibility', json_encode([]));

        $this->assertTrue($this->controller->save_visibility(1, []));
    }

    /**
     * Test save_visibility succeeds with all known widget IDs.
     */
    public function test_save_visibility_succeeds_with_all_known_ids(): void
    {
        $map = array_fill_keys(Dashsneak_Layout_Controller::KNOWN_WIDGET_IDS, true);

        Functions\expect('wp_json_encode')
            ->once()
            ->with($map)
            ->andReturnUsing(function ($data) {
                return json_encode($data);
            });

        Functions\expect('update_user_meta')
            ->once()
            ->with(1, 'wp_analytics_dashboard_visibility', json_encode($map));

        $this->assertTrue($this->controller->save_visibility(1, $map));
    }
}
