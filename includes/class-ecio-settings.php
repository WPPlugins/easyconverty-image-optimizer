<?php
/**
 * Plugin settings registration and sanitization.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ECIO_Settings
 *
 * Manages persisted options for EasyConverty Image Optimizer.
 */
class ECIO_Settings {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Return default plugin settings.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			'enable_upload_optimize' => 1,
			'target_format'          => 'webp',
			'quality'                => 82,
			'max_width'              => 1920,
			'strip_metadata'         => 1,
			'bulk_replace_original'  => 0,
		);
	}

	/**
	 * Return current settings merged with defaults.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public function get_all() {
		$saved = get_option( ECIO_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Register WordPress Settings API option.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'ecio_settings_group',
			ECIO_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitize settings payload before saving.
	 *
	 * @since 1.0.0
	 * @param mixed $input Raw option input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_defaults();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$allowed_formats = array( 'webp', 'avif', 'original' );
		$raw_format      = isset( $input['target_format'] ) ? sanitize_key( wp_unslash( $input['target_format'] ) ) : $defaults['target_format'];
		$target_format   = in_array( $raw_format, $allowed_formats, true ) ? $raw_format : $defaults['target_format'];

		$quality = isset( $input['quality'] ) ? absint( $input['quality'] ) : $defaults['quality'];
		if ( $quality < 10 ) {
			$quality = 10;
		} elseif ( $quality > 100 ) {
			$quality = 100;
		}

		$max_width = isset( $input['max_width'] ) ? absint( $input['max_width'] ) : $defaults['max_width'];
		if ( $max_width > 10000 ) {
			$max_width = 10000;
		}

		return array(
			'enable_upload_optimize' => ! empty( $input['enable_upload_optimize'] ) ? 1 : 0,
			'target_format'          => $target_format,
			'quality'                => $quality,
			'max_width'              => $max_width,
			'strip_metadata'         => ! empty( $input['strip_metadata'] ) ? 1 : 0,
			'bulk_replace_original'  => ! empty( $input['bulk_replace_original'] ) ? 1 : 0,
		);
	}
}
