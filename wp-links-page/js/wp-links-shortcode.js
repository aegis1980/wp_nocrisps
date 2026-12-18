/**
 * WP Links Page: shortcode builder.
 *
 * Turns the options chosen on the Shortcode page into a [wp_links_page]
 * shortcode. Which tiles look selected is handled in CSS.
 */
( function () {
	'use strict';

	var root = document.getElementById( 'wplf-sb' );
	var output = document.getElementById( 'final-shortcode' );
	var textCss = {
		bold: 'font-weight: bold; ',
		italic: 'font-style: italic; ',
		underline: 'text-decoration: underline; '
	};
	var imageCss = {
		border: 'border: 3px solid black; ',
		shadow: 'box-shadow: 0 5px 10px 0 rgba(0,0,0,0.2),0 5px 15px 0 rgba(0,0,0,0.19);'
	};

	if ( ! root || ! output ) {
		return;
	}

	function checked( name ) {
		return Array.prototype.map.call( root.querySelectorAll( 'input[name="' + name + '"]:checked' ), function ( input ) {
			return input.value;
		} );
	}

	function choice( name ) {
		return checked( name )[ 0 ] || '';
	}

	function wholeNumber( name ) {
		var input = root.querySelector( 'input[name="' + name + '"]' );
		var value = input ? parseInt( input.value, 10 ) : NaN;

		return value > 0 ? value : 0;
	}

	// CSS for the title or the description: prefix is "wplf-title" or "wplf-desc".
	function textStyle( prefix ) {
		var css = '';
		var size = wholeNumber( prefix + '-size' );
		var align = choice( prefix + '-align' );

		checked( prefix + '-style' ).forEach( function ( value ) {
			css += textCss[ value ] || '';
		} );
		if ( size ) {
			css += 'font-size: ' + size + 'px; ';
		}
		if ( align ) {
			css += 'text-align: ' + align;
		}
		return css.trim();
	}

	function build() {
		var shortcode = '[wp_links_page';
		var display = choice( 'wplf-display' );

		function add( attribute, value ) {
			if ( value ) {
				shortcode += ' ' + attribute + '="' + value + '"';
			}
		}

		add( 'display', display );
		if ( 'list' !== display ) {
			add( 'cols', choice( 'wplf-columns' ) );
		}
		add( 'category', checked( 'wplf-category' ).join( ',' ) );
		add( 'orderby', choice( 'wplf-orderby' ) );
		add( 'order', choice( 'wplf-order' ) );
		add( 'img_size', choice( 'wplf-image-size' ) );
		add( 'img_style', checked( 'wplf-image-style' ).map( function ( value ) {
			return imageCss[ value ] || '';
		} ).join( '' ).trim() );
		add( 'title_style', textStyle( 'wplf-title' ) );
		add( 'desc', choice( 'wplf-desc' ) );
		add( 'description_link', choice( 'wplf-description_link' ) );
		add( 'desc_style', textStyle( 'wplf-desc' ) );

		output.value = shortcode + ']';
	}

	root.addEventListener( 'change', build );
	root.addEventListener( 'input', build );
	output.addEventListener( 'focus', function () {
		output.select();
	} );
	build();
}() );
