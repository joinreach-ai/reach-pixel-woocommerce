<?php
/**
 * Admin settings page + setting accessors.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

namespace PixelForOpenAIAds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the settings form under WooCommerce → Pixel for OpenAI Ads,
 * handles save, and provides accessors with constant-override support
 * for the CAPI key. Also renders the Recent Activity panel and handles
 * the Test Connection AJAX endpoint.
 */
class Settings {

	public const OPTION_NAME       = 'pixel_for_openai_ads_settings';
	public const NONCE_ACTION      = 'pixel_for_openai_ads_save';
	public const NONCE_FIELD       = 'pixel_for_openai_ads_nonce';
	public const NONCE_TEST_ACTION = 'pixel_for_openai_ads_test';
	public const CAPABILITY        = 'manage_woocommerce';
	public const PAGE_SLUG         = 'pixel-for-openai-ads';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_pixel_for_openai_ads_save', array( $this, 'handle_save' ) );
		add_action( 'wp_ajax_pixel_for_openai_ads_test', array( $this, 'handle_test_connection_ajax' ) );
	}

	public function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Pixel for OpenAI Ads', 'pixel-for-openai-ads' ),
			__( 'Pixel for OpenAI Ads', 'pixel-for-openai-ads' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$all               = $this->get_all();
		$saved             = isset( $_GET['updated'] ) && '1' === $_GET['updated']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key_from_constant = defined( 'PIXEL_OPENAI_CAPI_KEY' );
		$test_nonce        = wp_create_nonce( self::NONCE_TEST_ACTION );
		$ajax_url          = admin_url( 'admin-ajax.php' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Pixel for OpenAI Ads', 'pixel-for-openai-ads' ); ?></h1>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Settings saved.', 'pixel-for-openai-ads' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pixel_for_openai_ads_save" />
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="pixel_id"><?php esc_html_e( 'OpenAI Pixel ID', 'pixel-for-openai-ads' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="pixel_id"
									name="pixel_id"
									value="<?php echo esc_attr( (string) $all['pixel_id'] ); ?>"
									class="regular-text"
									placeholder="pxl_..."
								/>
								<p class="description">
									<?php esc_html_e( 'Found in OpenAI Ads Manager under Data Sources → Pixels.', 'pixel-for-openai-ads' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="capi_key"><?php esc_html_e( 'CAPI Key', 'pixel-for-openai-ads' ); ?></label>
							</th>
							<td>
								<?php if ( $key_from_constant ) : ?>
									<input type="password" disabled value="••••••••••••" class="regular-text" />
									<p class="description">
										<?php esc_html_e( 'CAPI key is set via the PIXEL_OPENAI_CAPI_KEY constant in wp-config.php. Form field is disabled.', 'pixel-for-openai-ads' ); ?>
									</p>
								<?php else : ?>
									<input
										type="password"
										id="capi_key"
										name="capi_key"
										value="<?php echo esc_attr( (string) $all['capi_key'] ); ?>"
										class="regular-text"
										autocomplete="off"
									/>
									<p class="description">
										<?php esc_html_e( 'Used for server-side event delivery. Treated as a secret. For tighter security, define PIXEL_OPENAI_CAPI_KEY in wp-config.php instead.', 'pixel-for-openai-ads' ); ?>
									</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php esc_html_e( 'Test Connection', 'pixel-for-openai-ads' ); ?>
							</th>
							<td>
								<button type="button" id="pixel-test-connection" class="button">
									<?php esc_html_e( 'Send Test Event', 'pixel-for-openai-ads' ); ?>
								</button>
								<span id="pixel-test-result" style="margin-left: 10px; font-weight: 600;"></span>
								<p class="description">
									<?php esc_html_e( 'Posts a validate-only event to OpenAI using your saved Pixel ID and CAPI key.', 'pixel-for-openai-ads' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button(); ?>
			</form>

			<?php $this->render_activity_panel(); ?>
		</div>

		<script>
		(function(){
			var btn    = document.getElementById('pixel-test-connection');
			var out    = document.getElementById('pixel-test-result');
			if ( ! btn || ! out ) { return; }
			btn.addEventListener('click', function(){
				out.textContent = '<?php echo esc_js( __( 'Testing…', 'pixel-for-openai-ads' ) ); ?>';
				out.style.color = '#666';
				var body = new URLSearchParams();
				body.set('action', 'pixel_for_openai_ads_test');
				body.set('_wpnonce', '<?php echo esc_js( $test_nonce ); ?>');
				fetch('<?php echo esc_url_raw( $ajax_url ); ?>', {
					method: 'POST',
					credentials: 'same-origin',
					headers: {'Content-Type':'application/x-www-form-urlencoded'},
					body: body.toString()
				}).then(function(r){ return r.json(); }).then(function(j){
					if (j && j.success) {
						out.textContent = '<?php echo esc_js( __( '✓ Connection successful — your credentials are valid.', 'pixel-for-openai-ads' ) ); ?>';
						out.style.color = '#008000';
					} else {
						var msg = (j && j.data && j.data.message) ? j.data.message : '<?php echo esc_js( __( 'Connection failed. Check your Pixel ID and CAPI key.', 'pixel-for-openai-ads' ) ); ?>';
						out.textContent = '✖ ' + msg;
						out.style.color = '#a00';
					}
				}).catch(function(){
					out.textContent = '<?php echo esc_js( __( '✖ Network error — could not reach OpenAI.', 'pixel-for-openai-ads' ) ); ?>';
					out.style.color = '#a00';
				});
			});
		})();
		</script>
		<?php
	}

	/**
	 * Renders the Recent Activity panel: last 10 Action Scheduler events
	 * queued or completed by this plugin. Shows status, time, and event name.
	 */
	private function render_activity_panel(): void {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return;
		}

		$actions = as_get_scheduled_actions(
			array(
				'group'    => Event_Forwarder::SCHEDULER_GROUP,
				'per_page' => 10,
				'orderby'  => 'date',
				'order'    => 'DESC',
			),
			'OBJECT'
		);

		?>
		<h2 style="margin-top: 2em;"><?php esc_html_e( 'Recent Activity', 'pixel-for-openai-ads' ); ?></h2>
		<p class="description">
			<?php
			printf(
				/* translators: %s: URL to Scheduled Actions admin page */
				esc_html__( 'The last 10 events processed by this plugin. For the full audit log, see %s.', 'pixel-for-openai-ads' ),
				'<a href="' . esc_url( admin_url( 'tools.php?page=action-scheduler&s=' . rawurlencode( Event_Forwarder::SCHEDULER_HOOK ) ) ) . '">'
					. esc_html__( 'Tools → Scheduled Actions', 'pixel-for-openai-ads' )
					. '</a>'
			);
			?>
		</p>

		<?php if ( empty( $actions ) ) : ?>
			<p>
				<em><?php esc_html_e( 'No events yet. Once you place a test order or browse a product page, events will appear here.', 'pixel-for-openai-ads' ); ?></em>
			</p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'When', 'pixel-for-openai-ads' ); ?></th>
						<th><?php esc_html_e( 'Event', 'pixel-for-openai-ads' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pixel-for-openai-ads' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $actions as $action_id => $action ) : ?>
						<?php
						$args        = method_exists( $action, 'get_args' ) ? $action->get_args() : array();
						$payload     = ( is_array( $args ) && isset( $args[0] ) && is_array( $args[0] ) ) ? $args[0] : array();
						$event_type  = isset( $payload['type'] ) ? (string) $payload['type'] : '—';
						$status_data = self::action_status_for_display( $action_id );
						$when        = self::action_when_for_display( $action );
						?>
						<tr>
							<td><?php echo esc_html( $when ); ?></td>
							<td><code><?php echo esc_html( $event_type ); ?></code></td>
							<td><?php echo wp_kses_post( $status_data ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}

	/**
	 * Resolve an Action Scheduler action's status into colored display HTML.
	 */
	private static function action_status_for_display( $action_id ): string {
		$status = '';
		if ( function_exists( 'as_get_action_status' ) ) {
			try {
				$status = (string) as_get_action_status( (int) $action_id );
			} catch ( \Exception $e ) {
				$status = 'unknown';
			}
		}
		switch ( $status ) {
			case 'complete':
				return '<span style="color:#008000;font-weight:600;">' . esc_html__( '✓ Delivered', 'pixel-for-openai-ads' ) . '</span>';
			case 'failed':
				return '<span style="color:#a00;font-weight:600;">' . esc_html__( '✖ Failed', 'pixel-for-openai-ads' ) . '</span>';
			case 'pending':
				return '<span style="color:#666;">' . esc_html__( '⏳ Pending', 'pixel-for-openai-ads' ) . '</span>';
			case 'in-progress':
				return '<span style="color:#666;">' . esc_html__( '↻ In progress', 'pixel-for-openai-ads' ) . '</span>';
			case 'canceled':
				return '<span style="color:#666;">' . esc_html__( '— Canceled', 'pixel-for-openai-ads' ) . '</span>';
			default:
				return '<span style="color:#666;">' . esc_html( '' !== $status ? $status : __( 'unknown', 'pixel-for-openai-ads' ) ) . '</span>';
		}
	}

	/**
	 * Format an Action Scheduler action's date for display.
	 */
	private static function action_when_for_display( $action ): string {
		if ( ! method_exists( $action, 'get_schedule' ) ) {
			return '—';
		}
		$schedule = $action->get_schedule();
		if ( ! $schedule || ! method_exists( $schedule, 'get_date' ) ) {
			return '—';
		}
		$date = $schedule->get_date();
		if ( ! $date ) {
			return '—';
		}
		// Action Scheduler returns DateTime objects.
		return $date->format( 'Y-m-d H:i:s' );
	}

	public function handle_save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'pixel-for-openai-ads' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );

		$current             = $this->get_all();
		$current['pixel_id'] = isset( $_POST['pixel_id'] )
			? sanitize_text_field( wp_unslash( $_POST['pixel_id'] ) )
			: '';

		// Only accept CAPI key from form if not overridden by constant.
		if ( ! defined( 'PIXEL_OPENAI_CAPI_KEY' ) && isset( $_POST['capi_key'] ) ) {
			$current['capi_key'] = sanitize_text_field( wp_unslash( $_POST['capi_key'] ) );
		}

		update_option( self::OPTION_NAME, $current, false );

		$redirect = add_query_arg(
			array(
				'page'    => self::PAGE_SLUG,
				'updated' => '1',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * AJAX endpoint: POST to OpenAI CAPI with validate_only=true and return
	 * a JSON success/failure result for the Test Connection button.
	 */
	public function handle_test_connection_ajax(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'pixel-for-openai-ads' ) ), 403 );
		}
		check_ajax_referer( self::NONCE_TEST_ACTION );

		$pixel_id = $this->get_pixel_id();
		$capi_key = $this->get_capi_key();
		if ( '' === $pixel_id ) {
			wp_send_json_error( array( 'message' => __( 'Pixel ID is empty. Save it first.', 'pixel-for-openai-ads' ) ) );
		}
		if ( '' === $capi_key ) {
			wp_send_json_error( array( 'message' => __( 'CAPI key is empty. Save it first.', 'pixel-for-openai-ads' ) ) );
		}

		$url      = add_query_arg( array( 'pid' => rawurlencode( $pixel_id ) ), Event_Forwarder::CAPI_ENDPOINT );
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Bearer ' . $capi_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'validate_only' => true,
						'events'        => array(
							array(
								'id'            => Event_Forwarder::event_id( 'test_connection' ),
								'type'          => 'page_view',
								'timestamp_ms'  => (int) ( microtime( true ) * 1000 ),
								'source_url'    => esc_url_raw( admin_url() ),
								'action_source' => 'web',
								'data'          => array( 'type' => 'contents' ),
							),
						),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: error message from wp_remote_post */
						__( 'Network error: %s', 'pixel-for-openai-ads' ),
						$response->get_error_message()
					),
				)
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( $status >= 200 && $status < 300 ) {
			wp_send_json_success( array( 'status' => $status ) );
		}

		$body = (string) wp_remote_retrieve_body( $response );
		wp_send_json_error(
			array(
				'message' => sprintf(
					/* translators: 1: HTTP status code, 2: response body excerpt */
					__( 'OpenAI returned HTTP %1$d: %2$s', 'pixel-for-openai-ads' ),
					$status,
					substr( $body, 0, 200 )
				),
			)
		);
	}

	/**
	 * Get all settings with defaults filled in for missing keys.
	 */
	public function get_all(): array {
		$defaults = array(
			'version'       => 1,
			'pixel_id'      => '',
			'capi_key'      => '',
			'delivery_mode' => 'direct',
			'installed_at'  => 0,
		);
		$stored   = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( $defaults, $stored );
	}

	public function get_pixel_id(): string {
		$all = $this->get_all();
		return (string) $all['pixel_id'];
	}

	/**
	 * Resolve CAPI key with the constant override taking precedence over wp_options.
	 *
	 * If `PIXEL_OPENAI_CAPI_KEY` is defined in wp-config.php, return its value
	 * unconditionally. Otherwise fall back to the wp_options-stored value.
	 */
	public function get_capi_key(): string {
		if ( defined( 'PIXEL_OPENAI_CAPI_KEY' ) ) {
			return (string) PIXEL_OPENAI_CAPI_KEY;
		}
		$all = $this->get_all();
		return (string) $all['capi_key'];
	}

	public function get_delivery_mode(): string {
		$all = $this->get_all();
		return (string) $all['delivery_mode'];
	}
}
