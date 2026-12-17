<?php
/**
 * Timezone-aware article scheduling service (Asia/Dhaka).
 *
 * @package BDLS_Core
 */

namespace BDLS\Core\Services;

use BDLS\Core\Config;
use BDLS\Core\Errors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates ISO 8601 timestamps and prepares WordPress native scheduling fields.
 */
final class Scheduling_Service {

	/**
	 * Return the active site DateTimeZone (preferring WordPress wp_timezone, defaulting to Asia/Dhaka).
	 *
	 * @return \DateTimeZone
	 */
	public function get_timezone(): \DateTimeZone {
		if ( function_exists( 'wp_timezone' ) ) {
			$tz = wp_timezone();
			if ( $tz instanceof \DateTimeZone ) {
				return $tz;
			}
		}

		return new \DateTimeZone( Config::TIMEZONE );
	}

	/**
	 * Strictly parse an ISO 8601 datetime string that includes an explicit timezone offset or Z.
	 *
	 * @param string $iso_datetime ISO 8601 string (e.g. 2027-01-15T10:30:00+06:00).
	 * @return \DateTimeImmutable|\WP_Error DateTimeImmutable normalized to the site timezone.
	 */
	public function parse_iso8601( string $iso_datetime ) {
		$trimmed = trim( $iso_datetime );
		if ( '' === $trimmed ) {
			return Errors::make( 'bdls_empty_schedule_date', 'Scheduled date/time cannot be empty.', 422 );
		}

		// Require explicit timezone offset (+HH:MM, -HH:MM, +HHMM, -HHMM, or Z) to avoid ambiguous timestamps.
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})$/', $trimmed ) ) {
			return Errors::make(
				'bdls_invalid_schedule_format',
				'scheduled_at must be a valid ISO 8601 timestamp with timezone offset (e.g. 2027-01-15T10:30:00+06:00).',
				422
			);
		}

		try {
			$parsed = new \DateTimeImmutable( $trimmed );
		} catch ( \Exception $e ) {
			return Errors::make( 'bdls_invalid_schedule_date', 'Invalid scheduled date/time value.', 422 );
		}

		$errors = \DateTimeImmutable::getLastErrors();
		if ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) {
			return Errors::make( 'bdls_invalid_schedule_date', 'Invalid calendar date or time in scheduled_at.', 422 );
		}

		return $parsed->setTimezone( $this->get_timezone() );
	}

	/**
	 * Ensure a parsed timestamp is strictly in the future.
	 *
	 * @param \DateTimeImmutable $dt Timestamp to validate.
	 * @return true|\WP_Error
	 */
	public function validate_future_date( \DateTimeImmutable $dt ) {
		$now_utc = new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
		if ( $dt->getTimestamp() <= $now_utc->getTimestamp() ) {
			return Errors::make(
				'bdls_schedule_not_in_future',
				'scheduled_at must be in the future.',
				422
			);
		}

		return true;
	}

	/**
	 * Prepare WordPress post_status, post_date, and post_date_gmt fields for insertion/update.
	 *
	 * @param string      $status       Target status ('draft', 'pending', 'publish', 'future').
	 * @param string|null $scheduled_at Optional ISO 8601 date string.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function prepare_status_and_dates( string $status, ?string $scheduled_at = null ) {
		$has_schedule = ( null !== $scheduled_at && '' !== trim( $scheduled_at ) );

		if ( 'future' === $status ) {
			if ( ! $has_schedule ) {
				return Errors::make(
					'bdls_missing_scheduled_at',
					'scheduled_at is required when status is "future".',
					422
				);
			}

			$parsed = $this->parse_iso8601( (string) $scheduled_at );
			if ( is_wp_error( $parsed ) ) {
				return $parsed;
			}

			$future_check = $this->validate_future_date( $parsed );
			if ( is_wp_error( $future_check ) ) {
				return $future_check;
			}

			$utc = $parsed->setTimezone( new \DateTimeZone( 'UTC' ) );

			return array(
				'post_status'   => 'future',
				'post_date'     => $parsed->format( 'Y-m-d H:i:s' ),
				'post_date_gmt' => $utc->format( 'Y-m-d H:i:s' ),
				'edit_date'     => true,
			);
		}

		if ( $has_schedule ) {
			return Errors::make(
				'bdls_schedule_status_mismatch',
				sprintf( 'scheduled_at can only be set when status is "future" (received "%s").', $status ),
				422
			);
		}

		return array(
			'post_status' => $status,
			'edit_date'   => false,
		);
	}

	/**
	 * Parse a local datetime string (e.g. `2027-01-15T10:30` from HTML datetime-local) in site timezone (`Asia/Dhaka`)
	 * and return an ISO 8601 string with explicit offset.
	 *
	 * @param string $local_datetime Local datetime string without offset.
	 * @return string|\WP_Error ISO 8601 string or error.
	 */
	public function local_to_iso8601( string $local_datetime ) {
		$trimmed = trim( $local_datetime );
		if ( '' === $trimmed ) {
			return Errors::make( 'bdls_empty_schedule_date', 'Scheduled date/time cannot be empty.', 422 );
		}

		$normalized = str_replace( ' ', 'T', $trimmed );
		$dt         = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $normalized, $this->get_timezone() );
		if ( ! $dt ) {
			$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i:s', $normalized, $this->get_timezone() );
		}

		if ( ! $dt ) {
			return Errors::make( 'bdls_invalid_schedule_date', 'Invalid local scheduled date/time format.', 422 );
		}

		return $dt->format( \DateTimeInterface::ATOM );
	}

	/**
	 * Clear any pending WordPress native `publish_future_post` cron event for a post.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return void
	 */
	public function clear_cron_event( int $post_id ): void {
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( 'publish_future_post', array( $post_id ) );
		}
	}

	/**
	 * Return the next scheduled `publish_future_post` Unix timestamp for a post, or null.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return int|null
	 */
	public function get_next_cron_timestamp( int $post_id ): ?int {
		if ( ! function_exists( 'wp_next_scheduled' ) ) {
			return null;
		}

		$ts = wp_next_scheduled( 'publish_future_post', array( $post_id ) );
		return false !== $ts ? (int) $ts : null;
	}

	/**
	 * Check whether WordPress `timezone_string` is explicitly configured to Asia/Dhaka.
	 *
	 * @return bool
	 */
	public function is_asia_dhaka_configured(): bool {
		if ( function_exists( 'get_option' ) ) {
			$tz_string = (string) get_option( 'timezone_string', '' );
			if ( '' !== $tz_string ) {
				return Config::TIMEZONE === $tz_string;
			}
		}

		return Config::TIMEZONE === $this->get_timezone()->getName();
	}

	/**
	 * Return WordPress scheduling and cron diagnostics.
	 *
	 * @return array<string, mixed>
	 */
	public function get_cron_status(): array {
		return array(
			'timezone'         => $this->get_timezone()->getName(),
			'is_asia_dhaka'    => $this->is_asia_dhaka_configured(),
			'disable_wp_cron'  => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
		);
	}
}
