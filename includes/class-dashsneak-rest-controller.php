<?php
/**
 * REST API controller for the Dashsneak analytics dashboard.
 *
 * Registers REST routes under the wp-analytics-dashboard/v1 namespace
 * and handles permission checks for all endpoints.
 *
 * @package    Dashsneak
 * @subpackage Dashsneak/includes
 */

class Dashsneak_REST_Controller {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'wp-analytics-dashboard/v1';

	/**
	 * Register REST routes via rest_api_init hook.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route( self::REST_NAMESPACE, '/page-views', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_page_views' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/page-search', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_page_search' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'q' => array(
					'required'          => false,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/file-downloads', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_file_downloads' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/country-analytics', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_country_analytics' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/realtime', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_realtime' ),
			'permission_callback' => array( $this, 'check_permission' ),
		) );

		register_rest_route( self::REST_NAMESPACE, '/layout', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'save_layout' ),
			'permission_callback' => array( $this, 'check_permission' ),
		) );

		register_rest_route( self::REST_NAMESPACE, '/landing-page-views', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_landing_page_views' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'page'      => array(
					'required' => true,
					'type'     => 'string',
				),
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/aggregate-asset-views', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_aggregate_asset_views' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'section'   => array(
					'required' => true,
					'type'     => 'string',
				),
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/top-content', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_top_content' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'type'      => array(
					'required' => true,
					'type'     => 'string',
				),
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/traffic-sources', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_traffic_sources' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array(
					'required' => false,
					'type'     => 'string',
				),
				'endDate'   => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/top-pages', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_top_pages' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array( 'required' => false, 'type' => 'string' ),
				'endDate'   => array( 'required' => false, 'type' => 'string' ),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/first-user-source', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_first_user_source' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array( 'required' => false, 'type' => 'string' ),
				'endDate'   => array( 'required' => false, 'type' => 'string' ),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/new-vs-returning', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_new_vs_returning' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array( 'required' => false, 'type' => 'string' ),
				'endDate'   => array( 'required' => false, 'type' => 'string' ),
			),
		) );

		register_rest_route( self::REST_NAMESPACE, '/blog-pages', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_blog_pages' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args'                => array(
				'startDate' => array( 'required' => false, 'type' => 'string' ),
				'endDate'   => array( 'required' => false, 'type' => 'string' ),
			),
		) );
	}

	/**
	 * Permission callback shared by all routes.
	 *
	 * Checks that the user is logged in and holds a permitted role.
	 *
	 * @return true|WP_Error True if the user has access, WP_Error otherwise.
	 */
	public function check_permission() {
		if ( ! is_user_logged_in() || ! dashsneak_user_has_access() ) {
			return new WP_Error(
				'rest_forbidden',
				'You do not have permission to access this resource.',
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Instantiate and return a GA4 client from stored credentials.
	 *
	 * @return Dashsneak_GA4_Client|WP_Error Client instance or WP_Error if credentials are missing.
	 */
	protected function get_ga4_client() {
		$json = get_option( 'dashsneak_service_account_json', '' );
		$credentials = json_decode( $json, true );

		if ( empty( $credentials ) || ! is_array( $credentials ) ) {
			return new WP_Error( 'ga4_error', 'Service account credentials are not configured.', array( 'status' => 500 ) );
		}

		return new Dashsneak_GA4_Client( $credentials );
	}

	/**
	 * Handle GET /page-views request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_page_views( $request ) {
		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$params = array(
			'dimensions'  => array(
				array( 'name' => 'pagePath' ),
				array( 'name' => 'pageTitle' ),
			),
			'metrics'     => array(
				array( 'name' => 'screenPageViews' ),
			),
			'dateRanges'  => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'orderBys'    => array(
				array(
					'metric' => array( 'metricName' => 'screenPageViews' ),
					'desc'   => true,
				),
			),
			'limit'       => 10,
		);

		$cache_key = 'dashsneak_' . md5( 'page-views' . serialize( $params ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load page views data', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load page views data', array( 'status' => 500 ) );
		}

		$data = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'pagePath'        => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'pageTitle'       => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'screenPageViews' => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		$response = array(
			'data'      => $data,
			'cached_at' => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /page-search request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_page_search( $request ) {
		$q = $request->get_param( 'q' );

		if ( empty( $q ) || strlen( $q ) < 2 ) {
			return new WP_Error( 'invalid_query', 'Please enter at least 2 characters', array( 'status' => 400 ) );
		}

		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', $client->get_error_message(), array( 'status' => 500 ) );
		}

		$params = array(
			'dimensions'      => array(
				array( 'name' => 'pagePath' ),
			),
			'metrics'         => array(
				array( 'name' => 'screenPageViews' ),
			),
			'dateRanges'      => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'dimensionFilter' => array(
				'filter' => array(
					'fieldName'    => 'pagePath',
					'stringFilter' => array(
						'matchType' => 'CONTAINS',
						'value'     => $q,
					),
				),
			),
		);

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', $result->get_error_message(), array( 'status' => 500 ) );
		}

		$data = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'pagePath'        => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'screenPageViews' => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		if ( empty( $data ) ) {
			return rest_ensure_response( array(
				'data'    => array(),
				'message' => 'No results found for the given search term.',
			) );
		}

		return rest_ensure_response( array( 'data' => $data ) );
	}

	/**
	 * Handle GET /file-downloads request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_file_downloads( $request ) {
		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$params = array(
			'dimensions'      => array(
				array( 'name' => 'eventName' ),
				array( 'name' => 'linkUrl' ),
			),
			'metrics'         => array(
				array( 'name' => 'eventCount' ),
			),
			'dateRanges'      => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'dimensionFilter' => array(
				'filter' => array(
					'fieldName'    => 'eventName',
					'stringFilter' => array(
						'matchType' => 'EXACT',
						'value'     => 'file_download',
					),
				),
			),
			'orderBys'        => array(
				array(
					'metric' => array( 'metricName' => 'eventCount' ),
					'desc'   => true,
				),
			),
			'limit'           => 10,
		);

		$cache_key = 'dashsneak_' . md5( 'file-downloads' . serialize( $params ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load file download data.', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load file download data.', array( 'status' => 500 ) );
		}

		$data = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'linkUrl'    => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'eventCount' => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		$response = array(
			'data'      => $data,
			'cached_at' => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /country-analytics request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_country_analytics( $request ) {
		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$params = array(
			'dimensions' => array(
				array( 'name' => 'country' ),
			),
			'metrics'    => array(
				array( 'name' => 'sessions' ),
			),
			'dateRanges' => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'orderBys'   => array(
				array(
					'metric' => array( 'metricName' => 'sessions' ),
					'desc'   => true,
				),
			),
			'limit'      => 10,
		);

		$cache_key = 'dashsneak_' . md5( 'country-analytics' . serialize( $params ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load country data.', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load country data.', array( 'status' => 500 ) );
		}

		$data = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'country'  => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'sessions' => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		$response = array(
			'data'      => $data,
			'cached_at' => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /realtime request.
	 *
	 * Always calls the GA4 API (no caching) and returns the current
	 * active users total plus the top 5 active pages.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_realtime( $request ) {
		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load realtime data', array( 'status' => 500 ) );
		}

		$params = array(
			'dimensions' => array(
				array( 'name' => 'unifiedScreenName' ),
			),
			'metrics'    => array(
				array( 'name' => 'activeUsers' ),
			),
		);

		$result = $client->run_realtime_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load realtime data', array( 'status' => 500 ) );
		}

		$total_active_users = 0;
		$top_pages          = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$users = isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0;
				$total_active_users += $users;

				if ( count( $top_pages ) < 5 ) {
					$top_pages[] = array(
						'unifiedScreenName' => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
						'activeUsers'       => $users,
					);
				}
			}
		}

		return rest_ensure_response( array(
			'activeUsers' => $total_active_users,
			'topPages'    => $top_pages,
		) );
	}

	/**
	 * Handle GET /landing-page-views request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_landing_page_views( $request ) {
		$page_slug_map = array(
			'webinars'             => '/webinars/',
			'publications'         => '/publications/',
			'blogs'                => '/blogs/',
			'ta-guide'             => '/ta-guide/',
			'inclusion-resources'  => '/inclusion-in-finance-na-content/',
			'perception-study'     => '/inclusion-in-finance-na-perception-study/',
			'press-releases'       => '/press-release/',
		);

		$page = $request->get_param( 'page' );

		if ( ! array_key_exists( $page, $page_slug_map ) ) {
			return new WP_Error( 'invalid_page', 'Invalid page parameter.', array( 'status' => 400 ) );
		}

		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$page_path = $page_slug_map[ $page ];

		$params = array(
			'dimensions'      => array(
				array( 'name' => 'pagePath' ),
			),
			'metrics'         => array(
				array( 'name' => 'screenPageViews' ),
			),
			'dateRanges'      => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'dimensionFilter' => array(
				'filter' => array(
					'fieldName'    => 'pagePath',
					'stringFilter' => array(
						'matchType' => 'BEGINS_WITH',
						'value'     => $page_path,
					),
				),
			),
			'limit'           => 1,
		);

		$cache_key = 'dashsneak_' . md5( 'landing-page-views' . serialize( array( 'page' => $page, 'startDate' => $start_date, 'endDate' => $end_date ) ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load landing page views data.', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load landing page views data.', array( 'status' => 500 ) );
		}

		$total = 0;

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$total += isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0;
			}
		}

		$response = array(
			'views'     => $total,
			'page'      => $page,
			'cached_at' => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /aggregate-asset-views request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_aggregate_asset_views( $request ) {
		$known_sections = array(
			'webinar-replays',
			'publications',
			'blogs',
			'ta-guide',
			'inclusion-resources',
			'perception-study',
			'press-releases',
		);

		$section = $request->get_param( 'section' );

		if ( ! in_array( $section, $known_sections, true ) ) {
			return new WP_Error( 'invalid_section', 'Invalid section parameter.', array( 'status' => 400 ) );
		}

		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		// Build dimension filter based on section strategy.
		$filter_map = array(
			'webinar-replays'     => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'click' ) ) ),
						array( 'filter' => array( 'fieldName' => 'pagePath', 'stringFilter' => array( 'matchType' => 'BEGINS_WITH', 'value' => '/webinars/' ) ) ),
						array( 'filter' => array( 'fieldName' => 'linkText', 'stringFilter' => array( 'matchType' => 'CONTAINS', 'value' => 'Watch' ) ) ),
					),
				),
			),
			'publications'        => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'file_download' ) ) ),
						array( 'filter' => array( 'fieldName' => 'pagePath', 'stringFilter' => array( 'matchType' => 'BEGINS_WITH', 'value' => '/publications/' ) ) ),
					),
				),
			),
			'blogs'               => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'click' ) ) ),
						array( 'filter' => array( 'fieldName' => 'pagePath', 'stringFilter' => array( 'matchType' => 'BEGINS_WITH', 'value' => '/blogs/' ) ) ),
						array( 'filter' => array( 'fieldName' => 'outboundClick', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'true' ) ) ),
					),
				),
			),
			'ta-guide'            => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'file_download' ) ) ),
						array( 'filter' => array( 'fieldName' => 'linkText', 'stringFilter' => array( 'matchType' => 'CONTAINS', 'value' => 'Access the Guide' ) ) ),
					),
				),
			),
			'inclusion-resources' => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'file_download' ) ) ),
						array( 'filter' => array( 'fieldName' => 'pagePath', 'stringFilter' => array( 'matchType' => 'BEGINS_WITH', 'value' => '/inclusion-in-finance-na-content/' ) ) ),
					),
				),
			),
			'perception-study'    => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'file_download' ) ) ),
						array( 'filter' => array( 'fieldName' => 'linkText', 'stringFilter' => array( 'matchType' => 'CONTAINS', 'value' => 'View the Latest Study' ) ) ),
					),
				),
			),
			'press-releases'      => array(
				'andGroup' => array(
					'expressions' => array(
						array( 'filter' => array( 'fieldName' => 'eventName', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'click' ) ) ),
						array( 'filter' => array( 'fieldName' => 'pagePath', 'stringFilter' => array( 'matchType' => 'BEGINS_WITH', 'value' => '/press-release/' ) ) ),
						array( 'filter' => array( 'fieldName' => 'outboundClick', 'stringFilter' => array( 'matchType' => 'EXACT', 'value' => 'true' ) ) ),
					),
				),
			),
		);

		$params = array(
			'metrics'         => array(
				array( 'name' => 'eventCount' ),
			),
			'dateRanges'      => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'dimensionFilter' => $filter_map[ $section ],
		);

		$cache_key = 'dashsneak_' . md5( 'aggregate-asset-views' . serialize( array( 'section' => $section, 'startDate' => $start_date, 'endDate' => $end_date ) ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load asset views data.', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load asset views data.', array( 'status' => 500 ) );
		}

		$total = 0;

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$total += isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0;
			}
		}

		$response = array(
			'totalClicks' => $total,
			'section'     => $section,
			'cached_at'   => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /top-content request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_top_content( $request ) {
		$type_path_map = array(
			'publications'  => '/publications/',
			'blogs'         => '/blogs/',
			'press-releases' => '/press-release/',
		);

		$type = $request->get_param( 'type' );

		if ( ! array_key_exists( $type, $type_path_map ) ) {
			return new WP_Error( 'invalid_type', 'Invalid type parameter.', array( 'status' => 400 ) );
		}

		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$page_path = $type_path_map[ $type ];

		$params = array(
			'dimensions'      => array(
				array( 'name' => 'pagePath' ),
				array( 'name' => 'pageTitle' ),
			),
			'metrics'         => array(
				array( 'name' => 'screenPageViews' ),
			),
			'dateRanges'      => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
			'dimensionFilter' => array(
				'filter' => array(
					'fieldName'    => 'pagePath',
					'stringFilter' => array(
						'matchType' => 'BEGINS_WITH',
						'value'     => $page_path,
					),
				),
			),
			'orderBys'        => array(
				array(
					'metric' => array( 'metricName' => 'screenPageViews' ),
					'desc'   => true,
				),
			),
			'limit'           => 5,
		);

		$cache_key = 'dashsneak_' . md5( 'top-content' . serialize( array( 'type' => $type, 'startDate' => $start_date, 'endDate' => $end_date ) ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load top content data.', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load top content data.', array( 'status' => 500 ) );
		}

		$data = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'pagePath'        => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'pageTitle'       => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'screenPageViews' => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		$response = array(
			'data'      => $data,
			'cached_at' => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /traffic-sources request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_traffic_sources( $request ) {
		$start_date = $request->get_param( 'startDate' );
		$end_date   = $request->get_param( 'endDate' );

		if ( null === $start_date ) {
			$start_date = '30daysAgo';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		if ( null === $end_date ) {
			$end_date = 'today';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$params = array(
			'dimensions' => array(
				array( 'name' => 'sessionSource' ),
				array( 'name' => 'sessionMedium' ),
			),
			'metrics'    => array(
				array( 'name' => 'sessions' ),
			),
			'dateRanges' => array(
				array(
					'startDate' => $start_date,
					'endDate'   => $end_date,
				),
			),
		);

		$cache_key = 'dashsneak_' . md5( 'traffic-sources' . serialize( array( 'startDate' => $start_date, 'endDate' => $end_date ) ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$client = $this->get_ga4_client();

		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load traffic source data.', array( 'status' => 500 ) );
		}

		$result = $client->run_report( $params );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load traffic source data.', array( 'status' => 500 ) );
		}

		$data = array();

		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'sessionSource' => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'sessionMedium' => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'sessions'      => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		$response = array(
			'data'      => $data,
			'cached_at' => gmdate( 'c' ),
		);

		set_transient( $cache_key, $response, 300 );

		return rest_ensure_response( $response );
	}

	/**
	 * Handle POST /layout request.
	 *
	 * Delegates to Dashsneak_Layout_Controller to persist the widget
	 * layout order and optional visibility map for the current user.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	/**
	 * Handle GET /top-pages request.
	 * Returns top pages with views, active users, event count, and bounce rate.
	 */
	public function get_top_pages( $request ) {
		$start_date = $request->get_param( 'startDate' ) ?: '30daysAgo';
		$end_date   = $request->get_param( 'endDate' ) ?: 'today';

		if ( $request->get_param( 'startDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}
		if ( $request->get_param( 'endDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$cache_key = 'dashsneak_' . md5( 'top-pages' . $start_date . $end_date );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) { return rest_ensure_response( $cached ); }

		$client = $this->get_ga4_client();
		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load top pages data.', array( 'status' => 500 ) );
		}

		$params = array(
			'dimensions'  => array(
				array( 'name' => 'pageTitle' ),
				array( 'name' => 'unifiedScreenClass' ),
			),
			'metrics'     => array(
				array( 'name' => 'screenPageViews' ),
				array( 'name' => 'activeUsers' ),
				array( 'name' => 'eventCount' ),
				array( 'name' => 'bounceRate' ),
			),
			'dateRanges'  => array( array( 'startDate' => $start_date, 'endDate' => $end_date ) ),
			'orderBys'    => array( array( 'metric' => array( 'metricName' => 'screenPageViews' ), 'desc' => true ) ),
			'limit'       => 50,
		);

		$result = $client->run_report( $params );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load top pages data.', array( 'status' => 500 ) );
		}

		$data = array();
		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'pageTitle'   => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'screenClass' => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'views'       => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
					'activeUsers' => isset( $row['metricValues'][1]['value'] ) ? (int) $row['metricValues'][1]['value'] : 0,
					'eventCount'  => isset( $row['metricValues'][2]['value'] ) ? (int) $row['metricValues'][2]['value'] : 0,
					'bounceRate'  => isset( $row['metricValues'][3]['value'] ) ? round( (float) $row['metricValues'][3]['value'] * 100, 1 ) : 0,
				);
			}
		}

		$response = array( 'data' => $data, 'cached_at' => gmdate( 'c' ) );
		set_transient( $cache_key, $response, 300 );
		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /first-user-source request.
	 * Returns active users grouped by first user source / medium.
	 */
	public function get_first_user_source( $request ) {
		$start_date = $request->get_param( 'startDate' ) ?: '30daysAgo';
		$end_date   = $request->get_param( 'endDate' ) ?: 'today';

		if ( $request->get_param( 'startDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}
		if ( $request->get_param( 'endDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$cache_key = 'dashsneak_' . md5( 'first-user-source' . $start_date . $end_date );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) { return rest_ensure_response( $cached ); }

		$client = $this->get_ga4_client();
		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load first user source data.', array( 'status' => 500 ) );
		}

		$params = array(
			'dimensions'  => array(
				array( 'name' => 'firstUserSource' ),
				array( 'name' => 'firstUserMedium' ),
			),
			'metrics'     => array( array( 'name' => 'activeUsers' ) ),
			'dateRanges'  => array( array( 'startDate' => $start_date, 'endDate' => $end_date ) ),
			'orderBys'    => array( array( 'metric' => array( 'metricName' => 'activeUsers' ), 'desc' => true ) ),
			'limit'       => 50,
		);

		$result = $client->run_report( $params );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load first user source data.', array( 'status' => 500 ) );
		}

		$data = array();
		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'firstUserSource' => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'firstUserMedium' => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'activeUsers'     => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
				);
			}
		}

		$response = array( 'data' => $data, 'cached_at' => gmdate( 'c' ) );
		set_transient( $cache_key, $response, 300 );
		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /new-vs-returning request.
	 * Returns daily new vs returning user counts over the date range.
	 */
	public function get_new_vs_returning( $request ) {
		$start_date = $request->get_param( 'startDate' ) ?: '30daysAgo';
		$end_date   = $request->get_param( 'endDate' ) ?: 'today';

		if ( $request->get_param( 'startDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}
		if ( $request->get_param( 'endDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$cache_key = 'dashsneak_' . md5( 'new-vs-returning' . $start_date . $end_date );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) { return rest_ensure_response( $cached ); }

		$client = $this->get_ga4_client();
		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load new vs returning data.', array( 'status' => 500 ) );
		}

		$params = array(
			'dimensions'  => array(
				array( 'name' => 'date' ),
				array( 'name' => 'newVsReturning' ),
			),
			'metrics'     => array( array( 'name' => 'activeUsers' ) ),
			'dateRanges'  => array( array( 'startDate' => $start_date, 'endDate' => $end_date ) ),
			'orderBys'    => array( array( 'dimension' => array( 'dimensionName' => 'date' ), 'desc' => false ) ),
			'limit'       => 500,
		);

		$result = $client->run_report( $params );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load new vs returning data.', array( 'status' => 500 ) );
		}

		// Aggregate by date
		$by_date = array();
		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$date  = isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '';
				$type  = isset( $row['dimensionValues'][1]['value'] ) ? strtolower( $row['dimensionValues'][1]['value'] ) : '';
				$users = isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0;
				if ( ! isset( $by_date[ $date ] ) ) {
					$by_date[ $date ] = array( 'date' => $date, 'new' => 0, 'returning' => 0 );
				}
				if ( 'new' === $type ) {
					$by_date[ $date ]['new'] += $users;
				} else {
					$by_date[ $date ]['returning'] += $users;
				}
			}
		}
		ksort( $by_date );

		$response = array( 'data' => array_values( $by_date ), 'cached_at' => gmdate( 'c' ) );
		set_transient( $cache_key, $response, 300 );
		return rest_ensure_response( $response );
	}

	/**
	 * Handle GET /blog-pages request.
	 * Queries GA4 using the custom dimension 'customEvent:post_type' filtered
	 * to 'post', returning views, active users, event count, and bounce rate
	 * per page — scoped to WordPress blog posts only.
	 */
	public function get_blog_pages( $request ) {
		$start_date = $request->get_param( 'startDate' ) ?: '30daysAgo';
		$end_date   = $request->get_param( 'endDate' ) ?: 'today';

		if ( $request->get_param( 'startDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}
		if ( $request->get_param( 'endDate' ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return new WP_Error( 'invalid_date_range', 'Invalid date range parameters.', array( 'status' => 400 ) );
		}

		$cache_key = 'dashsneak_' . md5( 'blog-pages' . $start_date . $end_date );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) { return rest_ensure_response( $cached ); }

		$client = $this->get_ga4_client();
		if ( is_wp_error( $client ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load blog pages data.', array( 'status' => 500 ) );
		}

		$params = array(
			'dimensions'      => array(
				array( 'name' => 'pageTitle' ),
				array( 'name' => 'pagePath' ),
			),
			'metrics'         => array(
				array( 'name' => 'screenPageViews' ),
				array( 'name' => 'activeUsers' ),
				array( 'name' => 'eventCount' ),
				array( 'name' => 'bounceRate' ),
			),
			'dateRanges'      => array( array( 'startDate' => $start_date, 'endDate' => $end_date ) ),
			'dimensionFilter' => array(
				'filter' => array(
					'fieldName'    => 'customEvent:post_type',
					'stringFilter' => array(
						'matchType' => 'EXACT',
						'value'     => 'post',
					),
				),
			),
			'orderBys'        => array( array( 'metric' => array( 'metricName' => 'screenPageViews' ), 'desc' => true ) ),
			'limit'           => 50,
		);

		$result = $client->run_report( $params );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'ga4_error', 'Unable to load blog pages data.', array( 'status' => 500 ) );
		}

		$data = array();
		if ( ! empty( $result['rows'] ) ) {
			foreach ( $result['rows'] as $row ) {
				$data[] = array(
					'pageTitle'   => isset( $row['dimensionValues'][0]['value'] ) ? $row['dimensionValues'][0]['value'] : '',
					'pagePath'    => isset( $row['dimensionValues'][1]['value'] ) ? $row['dimensionValues'][1]['value'] : '',
					'views'       => isset( $row['metricValues'][0]['value'] ) ? (int) $row['metricValues'][0]['value'] : 0,
					'activeUsers' => isset( $row['metricValues'][1]['value'] ) ? (int) $row['metricValues'][1]['value'] : 0,
					'eventCount'  => isset( $row['metricValues'][2]['value'] ) ? (int) $row['metricValues'][2]['value'] : 0,
					'bounceRate'  => isset( $row['metricValues'][3]['value'] ) ? round( (float) $row['metricValues'][3]['value'] * 100, 1 ) : 0,
				);
			}
		}

		$response = array( 'data' => $data, 'cached_at' => gmdate( 'c' ) );
		set_transient( $cache_key, $response, 300 );
		return rest_ensure_response( $response );
	}

	/**
	 * Handle POST /layout request.
	 *
	 * Delegates to Dashsneak_Layout_Controller to persist the widget
	 * layout order and optional visibility map for the current user.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_layout( $request ) {

		if ( ! is_array( $layout ) ) {
			return new WP_Error(
				'invalid_layout',
				'Invalid widget layout provided.',
				array( 'status' => 400 )
			);
		}

		$user_id    = get_current_user_id();
		$controller = new Dashsneak_Layout_Controller();
		$saved      = $controller->save_layout( $user_id, $layout );

		if ( false === $saved ) {
			return new WP_Error(
				'invalid_layout',
				'Invalid widget layout provided.',
				array( 'status' => 400 )
			);
		}

		$visibility = $request->get_param( 'visibility' );

		if ( null !== $visibility ) {
			$visibility_saved = $controller->save_visibility( $user_id, $visibility );

			if ( false === $visibility_saved ) {
				return new WP_Error(
					'invalid_visibility',
					'Invalid visibility map provided.',
					array( 'status' => 400 )
				);
			}
		}

		return rest_ensure_response( array( 'success' => true ) );
	}
}
