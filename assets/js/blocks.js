/**
 * Prayer Times and Monthly Prayer Timetable blocks (no build step).
 * Both are rendered by PHP; the editor shows the same output.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;
	var data = window.salatTimesBlocks || { languages: {}, layouts: {}, schemes: {} };

	function options( map ) {
		return [ { value: '', label: __( 'As in settings', 'salat-times' ) } ].concat(
			Object.keys( map ).map( function ( key ) {
				return { value: key, label: map[ key ] };
			} )
		);
	}

	function preview( name, attributes ) {
		return el( ServerSideRender, {
			block: name,
			attributes: attributes,
			skipBlockSupportAttributes: true,
		} );
	}

	function select( label, value, map, onChange ) {
		return el( SelectControl, {
			label: label,
			value: value,
			options: options( map ),
			onChange: onChange,
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	var note = __( 'Location and calculation are set in Settings > Salat Times.', 'salat-times' );

	wp.blocks.registerBlockType( 'salat-times/prayer-times', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Display', 'salat-times' ) },
						el( 'div', { style: { display: 'grid', gap: '16px' } },
							select( __( 'Layout', 'salat-times' ), a.layout, data.layouts, function ( v ) { set( { layout: v } ); } ),
							select( __( 'Colours', 'salat-times' ), a.scheme, data.schemes, function ( v ) { set( { scheme: v } ); } ),
							select( __( 'Language', 'salat-times' ), a.lang, data.languages, function ( v ) { set( { lang: v } ); } ),
							el( 'p', { className: 'components-base-control__help' }, note )
						)
					)
				),
				preview( 'salat-times/prayer-times', a )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'salat-times/timetable', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Timetable', 'salat-times' ) },
						el( 'div', { style: { display: 'grid', gap: '16px' } },
							select( __( 'Language', 'salat-times' ), a.lang, data.languages, function ( v ) { set( { lang: v } ); } ),
							el( ToggleControl, {
								label: __( 'Previous and next month buttons', 'salat-times' ),
								checked: a.nav,
								onChange: function ( v ) { set( { nav: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( 'p', { className: 'components-base-control__help' }, note )
						)
					)
				),
				preview( 'salat-times/timetable', a )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
