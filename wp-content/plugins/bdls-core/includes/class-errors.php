<?php
/**
 * Standardized error handling utility for BDLocalShop.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizes internal and external errors into safe WP_Error and JSON structures.
 */
final class Errors {

	/**
	 * Create a structured WP_Error instance.
	 *
	 * @param string               $code    Machine-readable error code.
	 * @param string               $message Safe human-readable error message.
	 * @param int                  $status  HTTP status code.
	 * @param array<string, mixed> $details Optional validation or field details.
	 * @return \WP_Error
	 */
	public static function make( string $code, string $message, int $status = 400, array $details = array() ): \WP_Error {
		$data = array( 'status' => $status );
		if ( ! empty( $details ) ) {
			$data['details'] = $details;
		}

		return new \WP_Error( $code, $message, $data );
	}

	/**
	 * Log an unexpected Throwable internally and return a safe public WP_Error.
	 *
	 * @param \Throwable $throwable Caught exception or error.
	 * @param string     $channel   Logging channel name.
	 * @param string     $public_message Safe public fallback message.
	 * @return \WP_Error
	 */
	public static function from_throwable( \Throwable $throwable, string $channel = 'bdls-core', string $public_message = 'An unexpected internal error occurred.' ): \WP_Error {
		Logger::error(
			$throwable->getMessage(),
			array(
				'exception' => get_class( $throwable ),
				'file'      => basename( $throwable->getFile() ),
				'line'      => $throwable->getLine(),
			),
			$channel
		);

		return self::make( 'bdls_internal_error', $public_message, 500 );
	}

	/**
	 * Format a WP_Error into the standardized BDLocalShop API error payload.
	 *
	 * @param \WP_Error $error Error instance.
	 * @return array<string, mixed>
	 */
	public static function to_response_array( \WP_Error $error ): array {
		$data    = $error->get_error_data();
		$details = is_array( $data ) && isset( $data['details'] ) && is_array( $data['details'] ) ? $data['details'] : array();

		$payload = array(
			'success' => false,
			'code'    => $error->get_error_code(),
			'message' => $error->get_error_message(),
		);

		if ( ! empty( $details ) ) {
			$payload['details'] = $details;
		}

		return $payload;
	}
}
