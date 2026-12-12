/**
 * Salat Times settings page: live preview, fields that depend on other
 * fields, and "Use my current location" (the browser's own geolocation).
 */
( function () {
	'use strict';

	var form = document.getElementById( 'salat-times-form' );
	if ( ! form ) {
		return;
	}
	var text = window.salatTimesAdmin || {};
	var output = document.getElementById( 'st-preview-output' );
	var notice = document.getElementById( 'st-preview-notice' );
	var timer = null;
	var request = 0;

	/** Turn salat_times[a][b] fields into a nested object. */
	function collect() {
		var options = {};
		new FormData( form ).forEach( function ( value, name ) {
			if ( name.indexOf( 'salat_times[' ) !== 0 ) {
				return;
			}
			var keys = name.slice( 'salat_times'.length ).replace( /^\[|\]$/g, '' ).split( '][' );
			var target = options;
			keys.forEach( function ( key, i ) {
				if ( i === keys.length - 1 ) {
					target[ key ] = value; // Later fields win (checkbox after its hidden 0).
				} else {
					target[ key ] = target[ key ] || {};
					target = target[ key ];
				}
			} );
		} );
		return options;
	}

	/** Current value of a top-level setting, as the form would send it. */
	function valueOf( key ) {
		var fields = form.querySelectorAll( '[name="salat_times[' + key + ']"]' );
		var value = '';
		fields.forEach( function ( field ) {
			if ( ( field.type === 'radio' || field.type === 'checkbox' ) && ! field.checked ) {
				return;
			}
			value = field.value;
		} );
		return value;
	}

	/** Show fields only when the setting they belong to is chosen. */
	function toggle() {
		// data-st-show="key=value", or several joined by | (any one is enough).
		form.querySelectorAll( '[data-st-show]' ).forEach( function ( el ) {
			el.hidden = ! el.getAttribute( 'data-st-show' ).split( '|' ).some( function ( rule ) {
				var parts = rule.split( '=' );
				return valueOf( parts[ 0 ] ) === parts[ 1 ];
			} );
		} );
		form.querySelectorAll( '.st-jamaah-row' ).forEach( function ( row ) {
			var mode = row.querySelector( '.st-jamaah-mode' ).value;
			var input = row.querySelector( '.st-jamaah-value' );
			input.disabled = mode === 'off';
			input.placeholder = mode === 'fixed' ? '13:30' : ( mode === 'after' ? '15' : '' );
		} );
	}

	function update() {
		var id = ++request;
		output.classList.add( 'is-loading' );
		window.wp.apiFetch( {
			path: '/salat-times/v1/preview',
			method: 'POST',
			data: { options: collect() },
		} ).then( function ( res ) {
			if ( id !== request ) {
				return; // A newer preview is on its way.
			}
			output.innerHTML = res.html;
			notice.textContent = res.notice || '';
			// Placeholders show the chosen language's own words.
			form.querySelectorAll( '.st-custom[data-default]' ).forEach( function ( input ) {
				input.placeholder = res.defaults[ input.getAttribute( 'data-default' ) ] || '';
				input.dir = res.rtl ? 'rtl' : 'ltr';
			} );
		} ).catch( function () {
			// Keep the last preview.
		} ).finally( function () {
			if ( id === request ) {
				output.classList.remove( 'is-loading' );
			}
		} );
	}

	function schedule() {
		toggle();
		window.clearTimeout( timer );
		timer = window.setTimeout( update, 300 );
	}

	form.addEventListener( 'input', schedule );
	form.addEventListener( 'change', schedule );
	toggle();

	/* ---------------------------------------------------------------
	 * Location: searchable city list, map, place search, my location.
	 * ------------------------------------------------------------ */

	var latInput = document.getElementById( 'st-latitude' );
	var lngInput = document.getElementById( 'st-longitude' );
	var zoneSelect = document.getElementById( 'st-timezone' );
	var nameInput = document.getElementById( 'st-location-name' );
	var status = document.getElementById( 'st-locate-status' );
	var citySelect = document.getElementById( 'st-city' );

	function say( message ) {
		if ( status ) {
			status.textContent = message || '';
		}
	}

	function setMode( mode ) {
		var radio = form.querySelector( '[name="salat_times[location_mode]"][value="' + mode + '"]' );
		if ( radio && ! radio.checked ) {
			radio.checked = true;
		}
	}

	function changed() {
		form.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	/** Lower case, accents removed, for matching names. */
	function fold( text ) {
		return String( text ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}

	/* Searchable city list ------------------------------------------- */

	if ( citySelect ) {
		var cities = [];
		citySelect.querySelectorAll( 'option' ).forEach( function ( option ) {
			cities.push( {
				value: option.value,
				name: option.textContent,
				region: option.parentNode.label || '',
				key: fold( option.textContent + ' ' + ( option.parentNode.label || '' ) ),
			} );
		} );

		var box = document.createElement( 'div' );
		box.className = 'st-combo';
		var input = document.createElement( 'input' );
		input.type = 'text';
		input.id = 'st-city-search';
		input.className = 'regular-text';
		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'aria-controls', 'st-city-list' );
		input.setAttribute( 'aria-label', text.cityLabel || 'City' );
		input.setAttribute( 'autocomplete', 'off' );
		input.setAttribute( 'spellcheck', 'false' );
		var list = document.createElement( 'ul' );
		list.id = 'st-city-list';
		list.className = 'st-combo-list';
		list.setAttribute( 'role', 'listbox' );
		list.hidden = true;
		box.appendChild( input );
		box.appendChild( list );
		citySelect.parentNode.insertBefore( box, citySelect );
		citySelect.hidden = true; // Still sent with the form.
		citySelect.tabIndex = -1;

		var shown = [];
		var active = -1;
		var selectedName = function () {
			var option = citySelect.options[ citySelect.selectedIndex ];
			return option ? option.textContent : '';
		};
		input.value = selectedName();

		var render = function () {
			var words = fold( input.value ).split( /\s+/ ).filter( Boolean );
			shown = cities.filter( function ( city ) {
				return words.every( function ( word ) {
					return city.key.indexOf( word ) !== -1;
				} );
			} ).slice( 0, 50 );
			list.innerHTML = '';
			shown.forEach( function ( city, i ) {
				var item = document.createElement( 'li' );
				item.id = 'st-city-option-' + i;
				item.setAttribute( 'role', 'option' );
				item.setAttribute( 'aria-selected', i === active ? 'true' : 'false' );
				item.className = i === active ? 'is-active' : '';
				var strong = document.createElement( 'span' );
				strong.textContent = city.name;
				var small = document.createElement( 'small' );
				small.textContent = city.region;
				item.appendChild( strong );
				item.appendChild( small );
				item.addEventListener( 'mousedown', function ( event ) {
					event.preventDefault(); // Keep focus in the input.
					choose( i );
				} );
				list.appendChild( item );
			} );
			if ( ! shown.length ) {
				var none = document.createElement( 'li' );
				none.className = 'st-combo-empty';
				none.textContent = text.noMatch || '';
				list.appendChild( none );
			}
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			if ( active >= 0 && list.children[ active ] ) {
				input.setAttribute( 'aria-activedescendant', 'st-city-option-' + active );
				list.children[ active ].scrollIntoView( { block: 'nearest' } );
			} else {
				input.removeAttribute( 'aria-activedescendant' );
			}
		};
		var close = function () {
			list.hidden = true;
			active = -1;
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
		};
		var choose = function ( i ) {
			var city = shown[ i ];
			if ( ! city ) {
				return;
			}
			citySelect.value = city.value;
			input.value = city.name;
			close();
			setMode( 'city' );
			changed();
		};

		input.addEventListener( 'focus', function () {
			input.select();
		} );
		input.addEventListener( 'input', function ( event ) {
			event.stopPropagation(); // Typing is not a settings change yet.
			active = 0;
			render();
		} );
		input.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
				event.preventDefault();
				if ( list.hidden ) {
					active = 0;
				} else if ( shown.length ) {
					active = ( active + ( event.key === 'ArrowDown' ? 1 : -1 ) + shown.length ) % shown.length;
				}
				render();
			} else if ( event.key === 'Enter' ) {
				if ( ! list.hidden ) {
					event.preventDefault(); // Do not submit the settings form.
					choose( active < 0 ? 0 : active );
				}
			} else if ( event.key === 'Escape' && ! list.hidden ) {
				event.preventDefault();
				input.value = selectedName();
				close();
			}
		} );
		input.addEventListener( 'blur', function () {
			input.value = selectedName();
			close();
		} );
	}

	/* Map and place search -------------------------------------------- */

	var mapOpen = document.getElementById( 'st-map-open' );
	var panel = document.getElementById( 'st-map-panel' );
	var mapEl = document.getElementById( 'st-map' );
	var query = document.getElementById( 'st-map-query' );
	var searchButton = document.getElementById( 'st-map-search' );
	var results = document.getElementById( 'st-map-results' );
	var map = null;
	var marker = null;
	var lastLookup = 0;
	var lookupTimer = null;
	var lookupId = 0;

	function language() {
		var select = document.getElementById( 'st-language' );
		return ( select && select.value ) || document.documentElement.lang || 'en';
	}

	/** Load Leaflet (shipped with the plugin) once. */
	function loadLeaflet() {
		if ( window.L ) {
			return Promise.resolve();
		}
		return new Promise( function ( resolve, reject ) {
			var css = document.createElement( 'link' );
			css.rel = 'stylesheet';
			css.href = text.leafletCss;
			document.head.appendChild( css );
			var script = document.createElement( 'script' );
			script.src = text.leafletJs;
			script.onload = function () {
				resolve();
			};
			script.onerror = reject;
			document.head.appendChild( script );
		} );
	}

	/** Where to centre the map: the coordinates, or the chosen city. */
	function startPoint() {
		var custom = form.querySelector( '[name="salat_times[location_mode]"][value="custom"]' );
		if ( custom && custom.checked && latInput.value !== '' && lngInput.value !== '' ) {
			return [ parseFloat( latInput.value ), parseFloat( lngInput.value ) ];
		}
		var option = citySelect && citySelect.options[ citySelect.selectedIndex ];
		if ( option && option.getAttribute( 'data-lat' ) ) {
			return [ parseFloat( option.getAttribute( 'data-lat' ) ), parseFloat( option.getAttribute( 'data-lng' ) ) ];
		}
		return [ parseFloat( latInput.value ) || 0, parseFloat( lngInput.value ) || 0 ];
	}

	function placeMarker( lat, lng, zoom ) {
		if ( ! map ) {
			return;
		}
		if ( ! marker ) {
			marker = window.L.marker( [ lat, lng ], { draggable: true, keyboard: true, autoPan: true } ).addTo( map );
			marker.on( 'dragend', function () {
				var p = marker.getLatLng();
				pick( p.lat, p.lng, null );
			} );
		} else {
			marker.setLatLng( [ lat, lng ] );
		}
		if ( zoom ) {
			map.setView( [ lat, lng ], zoom );
		}
	}

	function openMap() {
		panel.hidden = false;
		mapOpen.setAttribute( 'aria-expanded', 'true' );
		setMode( 'custom' );
		toggle();
		if ( map ) {
			map.invalidateSize();
			return;
		}
		say( '' );
		loadLeaflet().then( function () {
			var L = window.L;
			L.Icon.Default.imagePath = text.leafletImg;
			var start = startPoint();
			map = L.map( mapEl, { scrollWheelZoom: 'center' } ).setView( start, 12 );
			L.tileLayer( text.tiles, { maxZoom: 19, attribution: text.attribution } ).addTo( map );
			placeMarker( start[ 0 ], start[ 1 ] );
			map.on( 'click', function ( event ) {
				placeMarker( event.latlng.lat, event.latlng.lng );
				pick( event.latlng.lat, event.latlng.lng, null );
			} );
			query.focus();
		} ).catch( function () {
			say( text.mapError );
		} );
	}

	/**
	 * Use a point: fill the coordinates, the timezone and (from OpenStreetMap)
	 * the place name. place = { name, country } when it came from a search.
	 */
	function pick( lat, lng, place ) {
		setMode( 'custom' );
		latInput.value = ( Math.round( lat * 10000 ) / 10000 ).toFixed( 4 );
		lngInput.value = ( Math.round( wrap( lng ) * 10000 ) / 10000 ).toFixed( 4 );
		toggle();
		changed();
		var id = ++lookupId;
		if ( place ) {
			finish( id, place );
			return;
		}
		// Ask OpenStreetMap for the place name, at most once a second.
		window.clearTimeout( lookupTimer );
		lookupTimer = window.setTimeout( function () {
			lastLookup = Date.now();
			reverse( lat, lng ).then( function ( found ) {
				finish( id, found );
			} ).catch( function () {
				finish( id, { name: '', country: '' } );
			} );
		}, Math.max( 0, 1000 - ( Date.now() - lastLookup ) ) );
	}

	function wrap( lng ) {
		return ( ( ( lng + 180 ) % 360 ) + 360 ) % 360 - 180;
	}

	function finish( id, place ) {
		if ( id !== lookupId ) {
			return; // A newer point was chosen.
		}
		if ( place.name ) {
			nameInput.value = place.name;
		}
		window.wp.apiFetch( {
			path: '/salat-times/v1/timezone?lat=' + encodeURIComponent( latInput.value ) + '&lng=' + encodeURIComponent( lngInput.value ) + ( place.country ? '&country=' + encodeURIComponent( place.country ) : '' ),
		} ).then( function ( res ) {
			if ( id !== lookupId ) {
				return;
			}
			if ( zoneSelect.querySelector( 'option[value="' + res.timezone + '"]' ) ) {
				zoneSelect.value = res.timezone;
			}
			say( text.picked.replace( '%s', ( place.name ? place.name + ' · ' : '' ) + res.name ) );
			changed();
		} ).catch( function () {
			say( text.picked.replace( '%s', place.name || latInput.value + ', ' + lngInput.value ) );
			changed();
		} );
	}

	/** Short name like "Sylhet, Bangladesh" from an OpenStreetMap result. */
	function shortName( result ) {
		var a = result.address || {};
		var local = a.city || a.town || a.village || a.municipality || a.suburb || a.county || a.state_district || a.state || result.name || '';
		var parts = [];
		if ( local ) {
			parts.push( local );
		}
		if ( a.country && a.country !== local ) {
			parts.push( a.country );
		}
		return parts.join( ', ' ) || String( result.display_name || '' ).split( ',' ).slice( 0, 2 ).join( ',' );
	}

	function nominatim( path, params ) {
		params.format = 'jsonv2';
		params[ 'accept-language' ] = language();
		var url = text.nominatim + path + '?' + Object.keys( params ).map( function ( key ) {
			return encodeURIComponent( key ) + '=' + encodeURIComponent( params[ key ] );
		} ).join( '&' );
		return window.fetch( url, { headers: { Accept: 'application/json' }, referrerPolicy: 'strict-origin-when-cross-origin' } ).then( function ( res ) {
			return res.ok ? res.json() : Promise.reject( res.status );
		} );
	}

	function reverse( lat, lng ) {
		return nominatim( 'reverse', { lat: lat, lon: lng, zoom: 10, addressdetails: 1 } ).then( function ( result ) {
			return {
				name: result && ! result.error ? shortName( result ) : '',
				country: ( result && result.address && result.address.country_code ) || '',
			};
		} );
	}

	function search() {
		var q = query.value.trim();
		if ( ! q || Date.now() - lastLookup < 1000 ) {
			return; // OpenStreetMap allows one search a second.
		}
		lastLookup = Date.now();
		say( text.searching );
		results.hidden = true;
		nominatim( 'search', { q: q, limit: 6, addressdetails: 1 } ).then( function ( found ) {
			results.innerHTML = '';
			if ( ! found.length ) {
				say( text.noResults );
				return;
			}
			say( '' );
			// Towns and cities first; keep OpenStreetMap's order otherwise.
			var settlement = [ 'city', 'town', 'village', 'hamlet', 'suburb', 'quarter', 'neighbourhood', 'borough', 'municipality' ];
			found = found.map( function ( result, i ) {
				return { result: result, i: i, rank: settlement.indexOf( result.addresstype || result.type ) === -1 ? 1 : 0 };
			} ).sort( function ( a, b ) {
				return a.rank - b.rank || a.i - b.i;
			} ).map( function ( item ) {
				return item.result;
			} );
			found.forEach( function ( result ) {
				var item = document.createElement( 'li' );
				var button = document.createElement( 'button' );
				button.type = 'button';
				button.className = 'button-link';
				button.textContent = result.display_name;
				button.addEventListener( 'click', function () {
					var lat = parseFloat( result.lat );
					var lng = parseFloat( result.lon );
					results.hidden = true;
					placeMarker( lat, lng, 14 );
					pick( lat, lng, { name: shortName( result ), country: ( result.address && result.address.country_code ) || '' } );
				} );
				item.appendChild( button );
				results.appendChild( item );
			} );
			results.hidden = false;
			if ( found.length === 1 ) {
				results.querySelector( 'button' ).click();
			}
		} ).catch( function () {
			say( text.searchError );
		} );
	}

	if ( mapOpen && panel ) {
		mapOpen.addEventListener( 'click', function () {
			if ( panel.hidden ) {
				openMap();
			} else {
				panel.hidden = true;
				mapOpen.setAttribute( 'aria-expanded', 'false' );
			}
		} );
		searchButton.addEventListener( 'click', search );
		query.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Enter' ) {
				event.preventDefault(); // Search, do not save the settings.
				search();
			}
		} );
		query.addEventListener( 'input', function ( event ) {
			event.stopPropagation();
		} );
		// Typed coordinates move the pin and refresh the timezone.
		[ latInput, lngInput ].forEach( function ( field ) {
			field.addEventListener( 'change', function () {
				var lat = parseFloat( latInput.value );
				var lng = parseFloat( lngInput.value );
				if ( isNaN( lat ) || isNaN( lng ) ) {
					return;
				}
				placeMarker( lat, lng, map ? map.getZoom() : 0 );
				finish( ++lookupId, { name: '', country: '' } );
			} );
		} );
	}

	/* Use my current location ----------------------------------------- */

	var locate = document.getElementById( 'st-locate' );
	if ( locate ) {
		locate.addEventListener( 'click', function () {
			if ( ! navigator.geolocation ) {
				say( text.unsupported );
				return;
			}
			say( text.locating );
			locate.disabled = true;
			navigator.geolocation.getCurrentPosition( function ( position ) {
				locate.disabled = false;
				var lat = position.coords.latitude;
				var lng = position.coords.longitude;
				placeMarker( lat, lng, 15 );
				pick( lat, lng, null );
			}, function () {
				locate.disabled = false;
				say( text.denied );
			}, { enableHighAccuracy: true, timeout: 15000, maximumAge: 600000 } );
		} );
	}
}() );
