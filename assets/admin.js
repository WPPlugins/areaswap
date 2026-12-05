/* AreaSwap admin: filter the condition lists, find entries, confirm the undo. */
( function () {
	'use strict';

	var settings = window.areaswapAdmin || {};

	function normalise( text ) {
		return ( text || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}

	// Filter every list by the text in the filter field.
	var filter = document.getElementById( 'areaswap-filter' );
	if ( filter ) {
		document.querySelectorAll( '.areaswap-group' ).forEach( function ( group ) {
			group.setAttribute( 'data-was-open', group.open ? '1' : '0' );
		} );
		filter.addEventListener( 'input', function () {
			var needle = normalise( filter.value.trim() );
			document.querySelectorAll( '.areaswap-group' ).forEach( function ( group ) {
				var shown = 0;
				group.querySelectorAll( '.areaswap-items li' ).forEach( function ( item ) {
					var match = '' === needle || -1 !== normalise( item.textContent ).indexOf( needle );
					item.hidden = ! match;
					if ( match ) {
						shown++;
					}
				} );
				group.open = '' === needle ? '1' === group.getAttribute( 'data-was-open' ) || null !== group.querySelector( 'input:checked' ) : shown > 0;
			} );
		} );
	}

	// Find a post, page or product and add it to "Specific entries".
	var search = document.getElementById( 'areaswap-entry-search' );
	if ( search && settings.ajaxUrl ) {
		var results = search.parentNode.querySelector( '.areaswap-entry-results' );
		var list = search.closest( '.areaswap-group' ).querySelector( '.areaswap-items' );
		var timer = null;

		var add = function ( token, label ) {
			var existing = document.querySelector( 'input[name="areaswap_conditions[]"][value="' + token.replace( /"/g, '' ) + '"]' );
			if ( existing ) {
				existing.checked = true;
				return;
			}
			var li = document.createElement( 'li' );
			var labelEl = document.createElement( 'label' );
			var box = document.createElement( 'input' );
			box.type = 'checkbox';
			box.name = 'areaswap_conditions[]';
			box.value = token;
			box.checked = true;
			labelEl.appendChild( box );
			labelEl.appendChild( document.createTextNode( ' ' + label ) );
			li.appendChild( labelEl );
			list.appendChild( li );
		};

		var render = function ( found ) {
			results.textContent = '';
			if ( ! found.length ) {
				results.textContent = settings.none || '';
				return;
			}
			var ul = document.createElement( 'ul' );
			found.forEach( function ( entry ) {
				var li = document.createElement( 'li' );
				var button = document.createElement( 'button' );
				button.type = 'button';
				button.className = 'button-link';
				button.textContent = entry.label;
				button.addEventListener( 'click', function () {
					add( entry.token, entry.label );
					results.textContent = settings.added || '';
					search.value = '';
					search.focus();
				} );
				li.appendChild( button );
				ul.appendChild( li );
			} );
			results.appendChild( ul );
		};

		search.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
			}
		} );

		search.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			var q = search.value.trim();
			if ( q.length < 2 ) {
				results.textContent = '';
				return;
			}
			timer = window.setTimeout( function () {
				var url = settings.ajaxUrl + '?action=areaswap_search_entries&nonce=' + encodeURIComponent( settings.nonce ) + '&q=' + encodeURIComponent( q );
				window.fetch( url, { credentials: 'same-origin' } )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( body ) {
						render( body && body.success && Array.isArray( body.data ) ? body.data : [] );
					} )
					.catch( function () {
						render( [] );
					} );
			}, 300 );
		} );
	}

	// Ask before the undo.
	document.querySelectorAll( 'form[data-areaswap-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! window.confirm( form.getAttribute( 'data-areaswap-confirm' ) ) ) {
				event.preventDefault();
			}
		} );
	} );
}() );
