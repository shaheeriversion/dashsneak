<?php
/**
 * GA4 API client for the Dashsneak plugin.
 *
 * Handles OAuth2 JWT-based authentication and GA4 Data API v1
 * report requests using WordPress HTTP functions.
 *
 * @package    Dashsneak
 * @subpackage Dashsneak/includes
 */

class Dashsneak_GA4_Client {

	/**
	 * Service account credentials array.
	 *
	 * @var array
	 */
	private $credentials;

	/**
	 * Google Analytics scope for read-only access.
	 *
	 * @var string
	 */
	const GA_SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

	/**
	 * Google OAuth2 token endpoint.
	 *
	 * @var string
	 */
	const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

	/**
	 * GA4 Data API v1 base URL.
	 *
	 * @var string
	 */
	const GA4_API_BASE = 'https://analyticsdata.googleapis.com/v1beta/properties/';

	/**
	 * Transient key for caching the access token.
	 *
	 * @var string
	 */
	const TOKEN_TRANSIENT_KEY = 'dashsneak_ga4_token';

	/**
	 * Token cache duration in seconds (55 minutes).
	 *
	 * @var int
	 */
	const TOKEN_CACHE_TTL = 3300;

	/**
	 * Constructor.
	 *
	 * @param array $credentials Service account JSON decoded as an associative array.
	 */
	public function __construct( array $credentials ) {
		$this->credentials = $credentials;
	}

	/**
	 * Get a valid OAuth2 access token.
	 *
	 * Checks the WordPress transient cache first. On a miss, builds a JWT,
	 * signs it with RS256, and exchanges it at the Google OAuth2 token endpoint.
	 *
	 * @return string|WP_Error Access token string or WP_Error on failure.
	 */
	public function get_access_token() {
		$cached = get_transient( self::TOKEN_TRANSIENT_KEY );

		if ( false !== $cached ) {
			return $cached;
		}

		$jwt = $this->build_jwt();

		if ( is_wp_error( $jwt ) ) {
			return $jwt;
		}

		$response = wp_remote_post( self::TOKEN_ENDPOINT, array(
			'body'    => array(
				'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
				'assertion'  => $jwt,
			),
			'sslverify' => false,
		) );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ga4_auth_failed', 'Failed to fetch access token: ' . $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || empty( $body['access_token'] ) ) {
			return new WP_Error( 'ga4_auth_failed', 'OAuth2 token exchange failed.' );
		}

		$token = $body['access_token'];

		set_transient( self::TOKEN_TRANSIENT_KEY, $token, self::TOKEN_CACHE_TTL );

