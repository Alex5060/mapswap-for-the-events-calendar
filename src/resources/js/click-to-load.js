/**
 * MapSwap for The Events Calendar: load the map on click.
 *
 * The map markup waits in a <template> element, and the files it needs are
 * listed in the data-mapswap-assets attribute. Nothing is requested from a
 * third-party server before the visitor clicks "Show the map".
 */
( function () {
	'use strict';

	var loaded = {};
	var initialized = false;

	function runInline( code ) {
		if ( ! code ) {
			return;
		}

		var script = document.createElement( 'script' );
		script.text = code;
		document.head.appendChild( script );
	}

	function loadStyle( asset ) {
		if ( asset.src && ! loaded[ asset.src ] ) {
			loaded[ asset.src ] = true;

			var link = document.createElement( 'link' );
			link.rel = 'stylesheet';
			link.href = asset.src;
			document.head.appendChild( link );
		}

		if ( asset.after ) {
			var style = document.createElement( 'style' );
			style.textContent = asset.after;
			document.head.appendChild( style );
		}
	}

	function loadScript( asset ) {
		return new Promise( function ( resolve, reject ) {
			if ( asset.src && loaded[ asset.src ] ) {
				resolve();
				return;
			}

			runInline( asset.before );

			if ( ! asset.src ) {
				runInline( asset.after );
				resolve();
				return;
			}

			loaded[ asset.src ] = true;

			var script = document.createElement( 'script' );
			script.src = asset.src;
			script.async = false;
			script.onload = function () {
				runInline( asset.after );
				resolve();
			};
			script.onerror = reject;
			document.body.appendChild( script );
		} );
	}

	function loadScripts( scripts ) {
		return scripts.reduce( function ( chain, asset ) {
			return chain.then( function () {
				return loadScript( asset );
			} );
		}, Promise.resolve() );
	}

	function showError( box, map, error ) {
		var message = document.createElement( 'p' );
		var target = map && map.parentNode ? map : box;

		window.console && console.error( '[MapSwap]', error );

		message.className = 'mapswap-click-to-load__error';
		message.textContent = ( box.getAttribute( 'data-mapswap-error' ) || '' ) + ( error && error.message ? ' (' + error.message + ')' : '' );
		target.insertBefore( message, target.firstChild );

		if ( target === box ) {
			box.removeAttribute( 'aria-busy' );
		}
	}

	function showMap( box ) {
		try {
			loadMap( box );
		} catch ( error ) {
			showError( box, null, error );
		}
	}

	function loadMap( box ) {
		var button = box.querySelector( '.mapswap-click-to-load__button' );
		var template = box.querySelector( 'template' );
		var assets = {};

		if ( ! template || ! template.content ) {
			throw new Error( 'map template missing' );
		}

		try {
			assets = JSON.parse( box.getAttribute( 'data-mapswap-assets' ) || '{}' );
		} catch ( e ) {
			assets = {};
		}

		button.disabled = true;
		box.setAttribute( 'aria-busy', 'true' );

		( assets.styles || [] ).forEach( loadStyle );

		var map = document.createElement( 'div' );
		map.className = 'mapswap-click-to-load__loaded';
		map.tabIndex = -1;
		map.appendChild( template.content.cloneNode( true ) );

		// Scripts copied from a template do not run: replace them with new ones,
		// which queue the map in window.WPLeafletMapPlugin once in the page.
		Array.prototype.forEach.call( map.querySelectorAll( 'script' ), function ( old ) {
			var script = document.createElement( 'script' );
			script.text = old.textContent;
			old.parentNode.replaceChild( script, old );
		} );

		box.parentNode.replaceChild( map, box );

		loadScripts( assets.scripts || [] )
			.then( function () {
				var plugin = window.WPLeafletMapPlugin;

				if ( ! window.L || ! plugin || 'function' !== typeof plugin.init ) {
					throw new Error( 'Leaflet not loaded' );
				}

				// Leaflet Map renders the queued maps on window load, which is
				// over: render them now. Once ready, new maps render directly.
				if ( ! initialized && plugin && 'function' === typeof plugin.init ) {
					initialized = true;
					plugin.init();
				}

				if ( ! map.querySelector( '.leaflet-container' ) ) {
					throw new Error( 'map not created' );
				}

				map.focus();
			} )
			.catch( function ( error ) {
				showError( box, map, error instanceof Error ? error : new Error( 'could not load ' + ( error && error.target && ( error.target.src || error.target.href ) || 'a file' ) ) );
			} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '.mapswap-click-to-load__button' );

		if ( button ) {
			showMap( button.closest( '.mapswap-click-to-load' ) );
		}
	} );
}() );
