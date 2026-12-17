<?php
/**
 * REST controller for WordPress Media Library uploads and lookups.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI\Rest;

use BDLS\Core\Config;
use BDLS\Core\Errors;
use BDLS\PublishingAPI\API_Log_Repository;
use BDLS\PublishingAPI\API_Response;
use BDLS\PublishingAPI\Auth_Middleware;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles POST /media and GET /media/{id} under bdls/v1.
 */
final class Media_Controller {

	private Auth_Middleware $auth;
	private API_Log_Repository $logs;

	/**
	 * Constructor.
	 *
	 * @param Auth_Middleware    $auth Authentication middleware.
	 * @param API_Log_Repository $logs API activity log repository.
	 */
	public function __construct( Auth_Middleware $auth, API_Log_Repository $logs ) {
		$this->auth = $auth;
		$this->logs = $logs;
	}

	/**
	 * Register media REST routes under bdls/v1.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		if ( ! function_exists( 'register_rest_route' ) ) {
			return;
		}

		register_rest_route(
			Config::REST_NAMESPACE,
			'/media',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload_media' ),
					'permission_callback' => $this->auth->permission_callback( array( 'media:upload' ) ),
				),
			)
		);

		register_rest_route(
			Config::REST_NAMESPACE,
			'/media/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_media' ),
					'permission_callback' => $this->auth->permission_callback( array( 'media:read' ) ),
				),
			)
		);
	}

	/**
	 * Handle POST /bdls/v1/media multipart/form-data image uploads into WordPress Media Library.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function upload_media( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core media service is unavailable.', 500 ) );
		}

		$owner_id = $this->auth->get_current_owner_id();
		if ( $owner_id > 0 && function_exists( 'user_can' ) && ! user_can( $owner_id, 'upload_files' ) ) {
			$this->log_outcome( $request, 'forbidden', 403 );
			return API_Response::error(
				Errors::make(
					'bdls_upload_capability_denied',
					'The WordPress user associated with this API key does not have upload_files permission.',
					403
				)
			);
		}

		$files = method_exists( $request, 'get_file_params' ) ? $request->get_file_params() : array();
		if ( empty( $files ) && ! empty( $_FILES ) ) {
			$files = $_FILES;
		}

		$file = isset( $files['file'] ) && is_array( $files['file'] ) ? $files['file'] : null;
		if ( null === $file ) {
			$this->log_outcome( $request, 'validation_error', 400 );
			return API_Response::error(
				Errors::make(
					'bdls_missing_file',
					'Multipart upload must include a "file" field.',
					400,
					array( 'field' => 'file' )
				)
			);
		}

		$meta = array();
		foreach ( array( 'alt_text', 'title', 'caption' ) as $field ) {
			$value = $request->get_param( $field );
			if ( null !== $value ) {
				$meta[ $field ] = (string) $value;
			}
		}
		if ( $owner_id > 0 ) {
			$meta['author_id'] = $owner_id;
		}

		$uploaded = bdls_core()->media()->upload_from_files( $file, $meta );
		if ( is_wp_error( $uploaded ) ) {
			$err_data   = $uploaded->get_error_data();
			$status     = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 422;
			$log_status = $status >= 500 ? 'error' : 'validation_error';
			$this->log_outcome( $request, $log_status, $status );
			return API_Response::error( $uploaded );
		}

		$media_id = (int) ( $uploaded['media_id'] ?? 0 );
		$headers  = $this->auth->get_rate_limit_headers();
		if ( $media_id > 0 && function_exists( 'rest_url' ) ) {
			$headers['Location'] = rest_url( Config::REST_NAMESPACE . '/media/' . $media_id );
		}

		$this->log_outcome( $request, 'success', 201, $media_id > 0 ? $media_id : null );

		return API_Response::success( $uploaded, 'Media uploaded successfully.', 201, $headers );
	}

	/**
	 * Handle GET /bdls/v1/media/{id} metadata retrieval.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function get_media( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core media service is unavailable.', 500 ) );
		}

		$media_id = absint( $request->get_param( 'id' ) );
		if ( $media_id <= 0 ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( Errors::make( 'bdls_invalid_media_id', 'Media ID must be a positive integer.', 422 ) );
		}

		$media = bdls_core()->media()->get( $media_id );
		if ( is_wp_error( $media ) ) {
			$err_data   = $media->get_error_data();
			$status     = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 404;
			$log_status = 404 === $status ? 'not_found' : 'error';
			$this->log_outcome( $request, $log_status, $status, $media_id );
			return API_Response::error( $media );
		}

		$this->log_outcome( $request, 'success', 200, $media_id );

		return API_Response::success(
			$media,
			'Media retrieved successfully.',
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Record a media API outcome with authenticated key ID and client IP.
	 *
	 * @param \WP_REST_Request $request        REST request.
	 * @param string           $request_status Outcome slug.
	 * @param int              $response_code  HTTP status code.
	 * @param int|null         $post_id        Attachment post ID if any.
	 * @return void
	 */
	private function log_outcome( \WP_REST_Request $request, string $request_status, int $response_code, ?int $post_id = null ): void {
		$key    = $this->auth->get_current_key();
		$key_id = is_array( $key ) && isset( $key['id'] ) ? (int) $key['id'] : null;

		$this->logs->record_request(
			$request,
			$key_id,
			$request_status,
			$response_code,
			$this->auth->get_client_ip(),
			$post_id
		);
	}
}
