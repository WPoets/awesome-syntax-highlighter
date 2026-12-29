( function ( wp, languages ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var domain = 'awx-syntax-highlighter';

	wp.hooks.addFilter( 'blocks.registerBlockType', 'awxh/attributes', function ( settings, name ) {
		if ( name !== 'core/code' ) {
			return settings;
		}
		return Object.assign( {}, settings, {
			attributes: Object.assign( {}, settings.attributes, {
				awxhLanguage: { type: 'string' },
				awxhTitle: { type: 'string' },
				awxhMark: { type: 'string' },
				awxhStart: { type: 'number' },
				awxhNumbers: { type: 'string' },
			} ),
		} );
	} );

	var options = [ { label: __( 'Detect automatically', domain ), value: '' } ].concat(
		languages.map( function ( id ) {
			return { label: id === 'awx' ? 'awx (Awesome Enterprise)' : id, value: id };
		} )
	);

	var withPanel = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( props.name !== 'core/code' ) {
				return el( BlockEdit, props );
			}
			var a = props.attributes;
			function set( key ) {
				return function ( value ) {
					var next = {};
					next[ key ] = value === '' ? undefined : value;
					props.setAttributes( next );
				};
			}
			var c = wp.components;
			var common = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };
			return el( wp.element.Fragment, null,
				el( BlockEdit, props ),
				el( wp.blockEditor.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Syntax highlighting', domain ) },
						el( c.SelectControl, Object.assign( { label: __( 'Language', domain ), value: a.awxhLanguage || '', options: options, onChange: set( 'awxhLanguage' ) }, common ) ),
						el( c.TextControl, Object.assign( { label: __( 'Title or file name', domain ), value: a.awxhTitle || '', onChange: set( 'awxhTitle' ) }, common ) ),
						el( c.TextControl, Object.assign( { label: __( 'Highlight lines', domain ), help: __( 'For example 2,5-7', domain ), value: a.awxhMark || '', onChange: set( 'awxhMark' ) }, common ) ),
						el( c.TextControl, Object.assign( { label: __( 'First line number', domain ), type: 'number', min: 1, value: a.awxhStart || '', onChange: function ( v ) { props.setAttributes( { awxhStart: parseInt( v, 10 ) || undefined } ); } }, common ) ),
						el( c.SelectControl, Object.assign( {
							label: __( 'Line numbers', domain ), value: a.awxhNumbers || '', onChange: set( 'awxhNumbers' ),
							options: [ { label: __( 'Site default', domain ), value: '' }, { label: __( 'Show', domain ), value: 'on' }, { label: __( 'Hide', domain ), value: 'off' } ],
						}, common ) )
					)
				)
			);
		};
	}, 'withAwxhPanel' );
	wp.hooks.addFilter( 'editor.BlockEdit', 'awxh/panel', withPanel );
} )( window.wp, window.awxhLanguages || [] );
