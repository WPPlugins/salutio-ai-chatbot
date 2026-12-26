<?php
/**
 * Public side: floating widget and [chatyx] shortcode.
 *
 * @package Chatyx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the official Chatyx widget on public pages.
 *
 * The page receives one small local script (assets/js/chatyx-loader.js),
 * deferred. Once the page is parsed — and, if the site owner asked for it,
 * once the visitor has consented — it adds the official widget script
 * (Chatyx_Service::WIDGET_URL) and mounts it either as a floating bubble or
 * inside the [chatyx] container. The widget itself reads the chatbot's
 * appearance from Chatyx, so what is set in Chatyx is what visitors see.
 */
final class Chatyx_Frontend {

	const SCRIPT_HANDLE = 'chatyx-loader';
	const STYLE_HANDLE  = 'chatyx-embed';
	const SHORTCODE     = 'chatyx';

	/**
	 * Default height of an embedded chat.
	 */
	const DEFAULT_HEIGHT = '600px';

	/**
	 * Whether the floating bubble was requested for this page.
	 *
	 * @var bool
	 */
	private static $floating = false;

	/**
	 * Number of [chatyx] shortcodes rendered on this page.
	 *
	 * @var int
	 */
	private static $embeds = 0;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_floating' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_settings' ), 1 );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
		// WP Consent API: the plugin follows the visitor's consent only when
		// the site owner asked it to wait (Site Health lists the others).
		add_filter( 'wp_consent_api_registered_' . plugin_basename( CHATYX_PLUGIN_FILE ), array( __CLASS__, 'follows_consent_api' ) );
	}

	/**
	 * Answer to the WP Consent API "registered" filter.
	 *
	 * @return bool
	 */
	public static function follows_consent_api() {
		return Chatyx_Settings::CONSENT_WAIT === Chatyx_Settings::get()['consent_mode'];
	}

	/**
	 * Whether the current request is a public page where a chat makes sense.
	 *
	 * @return bool
	 */
	public static function is_public_page() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || wp_is_json_request() ) {
			return false;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_embed() || is_robots() ) {
			return false;
		}
		// Elementor renders its editor preview with the public templates.
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && is_object( \Elementor\Plugin::$instance->preview ) && method_exists( \Elementor\Plugin::$instance->preview, 'is_preview_mode' ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return false;
		}
		return true;
	}

	/**
	 * Whether a chatbot may be loaded in the given context.
	 *
	 * @param string $bot_id  Chatbot ID.
	 * @param string $context 'floating' or 'shortcode'.
	 * @return bool
	 */
	private static function can_load( $bot_id, $context ) {
		$settings = Chatyx_Settings::get();
		if ( ! $settings['enabled'] || ! Chatyx_Settings::is_valid_bot_id( $bot_id ) ) {
			return false;
		}
		if ( Chatyx_Connection::is_known_missing( $bot_id ) ) {
			return false;
		}
		/**
		 * Filters whether the Chatyx chat is loaded on the current page.
		 *
		 * @param bool   $load    Whether to load the chat. Default true.
		 * @param string $context 'floating' for the bubble, 'shortcode' for an embedded chat.
		 * @param string $bot_id  Chatbot ID.
		 */
		return (bool) apply_filters( 'chatyx_load_widget', true, $context, $bot_id );
	}

	/**
	 * Registers the loader and the embed stylesheet.
	 *
	 * @return void
	 */
	private static function register_assets() {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script(
				self::SCRIPT_HANDLE,
				CHATYX_PLUGIN_URL . 'assets/js/chatyx-loader.js',
				array(),
				CHATYX_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		if ( ! wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			wp_register_style( self::STYLE_HANDLE, CHATYX_PLUGIN_URL . 'assets/css/chatyx-embed.css', array(), CHATYX_VERSION );
		}
	}

	/**
	 * Floating mode: enqueue the loader on every public page.
	 *
	 * @return void
	 */
	public static function maybe_enqueue_floating() {
		$settings = Chatyx_Settings::get();
		if ( Chatyx_Settings::MODE_FLOATING !== $settings['display_mode'] || ! self::is_public_page() ) {
			return;
		}
		if ( ! self::can_load( $settings['bot_id'], 'floating' ) ) {
			return;
		}
		self::$floating = true;
		self::register_assets();
		wp_enqueue_script( self::SCRIPT_HANDLE );

		if ( Chatyx_Settings::CONSENT_NONE === $settings['consent_mode'] ) {
			add_filter( 'wp_resource_hints', array( __CLASS__, 'resource_hints' ), 10, 2 );
		}
	}

	/**
	 * Lets the browser open the connection to the widget host early.
	 *
	 * @param array<int, mixed> $urls          URLs to print for the relation type.
	 * @param string            $relation_type Relation type.
	 * @return array<int, mixed>
	 */
	public static function resource_hints( $urls, $relation_type ) {
		if ( 'preconnect' === $relation_type ) {
			$urls[] = 'https://chatbot.chatyx.fr';
		}
		return $urls;
	}

	/**
	 * Settings read by the loader, printed just before it in the footer.
	 *
	 * @return void
	 */
	public static function print_settings() {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'enqueued' ) ) {
			return;
		}
		$settings = Chatyx_Settings::get();
		$data     = array(
			'widgetUrl'       => Chatyx_Service::WIDGET_URL,
			'botId'           => $settings['bot_id'],
			'floating'        => self::$floating,
			'waitForConsent'  => Chatyx_Settings::CONSENT_WAIT === $settings['consent_mode'],
			'consentCategory' => $settings['consent_category'],
		);
		wp_add_inline_script( self::SCRIPT_HANDLE, 'window.chatyxWpSettings = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Allowed heights for an embedded chat: 200–1600 px, or 30–100 vh.
	 *
	 * @param string $height Requested height.
	 * @return string CSS length.
	 */
	public static function sanitize_height( $height ) {
		$height = strtolower( trim( (string) $height ) );
		if ( preg_match( '/^(\d{1,4})(px)?$/', $height, $match ) ) {
			return max( 200, min( 1600, (int) $match[1] ) ) . 'px';
		}
		if ( preg_match( '/^(\d{1,3})vh$/', $height, $match ) ) {
			return max( 30, min( 100, (int) $match[1] ) ) . 'vh';
		}
		return self::DEFAULT_HEIGHT;
	}

	/**
	 * Message shown in place of the chat to people who can edit the page, so a
	 * mistake does not go unnoticed. Visitors see nothing.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private static function editor_notice( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return '<p class="chatyx-editor-notice" style="padding:12px 16px;border-left:4px solid #7b40f1;background:#f6f1ff;color:#1e1e1e;font-size:14px;">'
			. esc_html( $message )
			. '</p>';
	}

	/**
	 * [chatyx] shortcode: the chat embedded in the page content.
	 *
	 * Attributes: bot_id (optional, another chatbot than the one in the
	 * settings), height (optional, e.g. 600px or 80vh).
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'bot_id' => '',
				'height' => self::DEFAULT_HEIGHT,
			),
			$atts,
			self::SHORTCODE
		);

		$settings = Chatyx_Settings::get();
		if ( ! $settings['enabled'] ) {
			return self::editor_notice( __( 'Chatyx: the chat is turned off in Chatyx settings, so it is not shown here.', 'salutio-ai-chatbot' ) );
		}

		$bot_id = $settings['bot_id'];
		if ( '' !== trim( $atts['bot_id'] ) ) {
			$bot_id = strtolower( trim( $atts['bot_id'] ) );
			if ( ! Chatyx_Settings::is_valid_bot_id( $bot_id ) ) {
				return self::editor_notice( __( 'Chatyx: the bot_id of this shortcode is not a valid chatbot ID.', 'salutio-ai-chatbot' ) );
			}
		}

		if ( ! self::is_public_page() ) {
			return '<div class="chatyx-embed-placeholder">' . esc_html__( 'Chatyx chat (shown on the published page)', 'salutio-ai-chatbot' ) . '</div>';
		}

		if ( ! self::can_load( $bot_id, 'shortcode' ) ) {
			return self::editor_notice( __( 'Chatyx: this chatbot cannot be shown. Check its ID in Chatyx settings.', 'salutio-ai-chatbot' ) );
		}

		++self::$embeds;
		if ( self::$embeds > 1 ) {
			return self::editor_notice( __( 'Chatyx: only one embedded chat can be shown per page. This one is skipped.', 'salutio-ai-chatbot' ) );
		}

		self::register_assets();
		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_style( self::STYLE_HANDLE );

		return sprintf(
			'<div class="chatyx-embed" data-chatyx-embed data-chatyx-bot-id="%1$s" style="height:%2$s"><p class="chatyx-embed__status" role="status" data-chatyx-unavailable="%3$s">%4$s</p></div>',
			esc_attr( $bot_id ),
			esc_attr( self::sanitize_height( $atts['height'] ) ),
			esc_attr__( 'The chat is temporarily unavailable. Please try again later.', 'salutio-ai-chatbot' ),
			esc_html__( 'Loading the chat…', 'salutio-ai-chatbot' )
		);
	}
}
