<?php
/**
 * Plugin settings: storage, defaults, validation.
 *
 * @package Chatyx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central access to the plugin settings.
 *
 * Everything is stored in a single option, `chatyx_settings`. Nothing else is
 * kept locally except the result of the last connection check
 * (`chatyx_connection`, see Chatyx_Connection).
 */
final class Chatyx_Settings {

	/**
	 * Option name, also used as the Settings API group.
	 */
	const OPTION = 'chatyx_settings';

	/**
	 * Settings API group.
	 */
	const GROUP = 'chatyx';

	/**
	 * Chatyx chatbot IDs are UUIDs (column `chatbots.id`). Stored lowercase.
	 */
	const BOT_ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

	/**
	 * Floating bubble on every public page.
	 */
	const MODE_FLOATING = 'floating';

	/**
	 * Only where the [chatyx] shortcode is placed.
	 */
	const MODE_SHORTCODE = 'shortcode';

	/**
	 * Load the chat as soon as the page is ready.
	 */
	const CONSENT_NONE = 'none';

	/**
	 * Wait for the visitor's consent (WP Consent API or a custom event).
	 */
	const CONSENT_WAIT = 'wait';

	/**
	 * Longest text accepted in the chatbot ID field (a pasted embed code fits).
	 */
	const MAX_INPUT_LENGTH = 5000;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Activation: create the option with its defaults so it is autoloaded and
	 * the first save goes through a plain update.
	 *
	 * @return void
	 */
	public static function activate() {
		add_option( self::OPTION, self::defaults() );
	}

	/**
	 * Registers the option with the Settings API.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Default values. The integration is off until the site owner turns it on.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'bot_id'           => '',
			'enabled'          => false,
			'display_mode'     => self::MODE_FLOATING,
			'consent_mode'     => self::CONSENT_NONE,
			'consent_category' => 'functional',
		);
	}

	/**
	 * Allowed display modes.
	 *
	 * @return string[]
	 */
	public static function display_modes() {
		return array( self::MODE_FLOATING, self::MODE_SHORTCODE );
	}

	/**
	 * Consent categories of the WP Consent API the chat can wait for.
	 *
	 * @return string[]
	 */
	public static function consent_categories() {
		return array( 'functional', 'preferences', 'statistics', 'marketing' );
	}

	/**
	 * Current settings, always complete and well typed.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$saved    = get_option( self::OPTION, array() );
		$saved    = is_array( $saved ) ? $saved : array();
		$settings = array_merge( self::defaults(), array_intersect_key( $saved, self::defaults() ) );

		$settings['bot_id']  = self::is_valid_bot_id( $settings['bot_id'] ) ? $settings['bot_id'] : '';
		$settings['enabled'] = (bool) $settings['enabled'] && '' !== $settings['bot_id'];

		if ( ! in_array( $settings['display_mode'], self::display_modes(), true ) ) {
			$settings['display_mode'] = self::MODE_FLOATING;
		}
		if ( ! in_array( $settings['consent_mode'], array( self::CONSENT_NONE, self::CONSENT_WAIT ), true ) ) {
			$settings['consent_mode'] = self::CONSENT_NONE;
		}
		if ( ! in_array( $settings['consent_category'], self::consent_categories(), true ) ) {
			$settings['consent_category'] = 'functional';
		}

		return $settings;
	}

	/**
	 * Whether a value is a well-formed chatbot ID (lowercase UUID).
	 *
	 * A well-formed ID is not proof that the chatbot exists: only the
	 * connection check (Chatyx_Connection) can tell.
	 *
	 * @param mixed $bot_id Value to test.
	 * @return bool
	 */
	public static function is_valid_bot_id( $bot_id ) {
		return is_string( $bot_id ) && 1 === preg_match( self::BOT_ID_PATTERN, $bot_id );
	}

	/**
	 * Finds the chatbot ID in what the user pasted: the ID itself, the HTML
	 * embed code copied from Chatyx, or the address of the chatbot in Chatyx.
	 *
	 * @param string $raw Pasted text.
	 * @return string Lowercase ID, or an empty string when none (or several
	 *                different ones) could be found.
	 */
	public static function extract_bot_id( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$raw = trim( substr( $raw, 0, self::MAX_INPUT_LENGTH ) );
		if ( '' === $raw ) {
			return '';
		}

		$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

		if ( 1 === preg_match( '/^' . $uuid . '$/', $raw ) ) {
			return strtolower( $raw );
		}

		// The embed code names the chatbot explicitly: trust that first.
		if ( preg_match( '/data-bot-id\s*=\s*["\']?(' . $uuid . ')/', $raw, $match ) ) {
			return strtolower( $match[1] );
		}

		// Otherwise, accept the text only if it holds exactly one ID.
		if ( preg_match_all( '/(?<![0-9a-fA-F])' . $uuid . '(?![0-9a-fA-F])/', $raw, $matches ) ) {
			$found = array_unique( array_map( 'strtolower', $matches[0] ) );
			if ( 1 === count( $found ) ) {
				return reset( $found );
			}
		}

		return '';
	}

	/**
	 * Settings API sanitize callback.
	 *
	 * @param mixed $input Submitted values (already unslashed by options.php).
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$current = self::get();
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$output = $current;

		// Chatbot ID.
		$raw = isset( $input['bot_id'] ) && is_string( $input['bot_id'] ) ? trim( $input['bot_id'] ) : '';
		if ( '' === $raw ) {
			$output['bot_id'] = '';
		} else {
			$bot_id = self::extract_bot_id( $raw );
			if ( '' === $bot_id ) {
				add_settings_error(
					self::OPTION,
					'chatyx_invalid_bot_id',
					__( 'This does not look like a Chatyx chatbot ID. Copy it from the Installation tab of your chatbot in Chatyx: it looks like 1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed. The previous value was kept.', 'salutio-ai-chatbot' ),
					'error'
				);
			} else {
				$output['bot_id'] = $bot_id;
			}
		}

		// On/off switch: it cannot be on without a chatbot.
		$output['enabled'] = ! empty( $input['enabled'] );
		if ( $output['enabled'] && '' === $output['bot_id'] ) {
			$output['enabled'] = false;
			add_settings_error(
				self::OPTION,
				'chatyx_enable_without_bot',
				__( 'Add your chatbot ID before turning the chat on.', 'salutio-ai-chatbot' ),
				'error'
			);
		}

		// Display mode.
		$mode                   = isset( $input['display_mode'] ) ? sanitize_key( $input['display_mode'] ) : '';
		$output['display_mode'] = in_array( $mode, self::display_modes(), true ) ? $mode : self::MODE_FLOATING;

		// Consent.
		$consent                = isset( $input['consent_mode'] ) ? sanitize_key( $input['consent_mode'] ) : '';
		$output['consent_mode'] = self::CONSENT_WAIT === $consent ? self::CONSENT_WAIT : self::CONSENT_NONE;

		$category                   = isset( $input['consent_category'] ) ? sanitize_key( $input['consent_category'] ) : '';
		$output['consent_category'] = in_array( $category, self::consent_categories(), true ) ? $category : 'functional';

		return $output;
	}
}
