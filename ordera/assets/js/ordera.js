( function () {
	'use strict';

	var Ordera = window.Ordera = window.Ordera || {};
	var config = Ordera.config || {};
	var i18n = config.i18n || {};
	var UTM_KEYS = [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content' ];
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

	var state = {
		channel: '',
		context: {},
		opener: null,
		nonce: null,
		noncePromise: null,
		turnstileId: null,
		busy: false,
		reloadOnClose: false
	};

	function getModal() {
		return document.getElementById( 'ordera-modal' );
	}

	function captureUtm() {
		var params = new URLSearchParams( window.location.search );
		var utm = {};

		UTM_KEYS.forEach( function ( key ) {
			if ( params.get( key ) ) {
				utm[ key ] = params.get( key );
			}
		} );

		if ( ! Object.keys( utm ).length ) {
			return;
		}

		try {
			window.localStorage.setItem( 'ordera_utm', JSON.stringify( utm ) );
		} catch ( e ) {}
	}

	function readUtm() {
		try {
			return JSON.parse( window.localStorage.getItem( 'ordera_utm' ) ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function collectContext( opener ) {
		var productId = opener.getAttribute( 'data-ordera-product' );
		var context = { source: opener.getAttribute( 'data-ordera-context' ) || '' };
		var cartForm;
		var quantity;
		var variation;

		if ( ! productId ) {
			return context;
		}

		context.productId = productId;
		context.quantity = 1;
		context.attributes = {};

		cartForm = opener.closest( 'form.cart' );

		if ( ! cartForm ) {
			return context;
		}

		quantity = cartForm.querySelector( '[name="quantity"]' );
		variation = cartForm.querySelector( '[name="variation_id"]' );

		if ( quantity && parseFloat( quantity.value ) > 0 ) {
			context.quantity = quantity.value;
		}

		if ( variation ) {
			if ( ! parseInt( variation.value, 10 ) ) {
				context.error = i18n.selectOptions;
				return context;
			}

			context.variationId = variation.value;

			cartForm.querySelectorAll( '[name^="attribute_"]' ).forEach( function ( input ) {
				if ( ( 'radio' === input.type || 'checkbox' === input.type ) && ! input.checked ) {
					return;
				}

				context.attributes[ input.name ] = input.value;
			} );
		}

		return context;
	}

	function showNotice( opener, message ) {
		var wrapper = opener.closest( '.ordera-buttons' );
		var notice = wrapper ? wrapper.querySelector( '.ordera-notice' ) : null;

		if ( ! notice ) {
			window.alert( message );
			return;
		}

		notice.textContent = message;
		notice.hidden = false;
	}

	function clearNotice( opener ) {
		var wrapper = opener ? opener.closest( '.ordera-buttons' ) : null;
		var notice = wrapper ? wrapper.querySelector( '.ordera-notice' ) : null;

		if ( notice ) {
			notice.hidden = true;
			notice.textContent = '';
		}
	}

	function fetchNonce() {
		var body = new URLSearchParams();

		body.append( 'action', 'ordera_nonce' );

		state.noncePromise = window.fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( json ) {
			state.nonce = json && json.success ? json.data.nonce : null;
			return state.nonce;
		} ).catch( function () {
			state.nonce = null;
			return null;
		} );

		return state.noncePromise;
	}

	function ensureNonce() {
		if ( state.nonce ) {
			return Promise.resolve( state.nonce );
		}

		return state.noncePromise || fetchNonce();
	}

	function setupTurnstile( modal ) {
		var container = modal.querySelector( '.ordera-turnstile' );

		if ( ! container || ! config.turnstileSiteKey || ! window.turnstile ) {
			return;
		}

		if ( null === state.turnstileId ) {
			state.turnstileId = window.turnstile.render( container, { sitekey: config.turnstileSiteKey } );
		} else {
			window.turnstile.reset( state.turnstileId );
		}
	}

	function setMessage( modal, message ) {
		var box = modal.querySelector( '.ordera-form-message' );

		if ( ! box ) {
			return;
		}

		box.textContent = message || '';
		box.hidden = ! message;
	}

	function setBusy( modal, busy ) {
		var submit = modal.querySelector( '.ordera-submit' );
		var label = modal.querySelector( '.ordera-submit-label' );
		var labels = i18n.submit || {};

		state.busy = busy;

		if ( submit ) {
			submit.disabled = busy;
		}

		if ( label ) {
			label.textContent = busy ? i18n.sending : ( labels[ state.channel ] || label.textContent );
		}
	}

	function applyChannel( modal, channel ) {
		modal.setAttribute( 'data-ordera-channel', channel );

		modal.querySelectorAll( '.ordera-field[data-ordera-show]' ).forEach( function ( field ) {
			var visible = field.getAttribute( 'data-ordera-show' ).split( ' ' ).indexOf( channel ) !== -1;
			var required = visible && field.getAttribute( 'data-ordera-required' ).split( ' ' ).indexOf( channel ) !== -1;
			var input = field.querySelector( '.ordera-input' );
			var marker = field.querySelector( '.ordera-required' );

			field.hidden = ! visible;

			if ( input ) {
				input.disabled = ! visible;
				input.required = required;
				input.removeAttribute( 'aria-invalid' );

				if ( required ) {
					input.setAttribute( 'aria-required', 'true' );
				} else {
					input.removeAttribute( 'aria-required' );
				}
			}

			if ( marker ) {
				marker.hidden = ! required;
			}
		} );
	}

	Ordera.openModal = function ( channel, context, opener ) {
		var modal = getModal();
		var form;
		var result;
		var first;

		if ( ! modal ) {
			return;
		}

		context = context || {};

		if ( context.error ) {
			if ( opener ) {
				showNotice( opener, context.error );
			}
			return;
		}

		clearNotice( opener );

		state.channel = channel;
		state.context = context;
		state.opener = opener || document.activeElement;

		form = modal.querySelector( '.ordera-form' );
		result = modal.querySelector( '.ordera-modal-result' );

		applyChannel( modal, channel );
		setMessage( modal, '' );
		setBusy( modal, false );

		form.hidden = false;
		result.hidden = true;
		result.textContent = '';
		modal.hidden = false;
		document.documentElement.classList.add( 'ordera-modal-open' );

		first = form.querySelector( '.ordera-input:not([disabled])' );
		( first || modal.querySelector( '.ordera-modal-dialog' ) ).focus();

		ensureNonce();
		setupTurnstile( modal );
	};

	Ordera.closeModal = function () {
		var modal = getModal();

		if ( ! modal || modal.hidden ) {
			return;
		}

		modal.hidden = true;
		document.documentElement.classList.remove( 'ordera-modal-open' );

		if ( state.reloadOnClose ) {
			window.location.reload();
			return;
		}

		if ( state.opener && document.contains( state.opener ) ) {
			state.opener.focus();
		}
	};

	function trapFocus( modal, event ) {
		var items = Array.prototype.filter.call( modal.querySelectorAll( FOCUSABLE ), function ( el ) {
			return el.offsetParent !== null;
		} );
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];

		if ( ! items.length ) {
			event.preventDefault();
			return;
		}

		if ( event.shiftKey && ( document.activeElement === first || ! modal.contains( document.activeElement ) ) ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	function validate( modal, form ) {
		var invalid = null;

		form.querySelectorAll( '.ordera-input:not([disabled])' ).forEach( function ( input ) {
			var ok = input.checkValidity() && ( ! input.required || input.value.trim() !== '' );

			if ( ok ) {
				input.removeAttribute( 'aria-invalid' );
			} else {
				input.setAttribute( 'aria-invalid', 'true' );
				invalid = invalid || input;
			}
		} );

		if ( invalid ) {
			setMessage( modal, i18n.required );
			invalid.focus();
			return false;
		}

		return true;
	}

	function buildBody( form, nonce ) {
		var body = new FormData( form );
		var context = state.context;
		var utm = readUtm();

		body.append( 'action', 'ordera_submit' );
		body.append( 'nonce', nonce || '' );
		body.append( 'channel', state.channel );
		body.append( 'source_url', window.location.href );

		if ( context.productId ) {
			body.append( 'product_id', context.productId );
			body.append( 'quantity', context.quantity || 1 );

			if ( context.variationId ) {
				body.append( 'variation_id', context.variationId );
			}

			Object.keys( context.attributes || {} ).forEach( function ( key ) {
				body.append( 'attributes[' + key + ']', context.attributes[ key ] );
			} );
		}

		Object.keys( utm ).forEach( function ( key ) {
			body.append( 'utm[' + key + ']', utm[ key ] );
		} );

		return body;
	}

	function send( form, retried ) {
		return ensureNonce().then( function ( nonce ) {
			return window.fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: buildBody( form, nonce )
			} );
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( json ) {
			if ( json && ! json.success && json.data && 'nonce' === json.data.code && ! retried ) {
				state.nonce = null;
				state.noncePromise = null;
				return send( form, true );
			}

			return json;
		} );
	}

	function showRedirect( modal, url ) {
		var result = modal.querySelector( '.ordera-modal-result' );
		var text = document.createElement( 'p' );
		var link = document.createElement( 'a' );

		text.className = 'ordera-redirect-text';
		text.textContent = i18n.redirecting;
		link.className = 'ordera-button ordera-button-whatsapp';
		link.href = url;
		link.rel = 'noopener';
		link.textContent = i18n.redirectLink;

		result.textContent = '';
		result.appendChild( text );
		result.appendChild( link );
	}

	function handleSuccess( modal, form, data ) {
		var result = modal.querySelector( '.ordera-modal-result' );

		state.reloadOnClose = ! state.context.productId;
		form.reset();
		form.hidden = true;
		result.hidden = false;

		document.dispatchEvent( new CustomEvent( 'ordera:submitted', { detail: data } ) );

		if ( data.redirect ) {
			if ( /^https:\/\/wa\.me\//.test( data.redirect ) ) {
				showRedirect( modal, data.redirect );
			}

			window.location.href = data.redirect;
			return;
		}

		result.innerHTML = data.html || '';
		result.focus();
	}

	function onSubmit( event ) {
		var form = event.target;
		var modal = getModal();

		if ( ! modal || ! form.classList || ! form.classList.contains( 'ordera-form' ) ) {
			return;
		}

		event.preventDefault();

		if ( state.busy || ! validate( modal, form ) ) {
			return;
		}

		setMessage( modal, '' );
		setBusy( modal, true );

		send( form, false ).then( function ( json ) {
			var field;

			setBusy( modal, false );

			if ( json && json.success ) {
				handleSuccess( modal, form, json.data || {} );
				return;
			}

			setMessage( modal, json && json.data && json.data.message ? json.data.message : i18n.error );
			setupTurnstile( modal );

			field = json && json.data && json.data.field ? form.querySelector( '[name="ordera_' + json.data.field + '"]' ) : null;

			if ( field ) {
				field.setAttribute( 'aria-invalid', 'true' );
				field.focus();
			}
		} ).catch( function () {
			setBusy( modal, false );
			setMessage( modal, i18n.error );
			setupTurnstile( modal );
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target instanceof Element ? event.target : null;
		var opener = target ? target.closest( '[data-ordera-open]' ) : null;

		if ( opener ) {
			event.preventDefault();
			Ordera.openModal( opener.getAttribute( 'data-ordera-open' ), collectContext( opener ), opener );
			return;
		}

		if ( target && target.closest( '[data-ordera-close]' ) ) {
			event.preventDefault();
			Ordera.closeModal();
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		var modal = getModal();

		if ( ! modal || modal.hidden ) {
			return;
		}

		if ( 'Escape' === event.key ) {
			event.preventDefault();
			Ordera.closeModal();
		} else if ( 'Tab' === event.key ) {
			trapFocus( modal, event );
		}
	} );

	document.addEventListener( 'submit', onSubmit );

	captureUtm();
}() );
