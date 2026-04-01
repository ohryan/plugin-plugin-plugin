( function () {
	'use strict';

	const { restUrl, nonce, conversationId: initialConversationId } = wpPluginBuilder;

	// -------------------------------------------------------------------------
	// State
	// -------------------------------------------------------------------------

	const state = {
		conversationId: initialConversationId || null,
		currentPlugin:  null,
		installedSlug:  null, // slug of the last successfully installed plugin
		isLoading:      false,
		codeVisible:    true,
	};

	// -------------------------------------------------------------------------
	// DOM refs
	// -------------------------------------------------------------------------

	const errorEl          = document.getElementById( 'wpb-error' );
	const threadEl         = document.getElementById( 'wpb-thread' );
	const emptyStateEl     = document.getElementById( 'wpb-thread-empty' );
	const inputEl          = document.getElementById( 'wpb-input' );
	const sendBtn          = document.getElementById( 'wpb-send-btn' );
	const sendSpinner      = document.getElementById( 'wpb-send-spinner' );
	const codeColEl        = document.getElementById( 'wpb-code-col' );
	const codePluginNameEl = document.getElementById( 'wpb-code-plugin-name' );
	const codeEl           = document.getElementById( 'wpb-code' );
	const toggleCodeBtn    = document.getElementById( 'wpb-toggle-code-btn' );
	const installBtn       = document.getElementById( 'wpb-install-btn' );
	const installSpinner   = document.getElementById( 'wpb-install-spinner' );
	const installResultEl  = document.getElementById( 'wpb-install-result' );

	// -------------------------------------------------------------------------
	// Init
	// -------------------------------------------------------------------------

	if ( state.conversationId ) {
		loadConversation( state.conversationId );
	}

	// -------------------------------------------------------------------------
	// Event listeners
	// -------------------------------------------------------------------------

	sendBtn.addEventListener( 'click', handleSend );

	inputEl.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Enter' && ( e.metaKey || e.ctrlKey ) ) {
			e.preventDefault();
			handleSend();
		}
	} );

	toggleCodeBtn.addEventListener( 'click', () => {
		state.codeVisible         = ! state.codeVisible;
		codeEl.style.display      = state.codeVisible ? 'block' : 'none';
		toggleCodeBtn.textContent = state.codeVisible ? 'Hide Code' : 'Show Code';
	} );

	installBtn.addEventListener( 'click', handleInstall );

	// -------------------------------------------------------------------------
	// Send + async polling
	// -------------------------------------------------------------------------

	async function handleSend() {
		const text = inputEl.value.trim();
		if ( ! text || state.isLoading ) return;

		clearError();
		appendMessage( 'user', text );
		inputEl.value = '';
		setLoading( true );

		const typingId = appendTyping();

		try {
			const response = await apiFetch( 'chat', {
				message:         text,
				conversation_id: state.conversationId || undefined,
			} );
			const data = await response.json();

			removeTyping( typingId );

			if ( ! response.ok || data.code ) {
				showError( data.message || 'Something went wrong. Please try again.' );
				return;
			}

			state.conversationId = data.conversation_id;

			appendMessage( 'assistant', data.parsed.message );

			if ( data.parsed.php_code ) {
				state.currentPlugin = data.parsed;
				showCodePanel( data.parsed );
			}
		} catch ( err ) {
			removeTyping( typingId );
			showError( err.message );
		} finally {
			setLoading( false );
			inputEl.focus();
		}
	}

	// -------------------------------------------------------------------------
	// Load existing conversation
	// -------------------------------------------------------------------------

	async function loadConversation( conversationId ) {
		setLoading( true );
		clearError();

		try {
			const response = await fetch( restUrl + 'conversations/' + conversationId, {
				headers: { 'X-WP-Nonce': nonce },
			} );
			const data = await response.json();

			if ( ! response.ok || data.code ) {
				showError( data.message || 'Could not load conversation.' );
				return;
			}

			data.messages.forEach( ( msg ) => {
				if ( msg.role === 'user' ) {
					appendMessage( 'user', msg.content );
				} else if ( msg.role === 'assistant' && msg.parsed ) {
					appendMessage( 'assistant', msg.parsed.message );
				}
			} );

			if ( data.current_plugin ) {
				state.currentPlugin = data.current_plugin;
				showCodePanel( data.current_plugin );
			}
		} catch ( err ) {
			showError( 'Failed to load conversation: ' + err.message );
		} finally {
			setLoading( false );
			scrollThread();
		}
	}

	// -------------------------------------------------------------------------
	// Install
	// -------------------------------------------------------------------------

	async function handleInstall() {
		if ( ! state.currentPlugin ) return;

		// eslint-disable-next-line no-alert
		if ( ! window.confirm( 'Install and activate "' + state.currentPlugin.plugin_name + '"?' ) ) return;

		setInstalling( true );
		installResultEl.innerHTML = '';

		try {
			const response = await apiFetch( 'install', {
				plugin_name: state.currentPlugin.plugin_name,
				plugin_slug: state.currentPlugin.plugin_slug,
				php_code:    codeEl.value,
			} );
			const data = await response.json();

			if ( response.ok && data.success ) {
				installResultEl.innerHTML = notice( 'success', data.message );
				state.installedSlug    = state.currentPlugin.plugin_slug;
				installBtn.textContent = 'Update Plugin';
				installBtn.disabled    = false;
				fireConfetti();
			} else {
				installResultEl.innerHTML = notice( 'error', data.message || 'Installation failed.' );
			}
		} catch ( err ) {
			installResultEl.innerHTML = notice( 'error', 'Request failed: ' + err.message );
		} finally {
			setInstalling( false );
		}
	}

	// -------------------------------------------------------------------------
	// Thread rendering
	// -------------------------------------------------------------------------

	function appendMessage( role, text ) {
		if ( emptyStateEl ) emptyStateEl.style.display = 'none';

		const wrap   = document.createElement( 'div' );
		wrap.className = 'wpb-msg wpb-msg--' + ( role === 'user' ? 'user' : 'assistant' );

		const bubble = document.createElement( 'div' );
		bubble.className   = 'wpb-msg__bubble';
		bubble.textContent = text;

		wrap.appendChild( bubble );
		threadEl.appendChild( wrap );
		scrollThread();
	}

	let typingCounter = 0;

	function appendTyping() {
		const id   = 'wpb-typing-' + ( ++typingCounter );
		const wrap = document.createElement( 'div' );
		wrap.id        = id;
		wrap.className = 'wpb-msg wpb-msg--assistant wpb-msg--typing';
		wrap.innerHTML = '<div class="wpb-msg__bubble"><span></span><span></span><span></span></div>';
		threadEl.appendChild( wrap );
		scrollThread();
		return id;
	}

	function removeTyping( id ) {
		const el = document.getElementById( id );
		if ( el ) el.remove();
	}

	function scrollThread() {
		threadEl.scrollTop = threadEl.scrollHeight;
	}

	// -------------------------------------------------------------------------
	// Code panel
	// -------------------------------------------------------------------------

	function showCodePanel( pluginData ) {
		codePluginNameEl.textContent = pluginData.plugin_name;
		codeEl.value                 = pluginData.php_code;
		installResultEl.innerHTML    = '';
		codeColEl.style.display      = 'block';

		// If this slug was already installed, show "Update Plugin" immediately.
		const isInstalled      = state.installedSlug === pluginData.plugin_slug;
		installBtn.textContent = isInstalled ? 'Update Plugin' : 'Install & Activate';
		installBtn.disabled    = false;

		codeEl.style.display      = state.codeVisible ? 'block' : 'none';
		toggleCodeBtn.textContent = state.codeVisible ? 'Hide Code' : 'Show Code';
	}

	// -------------------------------------------------------------------------
	// UI state helpers
	// -------------------------------------------------------------------------

	function setLoading( active ) {
		state.isLoading    = active;
		sendBtn.disabled   = active;
		inputEl.disabled   = active;
		sendSpinner.classList.toggle( 'is-active', active );
	}

	function setInstalling( active ) {
		installBtn.disabled = active;
		installSpinner.classList.toggle( 'is-active', active );
	}

	function showError( message ) {
		errorEl.innerHTML     = notice( 'error', message );
		errorEl.style.display = 'block';
	}

	function clearError() {
		errorEl.innerHTML     = '';
		errorEl.style.display = 'none';
	}

	// -------------------------------------------------------------------------
	// Utilities
	// -------------------------------------------------------------------------

	function apiFetch( endpoint, body ) {
		return fetch( restUrl + endpoint, {
			method:  'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce':   nonce,
			},
			body: JSON.stringify( body ),
		} );
	}

	function notice( type, message ) {
		const safeType = String( type ).replace( /[^a-z-]/gi, '' );
		return '<div class="notice notice-' + safeType + ' inline"><p>' + escHtml( message ) + '</p></div>';
	}

	function fireConfetti() {
		const canvas = document.createElement( 'canvas' );
		canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:99999;';
		document.body.appendChild( canvas );

		const ctx     = canvas.getContext( '2d' );
		canvas.width  = window.innerWidth;
		canvas.height = window.innerHeight;

		const colours = [ '#2271b1', '#135e96', '#72aee6', '#f0c33c', '#e65054', '#68de7c', '#f86368' ];

		const pieces = Array.from( { length: 120 }, () => ( {
			x:     Math.random() * canvas.width,
			y:     -16,
			w:     Math.random() * 10 + 6,
			h:     Math.random() * 6 + 4,
			color: colours[ Math.floor( Math.random() * colours.length ) ],
			speed: Math.random() * 4 + 3,
			angle: Math.random() * 360,
			spin:  ( Math.random() - 0.5 ) * 8,
			drift: ( Math.random() - 0.5 ) * 2,
		} ) );

		let frame;

		const animate = () => {
			ctx.clearRect( 0, 0, canvas.width, canvas.height );

			let alive = false;
			pieces.forEach( ( p ) => {
				if ( p.y > canvas.height + 20 ) return;
				alive = true;

				ctx.save();
				ctx.translate( p.x, p.y );
				ctx.rotate( ( p.angle * Math.PI ) / 180 );
				ctx.fillStyle = p.color;
				ctx.fillRect( -p.w / 2, -p.h / 2, p.w, p.h );
				ctx.restore();

				p.y     += p.speed;
				p.x     += p.drift;
				p.angle += p.spin;
				p.speed += 0.05; // gravity
			} );

			if ( alive ) {
				frame = requestAnimationFrame( animate );
			} else {
				canvas.remove();
			}
		};

		frame = requestAnimationFrame( animate );

		// Hard cap at 5 seconds regardless.
		setTimeout( () => {
			cancelAnimationFrame( frame );
			canvas.remove();
		}, 5000 );
	}

	function escHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}
} )();
