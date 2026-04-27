<?php
/**
 * Settings page for the Dashsneak plugin.
 *
 * Handles registration, rendering, and form processing for the
 * plugin settings page (credentials, GA4 property ID, role access).
 *
 * @package    Dashsneak
 * @subpackage Dashsneak/admin
 */

class Dashsneak_Settings {

	/**
	 * Register the settings page under the WordPress admin menu.
	 *
	 * Requires the `manage_options` capability.
	 */
	public function register_settings_page() {
		add_menu_page(
			__( 'Dashsneak Settings', 'dashsneak' ),
			__( 'Dashsneak', 'dashsneak' ),
			'manage_options',
			'dashsneak-settings',
			array( $this, 'render_settings_page' ),
			'dashicons-chart-area',
			80
		);
	}

	/**
	 * Handle form submission via admin_post hook.
	 */
	public function handle_form_submission() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'dashsneak' ) );
		}

		$nonce = isset( $_POST['dashsneak_settings_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['dashsneak_settings_nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'dashsneak_save_settings' ) ) {
			wp_die( esc_html__( 'Security check failed. Please refresh the page and try again.', 'dashsneak' ) );
		}

		$errors = array();

		// Validate and save service account JSON.
		$json_string = isset( $_POST['dashsneak_service_account_json'] )
			? sanitize_textarea_field( wp_unslash( $_POST['dashsneak_service_account_json'] ) )
			: '';

		if ( '' !== $json_string ) {
			// If the submitted JSON contains the redacted placeholder, skip saving
			// credentials — the user did not paste fresh credentials.
			$decoded_check = json_decode( $json_string, true );
			$is_redacted   = is_array( $decoded_check ) && isset( $decoded_check['private_key'] ) && '**REDACTED**' === $decoded_check['private_key'];

			if ( ! $is_redacted ) {
				$credential_errors = $this->validate_credentials( $json_string );
				if ( empty( $credential_errors ) ) {
					update_option( 'dashsneak_service_account_json', $json_string );
				} else {
					$errors['dashsneak_service_account_json'] = $credential_errors;
				}
			}
		}

		// Validate and save GA4 property ID.
		$property_id = isset( $_POST['dashsneak_ga4_property_id'] )
			? sanitize_text_field( wp_unslash( $_POST['dashsneak_ga4_property_id'] ) )
			: '';

		$property_error = $this->validate_property_id( $property_id );
		if ( '' === $property_error ) {
			update_option( 'dashsneak_ga4_property_id', $property_id );
		} else {
			$errors['dashsneak_ga4_property_id'] = $property_error;
		}

		// Save permitted roles.
		$permitted_roles = isset( $_POST['dashsneak_permitted_roles'] ) && is_array( $_POST['dashsneak_permitted_roles'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['dashsneak_permitted_roles'] ) )
			: array();

		update_option( 'dashsneak_permitted_roles', $permitted_roles );

		// Store errors in a transient so they survive the redirect.
		if ( ! empty( $errors ) ) {
			set_transient( 'dashsneak_settings_errors', $errors, 30 );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=dashsneak-settings&saved=1' ) );
		exit;
	}

	/**
	 * Validate service account JSON credentials.
	 *
	 * @param string $json_string The raw JSON string to validate.
	 * @return array Array of error messages. Empty if valid.
	 */
	public function validate_credentials( $json_string ) {
		$errors = array();

		$decoded = json_decode( $json_string, true );

		if ( null === $decoded || ! is_array( $decoded ) ) {
			$errors[] = 'The service account credentials must be a valid JSON object.';
			return $errors;
		}

		$required_fields = array( 'type', 'project_id', 'private_key', 'client_email' );

		foreach ( $required_fields as $field ) {
			if ( ! array_key_exists( $field, $decoded ) ) {
				$errors[] = sprintf( 'Missing required field: %s.', $field );
			}
		}

		return $errors;
	}

	/**
	 * Validate GA4 property ID.
	 *
	 * @param string $id The property ID to validate.
	 * @return string Error message string, or empty string if valid.
	 */
	public function validate_property_id( $id ) {
		if ( '' === $id || '' === trim( $id ) ) {
			return 'The GA4 Property ID is required.';
		}

		if ( ! preg_match( '/^\d+$/', $id ) ) {
			return 'The GA4 Property ID must contain only numeric characters.';
		}

		return '';
	}

	/**
	 * Render the settings page HTML.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'dashsneak' ) );
		}

		$saved_json       = get_option( 'dashsneak_service_account_json', '' );
		$saved_property   = get_option( 'dashsneak_ga4_property_id', '' );
		$saved_roles      = get_option( 'dashsneak_permitted_roles', array() );
		$errors           = get_transient( 'dashsneak_settings_errors' );

		if ( false !== $errors ) {
			delete_transient( 'dashsneak_settings_errors' );
		} else {
			$errors = array();
		}

		$display_json = $this->redact_private_key( $saved_json );

		$all_roles = $this->get_all_roles();

		$this->render_page_html( $display_json, $saved_property, $saved_roles, $all_roles, $errors );
	}

	/**
	 * Redact the private_key from a JSON string for display.
	 *
	 * @param string $json_string The raw JSON string.
	 * @return string The JSON string with private_key redacted, or the original string if not valid JSON.
	 */
	public function redact_private_key( $json_string ) {
		if ( '' === $json_string ) {
			return '';
		}

		$decoded = json_decode( $json_string, true );

		if ( null === $decoded || ! is_array( $decoded ) ) {
			return $json_string;
		}

		if ( array_key_exists( 'private_key', $decoded ) ) {
			$decoded['private_key'] = '**REDACTED**';
		}

		return wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Get all registered WordPress roles.
	 *
	 * @return array Associative array of role_slug => role_name.
	 */
	public function get_all_roles() {
		global $wp_roles;

		if ( ! isset( $wp_roles ) ) {
			$wp_roles = wp_roles();
		}

		$roles = array();
		foreach ( $wp_roles->roles as $slug => $details ) {
			$roles[ $slug ] = translate_user_role( $details['name'] );
		}

		return $roles;
	}

	/**
	 * Render the settings page HTML output.
	 *
	 * @param string $display_json  The redacted JSON for display.
	 * @param string $saved_property The saved GA4 property ID.
	 * @param array  $saved_roles   The saved permitted roles.
	 * @param array  $all_roles     All registered roles.
	 * @param array  $errors        Validation errors.
	 */
	private function render_page_html( $display_json, $saved_property, $saved_roles, $all_roles, $errors ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display flag, no data mutation.
		$saved = isset( $_GET['saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['saved'] ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Dashsneak Settings', 'dashsneak' ); ?></h1>

			<?php if ( $saved && empty( $errors ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved successfully.', 'dashsneak' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dashsneak_save_settings" />
				<?php wp_nonce_field( 'dashsneak_save_settings', 'dashsneak_settings_nonce' ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<!-- Service Account JSON -->
						<tr>
							<th scope="row">
								<label for="dashsneak_service_account_json">
									<?php esc_html_e( 'Service Account JSON', 'dashsneak' ); ?>
								</label>
							</th>
							<td>
								<textarea
									id="dashsneak_service_account_json"
									name="dashsneak_service_account_json"
									rows="10"
									cols="60"
									class="large-text code"
								><?php echo esc_textarea( $display_json ); ?></textarea>
								<p class="description">
									<?php esc_html_e( 'Paste your Google Cloud service account JSON key here.', 'dashsneak' ); ?>
								</p>
								<?php if ( ! empty( $errors['dashsneak_service_account_json'] ) ) : ?>
									<?php foreach ( $errors['dashsneak_service_account_json'] as $error ) : ?>
										<p class="dashsneak-field-error" style="color: #d63638;">
											<?php echo esc_html( $error ); ?>
										</p>
									<?php endforeach; ?>
								<?php endif; ?>
							</td>
						</tr>

						<!-- GA4 Property ID -->
						<tr>
							<th scope="row">
								<label for="dashsneak_ga4_property_id">
									<?php esc_html_e( 'GA4 Property ID', 'dashsneak' ); ?>
								</label>
							</th>
							<td>
								<input
									type="text"
									id="dashsneak_ga4_property_id"
									name="dashsneak_ga4_property_id"
									value="<?php echo esc_attr( $saved_property ); ?>"
									class="regular-text"
								/>
								<p class="description">
									<?php esc_html_e( 'Enter your GA4 Property ID (numeric only, e.g., 123456789).', 'dashsneak' ); ?>
								</p>
								<?php if ( ! empty( $errors['dashsneak_ga4_property_id'] ) ) : ?>
									<p class="dashsneak-field-error" style="color: #d63638;">
										<?php echo esc_html( $errors['dashsneak_ga4_property_id'] ); ?>
									</p>
								<?php endif; ?>
							</td>
						</tr>

						<!-- Permitted Roles -->
						<tr>
							<th scope="row">
								<?php esc_html_e( 'Permitted Roles', 'dashsneak' ); ?>
							</th>
							<td>
								<fieldset>
									<legend class="screen-reader-text">
										<?php esc_html_e( 'Permitted Roles', 'dashsneak' ); ?>
									</legend>
									<?php foreach ( $all_roles as $slug => $name ) : ?>
										<label>
											<input
												type="checkbox"
												name="dashsneak_permitted_roles[]"
												value="<?php echo esc_attr( $slug ); ?>"
												<?php checked( in_array( $slug, (array) $saved_roles, true ) ); ?>
											/>
											<?php echo esc_html( $name ); ?>
										</label><br />
									<?php endforeach; ?>
									<p class="description">
										<?php esc_html_e( 'Select which roles can access the analytics dashboard. Administrators always have access.', 'dashsneak' ); ?>
									</p>
								</fieldset>
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button( __( 'Save Settings', 'dashsneak' ) ); ?>
			</form>
		</div>
		<?php
	}
}
