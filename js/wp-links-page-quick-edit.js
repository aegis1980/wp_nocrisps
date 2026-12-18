/* global jQuery, inlineEditPost, wplfAdmin */
/**
 * WP Links Page: Quick Edit on the links list.
 *
 * Fills the Link Display and Description fields (added with the
 * quick_edit_custom_box hook) from the data printed with each row.
 */
( function ( $ ) {
	'use strict';

	if ( 'undefined' === typeof inlineEditPost ) {
		return;
	}

	var i18n = ( window.wplfAdmin && window.wplfAdmin.i18n ) || {};
	var coreEdit = inlineEditPost.edit;

	inlineEditPost.edit = function ( id ) {
		var postId = 0;
		var $row;
		var $data;

		coreEdit.apply( this, arguments );

		if ( 'object' === typeof id ) {
			postId = parseInt( this.getId( id ), 10 );
		}
		if ( ! postId ) {
			return;
		}

		$row = $( '#edit-' + postId );
		$data = $( '#inline_' + postId );
		$row.find( 'input[name="wplp_display"]' ).val( $data.find( '.wplp_display' ).text() );
		$row.find( 'textarea[name="wplf_description"]' ).val( $data.find( '.wplf_description' ).text() );
	};

	$( function () {
		// For a link, the post title is its URL. Found by field, not by label text, so it works in any language.
		if ( i18n.linkUrl ) {
			$( '#inline-edit input.ptitle' ).closest( 'label' ).find( '.title' ).text( i18n.linkUrl );
		}
	} );
}( jQuery ) );
