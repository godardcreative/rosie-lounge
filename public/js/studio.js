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
	var fileMeta = document.getElementById( 'rls-file-meta' );
	var driveInput = document.getElementById( 'rls-drive' );
	var panels = {
		drive: document.getElementById( 'rls-panel-drive' ),
		phone: document.getElementById( 'rls-panel-phone' ),
	};
	var SOURCE_KEY = 'rosieLoungeStudio:source';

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
					[].concat( value[ k ] ).forEach( function ( v ) {
						body.append( key + '[' + k + '][]', v );
					} );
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

	function tapToClear( radio ) {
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
	}

	document.querySelectorAll( '.rls-chips .rls-chip input[type="radio"]' ).forEach( tapToClear );

	// ---- "+ New": add a choice to a group, then pick it. ----

	document.querySelectorAll( '.rls-chips[data-tax]' ).forEach( function ( group ) {
		var addBtn = group.querySelector( '.rls-chip-add' );
		var panel = group.querySelector( '.rls-new' );
		if ( ! addBtn || ! panel ) {
			return;
		}
		var input = panel.querySelector( '.rls-new__input' );
		var save = panel.querySelector( '.rls-new__save' );
		var tax = group.getAttribute( 'data-tax' );
		var multi = group.getAttribute( 'data-multi' ) === '1';

		addBtn.addEventListener( 'click', function () {
			var open = panel.hidden;
			panel.hidden = ! open;
			addBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				input.focus();
			}
		} );

		function pick( termId, name ) {
			var existing = group.querySelector( 'input[value="' + termId + '"]' );
			if ( ! existing ) {
				var label = document.createElement( 'label' );
				label.className = 'rls-chip';
				existing = document.createElement( 'input' );
				existing.type = multi ? 'checkbox' : 'radio';
				existing.name = 'terms[' + tax + ']' + ( multi ? '[]' : '' );
				existing.value = String( termId );
				var span = document.createElement( 'span' );
				span.textContent = name;
				label.appendChild( existing );
				label.appendChild( span );
				addBtn.parentNode.insertBefore( label, addBtn );
				if ( ! multi ) {
					tapToClear( existing );
				}
			}
			existing.checked = true;
		}

		function submitNew() {
			var name = ( input.value || '' ).trim();
			if ( ! name ) {
				fail( t.needName );
				return;
			}
			show( errorEl, false );
			save.disabled = true;
			post( 'rosie_lounge_quick_term', { taxonomy: tax, name: name } )
				.then( function ( res ) {
					pick( res.termId, res.name );
					input.value = '';
					panel.hidden = true;
					addBtn.setAttribute( 'aria-expanded', 'false' );
				} )
				.catch( function ( err ) {
					fail( err.message );
				} )
				.then( function () {
					save.disabled = false;
				} );
		}

		save.addEventListener( 'click', submitNew );
		input.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Enter' ) {
				event.preventDefault();
				submitNew();
			}
		} );
	} );

	function sizeLabel( bytes ) {
		if ( bytes > 1073741824 ) {
			return ( bytes / 1073741824 ).toFixed( 1 ) + ' GB';
		}
		return Math.max( 1, Math.round( bytes / 1048576 ) ) + ' MB';
	}

	// ---- Where the video comes from: Google Drive (default) or this phone. ----

	function currentSource() {
		var picked = form.querySelector( 'input[name="source"]:checked' );
		return picked ? picked.value : 'drive';
	}

	function showSource( source ) {
		show( panels.drive, source === 'drive' );
		show( panels.phone, source === 'phone' );
		try {
			window.localStorage.setItem( SOURCE_KEY, source );
		} catch ( e ) {}
	}

	( function () {
		var saved = null;
		try {
			saved = window.localStorage.getItem( SOURCE_KEY );
		} catch ( e ) {}
		var radio = saved && form.querySelector( 'input[name="source"][value="' + saved + '"]' );
		if ( radio ) {
			radio.checked = true;
		}
		showSource( currentSource() );
	} )();

	form.querySelectorAll( 'input[name="source"]' ).forEach( function ( radio ) {
		radio.addEventListener( 'change', function () {
			showSource( currentSource() );
		} );
	} );

	function minutesLabel( seconds ) {
		return Math.max( 1, Math.round( seconds / 60 ) ) + ' ' + t.minutes;
	}

	fileInput.addEventListener( 'change', function () {
		var file = fileInput.files && fileInput.files[ 0 ];
		show( fileMeta, false );
		fileMeta.classList.remove( 'rls-hint--warn' );
		if ( ! file ) {
			return;
		}
		fileText.textContent = file.name;
		picker.classList.add( 'has-file' );

		var parts = [ sizeLabel( file.size ) ];
		var big = file.size > 2147483648;
		function render() {
			fileMeta.textContent = parts.join( ' · ' ) + ( big ? '. ' + t.bigFile : '' );
			fileMeta.classList.toggle( 'rls-hint--warn', big );
			show( fileMeta, true );
		}
		render();

		// Read the length without loading the whole video.
		try {
			var probe = document.createElement( 'video' );
			var src = URL.createObjectURL( file );
			probe.preload = 'metadata';
			probe.onloadedmetadata = function () {
				if ( isFinite( probe.duration ) && probe.duration > 0 ) {
					parts.push( minutesLabel( probe.duration ) );
					if ( probe.videoWidth && probe.videoHeight ) {
						parts.push( Math.min( probe.videoWidth, probe.videoHeight ) + 'p' );
					}
					render();
				}
				URL.revokeObjectURL( src );
			};
			probe.onerror = function () {
				URL.revokeObjectURL( src );
			};
			probe.src = src;
		} catch ( e ) {}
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
			var m = /^terms\[([^\]]+)\](\[\])?$/.exec( name );
			if ( m && value ) {
				terms[ m[ 1 ] ] = terms[ m[ 1 ] ] || [];
				terms[ m[ 1 ] ].push( value );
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
			source: currentSource(),
			drive_link: ( driveInput.value || '' ).trim(),
		};
	}

	function setProgress( percent ) {
		bar.style.width = percent + '%';
		pct.textContent = percent + '%';
	}

	function finish( postId, when, fromDrive ) {
		uploading = false;
		releaseScreen();
		show( progress, false );
		show( done, true );
		doneTitle.textContent = fromDrive ? t.copying : t.processing;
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

		if ( values.source === 'drive' ) {
			if ( ! values.drive_link ) {
				fail( t.needLink );
				return;
			}
			show( form, false );
			show( progress, true );
			progressTitle.textContent = t.checking;
			note.textContent = '';
			pct.textContent = '';
			bar.parentNode.hidden = true;
			window.scrollTo( 0, 0 );
			post( 'rosie_lounge_quick_create', values )
				.then( function ( res ) {
					finish( res.postId, values.when, true );
				} )
				.catch( function ( err ) {
					show( progress, false );
					bar.parentNode.hidden = false;
					show( form, true );
					fail( err.message );
				} );
			return;
		}

		bar.parentNode.hidden = false;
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
