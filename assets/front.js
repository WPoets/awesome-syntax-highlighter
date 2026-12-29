( function () {
	'use strict';
	var text = window.awxhText || { copy: 'Copy', copied: 'Copied', failed: 'Press Ctrl+C' };

	function select( node ) {
		var range = document.createRange();
		range.selectNodeContents( node );
		var selection = window.getSelection();
		selection.removeAllRanges();
		selection.addRange( range );
	}

	function add( pre ) {
		if ( pre.parentNode.classList.contains( 'awxh-wrap' ) ) {
			return;
		}
		var wrap = document.createElement( 'div' );
		var button = document.createElement( 'button' );
		wrap.className = 'awxh-wrap';
		button.type = 'button';
		button.className = 'awxh-copy';
		button.textContent = text.copy;
		button.setAttribute( 'aria-live', 'polite' );
		pre.parentNode.insertBefore( wrap, pre );
		wrap.appendChild( pre );
		wrap.appendChild( button );

		button.addEventListener( 'click', function () {
			var code = pre.querySelector( 'code' );
			function done( label ) {
				button.textContent = label;
				setTimeout( function () { button.textContent = text.copy; }, 2000 );
			}
			// The clipboard API needs HTTPS; otherwise select the code for a manual copy.
			if ( ! navigator.clipboard ) {
				select( code );
				done( text.failed );
				return;
			}
			navigator.clipboard.writeText( code.textContent ).then(
				function () { done( text.copied ); },
				function () { select( code ); done( text.failed ); }
			);
		} );
	}

	// Call window.awxhInit( element ) after loading content with JavaScript.
	window.awxhInit = function ( root ) {
		( root || document ).querySelectorAll( 'pre.awxh' ).forEach( add );
	};
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { window.awxhInit(); } );
	} else {
		window.awxhInit();
	}
} )();