		return $token;
	}

	/**
	 * Run a GA4 report.
	 *
	 * @param array $params Report request body parameters.
	 * @return array|WP_Error Decoded response array or WP_Error on failure.
	 */
	public function run_report( array $params ) {
		$property_id = get_option( 'dashsneak_ga4_property_id', '' );

		if ( '' === $property_id ) {
			return new WP_Error( 'ga4_report_failed', 'GA4 Property ID is not configured.' );
		}

		$token = $this->get_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$url = self::GA4_API_BASE . $property_id . ':runReport';

		$response = wp_remote_post( $url, array(
			'headers'   => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'      => wp_json_encode( $params ),
			'sslverify' => false,
		) );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ga4_report_failed', 'GA4 report request failed: ' . $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			$detail = isset( $body['error']['message'] ) ? $body['error']['message'] : 'No details.';
			return new WP_Error( 'ga4_report_failed', 'GA4 report request returned HTTP ' . $code . ': ' . $detail );
		}

		return $body;
	}

	/**
	 * Run a GA4 realtime report.
	 *
	 * @param array $params Realtime report request body parameters.
	 * @return array|WP_Error Decoded response array or WP_Error on failure.
	 */
	public function run_realtime_report( array $params ) {
		$property_id = get_option( 'dashsneak_ga4_property_id', '' );

		if ( '' === $property_id ) {
			return new WP_Error( 'ga4_report_failed', 'GA4 Property ID is not configured.' );
		}

		$token = $this->get_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$url = self::GA4_API_BASE . $property_id . ':runRealtimeReport';

		$response = wp_remote_post( $url, array(
			'headers'   => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'      => wp_json_encode( $params ),
			'sslverify' => false,
		) );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ga4_report_failed', 'GA4 realtime report request failed: ' . $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			$detail = isset( $body['error']['message'] ) ? $body['error']['message'] : 'No details.';
			return new WP_Error( 'ga4_report_failed', 'GA4 realtime report request returned HTTP ' . $code . ': ' . $detail );
		}

		return $body;
	}

	/**
	 * Build a signed JWT for Google OAuth2 service account authentication.
	 *
	 * @return string|WP_Error The signed JWT string or WP_Error on failure.
	 */
	private function build_jwt() {
		$now = time();

		$header = array(
			'alg' => 'RS256',
			'typ' => 'JWT',
		);

		$claims = array(
			'iss'   => $this->credentials['client_email'],
			'scope' => self::GA_SCOPE,
			'aud'   => self::TOKEN_ENDPOINT,
			'iat'   => $now,
			'exp'   => $now + 3600,
		);

		$segments = array(
			$this->base64url_encode( wp_json_encode( $header ) ),
			$this->base64url_encode( wp_json_encode( $claims ) ),
		);

		$signing_input = implode( '.', $segments );

		$private_key = $this->credentials['private_key'];

		// Normalize: handle both literal '\n' strings and already-decoded newlines.
		// json_decode() converts \n to real newlines, but if the value was stored
		// as a raw string it may still contain the two-character sequence \n.
		$private_key = str_replace( '\\n', "\n", $private_key );
		$private_key = trim( $private_key );

		// Rebuild a clean PEM: extract the base64 body, strip all whitespace,
		// re-chunk at 64 chars, and reassemble with the correct header/footer.
		// Handles both PKCS#8 ("BEGIN PRIVATE KEY") and RSA ("BEGIN RSA PRIVATE KEY").
		if ( preg_match( '/-----BEGIN ([A-Z ]+)-----(.+?)-----END \1-----/s', $private_key, $matches ) ) {
			$key_type    = trim( $matches[1] );
			$key_body    = preg_replace( '/\s+/', '', $matches[2] );
			$key_body    = chunk_split( $key_body, 64, "\n" );
			$private_key = "-----BEGIN {$key_type}-----\n{$key_body}-----END {$key_type}-----\n";
		} else {
			// No PEM header found — the key may be raw base64. Wrap it as PKCS#8.
			$key_body    = preg_replace( '/\s+/', '', $private_key );
			$key_body    = chunk_split( $key_body, 64, "\n" );
			$private_key = "-----BEGIN PRIVATE KEY-----\n{$key_body}-----END PRIVATE KEY-----\n";
		}

		// Clear any prior OpenSSL errors before attempting to load the key.
		while ( openssl_error_string() !== false );

		$key_resource = openssl_pkey_get_private( $private_key );

		if ( false === $key_resource ) {
			// Retry with an explicit empty passphrase (helps on some OpenSSL 3.x builds).
			$key_resource = openssl_pkey_get_private( $private_key, '' );
		}

		if ( false === $key_resource ) {
			$openssl_err = openssl_error_string();
			preg_match( '/-----BEGIN ([A-Z ]+)-----/', $private_key, $hdr );
			$key_header = isset( $hdr[0] ) ? $hdr[0] : 'NO HEADER FOUND';
			return new WP_Error(
				'ga4_auth_failed',
				'Failed to load private key [' . $key_header . ']: ' . $openssl_err
			);
		}

		$signature = '';
		$success   = openssl_sign( $signing_input, $signature, $key_resource, OPENSSL_ALGO_SHA256 );

		if ( ! $success ) {
			return new WP_Error( 'ga4_auth_failed', 'Failed to sign JWT with the service account private key.' );
		}

		$segments[] = $this->base64url_encode( $signature );

		return implode( '.', $segments );
	}

	/**
	 * Base64url encode a string (RFC 4648 §5).
	 *
	 * @param string $data The data to encode.
	 * @return string The base64url-encoded string.
	 */
	private function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}
}
