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
 * for the CAPI key.
 */
class Settings {

	public const OPTION_NAME  = 'pixel_for_openai_ads_settings';
	public const NONCE_ACTION = 'pixel_for_openai_ads_save';
	public const NONCE_FIELD  = 'pixel_for_openai_ads_nonce';
	public const CAPABILITY   = 'manage_woocommerce';
	public const PAGE_SLUG    = 'pixel-for-openai-ads';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_pixel_for_openai_ads_save', array( $this, 'handle_save' ) );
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
					</tbody>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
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
