<?php
/**
 * License Manager — validates Pro license keys.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * License Manager — validates Pro license keys.
 */
class License_Manager {

	/**
	 * Option key for license data.
	 */
	const OPTION_KEY = 'eyedia_ai_ready_license';

	/**
	 * API endpoint for license validation.
	 */
	const API_URL = 'https://eyedia.de/wp-json/eyedia-license/v1/validate';

	/**
	 * Re-check interval in seconds (24 hours).
	 */
	const CHECK_INTERVAL = 86400;

	/**
	 * Grace period when API is unreachable (72 hours).
	 */
	const GRACE_PERIOD = 259200;

	/**
	 * Constructor — registers periodic license check.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'periodic_check' ) );
	}

	/**
	 * Check if Pro license is valid.
	 *
	 * @return bool
	 */
	public static function is_pro() {
		$data = get_option( self::OPTION_KEY, array() );
		if ( empty( $data ) || empty( $data['status'] ) ) {
			return false;
		}

		if ( 'valid' === $data['status'] ) {
			return true;
		}

		// Grace period: if status is 'error' (API unreachable), allow Pro
		// for up to 72 hours after last successful check.
		if ( 'error' === $data['status'] && ! empty( $data['last_checked'] ) ) {
			$last = is_numeric( $data['last_checked'] ) ? (int) $data['last_checked'] : strtotime( $data['last_checked'] );
			return $last && ( time() - $last ) < self::GRACE_PERIOD;
		}

		return false;
	}

	/**
	 * Get current license data.
	 *
	 * @return array
	 */
	public static function get_license_data() {
		$defaults = array(
			'license_key'  => '',
			'status'       => '',
			'plan'         => '',
			'expires'      => '',
			'last_checked' => 0,
		);
		return wp_parse_args( get_option( self::OPTION_KEY, array() ), $defaults );
	}

	/**
	 * Get the active plan name.
	 *
	 * @return string
	 */
	public static function get_plan() {
		$data = self::get_license_data();
		return ! empty( $data['plan'] ) ? $data['plan'] : '';
	}

	/**
	 * Activate a license key.
	 *
	 * @param string $license_key The license key to activate.
	 * @return array Result with 'success' and 'message' keys.
	 */
	public function activate_license( $license_key ) {
		$license_key = sanitize_text_field( trim( $license_key ) );

		if ( empty( $license_key ) ) {
			return array(
				'success' => false,
				'message' => __( 'Please enter a license key.', 'eyedia-ai-ready' ),
			);
		}

		$result = $this->remote_validate( $license_key );

		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'message' => $result->get_error_message(),
			);
		}

		if ( $result['valid'] ) {
			update_option(
				self::OPTION_KEY,
				array(
					'license_key'  => $license_key,
					'status'       => 'valid',
					'plan'         => isset( $result['plan'] ) ? sanitize_text_field( $result['plan'] ) : 'pro',
					'expires'      => isset( $result['expires'] ) ? sanitize_text_field( $result['expires'] ) : '',
					'last_checked' => time(),
				)
			);

			return array(
				'success' => true,
				'message' => __( 'License activated successfully!', 'eyedia-ai-ready' ),
			);
		}

		update_option(
			self::OPTION_KEY,
			array(
				'license_key'  => $license_key,
				'status'       => 'invalid',
				'plan'         => '',
				'expires'      => '',
				'last_checked' => time(),
			)
		);

		return array(
			'success' => false,
			'message' => isset( $result['message'] ) ? $result['message'] : __( 'Invalid license key.', 'eyedia-ai-ready' ),
		);
	}

	/**
	 * Deactivate the current license.
	 *
	 * @return array
	 */
	public function deactivate_license() {
		delete_option( self::OPTION_KEY );

		return array(
			'success' => true,
			'message' => __( 'License deactivated.', 'eyedia-ai-ready' ),
		);
	}

	/**
	 * Periodic re-validation (runs on admin_init, throttled).
	 */
	public function periodic_check() {
		$data = get_option( self::OPTION_KEY, array() );

		if ( empty( $data['license_key'] ) || empty( $data['status'] ) ) {
			return;
		}

		// Only check once per interval.
		if ( ! empty( $data['last_checked'] ) && ( time() - $data['last_checked'] ) < self::CHECK_INTERVAL ) {
			return;
		}

		$result = $this->remote_validate( $data['license_key'] );

		if ( is_wp_error( $result ) ) {
			// API unreachable — set error status but keep the key.
			$data['status']       = 'error';
			$data['last_checked'] = ! empty( $data['last_checked'] ) ? $data['last_checked'] : time();
			update_option( self::OPTION_KEY, $data );
			return;
		}

		$data['status']       = $result['valid'] ? 'valid' : 'expired';
		$data['plan']         = isset( $result['plan'] ) ? sanitize_text_field( $result['plan'] ) : $data['plan'];
		$data['expires']      = isset( $result['expires'] ) ? sanitize_text_field( $result['expires'] ) : $data['expires'];
		$data['last_checked'] = time();

		update_option( self::OPTION_KEY, $data );
	}

	/**
	 * Call the remote license API.
	 *
	 * @param string $license_key License key to validate.
	 * @return array|\WP_Error
	 */
	private function remote_validate( $license_key ) {
		$response = wp_remote_post(
			self::API_URL,
			array(
				'timeout' => 15,
				'body'    => array(
					'license_key' => $license_key,
					'site_url'    => home_url(),
					'plugin'      => 'eyedia-ai-ready',
					'version'     => EYEDIA_AI_READY_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 200 !== $code || null === $data ) {
			return new \WP_Error(
				'api_error',
				__( 'Could not validate license. Please try again later.', 'eyedia-ai-ready' )
			);
		}

		return $data;
	}
}
