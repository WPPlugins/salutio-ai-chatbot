<?php
/**
 * Addresses of the Chatyx service.
 *
 * Every external address the plugin knows lives here, as a constant. None of
 * them can be changed from the settings screen: the plugin only ever loads the
 * official Chatyx widget, over HTTPS.
 *
 * @package Chatyx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chatyx service endpoints and public links.
 */
final class Chatyx_Service {

	/**
	 * Official widget script, served by Chatyx (also used by the HTML embed code).
	 */
	const WIDGET_URL = 'https://chatbot.chatyx.fr/chat-widget.js';

	/**
	 * Public, read-only endpoint the widget calls to read a chatbot's appearance.
	 * The plugin calls it from the admin screen to verify a chatbot ID.
	 */
	const CONFIG_ENDPOINT = 'https://lpqcvefosqhrceocfxxk.supabase.co/functions/v1/chatbot-widget-config';

	/**
	 * Chatyx web application.
	 */
	const APP_URL = 'https://app.chatyx.fr';

	/**
	 * Chatyx public website.
	 */
	const SITE_URL = 'https://chatyx.fr';

	/**
	 * Whether the admin language is French, to pick the matching public page.
	 *
	 * @return bool
	 */
	private static function is_french() {
		return 0 === strpos( determine_locale(), 'fr' );
	}

	/**
	 * Adds campaign parameters to a link, so Chatyx can count sign-ups that
	 * come from the plugin. Nothing about the site or its visitors is sent.
	 *
	 * @param string $url     Link.
	 * @param string $content Which link of the plugin was clicked.
	 * @return string
	 */
	private static function with_campaign( $url, $content ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wordpress',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'chatyx-wordpress',
				'utm_content'  => rawurlencode( $content ),
			),
			$url
		);
	}

	/**
	 * Free sign-up page.
	 *
	 * @return string
	 */
	public static function register_url() {
		return self::with_campaign( self::APP_URL . '/register', 'signup' );
	}

	/**
	 * Login page.
	 *
	 * @return string
	 */
	public static function login_url() {
		return self::with_campaign( self::APP_URL . '/login', 'login' );
	}

	/**
	 * List of the user's chatbots in Chatyx.
	 *
	 * @return string
	 */
	public static function chatbots_url() {
		return self::with_campaign( self::APP_URL . '/chatbots', 'chatbots' );
	}

	/**
	 * Installation tab of a given chatbot (where its embed code and allowed
	 * origins are managed).
	 *
	 * @param string $bot_id Validated chatbot ID.
	 * @return string
	 */
	public static function chatbot_integration_url( $bot_id ) {
		return self::with_campaign(
			self::APP_URL . '/chatbots/' . rawurlencode( $bot_id ) . '/personnaliser?tab=integration',
			'integration'
		);
	}

	/**
	 * WordPress installation guide on chatyx.fr.
	 *
	 * @return string
	 */
	public static function docs_url() {
		$path = self::is_french() ? '/guides/installer-chatbot-wordpress' : '/en/guides/installer-chatbot-wordpress';
		return self::with_campaign( self::SITE_URL . $path, 'docs' );
	}

	/**
	 * Pricing page (free and paid plans).
	 *
	 * @return string
	 */
	public static function pricing_url() {
		$path = self::is_french() ? '/tarifs' : '/en/tarifs';
		return self::with_campaign( self::SITE_URL . $path, 'pricing' );
	}

	/**
	 * Terms of use (published in French).
	 *
	 * @return string
	 */
	public static function terms_url() {
		return self::SITE_URL . '/conditions-dutilisation';
	}

	/**
	 * Privacy policy (published in French).
	 *
	 * @return string
	 */
	public static function privacy_url() {
		return self::SITE_URL . '/politique-de-confidentialite';
	}
}
