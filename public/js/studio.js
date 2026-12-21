/* global RosieLoungeStudio, tus */
( function () {
	'use strict';

	var cfg = window.RosieLoungeStudio;
	if ( ! cfg || typeof tus === 'undefined' ) {
		return;
	}

	var form = document.getElementById( 'rls-form' );
	var fileInput = document.getElementById( 'rls-file' );
	var fileText = document.getElementById( 'rls-file-text' );
	var picker = document.querySelector( '.rls-picker' );
	var errorEl = document.getElementById( 'rls-error' );
	var progress = document.getElementById( 'rls-progress' );
	var progressTitle = document.getElementById( 'rls-progress-title' );
	var bar = document.getElementById( 'rls-bar' );
	var pct = document.getElementById( 'rls-pct' );
	var note = document.getElementById( 'rls-note' );
	var done = document.getElementById( 'rls-done' );
	var doneTitle = document.getElementById( 'rls-done-title' );
	var doneNote = document.getElementById( 'rls-done-note' );
	var viewLink = document.getElementById( 'rls-view' );
	var t = cfg.i18n;

	// 50 MB chunks: Cloudflare wants multiples of 256 KiB and at least 5 MB.
	var CHUNK = 52428800;
	var uploading = false;
	var wakeLock = null;

	function show( el, on ) {
		el.hidden = ! on;
	}

	function fail( message ) {
		errorEl.textContent = message;
		show( errorEl, true );
		errorEl.scrollIntoView( { block: 'center' } );
	}

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data || {} ).forEach( function ( key ) {
			var value = data[ key ];
			if ( Array.isArray( value ) ) {
				value.forEach( function ( v ) {
					body.append( key + '[]', v );
				} );
			} else if ( value && typeof value === 'object' ) {
				Object.keys( value ).forEach( function ( k ) {
					body.append( key + '[' + k + ']', value[ k ] );
				} );
			} else {
				body.append( key, value );
			}
		} );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( res ) {
				return res.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( json && json.data && json.data.message ? json.data.message : 'Request failed' );
				}
				return json.data;
			} );
	}

	// ---- Keep the screen awake while uploading (iPhone Safari pauses uploads when it locks). ----

	function holdScreen() {
		if ( ! ( 'wakeLock' in navigator ) ) {
			return;
		}
		navigator.wakeLock.request( 'screen' ).then( function ( lock ) {
			wakeLock = lock;
		} ).catch( function () {} );
	}

	function releaseScreen() {
		if ( wakeLock ) {
			wakeLock.release().catch( function () {} );
			wakeLock = null;
		}
	}

	document.addEventListener( 'visibilitychange', function () {
		if ( uploading && document.visibilityState === 'visible' ) {
			holdScreen();
		}
	} );

	// ---- Picking: chips you can tap again to clear, and the file name. ----

	document.querySelectorAll( '.rls-chip input[type="radio"]' ).forEach( function ( radio ) {
		var wasOn = false;
		radio.addEventListener( 'pointerdown', function () {
			wasOn = radio.checked;
		} );
		radio.addEventListener( 'click', function () {
			if ( wasOn ) {
				radio.checked = false;
			}
			wasOn = false;
		} );
	} );

	function sizeLabel( bytes ) {
		if ( bytes > 1073741824 ) {
			return ( bytes / 1073741824 ).toFixed( 1 ) + ' GB';
		}
		return Math.max( 1, Math.round( bytes / 1048576 ) ) + ' MB';
	}

	fileInput.addEventListener( 'change', function () {
		var file = fileInput.files && fileInput.files[ 0 ];
		if ( file ) {
			fileText.textContent = file.name + ' · ' + sizeLabel( file.size );
			picker.classList.add( 'has-file' );
		}
	} );

	// ---- Remembering an upload, so choosing the same video again resumes it. ----

	function key( file ) {
		return 'rosieLoungeStudio:' + file.name + ':' + file.size + ':' + file.lastModified;
	}

	function remember( file, value ) {
		try {
			if ( value ) {
				window.localStorage.setItem( key( file ), JSON.stringify( value ) );
			} else {
				window.localStorage.removeItem( key( file ) );
			}
		} catch ( e ) {}
	}

	function recall( file ) {
		try {
			var raw = window.localStorage.getItem( key( file ) );
			return raw ? JSON.parse( raw ) : null;
		} catch ( e ) {
			return null;
		}
	}

	// ---- The upload. ----

	function collect() {
		var data = new FormData( form );
		var terms = {};
		var spaces = [];
		data.forEach( function ( value, name ) {
			var m = /^terms\[(.+)\]$/.exec( name );
			if ( m && value ) {
				terms[ m[ 1 ] ] = value;
			}
			if ( name === 'spaces[]' ) {
				spaces.push( value );
			}
		} );
		return {
			title: ( data.get( 'title' ) || '' ).toString().trim(),
			when: ( data.get( 'when' ) || 'publish' ).toString(),
			terms: terms,
			spaces: spaces,
		};
	}

	function setProgress( percent ) {
		bar.style.width = percent + '%';
		pct.textContent = percent + '%';
	}

	function finish( postId, when ) {
		uploading = false;
		releaseScreen();
		show( progress, false );
		show( done, true );
		doneTitle.textContent = t.processing;
		doneNote.textContent = when === 'publish' ? t.goLive : t.drafted;

		var tries = 0;
		function check( lock ) {
			tries++;
			post( 'rosie_lounge_quick_status', { post_id: postId, lock: lock ? '1' : '' } )
				.then( function ( res ) {
					if ( res.published && res.status === 'ready' ) {
						doneTitle.textContent = t.live;
						doneNote.textContent = '';
						viewLink.href = res.url;
						show( viewLink, true );
						return;
					}
					if ( res.status === 'ready' && when !== 'publish' ) {
						return;
					}
					if ( tries < 40 ) {
						window.setTimeout( function () {
							check( false );
						}, 15000 );
					}
				} )
				.catch( function () {} );
		}
		check( true );
	}

	function send( file, saved, when, isRetry ) {
		var upload = new tus.Upload( file, {
			uploadUrl: saved.uploadUrl,
			chunkSize: CHUNK,
			retryDelays: [ 0, 3000, 10000, 30000, 60000 ],
			metadata: { filename: file.name, filetype: file.type },
			onProgress: function ( sent, total ) {
				setProgress( total ? Math.floor( ( sent / total ) * 100 ) : 0 );
			},
			onError: function () {
				if ( ! isRetry ) {
					// The saved upload link may have expired. Get a fresh one for the same class, once.
					fresh( file, saved.postId, when, true );
					return;
				}
				uploading = false;
				releaseScreen();
				show( progress, false );
				show( form, true );
				fail( t.paused );
			},
			onSuccess: function () {
				remember( file, null );
				setProgress( 100 );
				finish( saved.postId, when );
			},
		} );
		upload.start();
	}

	function fresh( file, postId, when, isRetry ) {
		post( 'rosie_lounge_create_upload', { post_id: postId, size: String( file.size ), name: file.name } )
			.then( function ( res ) {
				var saved = { postId: postId, uploadUrl: res.uploadUrl, when: when };
				remember( file, saved );
				progressTitle.textContent = t.uploading;
				send( file, saved, when, !! isRetry );
			} )
			.catch( function ( err ) {
				uploading = false;
				releaseScreen();
				show( progress, false );
				show( form, true );
				fail( err.message );
			} );
	}

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		show( errorEl, false );

		var values = collect();
		var file = fileInput.files && fileInput.files[ 0 ];
		if ( ! values.title ) {
			fail( t.needTitle );
			return;
		}
		if ( ! file ) {
			fail( t.needVideo );
			return;
		}

		uploading = true;
		holdScreen();
		show( form, false );
		show( progress, true );
		progressTitle.textContent = t.creating;
		note.textContent = t.keepOpen;
		setProgress( 0 );
		window.scrollTo( 0, 0 );

		var saved = recall( file );
		if ( saved && saved.postId && saved.uploadUrl ) {
			// Same video chosen again: pick up the earlier upload and its class.
			progressTitle.textContent = t.uploading;
			send( file, saved, saved.when || values.when, false );
			return;
		}

		post( 'rosie_lounge_quick_create', values )
			.then( function ( res ) {
				fresh( file, res.postId, values.when, false );
			} )
			.catch( function ( err ) {
				uploading = false;
				releaseScreen();
				show( progress, false );
				show( form, true );
				fail( err.message );
			} );
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( uploading ) {
			event.preventDefault();
			event.returnValue = t.leave;
			return t.leave;
		}
	} );
} )();
