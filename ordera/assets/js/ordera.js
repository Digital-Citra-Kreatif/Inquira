( function () {
	'use strict';

	var Ordera = window.Ordera = window.Ordera || {};
	var config = Ordera.config || {};
	var i18n = config.i18n || {};
	var UTM_KEYS = [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content' ];
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

	// Shared state
	var state = {
		channel: '',
		context: {},
		opener: null,
		nonce: null,
		noncePromise: null,
		busy: false,
		reloadOnClose: false,
		cartSubmitted: false
	};

	// Root lookups
	function getModal() {
		return document.getElementById( 'ordera-modal' );
	}

	function getInlineRoot() {
		return document.querySelector( '[data-ordera-root="inline"]' );
	}

	function isInline( root ) {
		return 'inline' === root.getAttribute( 'data-ordera-root' );
	}

	// UTM capture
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

	// Button context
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

	// Button notice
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

	// Nonce handling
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

	// Turnstile widget
	function setupTurnstile( root ) {
		var container = root.querySelector( '.ordera-turnstile' );

		if ( ! container || ! config.turnstileSiteKey || ! window.turnstile ) {
			return;
		}

		if ( undefined === container.orderaWidget ) {
			container.orderaWidget = window.turnstile.render( container, { sitekey: config.turnstileSiteKey } );
		} else {
			window.turnstile.reset( container.orderaWidget );
		}
	}

	// Form feedback
	function setMessage( root, message ) {
		var box = root.querySelector( '.ordera-form-message' );

		if ( ! box ) {
			return;
		}

		box.textContent = message || '';
		box.hidden = ! message;
	}

	function setBusy( root, busy, trigger ) {
		var label = trigger ? trigger.querySelector( '.ordera-button-label' ) : null;

		state.busy = busy;

		root.querySelectorAll( '.ordera-submit' ).forEach( function ( button ) {
			button.disabled = busy;
		} );

		if ( trigger ) {
			trigger.disabled = busy;
		}

		if ( ! label ) {
			return;
		}

		if ( busy ) {
			label.setAttribute( 'data-ordera-label', label.textContent );
			label.textContent = i18n.sending;
		} else if ( label.hasAttribute( 'data-ordera-label' ) ) {
			label.textContent = label.getAttribute( 'data-ordera-label' );
			label.removeAttribute( 'data-ordera-label' );
		}
	}

	// Channel rules
	function applyChannel( root, channel ) {
		var inline = isInline( root );

		root.setAttribute( 'data-ordera-channel', channel );

		root.querySelectorAll( '.ordera-field[data-ordera-show]' ).forEach( function ( field ) {
			var shown = field.getAttribute( 'data-ordera-show' ).split( ' ' ).indexOf( channel ) !== -1;
			var visible = inline || shown;
			var required = shown && field.getAttribute( 'data-ordera-required' ).split( ' ' ).indexOf( channel ) !== -1;
			var input = field.querySelector( '.ordera-input' );
			var marker = field.querySelector( '.ordera-required' );
			var optional = field.querySelector( '.ordera-optional' );

			field.hidden = ! visible;

			if ( input ) {
				input.disabled = ! visible;
				input.required = required;

				if ( required ) {
					input.setAttribute( 'aria-required', 'true' );
				} else {
					input.removeAttribute( 'aria-required' );
					input.removeAttribute( 'aria-invalid' );
				}
			}

			if ( marker ) {
				marker.hidden = ! required;
			}

			if ( optional ) {
				optional.hidden = required;
			}
		} );
	}

	// Client validation
	function validate( root, form ) {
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
			setMessage( root, i18n.required );
			invalid.focus();
			return false;
		}

		return true;
	}

	// Request payload
	function buildBody( form, nonce, channel, context ) {
		var body = new FormData( form );
		var utm = readUtm();

		body.append( 'action', 'ordera_submit' );
		body.append( 'nonce', nonce || '' );
		body.append( 'channel', channel );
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

	// AJAX submit
	function send( form, channel, context, retried ) {
		return ensureNonce().then( function ( nonce ) {
			return window.fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: buildBody( form, nonce, channel, context )
			} );
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( json ) {
			if ( json && ! json.success && json.data && 'nonce' === json.data.code && ! retried ) {
				state.nonce = null;
				state.noncePromise = null;
				return send( form, channel, context, true );
			}

			return json;
		} );
	}

	// Success handling
	function showRedirect( result, url ) {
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

	function handleSuccess( root, form, context, data ) {
		var result = root.querySelector( '.ordera-form-result' );

		if ( ! context.productId ) {
			state.cartSubmitted = true;
			state.reloadOnClose = ! isInline( root );
		}

		form.reset();
		form.hidden = true;
		result.hidden = false;

		document.dispatchEvent( new CustomEvent( 'ordera:submitted', { detail: data } ) );

		if ( data.redirect ) {
			if ( /^https:\/\/wa\.me\//.test( data.redirect ) ) {
				showRedirect( result, data.redirect );
			}

			window.location.href = data.redirect;
			return;
		}

		result.innerHTML = data.html || '';
		result.focus();

		if ( isInline( root ) && result.scrollIntoView ) {
			result.scrollIntoView( { block: 'center' } );
		}
	}

	// Submit flow
	function submitRoot( root, channel, context, trigger ) {
		var form = root.querySelector( '.ordera-form' );

		if ( ! form || state.busy || ! channel ) {
			return;
		}

		applyChannel( root, channel );

		if ( ! validate( root, form ) ) {
			return;
		}

		setMessage( root, '' );
		setBusy( root, true, trigger );

		send( form, channel, context, false ).then( function ( json ) {
			var field;

			setBusy( root, false, trigger );

			if ( json && json.success ) {
				handleSuccess( root, form, context, json.data || {} );
				return;
			}

			setMessage( root, json && json.data && json.data.message ? json.data.message : i18n.error );
			setupTurnstile( root );

			field = json && json.data && json.data.field ? form.querySelector( '[name="ordera_' + json.data.field + '"]' ) : null;

			if ( field ) {
				field.setAttribute( 'aria-invalid', 'true' );
				field.focus();
			} else if ( isInline( root ) ) {
				root.querySelector( '.ordera-form-message' ).scrollIntoView( { block: 'center' } );
			}
		} ).catch( function () {
			setBusy( root, false, trigger );
			setMessage( root, i18n.error );
			setupTurnstile( root );
		} );
	}

	// Modal controls
	Ordera.openModal = function ( channel, context, opener ) {
		var modal = getModal();
		var root;
		var form;
		var result;
		var label;
		var first;
		var labels = i18n.submit || {};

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

		root = modal.querySelector( '[data-ordera-root]' );
		form = root.querySelector( '.ordera-form' );
		result = root.querySelector( '.ordera-form-result' );
		label = form.querySelector( '.ordera-submit .ordera-button-label' );

		modal.setAttribute( 'data-ordera-channel', channel );
		applyChannel( root, channel );
		setMessage( root, '' );

		if ( label && labels[ channel ] ) {
			label.textContent = labels[ channel ];
		}

		form.hidden = false;
		result.hidden = true;
		result.textContent = '';
		modal.hidden = false;
		document.documentElement.classList.add( 'ordera-modal-open' );

		first = form.querySelector( '.ordera-input:not([disabled])' );
		( first || modal.querySelector( '.ordera-modal-dialog' ) ).focus();

		ensureNonce();
		setupTurnstile( root );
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

	// Focus trap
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

	// Event handlers
	function onSubmit( event ) {
		var form = event.target;
		var root = form.closest ? form.closest( '[data-ordera-root]' ) : null;
		var trigger = event.submitter || null;

		if ( ! root || ! form.classList.contains( 'ordera-form' ) ) {
			return;
		}

		event.preventDefault();

		if ( isInline( root ) ) {
			submitRoot(
				root,
				( trigger && trigger.getAttribute( 'data-ordera-channel' ) ) || root.getAttribute( 'data-ordera-channel' ),
				{ source: 'inline' },
				trigger || root.querySelector( '.ordera-submit' )
			);
			return;
		}

		submitRoot( root, state.channel, state.context, trigger || root.querySelector( '.ordera-submit' ) );
	}

	function onClick( event ) {
		var target = event.target instanceof Element ? event.target : null;
		var opener = target ? target.closest( '[data-ordera-open]' ) : null;
		var inline;
		var context;

		if ( opener ) {
			event.preventDefault();

			context = collectContext( opener );
			inline = getInlineRoot();

			if ( inline && ! context.productId && ! inline.querySelector( '.ordera-form' ).hidden ) {
				submitRoot( inline, opener.getAttribute( 'data-ordera-open' ), { source: 'inline' }, opener );
				return;
			}

			Ordera.openModal( opener.getAttribute( 'data-ordera-open' ), context, opener );
			return;
		}

		if ( target && target.closest( '[data-ordera-close]' ) ) {
			event.preventDefault();
			Ordera.closeModal();
		}
	}

	// Inline form
	function initInline() {
		var root = getInlineRoot();

		if ( ! root ) {
			return;
		}

		applyChannel( root, root.getAttribute( 'data-ordera-channel' ) );

		root.addEventListener( 'focusin', function prepare() {
			root.removeEventListener( 'focusin', prepare );
			ensureNonce();
			setupTurnstile( root );
		} );
	}

	// Event bindings
	document.addEventListener( 'click', onClick );
	document.addEventListener( 'submit', onSubmit );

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

	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted && state.cartSubmitted ) {
			window.location.reload();
		}
	} );

	captureUtm();
	initInline();
}() );
