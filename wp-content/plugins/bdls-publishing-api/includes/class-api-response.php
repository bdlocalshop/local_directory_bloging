<?php
/**
 * Consistent JSON response and error formatter for bdls/v1 endpoints.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

use BDLS\Core\Config;
use BDLS\Core\Errors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Formats all success and error responses to match PRD Section 9.13.
 */
final class API_Response {

	/**
	 * Build a standardized success WP_REST_Response.
	 *
	 * @param mixed  $data    Payload data.
	 * @param string $message Human-readable status message.
	 * @param int    $status  HTTP status code.
	 * @param array<string, string> $headers Optional response headers.
	 * @return \WP_REST_Response
	 */
	public static function success( $data, string $message = 'OK', int $status = 200, array $headers = array() ): \WP_REST_Response {
		$payload = array(
			'success' => true,
			'message' => $message,
			'data'    => $data,
		);

		$response = new \WP_REST_Response( $payload, $status );
		foreach ( $headers as $header => $value ) {
			$response->header( $header, $value );
		}

		return $response;
	}

	/**
	 * Build a standardized error WP_REST_Response from a WP_Error.
	 *
	 * @param \WP_Error $error           WordPress error instance.
	 * @param int       $fallback_status Fallback HTTP status when WP_Error data omits status.
	 * @return \WP_REST_Response
	 */
	public static function error( \WP_Error $error, int $fallback_status = 400 ): \WP_REST_Response {
		$data   = $error->get_error_data();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : $fallback_status;
		$body   = Errors::to_response_array( $error );

		$response = new \WP_REST_Response( $body, $status );

		if ( is_array( $data ) && isset( $data['details']['retry_after'] ) ) {
			$response->header( 'Retry-After', (string) (int) $data['details']['retry_after'] );
		}

		return $response;
	}

	/**
	 * Normalize any WordPress REST error responses within /bdls/v1/ into PRD error format.
	 *
	 * @param \WP_HTTP_Response $result  Response object.
	 * @param \WP_REST_Server   $server  REST server instance.
	 * @param \WP_REST_Request  $request Request object.
	 * @return \WP_HTTP_Response
	 */
	public static function normalize_rest_post_dispatch( $result, $server, $request ) {
		if ( ! $request instanceof \WP_REST_Request ) {
			return $result;
		}

		$route = (string) $request->get_route();
		if ( 0 !== strpos( $route, '/' . Config::REST_NAMESPACE ) ) {
			return $result;
		}

		if ( $result instanceof \WP_REST_Response ) {
			$raw_data = $result->get_data();
			if ( is_array( $raw_data ) && array_key_exists( 'success', $raw_data ) && false === $raw_data['success'] ) {
				return self::attach_rate_limit_headers( $result );
			}

			if ( $result->is_error() ) {
				$error = $result->as_error();
				if ( is_wp_error( $error ) ) {
					$fallback = $result->get_status() >= 400 ? $result->get_status() : 400;
					return self::attach_rate_limit_headers( self::error( $error, $fallback ) );
				}
			}

			return self::attach_rate_limit_headers( $result );
		}

		return $result;
	}

	/**
	 * Attach authenticated X-RateLimit-* headers uniformly when absent on bdls/v1 responses.
	 *
	 * @param \WP_REST_Response $response REST response.
	 * @return \WP_REST_Response
	 */
	private static function attach_rate_limit_headers( \WP_REST_Response $response ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_publishing_api' ) ) {
			return $response;
		}

		$existing = method_exists( $response, 'get_headers' ) ? $response->get_headers() : array();
		if ( isset( $existing['X-RateLimit-Limit'] ) ) {
			return $response;
		}

		foreach ( bdls_publishing_api()->auth()->get_rate_limit_headers() as $name => $value ) {
			$response->header( $name, $value );
		}

		return $response;
	}
}
