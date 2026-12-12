/**
 * Salat Times: countdown to the next prayer, the next prayer highlighted,
 * a fresh card after midnight (also on cached pages) and the print button.
 */
( function () {
	'use strict';

	var settings = window.salatTimesData || {};
	var lastRefresh = 0;

	function toDigits( text, digits ) {
		if ( ! digits || Array.from( digits ).length !== 10 ) {
			return String( text );
		}
		var map = Array.from( digits );
		return String( text ).replace( /[0-9]/g, function ( d ) {
			return map[ d ];
		} );
	}

	function format( template, name, left ) {
		return template.replace( '%1$s', name ).replace( '%2$s', left );
	}

	function countdown( data, name, ts, now ) {
		var minutes = Math.max( 0, Math.ceil( ( ts - now ) / 60 ) );
		var hours = Math.floor( minutes / 60 );
		var left = ( hours ? toDigits( hours, data.digits ) + ' ' + data.h + ' ' : '' ) + toDigits( minutes % 60, data.digits ) + ' ' + data.min;
		return format( data.next, name, left );
	}

	function parse( box ) {
		try {
			return JSON.parse( box.getAttribute( 'data-st' ) ) || {};
		} catch ( e ) {
			return {};
		}
	}

	/** Update the countdown and the highlighted row of one card. */
	function tick( box, now ) {
		var data = parse( box );
		var line = box.querySelector( '.salat-times__next' );
		if ( ! line || ! data.next ) {
			return;
		}
		var rows = box.querySelectorAll( '[data-st-ts]' );
		var next = null;
		rows.forEach( function ( row ) {
			var ts = parseInt( row.getAttribute( 'data-st-ts' ), 10 );
			if ( ! next && ts > now ) {
				next = row;
			}
		} );
		rows.forEach( function ( row ) {
			row.classList.toggle( 'is-next', row === next );
		} );
		var text;
		if ( next ) {
			text = countdown( data, next.getAttribute( 'data-st-name' ), parseInt( next.getAttribute( 'data-st-ts' ), 10 ), now );
		} else if ( data.tomorrow && data.tomorrow.ts ) {
			text = countdown( data, data.tomorrow.name, data.tomorrow.ts, now );
		}
		if ( text && line.textContent !== text ) {
			line.textContent = text;
		}
	}

	/** Replace cards whose day (or Hijri date) has passed with fresh ones. */
	function refresh( now ) {
		if ( ! settings.rest || now - lastRefresh < 60 ) {
			return;
		}
		document.querySelectorAll( '.salat-times[data-st-refresh]' ).forEach( function ( box ) {
			if ( parseInt( box.getAttribute( 'data-st-refresh' ), 10 ) > now ) {
				return;
			}
			lastRefresh = now;
			var data = parse( box );
			var url = settings.rest + 'times?' + [ 'layout', 'lang', 'scheme' ].map( function ( key ) {
				return key + '=' + encodeURIComponent( data[ key ] || '' );
			} ).join( '&' );
			box.removeAttribute( 'data-st-refresh' ); // One request at a time.
			window.fetch( url, { credentials: 'same-origin' } ).then( function ( res ) {
				return res.ok ? res.json() : Promise.reject( res.status );
			} ).then( function ( json ) {
				var holder = document.createElement( 'div' );
				holder.innerHTML = json.html;
				var fresh = holder.querySelector( '.salat-times' );
				if ( fresh && box.parentNode ) {
					box.parentNode.replaceChild( fresh, box );
					tick( fresh, Math.floor( Date.now() / 1000 ) );
				}
			} ).catch( function () {
				box.setAttribute( 'data-st-refresh', String( now + 300 ) ); // Try again later.
			} );
		} );
	}

	function update() {
		var now = Math.floor( Date.now() / 1000 );
		refresh( now );
		document.querySelectorAll( '.salat-times[data-st]' ).forEach( function ( box ) {
			tick( box, now );
		} );
	}

	function start() {
		update();
		// Run just after each minute starts, then every 30 seconds.
		window.setTimeout( function () {
			update();
			window.setInterval( update, 30000 );
		}, ( 61 - new Date().getSeconds() ) * 1000 );
		document.addEventListener( 'visibilitychange', function () {
			if ( document.visibilityState === 'visible' ) {
				update();
			}
		} );

		// Print one timetable.
		document.addEventListener( 'click', function ( event ) {
			var button = event.target.closest ? event.target.closest( '[data-st-print]' ) : null;
			if ( ! button ) {
				return;
			}
			var table = button.closest( '.salat-timetable' );
			document.body.classList.add( 'salat-times-printing' );
			table.classList.add( 'is-printing' );
			var done = function () {
				document.body.classList.remove( 'salat-times-printing' );
				table.classList.remove( 'is-printing' );
				window.removeEventListener( 'afterprint', done );
			};
			window.addEventListener( 'afterprint', done );
			window.print();
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
