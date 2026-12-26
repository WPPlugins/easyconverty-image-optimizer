<?php
/**
 * Admin menu, conditional asset loading, and settings page controller.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ECIO_Admin
 *
 * Manages the EasyConverty Image Optimizer admin screens and script/style enqueues.
 */
class ECIO_Admin {

	/**
	 * Admin page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Settings instance.
	 *
	 * @var ECIO_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param ECIO_Settings $settings Plugin settings manager.
	 */
	public function __construct( ECIO_Settings $settings ) {
		$this->settings = $settings;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( ECIO_PLUGIN_FILE ),
			array( $this, 'add_action_links' )
		);
	}

	/**
	 * Register submenu under Media.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_menu() {
		$this->page_hook = (string) add_media_page(
			__( 'EasyConverty Image Optimizer', 'easyconverty-image-optimizer' ),
			__( 'Image Optimizer', 'easyconverty-image-optimizer' ),
			'manage_options',
			'easyconverty-image-optimizer',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Add Settings shortcut link on the Plugins list table.
	 *
	 * @since 1.0.0
	 * @param array<int, string> $links Existing action links.
	 * @return array<int, string>
	 */
	public function add_action_links( $links ) {
		$settings_url = admin_url( 'upload.php?page=easyconverty-image-optimizer' );
		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $settings_url ),
				esc_html__( 'Settings', 'easyconverty-image-optimizer' )
			)
		);
		return $links;
	}

	/**
	 * Enqueue styles and scripts strictly on screens that require them.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix Current admin screen hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		$settings = $this->settings->get_all();

		if ( $hook_suffix === $this->page_hook ) {
			wp_enqueue_style(
				'ecio-admin',
				ECIO_PLUGIN_URL . 'assets/css/ecio-admin.css',
				array(),
				ECIO_VERSION
			);

			wp_enqueue_script(
				'ecio-bulk',
				ECIO_PLUGIN_URL . 'assets/js/ecio-bulk.js',
				array(),
				ECIO_VERSION,
				true
			);

			wp_localize_script(
				'ecio-bulk',
				'ecioConfig',
				$this->get_js_config( $settings )
			);
			return;
		}

		$upload_screens = array( 'upload.php', 'media-new.php', 'post.php', 'post-new.php' );
		if (
			! empty( $settings['enable_upload_optimize'] )
			&& current_user_can( 'upload_files' )
			&& in_array( $hook_suffix, $upload_screens, true )
		) {
			wp_enqueue_script(
				'ecio-upload',
				ECIO_PLUGIN_URL . 'assets/js/ecio-upload.js',
				array( 'plupload-all' ),
				ECIO_VERSION,
				true
			);

			wp_localize_script(
				'ecio-upload',
				'ecioConfig',
				$this->get_js_config( $settings )
			);
		}
	}

	/**
	 * Build localized configuration payload for client-side scripts.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return array<string, mixed>
	 */
	private function get_js_config( $settings ) {
		return array(
			'restUrl'     => esc_url_raw( rest_url( ECIO_REST::REST_NAMESPACE ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'avifWasmUrl' => esc_url_raw( ECIO_PLUGIN_URL . 'assets/vendor/avif/avif_enc.wasm' ),
			'settings'    => array(
				'enableUploadOptimize' => ! empty( $settings['enable_upload_optimize'] ),
				'targetFormat'         => (string) $settings['target_format'],
				'quality'              => absint( $settings['quality'] ),
				'maxWidth'             => absint( $settings['max_width'] ),
				'stripMetadata'        => ! empty( $settings['strip_metadata'] ),
				'bulkReplaceOriginal'  => ! empty( $settings['bulk_replace_original'] ),
			),
			'i18n'        => array(
				'idle'          => __( 'Ready to optimize JPG and PNG images locally in your browser.', 'easyconverty-image-optimizer' ),
				'loadingQueue'  => __( 'Loading unoptimized images from Media Library...', 'easyconverty-image-optimizer' ),
				'noImagesFound' => __( 'No unoptimized JPG or PNG images found in your Media Library.', 'easyconverty-image-optimizer' ),
				'processing'    => __( 'Optimizing locally in browser...', 'easyconverty-image-optimizer' ),
				'paused'        => __( 'Bulk optimization paused.', 'easyconverty-image-optimizer' ),
				'completed'     => __( 'Bulk optimization complete.', 'easyconverty-image-optimizer' ),
				'errorPrefix'   => __( 'Error:', 'easyconverty-image-optimizer' ),
				'retry'         => __( 'Retry Batch', 'easyconverty-image-optimizer' ),
				'start'         => __( 'Start Bulk Optimization', 'easyconverty-image-optimizer' ),
				'pause'         => __( 'Pause', 'easyconverty-image-optimizer' ),
				'resume'        => __( 'Resume', 'easyconverty-image-optimizer' ),
				'saved'         => __( 'Saved', 'easyconverty-image-optimizer' ),
				'skippedLarger' => __( 'Kept original (converted file was larger)', 'easyconverty-image-optimizer' ),
				'avifLoading'   => __( 'Loading local AVIF WASM encoder...', 'easyconverty-image-optimizer' ),
			),
		);
	}

	/**
	 * Render the admin settings and bulk optimizer page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'easyconverty-image-optimizer' ) );
		}

		$allowed_tabs = array( 'settings', 'bulk', 'more-tools' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation parameter.
		$requested_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
		$active_tab    = in_array( $requested_tab, $allowed_tabs, true ) ? $requested_tab : 'settings';
		$settings      = $this->settings->get_all();

		require ECIO_PLUGIN_DIR . 'admin/views/settings-page.php';
	}
}
