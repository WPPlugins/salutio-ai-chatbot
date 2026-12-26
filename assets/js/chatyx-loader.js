/**
 * Chatyx for WordPress — loader.
 *
 * Adds the official Chatyx widget to the page once it is parsed (and, when the
 * site asks for it, once the visitor has consented), then mounts it either
 * inside the [chatyx] container or as a floating bubble.
 *
 * Settings come from PHP in window.chatyxWpSettings:
 *   widgetUrl        official widget address (fixed in the plugin)
 *   botId            chatbot of the floating bubble
 *   floating         whether this page gets the floating bubble
 *   waitForConsent   wait for consent before loading anything from Chatyx
 *   consentCategory  WP Consent API category to wait for
 *
 * License: GPL-2.0-or-later.
 */
( function () {
	'use strict';

	var settings = window.chatyxWpSettings;
	if ( ! settings || typeof settings.widgetUrl !== 'string' || settings.widgetUrl.indexOf( 'https://' ) !== 0 ) {
		return;
	}

	var BOT_ID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/;
	var started = false;

	function embedContainer() {
		return document.querySelector( '[data-chatyx-embed]' );
	}

	function setUnavailable( container ) {
		if ( ! container ) {
			return;
		}
		var status = container.querySelector( '.chatyx-embed__status' );
		if ( status ) {
			status.textContent = status.getAttribute( 'data-chatyx-unavailable' ) || '';
		}
		container.classList.add( 'chatyx-embed--unavailable' );
	}

	// The widget script is already on the page (for example the HTML embed
	// code pasted in the theme or with a snippet plugin): loading it a second
	// time would only download and run it twice.
	function widgetAlreadyOnPage() {
		var scripts = document.getElementsByTagName( 'script' );
		for ( var i = 0; i < scripts.length; i++ ) {
			var src = scripts[ i ].getAttribute( 'src' ) || '';
			if ( src.split( '?' )[ 0 ] === settings.widgetUrl ) {
				return true;
			}
		}
		return false;
	}

	function mount( container ) {
		var api = window.ChatyxWidget;
		if ( ! api || typeof api.mount !== 'function' ) {
			setUnavailable( container );
			return;
		}
		if ( container ) {
			var botId = container.getAttribute( 'data-chatyx-bot-id' );
			if ( ! BOT_ID.test( botId || '' ) ) {
				return;
			}
			var status = container.querySelector( '.chatyx-embed__status' );
			if ( status ) {
				status.parentNode.removeChild( status );
			}
			container.classList.add( 'chatyx-embed--ready' );
			api.mount( { botId: botId, container: container, embedded: true } );
			return;
		}
		if ( settings.floating && BOT_ID.test( settings.botId || '' ) ) {
			api.mount( { botId: settings.botId } );
		}
	}

	function load() {
		if ( started ) {
			return;
		}
		started = true;

		// One chat per page: the embedded one wins over the bubble.
		var container = embedContainer();
		if ( ! container && ! settings.floating ) {
			return;
		}

		if ( widgetAlreadyOnPage() ) {
			if ( window.console && window.console.warn ) {
				window.console.warn( '[Chatyx] The widget is already added to this page by another snippet. Remove that snippet to let the Chatyx plugin manage the chat.' );
			}
			return;
		}

		var script = document.createElement( 'script' );
		script.src = settings.widgetUrl;
		script.async = true;
		script.id = 'chatyx-widget-js';
		// The plugin mounts the widget itself (bubble or embedded).
		script.setAttribute( 'data-auto-init', 'false' );
		script.onload = function () {
			mount( container );
		};
		script.onerror = function () {
			setUnavailable( container );
		};
		( document.head || document.body ).appendChild( script );
	}

	// Public hook for consent tools that do not use the WP Consent API:
	// window.chatyxWp.load() or document.dispatchEvent( new Event( 'chatyx:consent' ) ).
	window.chatyxWp = { load: load };

	function hasConsentApiConsent() {
		return typeof window.wp_has_consent === 'function' && window.wp_has_consent( settings.consentCategory || 'functional' );
	}

	function start() {
		if ( ! settings.waitForConsent ) {
			load();
			return;
		}
		// With waitfor_consent_hook, the consent type is not known yet: the
		// WP Consent API asks plugins to wait for wp_consent_type_defined.
		if ( ! window.waitfor_consent_hook && hasConsentApiConsent() ) {
			load();
			return;
		}
		document.addEventListener( 'chatyx:consent', load );
		document.addEventListener( 'wp_listen_for_consent_change', function ( event ) {
			var changed = event && event.detail;
			if ( changed && changed[ settings.consentCategory || 'functional' ] === 'allow' ) {
				load();
			}
		} );
		// Consent types set in JavaScript are only known after this event.
		document.addEventListener( 'wp_consent_type_defined', function () {
			if ( hasConsentApiConsent() ) {
				load();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
