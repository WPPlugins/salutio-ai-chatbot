<?php
/**
 * Verification of a chatbot ID against Chatyx.
 *
 * @package Chatyx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks Chatyx whether a chatbot exists and accepts this site's domain.
 *
 * The check calls the same public, read-only endpoint as the widget
 * (`chatbot-widget-config`), with the site's origin in the `Origin` header,
 * exactly as a visitor's browser would. It runs only from the admin screen:
 * when the ID is saved, or when the "Check again" button is used. It never
 * runs on public pages.
 */
final class Chatyx_Connection {

	/**
	 * Option holding the result of the last check (small, autoloaded: the
	 * public pages read it to skip a chatbot Chatyx does not know).
	 */
	const OPTION = 'chatyx_connection';

	const STATUS_OK             = 'ok';
	const STATUS_NOT_FOUND      = 'not_found';
	const STATUS_ORIGIN_REFUSED = 'origin_refused';
	const STATUS_RATE_LIMITED   = 'rate_limited';
	const STATUS_UNREACHABLE    = 'unreachable';
	const STATUS_UNCHECKED      = 'unchecked';

	/**
	 * Hooks: verify the chatbot whenever its ID is saved.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_option_' . Chatyx_Settings::OPTION, array( __CLASS__, 'on_option_added' ), 10, 2 );
		add_action( 'update_option_' . Chatyx_Settings::OPTION, array( __CLASS__, 'on_option_updated' ), 10, 2 );
	}

	/**
	 * First save of the settings.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Saved value.
	 * @return void
	 */
	public static function on_option_added( $option, $value ) {
		self::maybe_check( array(), $value );
	}

	/**
	 * Later saves of the settings.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $value     New value.
	 * @return void
	 */
	public static function on_option_updated( $old_value, $value ) {
		self::maybe_check( $old_value, $value );
	}

	/**
	 * Runs a check when the ID changed or has never been checked.
	 *
	 * @param mixed $old_value Previous settings.
	 * @param mixed $value     New settings.
	 * @return void
	 */
	private static function maybe_check( $old_value, $value ) {
		if ( ! is_array( $value ) || empty( $value['bot_id'] ) || ! Chatyx_Settings::is_valid_bot_id( $value['bot_id'] ) ) {
			return;
		}
		$old_id = is_array( $old_value ) && isset( $old_value['bot_id'] ) ? $old_value['bot_id'] : '';
		$status = self::get_status( $value['bot_id'] );
		if ( $old_id !== $value['bot_id'] || self::STATUS_UNCHECKED === $status['status'] ) {
			self::check( $value['bot_id'] );
		}
	}

	/**
	 * Origin of the site, as a browser sends it (scheme, host and port).
	 *
	 * @return string
	 */
	public static function site_origin() {
		$parts = wp_parse_url( home_url() );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}
		$origin = strtolower( $parts['scheme'] . '://' . $parts['host'] );
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . (int) $parts['port'];
		}
		return $origin;
	}

	/**
	 * Calls Chatyx and stores the verdict.
	 *
	 * @param string $bot_id Chatbot ID (validated).
	 * @return array<string, mixed> The stored result.
	 */
	public static function check( $bot_id ) {
		if ( ! Chatyx_Settings::is_valid_bot_id( $bot_id ) ) {
			return self::unchecked( $bot_id );
		}

		$origin  = self::site_origin();
		$headers = array( 'Accept' => 'application/json' );
		if ( '' !== $origin ) {
			$headers['Origin'] = $origin;
		}

		$response = wp_safe_remote_get(
			add_query_arg( 'botId', $bot_id, Chatyx_Service::CONFIG_ENDPOINT ),
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => $headers,
				'user-agent'  => 'Chatyx-WordPress/' . CHATYX_VERSION,
			)
		);

		$result = array(
			'bot_id'     => $bot_id,
			'status'     => self::STATUS_UNREACHABLE,
			'code'       => 0,
			'name'       => '',
			'origin'     => $origin,
			'checked_at' => time(),
		);

		if ( ! is_wp_error( $response ) ) {
			$code           = (int) wp_remote_retrieve_response_code( $response );
			$result['code'] = $code;

			if ( 200 === $code ) {
				$body = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_array( $body ) ) {
					$result['status'] = self::STATUS_OK;
					if ( isset( $body['chatbotName'] ) && is_string( $body['chatbotName'] ) ) {
						$result['name'] = mb_substr( sanitize_text_field( $body['chatbotName'] ), 0, 100 );
					}
				}
			} elseif ( 400 === $code || 404 === $code ) {
				$result['status'] = self::STATUS_NOT_FOUND;
			} elseif ( 403 === $code ) {
				$result['status'] = self::STATUS_ORIGIN_REFUSED;
			} elseif ( 429 === $code ) {
				$result['status'] = self::STATUS_RATE_LIMITED;
			}
		}

		update_option( self::OPTION, $result, true );

		return $result;
	}

	/**
	 * Result of the last check for a given chatbot ID.
	 *
	 * @param string $bot_id Chatbot ID.
	 * @return array<string, mixed>
	 */
	public static function get_status( $bot_id ) {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) || ! isset( $stored['bot_id'], $stored['status'] ) || $stored['bot_id'] !== $bot_id ) {
			return self::unchecked( $bot_id );
		}
		return array_merge( self::unchecked( $bot_id ), $stored );
	}

	/**
	 * Whether Chatyx has told us this chatbot does not exist. The widget is
	 * then not loaded at all: it would only show an empty, generic chat.
	 *
	 * Any other outcome (including Chatyx being unreachable during the check)
	 * leaves the widget on: it handles its own errors.
	 *
	 * @param string $bot_id Chatbot ID.
	 * @return bool
	 */
	public static function is_known_missing( $bot_id ) {
		$status = self::get_status( $bot_id );
		return self::STATUS_NOT_FOUND === $status['status'];
	}

	/**
	 * Empty result.
	 *
	 * @param string $bot_id Chatbot ID.
	 * @return array<string, mixed>
	 */
	private static function unchecked( $bot_id ) {
		return array(
			'bot_id'     => (string) $bot_id,
			'status'     => self::STATUS_UNCHECKED,
			'code'       => 0,
			'name'       => '',
			'origin'     => '',
			'checked_at' => 0,
		);
	}
}
