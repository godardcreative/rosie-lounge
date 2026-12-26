/* global RosieLounge, tus */
( function () {
	'use strict';

	var box = document.querySelector( '.rosie-lounge-video' );
	if ( ! box || typeof tus === 'undefined' ) {
		return;
	}

	var postId     = box.getAttribute( 'data-post-id' );
	var input      = box.querySelector( '#rosie-lounge-file' );
	var progress   = box.querySelector( '.rosie-lounge-video__progress' );
	var statusEl   = box.querySelector( '.rosie-lounge-video__status' );
	var refreshBtn = box.querySelector( '.rosie-lounge-video__refresh' );
	var uploading  = false;
	var pollTimer  = null;

	// 50 MB chunks: Cloudflare wants multiples of 256 KiB and at least 5 MB.
	var CHUNK = 52428800;

	function say( text ) {
		statusEl.textContent = text;
	}

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', RosieLounge.nonce );
		body.append( 'post_id', postId );
		Object.keys( data || {} ).forEach(
			function ( key ) {
				body.append( key, data[ key ] );
			}
		);
		return fetch( RosieLounge.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then(
				function ( res ) {
					return res.json();
				}
			)
			.then(
				function ( json ) {
					if ( ! json || ! json.success ) {
							throw new Error( json && json.data && json.data.message ? json.data.message : 'Request failed' );
					}
					return json.data;
				}
			);
	}

	function storageKey( file ) {
		return 'rosieLounge:' + postId + ':' + file.name + ':' + file.size + ':' + file.lastModified;
	}

	function remember( file, value ) {
		try {
			if ( value ) {
				window.localStorage.setItem( storageKey( file ), JSON.stringify( value ) );
			} else {
				window.localStorage.removeItem( storageKey( file ) );
			}
		} catch ( e ) {
		}
	}

	function recall( file ) {
		try {
			var raw = window.localStorage.getItem( storageKey( file ) );
			return raw ? JSON.parse( raw ) : null;
		} catch ( e ) {
			return null;
		}
	}

	function setThumb( url ) {
		if ( ! url ) {
			return;
		}
		var current   = box.querySelector( '.rosie-lounge-video__thumb' );
		var img       = document.createElement( 'img' );
		img.className = 'rosie-lounge-video__thumb';
		img.alt       = '';
		img.src       = url;
		current.parentNode.replaceChild( img, current );
	}

	function refresh( lock ) {
		return post( 'rosie_lounge_refresh_video', { lock: lock ? '1' : '' } ).then(
			function ( data ) {
				if ( data.status === 'ready' ) {
						say( RosieLounge.i18n.ready + ( data.duration ? ' ' + data.duration : '' ) );
						setThumb( data.thumbnail );
						stopPolling();
				} else if ( data.status === 'error' ) {
					say( RosieLounge.i18n.failed );
					stopPolling();
				} else {
					say( RosieLounge.i18n.processing );
				}
				return data;
			}
		);
	}

	function startPolling() {
		stopPolling();
		pollTimer = window.setInterval(
			function () {
				refresh( false ).catch( function () {} );
			},
			15000
		);
	}

	function stopPolling() {
		if ( pollTimer ) {
			window.clearInterval( pollTimer );
			pollTimer = null;
		}
	}

	function begin( file, saved, isRetry ) {
		var upload = new tus.Upload(
			file,
			{
				uploadUrl: saved.uploadUrl,
				chunkSize: CHUNK,
				retryDelays: [ 0, 3000, 10000, 30000, 60000 ],
				removeFingerprintOnSuccess: true,
				metadata: { filename: file.name, filetype: file.type },
				onProgress: function ( sent, total ) {
					var pct        = total ? Math.floor( ( sent / total ) * 100 ) : 0;
					progress.value = pct;
					say( RosieLounge.i18n.uploading + ' ' + pct + '%' );
				},
				onError: function () {
					if ( ! isRetry ) {
						// The saved upload link may have expired. Start a fresh one, once.
						remember( file, null );
						fresh( file, true );
						return;
					}
					uploading = false;
					say( RosieLounge.i18n.failed );
				},
				onSuccess: function () {
					uploading = false;
					remember( file, null );
					progress.value = 100;
					say( RosieLounge.i18n.processing );
					refreshBtn.disabled = false;
					refresh( true ).catch( function () {} );
					startPolling();
				},
			}
		);
		upload.start();
	}

	function fresh( file, isRetry ) {
		post( 'rosie_lounge_create_upload', { size: String( file.size ), name: file.name } )
			.then(
				function ( data ) {
					var saved = { uploadUrl: data.uploadUrl, uid: data.uid };
					remember( file, saved );
					begin( file, saved, ! ! isRetry );
				}
			)
			.catch(
				function ( err ) {
					uploading = false;
					say( err.message );
				}
			);
	}

	input.addEventListener(
		'change',
		function () {
			var file = input.files && input.files[ 0 ];
			if ( ! file ) {
				return;
			}
			if ( box.getAttribute( 'data-saved' ) !== '1' ) {
				say( RosieLounge.i18n.saveFirst );
				input.value = '';
				return;
			}
			uploading       = true;
			progress.hidden = false;
			progress.value  = 0;
			var saved       = recall( file );
			if ( saved && saved.uploadUrl ) {
				begin( file, saved, false );
			} else {
				fresh( file, false );
			}
		}
	);

	refreshBtn.addEventListener(
		'click',
		function () {
			refresh( false ).catch(
				function ( err ) {
					say( err.message );
				}
			);
		}
	);

	window.addEventListener(
		'beforeunload',
		function ( event ) {
			if ( uploading ) {
				event.preventDefault();
				event.returnValue = RosieLounge.i18n.leave;
				return RosieLounge.i18n.leave;
			}
		}
	);

	var driveInput = box.querySelector( '#rosie-lounge-drive' );
	var driveBtn   = box.querySelector( '.rosie-lounge-video__drive-go' );
	driveBtn.addEventListener(
		'click',
		function () {
			var link = ( driveInput.value || '' ).trim();
			if ( ! link ) {
				say( RosieLounge.i18n.needLink );
				return;
			}
			if ( box.getAttribute( 'data-saved' ) !== '1' ) {
				say( RosieLounge.i18n.saveFirst );
				return;
			}
			driveBtn.disabled = true;
			say( RosieLounge.i18n.checking );
			post( 'rosie_lounge_drive_copy', { drive_link: link } )
				.then(
					function () {
						say( RosieLounge.i18n.copying );
						refreshBtn.disabled = false;
						driveInput.value    = '';
						startPolling();
					}
				)
				.catch(
					function ( err ) {
						say( err.message );
					}
				)
				.then(
					function () {
						driveBtn.disabled = false;
					}
				);
		}
	);

	if ( box.getAttribute( 'data-status' ) === 'processing' || box.getAttribute( 'data-status' ) === 'uploading' ) {
		startPolling();
	}
} )();
