<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://infospyder.com
 * @since      1.0.0
 *
 * @package    Dashsneak
 * @subpackage Dashsneak/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Dashsneak
 * @subpackage Dashsneak/includes
 * @author     infoSpyder <dashsneak@infospyder.com>
 */
class Dashsneak {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Dashsneak_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'DASHSNEAK_VERSION' ) ) {
			$this->version = DASHSNEAK_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'dashsneak';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();

	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Dashsneak_Loader. Orchestrates the hooks of the plugin.
	 * - Dashsneak_i18n. Defines internationalization functionality.
	 * - Dashsneak_Admin. Defines all hooks for the admin area.
	 * - Dashsneak_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-dashsneak-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-dashsneak-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-dashsneak-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-dashsneak-public.php';

		/**
		 * Helper functions used across the plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/dashsneak-helpers.php';

		/**
		 * The GA4 API client for communicating with Google Analytics Data API.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-dashsneak-ga4-client.php';

		/**
		 * The layout controller for managing per-user widget layout.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-dashsneak-layout-controller.php';

		/**
		 * The REST API controller for serving analytics data.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-dashsneak-rest-controller.php';

		/**
		 * The settings page for plugin configuration.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-dashsneak-settings.php';

		/**
		 * The dashboard page for displaying analytics widgets.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-dashsneak-dashboard-page.php';

		$this->loader = new Dashsneak_Loader();

	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Dashsneak_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new Dashsneak_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );

	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Dashsneak_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

		// Settings page.
		$settings = new Dashsneak_Settings();
		$this->loader->add_action( 'admin_menu', $settings, 'register_settings_page' );
		$this->loader->add_action( 'admin_post_dashsneak_save_settings', $settings, 'handle_form_submission' );

		// Dashboard page.
		$layout_controller = new Dashsneak_Layout_Controller();
		$dashboard_page    = new Dashsneak_Dashboard_Page( $layout_controller );
		$this->loader->add_action( 'admin_menu', $dashboard_page, 'register_dashboard_page' );
		$this->loader->add_action( 'admin_enqueue_scripts', $dashboard_page, 'enqueue_assets' );

		// REST API controller.
		$rest_controller = new Dashsneak_REST_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_controller, 'register_routes' );

	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new Dashsneak_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );

	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Dashsneak_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

}
