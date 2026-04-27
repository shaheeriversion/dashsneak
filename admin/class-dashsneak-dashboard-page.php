<?php
/**
 * Dashboard page for the Dashsneak analytics plugin.
 *
 * Registers the dashboard admin page, enqueues frontend assets,
 * and renders the widget grid container.
 *
 * @package    Dashsneak
 * @subpackage Dashsneak/admin
 */

class Dashsneak_Dashboard_Page {

	/**
	 * The layout controller instance.
	 *
	 * @var Dashsneak_Layout_Controller
	 */
	private $layout_controller;

	/**
	 * The hook suffix for the dashboard page.
	 *
	 * @var string
	 */
	private $hook_suffix;

	/**
	 * Constructor.
	 *
	 * @param Dashsneak_Layout_Controller $layout_controller Layout controller instance.
	 */
	public function __construct( Dashsneak_Layout_Controller $layout_controller ) {
		$this->layout_controller = $layout_controller;
	}

	/**
	 * Register the dashboard submenu page under the Dashsneak menu.
	 */
	public function register_dashboard_page() {
		$this->hook_suffix = add_submenu_page(
			'dashsneak-settings',
			__( 'Analytics Dashboard', 'dashsneak' ),
			__( 'Dashboard', 'dashsneak' ),
			'read',
			'dashsneak-dashboard',
			array( $this, 'render_dashboard_page' )
		);
	}

	/**
	 * Enqueue dashboard scripts and styles.
	 *
	 * Only loads assets on the dashboard page itself.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( $this->hook_suffix !== $hook_suffix ) {
			return;
		}

		// SortableJS from CDN.
		wp_enqueue_script(
			'sortablejs',
			'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js',
			array(),
			'1.15.0',
			true
		);

		// Chart.js from CDN.
		wp_enqueue_script(
			'chartjs',
			'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
			array(),
			'4.4.0',
			true
		);

		// Dashboard CSS.
		wp_enqueue_style(
			'dashsneak-dashboard',
			plugin_dir_url( __FILE__ ) . 'css/dashsneak-dashboard.css',
			array(),
			'1.0.0',
			'all'
		);

		// Dashboard JS.
		wp_enqueue_script(
			'dashsneak-dashboard',
			plugin_dir_url( __FILE__ ) . 'js/dashsneak-dashboard.js',
			array( 'sortablejs', 'chartjs' ),
			'1.0.0',
			true
		);

		$user_id    = get_current_user_id();
		$layout     = $this->layout_controller->get_layout( $user_id );
		$visibility = $this->layout_controller->get_visibility( $user_id );

		// Default layout to the 5 cards if none saved yet.
		if ( empty( $layout ) ) {
			$layout = array( 'top-pages', 'first-user-source', 'traffic-sources', 'new-vs-returning', 'blog-pages' );
		}

		wp_localize_script( 'dashsneak-dashboard', 'dashsneakData', array(
			'restUrl'          => rest_url( 'wp-analytics-dashboard/v1' ),
			'nonce'            => wp_create_nonce( 'wp_rest' ),
			'layout'           => $layout,
			'visibility'       => $visibility,
			'defaultStartDate' => date( 'Y-m-d', strtotime( '-30 days' ) ),
			'defaultEndDate'   => date( 'Y-m-d' ),
			'widgetLabels'     => array(
				'top-pages'          => __( 'Top pages/screens', 'dashsneak' ),
				'first-user-source'  => __( 'Active users by First user source / medium', 'dashsneak' ),
				'traffic-sources'    => __( 'Sessions by Session source / medium', 'dashsneak' ),
				'new-vs-returning'   => __( 'New vs Returning users', 'dashsneak' ),
				'blog-pages'         => __( 'Top Blog Pages', 'dashsneak' ),
			),
		) );
	}

	/**
	 * Render the dashboard page.
	 *
	 * Checks user access before rendering. Shows an "Access denied"
	 * notice if the current user does not have a permitted role.
	 */
	public function render_dashboard_page() {
		if ( ! dashsneak_user_has_access() ) {
			echo '<div class="wrap"><div class="notice notice-error"><p>';
			echo esc_html__( 'Access denied', 'dashsneak' );
			echo '</p></div></div>';
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Analytics Dashboard', 'dashsneak' ) . '</h1>';
		echo '<div id="dashsneak-widget-grid" class="dashsneak-widget-grid"></div>';
		echo '</div>';
	}
}
