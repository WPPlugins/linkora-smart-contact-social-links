/*! Linkora – "Linkora Links" block editor script (no build step). */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = ( wp.blockEditor || wp.editor ).InspectorControls;
	var useBlockProps = ( wp.blockEditor || {} ).useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ServerSideRender = wp.serverSideRender;
	var data = window.linkoraBlock || { widgets: [], categories: [] };

	var icon = el(
		'svg',
		{ viewBox: '0 0 20 19', xmlns: 'http://www.w3.org/2000/svg' },
		el( 'circle', { cx: 6.5, cy: 4.6, r: 2.3 } ),
		el( 'circle', { cx: 6.5, cy: 14, r: 2.9 } ),
		el( 'circle', { cx: 15, cy: 14, r: 2.3 } ),
		el( 'path', { d: 'M5.7 4.6h1.6V14H5.7zM6.5 13.2H15v1.6H6.5zM7.02 14.47l-1.04-.94 6.2-6.91 1.04.94z' } ),
		el( 'path', { fillRule: 'evenodd', d: 'M14.3 2.9a2.4 2.4 0 1 0 0 4.8 2.4 2.4 0 1 0 0-4.8zm0 1.3a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 1 1 0-2.2z' } )
	);

	function opts( list, withDefault ) {
		var out = withDefault ? [ { value: '', label: __( 'Widget default', 'linkora-smart-contact-social-links' ) } ] : [];
		return out.concat( list );
	}

	wp.blocks.registerBlockType( 'linkora/links', {
		icon: { src: icon, foreground: '#5B45F5' },
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var next = {};
					next[ key ] = key === 'widgetId' ? parseInt( value, 10 ) || 0 : value;
					props.setAttributes( next );
				};
			};
			var widgetOptions = [ { value: '0', label: __( 'First widget', 'linkora-smart-contact-social-links' ) } ].concat(
				data.widgets.map( function ( w ) {
					return { value: String( w.id ), label: w.name + ' (#' + w.id + ')' };
				} )
			);
			var blockProps = useBlockProps ? useBlockProps() : {};

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Linkora settings', 'linkora-smart-contact-social-links' ), initialOpen: true },
						el( SelectControl, { label: __( 'Widget', 'linkora-smart-contact-social-links' ), value: String( a.widgetId ), options: widgetOptions, onChange: set( 'widgetId' ) } ),
						el( SelectControl, {
							label: __( 'Layout', 'linkora-smart-contact-social-links' ),
							value: a.layout,
							options: opts( [
								{ value: 'row', label: __( 'Row', 'linkora-smart-contact-social-links' ) },
								{ value: 'column', label: __( 'Column', 'linkora-smart-contact-social-links' ) },
								{ value: 'grid', label: __( 'Grid', 'linkora-smart-contact-social-links' ) }
							], true ),
							onChange: set( 'layout' )
						} ),
						el( SelectControl, {
							label: __( 'Show', 'linkora-smart-contact-social-links' ),
							value: a.display,
							options: opts( [
								{ value: 'icon', label: __( 'Icons only', 'linkora-smart-contact-social-links' ) },
								{ value: 'icon_label', label: __( 'Icons with labels', 'linkora-smart-contact-social-links' ) }
							], true ),
							onChange: set( 'display' )
						} ),
						el( SelectControl, {
							label: __( 'Size', 'linkora-smart-contact-social-links' ),
							value: a.size,
							options: opts( [
								{ value: 'sm', label: __( 'Small', 'linkora-smart-contact-social-links' ) },
								{ value: 'md', label: __( 'Medium', 'linkora-smart-contact-social-links' ) },
								{ value: 'lg', label: __( 'Large', 'linkora-smart-contact-social-links' ) }
							], true ),
							onChange: set( 'size' )
						} ),
						el( SelectControl, {
							label: __( 'Icon style', 'linkora-smart-contact-social-links' ),
							value: a.iconStyle,
							options: opts( [
								{ value: 'brand', label: __( 'Brand colours', 'linkora-smart-contact-social-links' ) },
								{ value: 'filled', label: __( 'Filled', 'linkora-smart-contact-social-links' ) },
								{ value: 'outline', label: __( 'Outline', 'linkora-smart-contact-social-links' ) },
								{ value: 'minimal', label: __( 'Icon only', 'linkora-smart-contact-social-links' ) }
							], true ),
							onChange: set( 'iconStyle' )
						} ),
						el( SelectControl, {
							label: __( 'Alignment', 'linkora-smart-contact-social-links' ),
							value: a.alignment,
							options: opts( [
								{ value: 'left', label: __( 'Left', 'linkora-smart-contact-social-links' ) },
								{ value: 'center', label: __( 'Center', 'linkora-smart-contact-social-links' ) },
								{ value: 'right', label: __( 'Right', 'linkora-smart-contact-social-links' ) }
							], true ),
							onChange: set( 'alignment' )
						} ),
						el( SelectControl, {
							label: __( 'Only this category', 'linkora-smart-contact-social-links' ),
							value: a.category,
							options: [ { value: '', label: __( 'All links of the widget', 'linkora-smart-contact-social-links' ) } ].concat( data.categories ),
							onChange: set( 'category' )
						} ),
						el( TextControl, { label: __( 'Heading', 'linkora-smart-contact-social-links' ), value: a.title, onChange: set( 'title' ) } )
					)
				),
				el( ServerSideRender, { block: 'linkora/links', attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
