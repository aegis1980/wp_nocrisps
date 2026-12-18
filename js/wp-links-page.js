/* global jQuery, wplfAdmin, wp */
/**
 * WP Links Page: link edit screen and the "Update Screenshots" button.
 *
 * Screenshots are fetched by the server (admin-ajax); this script only asks
 * for them and shows the outcome. While the screenshot service is still
 * rendering a page the server answers "pending" and the request is repeated.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.wplfAdmin || {};
	var i18n = cfg.i18n || {};
	var retryDelay = cfg.retryDelay || 4000;
	var maxAttempts = cfg.maxAttempts || 15;

	function normalizeUrl( url ) {
		url = String( url || '' ).trim();
		if ( url && ! /^https?:\/\//i.test( url ) ) {
			url = 'https://' + url.replace( /^\/+/, '' );
		}
		return url;
	}

	// Works for a JSON body ({success:false,data:{message}}) and for a failed jqXHR.
	function errorMessage( response ) {
		var body = response && response.responseJSON ? response.responseJSON : response;
		return body && body.data && body.data.message ? body.data.message : i18n.error;
	}

	function format( template ) {
		var args = arguments;
		return String( template ).replace( /%(\d)\$d/g, function ( match, index ) {
			return args[ index ];
		} );
	}

	/*
	 * Link edit screen.
	 */
	function initEditScreen() {
		var $box = $( '#wplp_screenshot' );
		if ( ! $box.length ) {
			return;
		}

		var $title = $box.find( '#title' );
		var $display = $( 'input#wplp_display' );
		var $screenshotUrl = $( '#wplp_screenshot_url' );
		var $image = $box.find( 'img.wplp_featured' );
		var $loading = $box.find( '.wplp_loading' );
		var $status = $box.find( '.wplf-screenshot-status' );
		var $featured = $( '#wplp_featured_image' );
		var $media = $( '#wplp_media_image' );
		var $generate = $box.find( '.set-featured-screenshot' );
		var $keep = $( '#wplp_no_update' );
		var run = 0; // Only the most recent request may touch the UI.
		var timer = null;
		var frame = null;

		function setStatus( text, type ) {
			$status.text( text || '' ).removeClass( 'is-error is-success' );
			if ( type ) {
				$status.addClass( 'is-' + type );
			}
		}

		function setBusy( busy ) {
			$generate.prop( 'disabled', busy ).text( busy ? i18n.pleaseWait : i18n.generate );
			$loading.prop( 'hidden', ! busy );
			$image.prop( 'hidden', busy || ! $image.attr( 'src' ) );
		}

		function cancel() {
			run++;
			window.clearTimeout( timer );
		}

		function generate() {
			var url = normalizeUrl( $title.val() );
			var screenshotUrl = normalizeUrl( $screenshotUrl.val() );
			var current;

			cancel();
			current = run;

			if ( ! url && ! screenshotUrl ) {
				setBusy( false );
				setStatus( i18n.enterUrl, 'error' );
				return;
			}

			setBusy( true );
			setStatus( i18n.generating );

			( function attempt( n ) {
				$.post( cfg.ajaxUrl, {
					action: 'wplf_generate_screenshot',
					nonce: cfg.nonce,
					post_id: $( '#post_ID' ).val(),
					url: url,
					screenshot_url: screenshotUrl
				} )
					.done( function ( response ) {
						var data = response && response.data ? response.data : {};

						if ( current !== run ) {
							return;
						}
						if ( response && response.success && 'ok' === data.status ) {
							$image.attr( 'src', data.src );
							$featured.val( data.id );
							$media.val( 'false' );
							setBusy( false );
							setStatus( i18n.done, 'success' );
							return;
						}
						if ( response && response.success && 'pending' === data.status ) {
							if ( n >= maxAttempts ) {
								setBusy( false );
								setStatus( i18n.timeout, 'error' );
								return;
							}
							setStatus( String( i18n.waiting ).replace( '%d', n + 1 ) );
							timer = window.setTimeout( function () {
								attempt( n + 1 );
							}, retryDelay );
							return;
						}
						setBusy( false );
						setStatus( errorMessage( response ), 'error' );
					} )
					.fail( function ( xhr ) {
						if ( current !== run ) {
							return;
						}
						setBusy( false );
						setStatus( errorMessage( xhr ), 'error' );
					} );
			}( 1 ) );
		}

		// Leaving the URL field: tidy the address and fetch its screenshot.
		$title.on( 'change', function () {
			var typed = String( $title.val() || '' ).trim();
			var url = normalizeUrl( typed );

			$title.val( url );
			if ( typed && ! $display.val() ) {
				$display.val( typed );
			}
			// Do not replace an image the user asked to keep or picked themselves.
			if ( url && ! $keep.prop( 'checked' ) && 'true' !== $media.val() ) {
				generate();
			}
		} );

		$generate.on( 'click', function ( event ) {
			event.preventDefault();
			generate();
		} );

		// "Choose Image": use a media library image instead of a screenshot.
		$box.find( '.set-featured-thumbnail' ).on( 'click', function ( event ) {
			event.preventDefault();
			if ( ! window.wp || ! wp.media ) {
				return;
			}
			if ( ! frame ) {
				frame = wp.media( {
					title: i18n.mediaTitle,
					button: { text: i18n.mediaButton },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();

					cancel();
					$image.attr( 'src', attachment.url );
					$featured.val( attachment.id );
					$media.val( 'true' );
					setBusy( false );
					setStatus( i18n.imageChosen, 'success' );
				} );
			}
			frame.open();
		} );
	}

	/*
	 * Links list: "Update Screenshots".
	 *
	 * Links are refreshed two at a time rather than all at once, so a long
	 * list does not flood the server.
	 */
	function initBulkUpdate() {
		var $button = $( '#update-screenshots' );
		var $progress = $( '#wplf-progress' );
		var $label = $( '.wplf-progress-label' );

		if ( ! $button.length ) {
			return;
		}

		$button.on( 'click', function ( event ) {
			var queue = String( $button.data( 'total' ) || '' ).split( ',' ).filter( Boolean ).map( function ( id ) {
				return { id: id, tries: 0 };
			} );
			var total = queue.length;
			var finished = 0;
			var active = 0;
			var counts = { ok: 0, skipped: 0, failed: 0 };
			var firstError = '';

			event.preventDefault();
			if ( ! total ) {
				return;
			}

			$button.prop( 'disabled', true ).text( i18n.pleaseWait );
			$progress.prop( 'hidden', false ).val( 0 );
			$label.text( format( i18n.progress, 0, total ) );

			function settle( outcome, message ) {
				counts[ outcome ]++;
				finished++;
				if ( message && ! firstError ) {
					firstError = message;
				}
				$progress.val( Math.round( finished / total * 100 ) );
				$label.text( format( i18n.progress, finished, total ) );

				if ( finished === total ) {
					$button.prop( 'disabled', false ).text( i18n.update );
					$label.text( format( i18n.summary, counts.ok, counts.skipped, counts.failed ) + ( firstError ? ' ' + firstError : '' ) );
					if ( counts.ok && ! counts.failed ) {
						window.location.reload();
					}
				}
			}

			function pump() {
				while ( active < 2 && queue.length ) {
					refresh( queue.shift() );
				}
			}

			function refresh( item ) {
				active++;
				$.post( cfg.ajaxUrl, {
					action: 'wplf_ajax_update_screenshots',
					nonce: cfg.nonce,
					id: item.id
				} )
					.done( function ( response ) {
						var data = response && response.data ? response.data : {};

						if ( response && response.success && 'pending' === data.status ) {
							item.tries++;
							if ( item.tries < maxAttempts ) {
								window.setTimeout( function () {
									queue.push( item );
									pump();
								}, retryDelay );
							} else {
								settle( 'failed', i18n.timeout );
							}
						} else if ( response && response.success ) {
							settle( 'skipped' === data.status ? 'skipped' : 'ok' );
						} else {
							settle( 'failed', errorMessage( response ) );
						}
					} )
					.fail( function ( xhr ) {
						settle( 'failed', errorMessage( xhr ) );
					} )
					.always( function () {
						active--;
						pump();
					} );
			}

			pump();
		} );
	}

	$( function () {
		initEditScreen();
		initBulkUpdate();
	} );
}( jQuery ) );
