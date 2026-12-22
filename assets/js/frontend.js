/*! Linkora – frontend behaviour (expandable widgets). No dependencies. */
( function () {
	'use strict';

	function setOpen( root, open, viaKeyboard ) {
		var toggle = root.querySelector( '[data-lkra-toggle]' );
		var panel = root.querySelector( '.lkra__panel' );
		if ( ! toggle || ! panel ) {
			return;
		}
		root.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			panel.removeAttribute( 'inert' );
			if ( viaKeyboard ) {
				var first = panel.querySelector( 'a, button' );
				if ( first ) {
					first.focus();
				}
			}
		} else {
			panel.setAttribute( 'inert', '' );
		}
	}

	function init( root ) {
		if ( root.__lkra ) {
			return;
		}
		root.__lkra = true;

		var toggle = root.querySelector( '[data-lkra-toggle]' );
		var panel = root.querySelector( '.lkra__panel' );
		if ( ! toggle || ! panel ) {
			return;
		}
		panel.setAttribute( 'inert', '' );

		toggle.addEventListener( 'click', function ( e ) {
			setOpen( root, ! root.classList.contains( 'is-open' ), e.detail === 0 );
		} );

		root.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-lkra-close]' ) ) {
				setOpen( root, false );
				toggle.focus();
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && root.classList.contains( 'is-open' ) ) {
				setOpen( root, false );
				toggle.focus();
			}
		} );

		document.addEventListener( 'pointerdown', function ( e ) {
			if ( root.classList.contains( 'is-open' ) && ! root.contains( e.target ) ) {
				setOpen( root, false );
			}
		} );
	}

	function boot() {
		var roots = document.querySelectorAll( '[data-lkra-expand]' );
		for ( var i = 0; i < roots.length; i++ ) {
			init( roots[ i ] );
		}
	}

	window.linkoraInit = boot;

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
