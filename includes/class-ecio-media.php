<?php
/**
 * Media Library integration and MIME type support.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ECIO_Media
 *
 * Ensures WebP and AVIF MIME support and displays optimization savings in Media Library.
 */
class ECIO_Media {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'upload_mimes', array( $this, 'allow_modern_image_mimes' ) );
		add_filter( 'manage_media_columns', array( $this, 'add_media_column' ) );
		add_action( 'manage_media_custom_column', array( $this, 'render_media_column' ), 10, 2 );
	}

	/**
	 * Ensure WebP and AVIF MIME types are allowed for uploads.
	 *
	 * @since 1.0.0
	 * @param array<string, string> $mimes Allowed MIME types.
	 * @return array<string, string>
	 */
	public function allow_modern_image_mimes( $mimes ) {
		if ( ! isset( $mimes['webp'] ) ) {
			$mimes['webp'] = 'image/webp';
		}
		if ( ! isset( $mimes['avif'] ) ) {
			$mimes['avif'] = 'image/avif';
		}
		return $mimes;
	}

	/**
	 * Add an Optimization column to the Media Library list view.
	 *
	 * @since 1.0.0
	 * @param array<string, string> $columns Existing Media Library columns.
	 * @return array<string, string>
	 */
	public function add_media_column( $columns ) {
		$columns['ecio_optimization'] = esc_html__( 'EasyConverty', 'easyconverty-image-optimizer' );
		return $columns;
	}

	/**
	 * Render optimization summary for each attachment row.
	 *
	 * @since 1.0.0
	 * @param string $column_name Current column slug.
	 * @param int    $post_id     Attachment post ID.
	 * @return void
	 */
	public function render_media_column( $column_name, $post_id ) {
		if ( 'ecio_optimization' !== $column_name ) {
			return;
		}

		$is_optimized = get_post_meta( $post_id, '_ecio_optimized', true );
		if ( empty( $is_optimized ) ) {
			echo '<span class="ecio-badge ecio-badge-muted">' . esc_html__( 'Not optimized', 'easyconverty-image-optimizer' ) . '</span>';
			return;
		}

		$original_size  = absint( get_post_meta( $post_id, '_ecio_original_size', true ) );
		$optimized_size = absint( get_post_meta( $post_id, '_ecio_optimized_size', true ) );
		$format         = strtoupper( sanitize_key( (string) get_post_meta( $post_id, '_ecio_format', true ) ) );

		if ( $original_size > 0 && $optimized_size > 0 && $optimized_size < $original_size ) {
			$saved_bytes   = $original_size - $optimized_size;
			$saved_percent = round( ( $saved_bytes / $original_size ) * 100 );
			printf(
				'<span class="ecio-badge ecio-badge-success">%1$s (-%2$d%%, %3$s)</span>',
				esc_html( $format ? $format : __( 'Optimized', 'easyconverty-image-optimizer' ) ),
				absint( $saved_percent ),
				esc_html( size_format( $saved_bytes ) )
			);
			return;
		}

		printf(
			'<span class="ecio-badge ecio-badge-success">%s</span>',
			esc_html( $format ? $format : __( 'Optimized', 'easyconverty-image-optimizer' ) )
		);
	}
}
