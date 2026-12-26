<?php
/**
 * Authenticated REST API endpoints for browser-side bulk optimization.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ECIO_REST
 *
 * Handles listing eligible Media Library attachments and saving locally-optimized
 * images strictly through WordPress upload and attachment APIs.
 */
class ECIO_REST {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'ecio/v1';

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
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/attachments',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_attachments' ),
				'permission_callback' => array( $this, 'check_upload_permission' ),
				'args'                => array(
					'page'              => array(
						'type'              => 'integer',
						'default'           => 1,
						'sanitize_callback' => 'absint',
						'validate_callback' => array( $this, 'validate_positive_int' ),
					),
					'per_page'          => array(
						'type'              => 'integer',
						'default'           => 5,
						'sanitize_callback' => 'absint',
						'validate_callback' => array( $this, 'validate_per_page' ),
					),
					'include_optimized' => array(
						'type'              => 'boolean',
						'default'           => false,
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/optimize',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'save_optimized_attachment' ),
				'permission_callback' => array( $this, 'check_upload_permission' ),
				'args'                => array(
					'attachment_id'    => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'validate_callback' => array( $this, 'validate_positive_int' ),
					),
					'target_format'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => array( $this, 'validate_format' ),
					),
					'original_size'    => array(
						'required'          => false,
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
					'replace_original' => array(
						'required'          => false,
						'type'              => 'boolean',
						'default'           => false,
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);
	}

	/**
	 * Verify current user can upload files.
	 *
	 * WordPress REST API automatically verifies the X-WP-Nonce header for cookie-authenticated requests.
	 *
	 * @since 1.0.0
	 * @return bool|WP_Error
	 */
	public function check_upload_permission() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error(
				'ecio_forbidden',
				__( 'You do not have permission to optimize media files.', 'easyconverty-image-optimizer' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Validate positive integer.
	 *
	 * @since 1.0.0
	 * @param mixed $value Parameter value.
	 * @return bool
	 */
	public function validate_positive_int( $value ) {
		return is_numeric( $value ) && (int) $value >= 1;
	}

	/**
	 * Validate per_page batch size (1 to 20).
	 *
	 * @since 1.0.0
	 * @param mixed $value Parameter value.
	 * @return bool
	 */
	public function validate_per_page( $value ) {
		return is_numeric( $value ) && (int) $value >= 1 && (int) $value <= 20;
	}

	/**
	 * Validate target image format.
	 *
	 * @since 1.0.0
	 * @param mixed $value Parameter value.
	 * @return bool
	 */
	public function validate_format( $value ) {
		return in_array( sanitize_key( (string) $value ), array( 'webp', 'avif', 'original', 'jpeg', 'jpg', 'png' ), true );
	}

	/**
	 * Return a small batch of JPG/PNG Media Library attachments for browser-side bulk optimization.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response
	 */
	public function get_attachments( WP_REST_Request $request ) {
		$page              = absint( $request->get_param( 'page' ) );
		$per_page          = absint( $request->get_param( 'per_page' ) );
		$include_optimized = (bool) $request->get_param( 'include_optimized' );

		$query_args = array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => array( 'image/jpeg', 'image/png' ),
			'posts_per_page'         => $per_page,
			'paged'                  => $page,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'update_post_term_cache' => false,
		);

		if ( ! $include_optimized ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small paginated admin batch query.
			$query_args['meta_query'] = array(
				array(
					'key'     => '_ecio_optimized',
					'compare' => 'NOT EXISTS',
				),
			);
		}

		$query = new WP_Query( $query_args );
		$items = array();

		foreach ( $query->posts as $attachment ) {
			if ( ! current_user_can( 'edit_post', $attachment->ID ) ) {
				continue;
			}

			$file_path = get_attached_file( $attachment->ID );
			$file_url  = wp_get_attachment_url( $attachment->ID );

			if ( empty( $file_url ) || empty( $file_path ) || ! file_exists( $file_path ) ) {
				continue;
			}

			$items[] = array(
				'id'        => (int) $attachment->ID,
				'title'     => get_the_title( $attachment->ID ),
				'filename'  => wp_basename( $file_path ),
				'url'       => esc_url_raw( $file_url ),
				'mime'      => get_post_mime_type( $attachment->ID ),
				'filesize'  => (int) filesize( $file_path ),
				'optimized' => (bool) get_post_meta( $attachment->ID, '_ecio_optimized', true ),
			);
		}

		return rest_ensure_response(
			array(
				'items'       => $items,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
				'page'        => $page,
			)
		);
	}

	/**
	 * Receive a locally-optimized image blob and save it using WordPress upload and attachment APIs.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_optimized_attachment( WP_REST_Request $request ) {
		$attachment_id    = absint( $request->get_param( 'attachment_id' ) );
		$target_format    = sanitize_key( (string) $request->get_param( 'target_format' ) );
		$original_size    = absint( $request->get_param( 'original_size' ) );
		$replace_original = (bool) $request->get_param( 'replace_original' );

		if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
			return new WP_Error(
				'ecio_cannot_edit',
				__( 'You do not have permission to edit this media item.', 'easyconverty-image-optimizer' ),
				array( 'status' => 403 )
			);
		}

		$source_post = get_post( $attachment_id );
		if ( ! $source_post || 'attachment' !== $source_post->post_type || ! wp_attachment_is_image( $attachment_id ) ) {
			return new WP_Error(
				'ecio_invalid_attachment',
				__( 'The specified attachment is not a valid image.', 'easyconverty-image-optimizer' ),
				array( 'status' => 404 )
			);
		}

		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) || empty( $files['file']['tmp_name'] ) ) {
			return new WP_Error(
				'ecio_missing_file',
				__( 'No optimized image file was received.', 'easyconverty-image-optimizer' ),
				array( 'status' => 400 )
			);
		}

		$uploaded_file = array(
			'name'     => isset( $files['file']['name'] ) ? sanitize_file_name( wp_unslash( $files['file']['name'] ) ) : 'optimized.webp',
			'type'     => isset( $files['file']['type'] ) ? sanitize_mime_type( wp_unslash( $files['file']['type'] ) ) : '',
			'tmp_name' => $files['file']['tmp_name'],
			'error'    => isset( $files['file']['error'] ) ? absint( $files['file']['error'] ) : 0,
			'size'     => isset( $files['file']['size'] ) ? absint( $files['file']['size'] ) : 0,
		);

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
		);

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$checked = wp_check_filetype_and_ext( $uploaded_file['tmp_name'], $uploaded_file['name'], $allowed_mimes );
		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
			return new WP_Error(
				'ecio_invalid_filetype',
				__( 'Uploaded file failed MIME type and extension verification.', 'easyconverty-image-optimizer' ),
				array( 'status' => 400 )
			);
		}

		$upload_result = wp_handle_upload(
			$uploaded_file,
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);

		if ( isset( $upload_result['error'] ) ) {
			return new WP_Error(
				'ecio_upload_failed',
				sanitize_text_field( $upload_result['error'] ),
				array( 'status' => 500 )
			);
		}

		$new_file_path  = $upload_result['file'];
		$new_file_url   = $upload_result['url'];
		$new_mime_type  = $upload_result['type'];
		$optimized_size = file_exists( $new_file_path ) ? (int) filesize( $new_file_path ) : 0;

		if ( 0 === $original_size ) {
			$old_path      = get_attached_file( $attachment_id );
			$original_size = ( $old_path && file_exists( $old_path ) ) ? (int) filesize( $old_path ) : $optimized_size;
		}

		if ( $replace_original ) {
			$old_file_path = get_attached_file( $attachment_id );

			update_attached_file( $attachment_id, $new_file_path );
			wp_update_post(
				array(
					'ID'             => $attachment_id,
					'post_mime_type' => $new_mime_type,
				)
			);

			$metadata = wp_generate_attachment_metadata( $attachment_id, $new_file_path );
			if ( ! is_wp_error( $metadata ) && is_array( $metadata ) ) {
				wp_update_attachment_metadata( $attachment_id, $metadata );
			}

			if ( $old_file_path && $old_file_path !== $new_file_path && file_exists( $old_file_path ) ) {
				wp_delete_file( $old_file_path );
			}

			$saved_attachment_id = $attachment_id;
		} else {
			$new_attachment = array(
				'guid'           => $new_file_url,
				'post_mime_type' => $new_mime_type,
				'post_title'     => sanitize_text_field( $source_post->post_title ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_parent'    => (int) $source_post->post_parent,
			);

			$saved_attachment_id = wp_insert_attachment( $new_attachment, $new_file_path, (int) $source_post->post_parent, true );

			if ( is_wp_error( $saved_attachment_id ) ) {
				wp_delete_file( $new_file_path );
				return $saved_attachment_id;
			}

			$metadata = wp_generate_attachment_metadata( $saved_attachment_id, $new_file_path );
			if ( ! is_wp_error( $metadata ) && is_array( $metadata ) ) {
				wp_update_attachment_metadata( $saved_attachment_id, $metadata );
			}

			$alt_text = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			if ( is_string( $alt_text ) && '' !== $alt_text ) {
				update_post_meta( $saved_attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
			}

			update_post_meta( $saved_attachment_id, '_ecio_source_id', $attachment_id );
			update_post_meta( $attachment_id, '_ecio_optimized', 1 );
		}

		update_post_meta( $saved_attachment_id, '_ecio_optimized', 1 );
		update_post_meta( $saved_attachment_id, '_ecio_original_size', $original_size );
		update_post_meta( $saved_attachment_id, '_ecio_optimized_size', $optimized_size );
		update_post_meta( $saved_attachment_id, '_ecio_format', $target_format );

		return rest_ensure_response(
			array(
				'success'        => true,
				'attachment_id'  => (int) $saved_attachment_id,
				'source_id'      => (int) $attachment_id,
				'replaced'       => $replace_original,
				'url'            => esc_url_raw( $new_file_url ),
				'mime'           => $new_mime_type,
				'original_size'  => $original_size,
				'optimized_size' => $optimized_size,
				'saved_bytes'    => max( 0, $original_size - $optimized_size ),
			)
		);
	}
}
