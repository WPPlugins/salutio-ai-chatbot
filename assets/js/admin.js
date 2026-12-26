/**
 * Chatyx for WordPress — settings screen.
 *
 * Copy buttons, and a live hint showing which chatbot ID was found in the
 * pasted text (the server does the same extraction when saving).
 *
 * License: GPL-2.0-or-later.
 */
( function () {
	'use strict';

	var strings = window.chatyxAdmin || {};
	var UUID = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

	function extractBotId( raw ) {
		var text = String( raw || '' ).slice( 0, 5000 ).trim();
		if ( ! text ) {
			return '';
		}
		if ( new RegExp( '^' + UUID + '$' ).test( text ) ) {
			return text.toLowerCase();
		}
		var attribute = text.match( new RegExp( 'data-bot-id\\s*=\\s*["\']?(' + UUID + ')' ) );
		if ( attribute ) {
			return attribute[ 1 ].toLowerCase();
		}
		var all = text.match( new RegExp( UUID, 'g' ) ) || [];
		var unique = [];
		for ( var i = 0; i < all.length; i++ ) {
			var id = all[ i ].toLowerCase();
			if ( unique.indexOf( id ) === -1 ) {
				unique.push( id );
			}
		}
		return unique.length === 1 ? unique[ 0 ] : '';
	}

	function initIdField() {
		var input = document.getElementById( 'chatyx-bot-id' );
		var feedback = document.getElementById( 'chatyx-bot-id-feedback' );
		if ( ! input || ! feedback ) {
			return;
		}
		function update() {
			var value = input.value.trim();
			if ( ! value ) {
				feedback.textContent = '';
				feedback.className = 'chatyx-field__feedback';
				return;
			}
			var id = extractBotId( value );
			if ( id && id !== value ) {
				feedback.textContent = ( strings.idFound || '%s' ).replace( '%s', id );
				feedback.className = 'chatyx-field__feedback is-ok';
			} else if ( ! id ) {
				feedback.textContent = strings.idMissing || '';
				feedback.className = 'chatyx-field__feedback is-error';
			} else {
				feedback.textContent = '';
				feedback.className = 'chatyx-field__feedback';
			}
		}
		input.addEventListener( 'input', update );
		// A pasted embed code is replaced by the ID itself, once found.
		input.addEventListener( 'paste', function () {
			window.setTimeout( function () {
				var id = extractBotId( input.value );
				if ( id ) {
					input.value = id;
				}
				update();
			}, 0 );
		} );
	}

	function initCopyButtons() {
		var buttons = document.querySelectorAll( '[data-chatyx-copy]' );
		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				var source = document.getElementById( button.getAttribute( 'data-chatyx-copy' ) );
				if ( ! source ) {
					return;
				}
				var label = button.textContent;
				function done( message ) {
					button.textContent = message;
					window.setTimeout( function () {
						button.textContent = label;
					}, 2000 );
				}
				if ( navigator.clipboard && window.isSecureContext ) {
					navigator.clipboard.writeText( source.textContent ).then(
						function () {
							done( strings.copied || label );
						},
						function () {
							done( strings.copyFailed || label );
						}
					);
				} else {
					done( strings.copyFailed || label );
				}
			} );
		} );
	}

	function init() {
		initIdField();
		initCopyButtons();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
