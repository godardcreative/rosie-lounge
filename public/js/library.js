( function () {
	'use strict';

	// Filter dropdowns apply as soon as one changes.
	document.querySelectorAll( '[data-rl-autosubmit]' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			if ( select.form ) {
				select.form.submit();
			}
		} );
	} );

	// On a phone the four dropdowns fold into one Filters button; on wider screens they stay open.
	var narrow = window.matchMedia( '(max-width: 640px)' );
	function fit() {
		document.querySelectorAll( '.rl-filters__more' ).forEach( function ( details ) {
			if ( narrow.matches ) {
				var chosen = Array.prototype.some.call( details.querySelectorAll( 'select' ), function ( s ) {
					return s.value !== '';
				} );
				details.open = chosen;
			} else {
				details.open = true;
			}
		} );
	}
	fit();
	if ( narrow.addEventListener ) {
		narrow.addEventListener( 'change', fit );
	}
} )();
