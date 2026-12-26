<?php
/**
 * Administration screen.
 *
 * @package Chatyx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "Chatyx" admin page and its handlers.
 */
final class Chatyx_Admin {

	/**
	 * Admin page slug.
	 */
	const PAGE = 'chatyx';

	/**
	 * Capability required to see and change the settings.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Action of the "Check again" button (admin-post.php).
	 */
	const CHECK_ACTION = 'chatyx_check_connection';

	/**
	 * Menu icon. Source: assets/images/menu-icon.svg (base64 so that WordPress
	 * can recolour it with the admin colour scheme).
	 */
	const MENU_ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCI+PHBhdGggZmlsbD0iYmxhY2siIGQ9Ik0xOC41NiAxMi43OEE5IDkgMCAxIDEgMTcuOTUgNS43N0wxNS4wMyA3LjMyQTUuNyA1LjcgMCAxIDAgMTUuNDIgMTEuNzZaIi8+PGNpcmNsZSBjeD0iNi45IiBjeT0iMTAiIHI9IjEuMyIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSIxMCIgY3k9IjEwIiByPSIxLjMiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iMTMuMSIgY3k9IjEwIiByPSIxLjMiIGZpbGw9ImJsYWNrIi8+PC9zdmc+';

	/**
	 * Hook suffix of the admin page.
	 *
	 * @var string
	 */
	private static $hook_suffix = '';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_' . self::CHECK_ACTION, array( __CLASS__, 'handle_check' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CHATYX_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Address of the settings page.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Adds the "Chatyx" menu.
	 *
	 * @return void
	 */
	public static function add_menu() {
		self::$hook_suffix = (string) add_menu_page(
			__( 'Chatyx', 'salutio-ai-chatbot' ),
			__( 'Chatyx', 'salutio-ai-chatbot' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render_page' ),
			self::MENU_ICON
		);
	}

	/**
	 * Loads the stylesheet and script of the settings page, and only there.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( '' === self::$hook_suffix || $hook_suffix !== self::$hook_suffix ) {
			return;
		}
		wp_enqueue_style( 'chatyx-admin', CHATYX_PLUGIN_URL . 'assets/css/admin.css', array(), CHATYX_VERSION );
		wp_enqueue_script(
			'chatyx-admin',
			CHATYX_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			CHATYX_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'chatyx-admin',
			'chatyxAdmin',
			array(
				'copied'     => __( 'Copied', 'salutio-ai-chatbot' ),
				'copyFailed' => __( 'Select the text and copy it manually.', 'salutio-ai-chatbot' ),
				/* translators: %s: chatbot ID. */
				'idFound'    => __( 'Chatbot ID found: %s', 'salutio-ai-chatbot' ),
				'idMissing'  => __( 'No chatbot ID found in this text yet.', 'salutio-ai-chatbot' ),
			)
		);
	}

	/**
	 * "Settings" link in the plugins list.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'salutio-ai-chatbot' ) )
		);
		return $links;
	}

	/**
	 * Reminder on the Plugins screen while the chat is not set up. It goes
	 * away by itself once the chat is turned on.
	 *
	 * @return void
	 */
	public static function setup_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$settings = Chatyx_Settings::get();
		if ( $settings['enabled'] ) {
			return;
		}
		printf(
			'<div class="notice notice-info is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Chatyx is installed. Add your chatbot ID to show the chat on your site.', 'salutio-ai-chatbot' ),
			esc_url( self::page_url() ),
			esc_html__( 'Set up Chatyx', 'salutio-ai-chatbot' )
		);
	}

	/**
	 * Suggested text for the site's privacy policy (Settings > Privacy).
	 *
	 * @return void
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = sprintf(
			'<p class="privacy-policy-tutorial">%1$s</p><p><strong class="privacy-policy-tutorial">%2$s</strong> %3$s</p><p>%4$s</p><p>%5$s</p>',
			esc_html__( 'This text describes the Chatyx chat. Adapt it to how you use the chat (for example, if you collect contact details with it) before adding it to your privacy policy.', 'salutio-ai-chatbot' ),
			esc_html__( 'Suggested text:', 'salutio-ai-chatbot' ),
			esc_html__( 'This website uses Chatyx to provide a chat assistant. When the chat is displayed, your browser loads it from Chatyx servers, which receive technical data such as your IP address and the address of the page. When you use the chat, your messages, and any details you choose to share in it (for example your name, email address or phone number), are sent to Chatyx to generate answers and to pass your request on to us.', 'salutio-ai-chatbot' ),
			esc_html__( 'The chat asks for your consent before keeping a conversation identifier and your conversation history in your browser.', 'salutio-ai-chatbot' ),
			sprintf(
				/* translators: %s: URL of the Chatyx privacy policy. */
				esc_html__( 'Chatyx privacy policy: %s', 'salutio-ai-chatbot' ),
				esc_url( Chatyx_Service::privacy_url() )
			)
		);
		wp_add_privacy_policy_content( 'Chatyx', wp_kses_post( $content ) );
	}

	/**
	 * "Check again" button.
	 *
	 * @return void
	 */
	public static function handle_check() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change Chatyx settings.', 'salutio-ai-chatbot' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::CHECK_ACTION );

		$settings = Chatyx_Settings::get();
		if ( '' !== $settings['bot_id'] ) {
			$result = Chatyx_Connection::check( $settings['bot_id'] );
			$view   = self::status_view( $settings, $result );
			add_settings_error( Chatyx_Settings::OPTION, 'chatyx_checked', $view['title'] . ' ' . $view['message'], $view['notice'] );
		}

		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( add_query_arg( 'settings-updated', 'true', self::page_url() ) );
		exit;
	}

	/**
	 * What to tell the user about the current state.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $status   Last check for the configured chatbot.
	 * @return array{state: string, title: string, message: string, notice: string}
	 */
	public static function status_view( $settings, $status ) {
		if ( '' === $settings['bot_id'] ) {
			return array(
				'state'   => 'neutral',
				'title'   => __( 'Not set up yet.', 'salutio-ai-chatbot' ),
				'message' => __( 'Add the ID of your Chatyx chatbot below, then turn the chat on.', 'salutio-ai-chatbot' ),
				'notice'  => 'info',
			);
		}

		switch ( $status['status'] ) {
			case Chatyx_Connection::STATUS_OK:
				if ( '' !== $status['name'] ) {
					/* translators: %s: chatbot name. */
					$found = sprintf( __( 'Chatyx found your chatbot “%s” and accepts this site’s domain.', 'salutio-ai-chatbot' ), $status['name'] );
				} else {
					$found = __( 'Chatyx found your chatbot and accepts this site’s domain.', 'salutio-ai-chatbot' );
				}
				$view = array(
					'state'   => 'ok',
					'title'   => $settings['enabled'] ? __( 'Connected.', 'salutio-ai-chatbot' ) : __( 'Ready, but turned off.', 'salutio-ai-chatbot' ),
					'message' => $found,
					'notice'  => 'success',
				);
				break;

			case Chatyx_Connection::STATUS_NOT_FOUND:
				$view = array(
					'state'   => 'error',
					'title'   => __( 'Chatbot not found.', 'salutio-ai-chatbot' ),
					'message' => __( 'Chatyx does not know this ID, so the chat is not shown on your site. Copy the ID again from the Installation tab of your chatbot.', 'salutio-ai-chatbot' ),
					'notice'  => 'error',
				);
				break;

			case Chatyx_Connection::STATUS_ORIGIN_REFUSED:
				$view = array(
					'state'   => 'error',
					'title'   => __( 'Domain not allowed.', 'salutio-ai-chatbot' ),
					'message' => sprintf(
						/* translators: %s: site origin, e.g. https://example.com */
						__( 'This chatbot only accepts some domains, and %s is not one of them: the chat would not answer here. In Chatyx, open the Installation tab of the chatbot, add this address to the Allowed domains, then check again.', 'salutio-ai-chatbot' ),
						$status['origin']
					),
					'notice'  => 'error',
				);
				break;

			case Chatyx_Connection::STATUS_RATE_LIMITED:
			case Chatyx_Connection::STATUS_UNREACHABLE:
				$view = array(
					'state'   => 'warning',
					'title'   => __( 'Could not reach Chatyx.', 'salutio-ai-chatbot' ),
					'message' => __( 'The chatbot could not be verified right now. If the chat is on, it is still loaded on your site. Try again in a few minutes.', 'salutio-ai-chatbot' ),
					'notice'  => 'warning',
				);
				break;

			default:
				$view = array(
					'state'   => 'warning',
					'title'   => __( 'Not verified yet.', 'salutio-ai-chatbot' ),
					'message' => __( 'The ID looks valid, but Chatyx has not confirmed it yet. Use “Check again”.', 'salutio-ai-chatbot' ),
					'notice'  => 'warning',
				);
		}

		if ( ! $settings['enabled'] && 'ok' !== $view['state'] ) {
			$view['message'] .= ' ' . __( 'The chat is turned off: nothing from Chatyx is loaded on your site.', 'salutio-ai-chatbot' );
		}

		return $view;
	}

	/**
	 * Whether the Chatyx HTML embed code is also inserted with WPCode (Insert
	 * Headers and Footers), as the earlier installation guide suggested.
	 *
	 * @return bool
	 */
	private static function snippet_also_in_wpcode() {
		foreach ( array( 'ihaf_insert_header', 'ihaf_insert_body', 'ihaf_insert_footer' ) as $option ) {
			$value = get_option( $option, '' );
			if ( is_string( $value ) && false !== strpos( $value, 'chatbot.chatyx.fr/chat-widget.js' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$settings = Chatyx_Settings::get();
		$status   = Chatyx_Connection::get_status( $settings['bot_id'] );
		$view     = self::status_view( $settings, $status );
		$option   = Chatyx_Settings::OPTION;
		$wait     = Chatyx_Settings::CONSENT_WAIT === $settings['consent_mode'];

		$category_labels = array(
			'functional'  => __( 'Functional', 'salutio-ai-chatbot' ),
			'preferences' => __( 'Preferences', 'salutio-ai-chatbot' ),
			'statistics'  => __( 'Statistics', 'salutio-ai-chatbot' ),
			'marketing'   => __( 'Marketing', 'salutio-ai-chatbot' ),
		);
		?>
		<div class="wrap chatyx-admin">
			<h1 class="chatyx-admin__title">
				<img src="<?php echo esc_url( CHATYX_PLUGIN_URL . 'assets/images/chatyx-logo.png' ); ?>" width="160" height="45" alt="<?php esc_attr_e( 'Chatyx', 'salutio-ai-chatbot' ); ?>">
			</h1>
			<p class="chatyx-admin__intro">
				<?php esc_html_e( 'Chatyx answers your visitors day and night with an AI chatbot trained on your website and documents, and collects the contact details of people who want to be called back. You create and manage the chatbot in Chatyx; this plugin shows it on your site.', 'salutio-ai-chatbot' ); ?>
			</p>
			<p class="chatyx-admin__links">
				<a class="button" href="<?php echo esc_url( Chatyx_Service::chatbots_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open my Chatyx dashboard', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
				<a class="button button-link" href="<?php echo esc_url( Chatyx_Service::docs_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
			</p>

			<?php
			settings_errors( 'general' );
			settings_errors( $option );
			?>

			<div class="chatyx-admin__layout">
				<div class="chatyx-admin__main">

					<section class="chatyx-card chatyx-status chatyx-status--<?php echo esc_attr( $view['state'] ); ?>" aria-labelledby="chatyx-status-title">
						<h2 id="chatyx-status-title"><?php esc_html_e( 'Status', 'salutio-ai-chatbot' ); ?></h2>
						<p class="chatyx-status__line">
							<span class="chatyx-status__dot" aria-hidden="true"></span>
							<strong><?php echo esc_html( $view['title'] ); ?></strong>
							<?php echo esc_html( $view['message'] ); ?>
						</p>
						<?php if ( '' !== $settings['bot_id'] ) : ?>
							<ul class="chatyx-status__details">
								<li>
									<?php esc_html_e( 'Chat on this site:', 'salutio-ai-chatbot' ); ?>
									<strong><?php echo $settings['enabled'] ? esc_html__( 'on', 'salutio-ai-chatbot' ) : esc_html__( 'off', 'salutio-ai-chatbot' ); ?></strong>
									<?php if ( $settings['enabled'] ) : ?>
										—
										<?php
										echo Chatyx_Settings::MODE_FLOATING === $settings['display_mode']
											? esc_html__( 'floating bubble on every page', 'salutio-ai-chatbot' )
											: esc_html__( 'only where the [chatyx] shortcode is placed', 'salutio-ai-chatbot' );
										?>
									<?php endif; ?>
								</li>
								<?php if ( $status['checked_at'] > 0 ) : ?>
									<li>
										<?php
										printf(
											/* translators: 1: date and time, 2: site origin. */
											esc_html__( 'Last check: %1$s, for %2$s', 'salutio-ai-chatbot' ),
											esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $status['checked_at'] ) ),
											'<code>' . esc_html( $status['origin'] ) . '</code>'
										);
										?>
									</li>
								<?php endif; ?>
							</ul>
							<div class="chatyx-status__actions">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::CHECK_ACTION ); ?>">
									<?php wp_nonce_field( self::CHECK_ACTION ); ?>
									<button type="submit" class="button"><?php esc_html_e( 'Check again', 'salutio-ai-chatbot' ); ?></button>
								</form>
								<a href="<?php echo esc_url( Chatyx_Service::chatbot_integration_url( $settings['bot_id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open this chatbot in Chatyx', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
								<?php if ( $settings['enabled'] && Chatyx_Settings::MODE_FLOATING === $settings['display_mode'] ) : ?>
									<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View my site', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<?php if ( self::snippet_also_in_wpcode() ) : ?>
							<p class="chatyx-status__warning">
								<?php esc_html_e( 'The Chatyx HTML code is also inserted with WPCode (Code Snippets > Header & Footer). Remove it there: the plugin now adds the chat, and the code would otherwise be loaded twice.', 'salutio-ai-chatbot' ); ?>
							</p>
						<?php endif; ?>
					</section>

					<section class="chatyx-card" aria-labelledby="chatyx-settings-title">
						<h2 id="chatyx-settings-title"><?php esc_html_e( 'Settings', 'salutio-ai-chatbot' ); ?></h2>
						<form method="post" action="options.php" class="chatyx-form" novalidate>
							<?php settings_fields( Chatyx_Settings::GROUP ); ?>

							<div class="chatyx-field">
								<label for="chatyx-bot-id" class="chatyx-field__label"><?php esc_html_e( 'Chatbot ID', 'salutio-ai-chatbot' ); ?></label>
								<input type="text" id="chatyx-bot-id" name="<?php echo esc_attr( $option ); ?>[bot_id]" value="<?php echo esc_attr( $settings['bot_id'] ); ?>" class="regular-text code chatyx-field__input" placeholder="1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed" autocomplete="off" spellcheck="false" aria-describedby="chatyx-bot-id-help chatyx-bot-id-feedback">
								<p id="chatyx-bot-id-help" class="description">
									<?php esc_html_e( 'In Chatyx, open your chatbot, go to the Installation tab and copy the embed code. Paste the whole code or just the ID: the plugin finds the ID. This ID is public (it appears in your pages), it is not a password.', 'salutio-ai-chatbot' ); ?>
								</p>
								<p id="chatyx-bot-id-feedback" class="chatyx-field__feedback" aria-live="polite"></p>
							</div>

							<div class="chatyx-field">
								<label class="chatyx-switch" for="chatyx-enabled">
									<input type="checkbox" id="chatyx-enabled" name="<?php echo esc_attr( $option ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?> aria-describedby="chatyx-enabled-help">
									<span class="chatyx-switch__track" aria-hidden="true"></span>
									<span class="chatyx-switch__label"><?php esc_html_e( 'Show the chat on my site', 'salutio-ai-chatbot' ); ?></span>
								</label>
								<p id="chatyx-enabled-help" class="description"><?php esc_html_e( 'When this is off, nothing from Chatyx is loaded on your site. Your settings are kept.', 'salutio-ai-chatbot' ); ?></p>
							</div>

							<fieldset class="chatyx-field">
								<legend class="chatyx-field__label"><?php esc_html_e( 'Where to show it', 'salutio-ai-chatbot' ); ?></legend>
								<label class="chatyx-choice">
									<input type="radio" name="<?php echo esc_attr( $option ); ?>[display_mode]" value="<?php echo esc_attr( Chatyx_Settings::MODE_FLOATING ); ?>" <?php checked( $settings['display_mode'], Chatyx_Settings::MODE_FLOATING ); ?>>
									<span>
										<strong><?php esc_html_e( 'Floating bubble on every page', 'salutio-ai-chatbot' ); ?></strong>
										<span class="description"><?php esc_html_e( 'A chat button in the corner of all public pages, with the colours and texts set in Chatyx.', 'salutio-ai-chatbot' ); ?></span>
									</span>
								</label>
								<label class="chatyx-choice">
									<input type="radio" name="<?php echo esc_attr( $option ); ?>[display_mode]" value="<?php echo esc_attr( Chatyx_Settings::MODE_SHORTCODE ); ?>" <?php checked( $settings['display_mode'], Chatyx_Settings::MODE_SHORTCODE ); ?>>
									<span>
										<strong><?php esc_html_e( 'Only where I place the [chatyx] shortcode', 'salutio-ai-chatbot' ); ?></strong>
										<span class="description"><?php esc_html_e( 'The chat appears inside a page, for example a contact, help or FAQ page.', 'salutio-ai-chatbot' ); ?></span>
									</span>
								</label>
							</fieldset>

							<details class="chatyx-field chatyx-advanced" <?php echo $wait ? 'open' : ''; ?>>
								<summary><?php esc_html_e( 'Cookie banner (optional)', 'salutio-ai-chatbot' ); ?></summary>
								<label class="chatyx-choice">
									<input type="checkbox" id="chatyx-consent" name="<?php echo esc_attr( $option ); ?>[consent_mode]" value="<?php echo esc_attr( Chatyx_Settings::CONSENT_WAIT ); ?>" <?php checked( $wait ); ?>>
									<span>
										<strong><?php esc_html_e( 'Wait for the visitor’s consent before loading the chat', 'salutio-ai-chatbot' ); ?></strong>
										<span class="description"><?php esc_html_e( 'Nothing is requested from Chatyx until the visitor accepts the category below in a cookie banner that supports the WP Consent API. Without such a banner, the chat stays hidden. Developers can also call window.chatyxWp.load().', 'salutio-ai-chatbot' ); ?></span>
									</span>
								</label>
								<p class="chatyx-indent">
									<label for="chatyx-consent-category"><?php esc_html_e( 'Consent category', 'salutio-ai-chatbot' ); ?></label>
									<select id="chatyx-consent-category" name="<?php echo esc_attr( $option ); ?>[consent_category]">
										<?php foreach ( $category_labels as $category => $label ) : ?>
											<option value="<?php echo esc_attr( $category ); ?>" <?php selected( $settings['consent_category'], $category ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<?php if ( $wait && ! function_exists( 'wp_has_consent' ) ) : ?>
									<p class="chatyx-status__warning"><?php esc_html_e( 'The WP Consent API plugin is not active: unless your site calls window.chatyxWp.load(), the chat will not be shown.', 'salutio-ai-chatbot' ); ?></p>
								<?php endif; ?>
								<p class="description"><?php esc_html_e( 'In any case, the chat asks visitors for their consent before keeping a conversation in their browser.', 'salutio-ai-chatbot' ); ?></p>
							</details>

							<?php submit_button( __( 'Save settings', 'salutio-ai-chatbot' ) ); ?>
						</form>
					</section>

					<section class="chatyx-card" aria-labelledby="chatyx-shortcode-title">
						<h2 id="chatyx-shortcode-title"><?php esc_html_e( 'Put the chat inside a page', 'salutio-ai-chatbot' ); ?></h2>
						<p><?php esc_html_e( 'Add this shortcode to a page (in the block editor, use a Shortcode block). The chat must be turned on above.', 'salutio-ai-chatbot' ); ?></p>
						<p class="chatyx-copy">
							<code id="chatyx-shortcode">[chatyx]</code>
							<button type="button" class="button button-small" data-chatyx-copy="chatyx-shortcode"><?php esc_html_e( 'Copy', 'salutio-ai-chatbot' ); ?></button>
						</p>
						<ul class="chatyx-list">
							<li><?php echo wp_kses( __( '<code>[chatyx height="700px"]</code> sets the height (200 to 1600 px, or 30vh to 100vh). Default: 600px.', 'salutio-ai-chatbot' ), array( 'code' => array() ) ); ?></li>
							<li><?php echo wp_kses( __( '<code>[chatyx bot_id="…"]</code> shows another of your chatbots on that page.', 'salutio-ai-chatbot' ), array( 'code' => array() ) ); ?></li>
							<li><?php esc_html_e( 'One chat per page: on a page with the shortcode, the floating bubble is not shown.', 'salutio-ai-chatbot' ); ?></li>
						</ul>
					</section>
				</div>

				<aside class="chatyx-admin__side">
					<section class="chatyx-card" aria-labelledby="chatyx-start-title">
						<h2 id="chatyx-start-title"><?php esc_html_e( 'Get started in 1 minute', 'salutio-ai-chatbot' ); ?></h2>
						<ol class="chatyx-steps">
							<li>
								<?php esc_html_e( 'Create your free Chatyx account.', 'salutio-ai-chatbot' ); ?>
								<br><a class="button button-primary" href="<?php echo esc_url( Chatyx_Service::register_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create a free account', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
								<span class="chatyx-steps__alt"><?php esc_html_e( 'Already registered?', 'salutio-ai-chatbot' ); ?> <a href="<?php echo esc_url( Chatyx_Service::login_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Log in', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a></span>
							</li>
							<li><?php esc_html_e( 'Create your chatbot and give it your website or documents to learn from.', 'salutio-ai-chatbot' ); ?></li>
							<li><?php esc_html_e( 'In the Installation tab of the chatbot, copy the embed code.', 'salutio-ai-chatbot' ); ?></li>
							<li><?php esc_html_e( 'Paste it in “Chatbot ID”, turn the chat on and save.', 'salutio-ai-chatbot' ); ?></li>
							<li><?php esc_html_e( 'Open your site in a private window to see the chat. Conversations and contacts appear in your Chatyx dashboard.', 'salutio-ai-chatbot' ); ?></li>
						</ol>
					</section>

					<section class="chatyx-card" aria-labelledby="chatyx-plans-title">
						<h2 id="chatyx-plans-title"><?php esc_html_e( 'Free and paid plans', 'salutio-ai-chatbot' ); ?></h2>
						<p><?php esc_html_e( 'The plugin is free. Chatyx has a free plan to get started; your plan sets your usage allowance and the available options. Everything is managed in your Chatyx account.', 'salutio-ai-chatbot' ); ?></p>
						<p><a href="<?php echo esc_url( Chatyx_Service::pricing_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See the plans', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a></p>
					</section>

					<section class="chatyx-card" aria-labelledby="chatyx-privacy-title">
						<h2 id="chatyx-privacy-title"><?php esc_html_e( 'Data and privacy', 'salutio-ai-chatbot' ); ?></h2>
						<p><?php esc_html_e( 'When the chat is on, your visitors’ browsers load it from chatbot.chatyx.fr and send their messages to Chatyx. This screen contacts Chatyx only to check your chatbot ID, sending the ID and your site’s address.', 'salutio-ai-chatbot' ); ?></p>
						<p><?php esc_html_e( 'A suggested text for your privacy policy is available in Settings > Privacy.', 'salutio-ai-chatbot' ); ?></p>
						<p>
							<a href="<?php echo esc_url( Chatyx_Service::privacy_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chatyx privacy policy', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
							·
							<a href="<?php echo esc_url( Chatyx_Service::terms_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms of use', 'salutio-ai-chatbot' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'salutio-ai-chatbot' ); ?></span></a>
						</p>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}
}
