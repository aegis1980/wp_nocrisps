/**
 * WP Links Page: block editor side of the "WP Links Page" block.
 *
 * Plain JavaScript on the packages WordPress already loads, so there is no
 * build step. The preview is rendered on the server by the same code as the
 * front end (see includes/block.php).
 */
( function ( wp, data ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var blockEditor = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	data = data || {};
	var categories = data.categories || [];
	var imageSizes = data.imageSizes || [ { value: 'medium', label: 'Medium' } ];

	function textStylePanel( props, key, title, extra ) {
		var style = props.attributes[ key ] || {};

		function set( prop, value ) {
			var next = Object.assign( {}, style );
			var update = {};

			if ( value === undefined || value === '' || value === false || value === 0 ) {
				delete next[ prop ];
			} else {
				next[ prop ] = value;
			}
			update[ key ] = next;
			props.setAttributes( update );
		}

		return el(
			c.PanelBody,
			{ title: title, initialOpen: false },
			extra || null,
			el( c.ToggleControl, {
				label: __( 'Bold', 'wp-links-page' ),
				checked: !! style.bold,
				onChange: function ( v ) { set( 'bold', v ); },
				__nextHasNoMarginBottom: true
			} ),
			el( c.ToggleControl, {
				label: __( 'Italic', 'wp-links-page' ),
				checked: !! style.italic,
				onChange: function ( v ) { set( 'italic', v ); },
				__nextHasNoMarginBottom: true
			} ),
			el( c.ToggleControl, {
				label: __( 'Underline', 'wp-links-page' ),
				checked: !! style.underline,
				onChange: function ( v ) { set( 'underline', v ); },
				__nextHasNoMarginBottom: true
			} ),
			el( c.SelectControl, {
				label: __( 'Alignment', 'wp-links-page' ),
				value: style.align || '',
				options: [
					{ value: '', label: __( 'Theme default', 'wp-links-page' ) },
					{ value: 'left', label: __( 'Left', 'wp-links-page' ) },
					{ value: 'center', label: __( 'Center', 'wp-links-page' ) },
					{ value: 'right', label: __( 'Right', 'wp-links-page' ) }
				],
				onChange: function ( v ) { set( 'align', v ); },
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			} ),
			el( c.RangeControl, {
				label: __( 'Font size (px)', 'wp-links-page' ),
				value: style.size || undefined,
				min: 8,
				max: 72,
				allowReset: true,
				onChange: function ( v ) { set( 'size', v ); },
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			} )
		);
	}

	function categoriesPanel( props ) {
		var selected = props.attributes.categories || [];
		var body;

		if ( ! categories.length ) {
			body = el(
				'p',
				{ className: 'wplf-block-help' },
				__( 'You have no link categories yet.', 'wp-links-page' ),
				data.canManage ? ' ' : null,
				data.canManage ? el( 'a', { href: data.categoriesUrl, target: '_blank', rel: 'noopener' }, __( 'Add categories', 'wp-links-page' ) ) : null
			);
		} else {
			body = el(
				Fragment,
				null,
				el( 'p', { className: 'wplf-block-help' }, __( 'Only show links from the ticked categories. Leave all unticked to show every link.', 'wp-links-page' ) ),
				categories.map( function ( cat ) {
					return el(
						'div',
						{ key: cat.id, style: { paddingLeft: ( cat.depth * 16 ) + 'px' } },
						el( c.CheckboxControl, {
							label: sprintf(
								/* translators: 1: category name, 2: number of links in it. */
								__( '%1$s (%2$d)', 'wp-links-page' ),
								cat.name,
								cat.count
							),
							checked: selected.indexOf( cat.id ) !== -1,
							onChange: function ( on ) {
								var next = selected.filter( function ( id ) {
									return id !== cat.id;
								} );
								if ( on ) {
									next.push( cat.id );
								}
								props.setAttributes( { categories: next } );
							},
							__nextHasNoMarginBottom: true
						} )
					);
				} )
			);
		}

		return el( c.PanelBody, { title: __( 'Categories', 'wp-links-page' ), initialOpen: true }, body );
	}

	function Edit( props ) {
		var a = props.attributes;
		var blockProps = blockEditor.useBlockProps();

		var toolbar = el(
			blockEditor.BlockControls,
			null,
			el( c.ToolbarGroup, {
				controls: [
					{
						icon: 'grid-view',
						title: __( 'Grid', 'wp-links-page' ),
						isActive: 'list' !== a.display,
						onClick: function () { props.setAttributes( { display: 'grid' } ); }
					},
					{
						icon: 'list-view',
						title: __( 'List', 'wp-links-page' ),
						isActive: 'list' === a.display,
						onClick: function () { props.setAttributes( { display: 'list' } ); }
					}
				]
			} )
		);

		var inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				c.PanelBody,
				{ title: __( 'Layout', 'wp-links-page' ) },
				el( c.SelectControl, {
					label: __( 'Display', 'wp-links-page' ),
					value: a.display,
					options: [
						{ value: 'grid', label: __( 'Grid', 'wp-links-page' ) },
						{ value: 'list', label: __( 'List', 'wp-links-page' ) }
					],
					onChange: function ( v ) { props.setAttributes( { display: v } ); },
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} ),
				'list' !== a.display ? el( c.RangeControl, {
					label: __( 'Columns', 'wp-links-page' ),
					value: a.columns,
					min: 1,
					max: 8,
					onChange: function ( v ) { props.setAttributes( { columns: v || 3 } ); },
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} ) : null
			),
			categoriesPanel( props ),
			el(
				c.PanelBody,
				{ title: __( 'Order', 'wp-links-page' ), initialOpen: false },
				el( c.SelectControl, {
					label: __( 'Sort by', 'wp-links-page' ),
					value: a.orderby,
					options: [
						{ value: 'ID', label: __( 'Link ID (newest first by default)', 'wp-links-page' ) },
						{ value: 'title', label: __( 'Title (Link Display)', 'wp-links-page' ) },
						{ value: 'date', label: __( 'Date', 'wp-links-page' ) },
						{ value: 'modified', label: __( 'Last updated', 'wp-links-page' ) },
						{ value: 'rand', label: __( 'Random', 'wp-links-page' ) }
					],
					onChange: function ( v ) { props.setAttributes( { orderby: v } ); },
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} ),
				'rand' !== a.orderby ? el( c.SelectControl, {
					label: __( 'Direction', 'wp-links-page' ),
					value: a.order,
					options: [
						{ value: 'ASC', label: __( 'Ascending', 'wp-links-page' ) },
						{ value: 'DESC', label: __( 'Descending', 'wp-links-page' ) }
					],
					onChange: function ( v ) { props.setAttributes( { order: v } ); },
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} ) : null,
				el( c.TextControl, {
					label: __( 'Only these link IDs (optional)', 'wp-links-page' ),
					help: __( 'Comma-separated IDs from the ID column of the links list.', 'wp-links-page' ),
					value: a.ids,
					onChange: function ( v ) { props.setAttributes( { ids: v } ); },
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} )
			),
			el(
				c.PanelBody,
				{ title: __( 'Image', 'wp-links-page' ), initialOpen: false },
				el( c.SelectControl, {
					label: __( 'Image size', 'wp-links-page' ),
					value: a.imageSize,
					options: imageSizes,
					onChange: function ( v ) { props.setAttributes( { imageSize: v } ); },
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} ),
				el( c.ToggleControl, {
					label: __( 'Border', 'wp-links-page' ),
					checked: a.imageBorder,
					onChange: function ( v ) { props.setAttributes( { imageBorder: v } ); },
					__nextHasNoMarginBottom: true
				} ),
				el( c.ToggleControl, {
					label: __( 'Shadow', 'wp-links-page' ),
					checked: a.imageShadow,
					onChange: function ( v ) { props.setAttributes( { imageShadow: v } ); },
					__nextHasNoMarginBottom: true
				} )
			),
			textStylePanel( props, 'titleStyle', __( 'Title', 'wp-links-page' ) ),
			textStylePanel(
				props,
				'descStyle',
				__( 'Description', 'wp-links-page' ),
				el(
					Fragment,
					null,
					el( c.ToggleControl, {
						label: __( 'Show description', 'wp-links-page' ),
						checked: a.showDescription,
						onChange: function ( v ) { props.setAttributes( { showDescription: v } ); },
						__nextHasNoMarginBottom: true
					} ),
					el( c.ToggleControl, {
						label: __( 'Description is part of the link', 'wp-links-page' ),
						checked: a.descriptionLink,
						onChange: function ( v ) { props.setAttributes( { descriptionLink: v } ); },
						__nextHasNoMarginBottom: true
					} )
				)
			)
		);

		var preview;
		if ( ! data.linkCount ) {
			preview = el(
				c.Placeholder,
				{
					icon: 'admin-links',
					label: __( 'WP Links Page', 'wp-links-page' ),
					instructions: __( 'There are no published links yet. Add some links and they will appear here.', 'wp-links-page' )
				},
				data.canManage ? el( c.Button, { variant: 'primary', href: data.addLinkUrl, target: '_blank' }, __( 'Add a link', 'wp-links-page' ) ) : null
			);
		} else {
			// Disabled: clicking a link in the editor should select the block, not open the site.
			preview = el(
				c.Disabled,
				null,
				el( ServerSideRender, {
					block: 'wp-links-page/links',
					attributes: a,
					httpMethod: 'POST'
				} )
			);
		}

		return el( 'div', blockProps, toolbar, inspector, preview );
	}

	wp.blocks.registerBlockType( 'wp-links-page/links', {
		edit: Edit,
		// Rendered on the server.
		save: function () {
			return null;
		}
	} );
}( window.wp, window.wplfBlock ) );
