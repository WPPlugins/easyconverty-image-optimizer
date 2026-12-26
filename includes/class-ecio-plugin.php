<?php
/**
 * Main plugin orchestrator class.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ECIO_Plugin
 *
 * Coordinates settings, media library hooks, REST endpoints, and admin UI.
 */
final class ECIO_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var ECIO_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings manager.
	 *
	 * @var ECIO_Settings
	 */
	public $settings;

	/**
	 * Media library integration.
	 *
	 * @var ECIO_Media
	 */
	public $media;

	/**
	 * REST API controller.
	 *
	 * @var ECIO_REST
	 */
	public $rest;

	/**
	 * Admin UI controller.
	 *
	 * @var ECIO_Admin|null
	 */
	public $admin = null;

	/**
	 * Return singleton instance.
	 *
	 * @since 1.0.0
	 * @return ECIO_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->settings = new ECIO_Settings();
		$this->media    = new ECIO_Media();
		$this->rest     = new ECIO_REST( $this->settings );

		if ( is_admin() ) {
			$this->admin = new ECIO_Admin( $this->settings );
		}
	}

	/**
	 * Run on plugin activation.
	 *
	 * @since 1.0.0
	 * @param bool $network_wide Whether activated network-wide on multisite.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				add_option( ECIO_OPTION_KEY, ECIO_Settings::get_defaults() );
				restore_current_blog();
			}
		} else {
			add_option( ECIO_OPTION_KEY, ECIO_Settings::get_defaults() );
		}
	}

	/**
	 * Run on plugin deactivation.
	 *
	 * Keeps user settings intact until uninstall.php runs.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function deactivate() {
		// Intentionally preserves settings on deactivation; cleanup occurs in uninstall.php.
	}
}
