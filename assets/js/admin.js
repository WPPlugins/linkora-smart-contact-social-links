/*! Linkora – admin application (vanilla JS, no build step). */
( function () {
	'use strict';

	const A = window.linkoraAdmin || {};
	const { __, sprintf } = ( window.wp && window.wp.i18n ) || {
		__: ( s ) => s,
		sprintf: ( s, ...a ) => s.replace( /%(\d\$)?[sd]/g, () => a.shift() ),
	};

	/* =====================================================================
	 * Helpers
	 * ================================================================== */

	const $ = ( sel, ctx = document ) => ctx.querySelector( sel );
	const $$ = ( sel, ctx = document ) => Array.from( ctx.querySelectorAll( sel ) );

	const esc = ( s ) =>
		String( s ?? '' ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );

	function toast( message, type = 'success' ) {
		const host = $( '.lkra-toasts' );
		if ( ! host ) {
			return;
		}
		const t = document.createElement( 'div' );
		t.className = 'lkra-toast lkra-toast--' + type;
		t.setAttribute( 'role', type === 'error' ? 'alert' : 'status' );
		t.textContent = message;
		host.appendChild( t );
		requestAnimationFrame( () => t.classList.add( 'is-in' ) );
		setTimeout( () => {
			t.classList.remove( 'is-in' );
			setTimeout( () => t.remove(), 300 );
		}, type === 'error' ? 6000 : 3200 );
	}

	async function api( path, opts = {} ) {
		const base = opts.base || A.rest;
		// With plain permalinks the REST root is "?rest_route=/…", so a query
		// string must be joined with "&".
		if ( base.indexOf( '?' ) !== -1 ) {
			path = path.replace( '?', '&' );
		}
		const res = await fetch( base + path, {
			method: opts.method || 'GET',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': A.nonce },
			body: opts.body ? JSON.stringify( opts.body ) : undefined,
		} );
		let data = null;
		try {
			data = await res.json();
		} catch ( e ) {
			data = null;
		}
		if ( ! res.ok ) {
			throw new Error( ( data && data.message ) || __( 'Request failed. Please try again.', 'linkora-smart-contact-social-links' ) );
		}
		return data;
	}

	function debounce( fn, ms ) {
		let t;
		return ( ...args ) => {
			clearTimeout( t );
			t = setTimeout( () => fn( ...args ), ms );
		};
	}

	/* Common UI: confirm buttons, copy buttons. */
	document.addEventListener( 'click', ( e ) => {
		const confirmBtn = e.target.closest( '[data-lkra-confirm]' );
		if ( confirmBtn && ! window.confirm( confirmBtn.getAttribute( 'data-lkra-confirm' ) ) ) {
			e.preventDefault();
			return;
		}
		const copy = e.target.closest( '[data-lkra-copy]' );
		if ( copy ) {
			const text = copy.getAttribute( 'data-lkra-copy' );
			const done = () => {
				const old = copy.textContent;
				copy.textContent = __( 'Copied!', 'linkora-smart-contact-social-links' );
				setTimeout( () => ( copy.textContent = old ), 1500 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( text ).then( done, () => window.prompt( __( 'Copy this:', 'linkora-smart-contact-social-links' ), text ) );
			} else {
				window.prompt( __( 'Copy this:', 'linkora-smart-contact-social-links' ), text );
			}
		}
	} );

	/* =====================================================================
	 * URL building (mirrors Linkora\Support\UrlBuilder)
	 * ================================================================== */

	const countryCode = ( iso ) => {
		const row = ( A.countries || [] ).find( ( c ) => c.iso === iso );
		return row ? row.code : '';
	};

	function intlDigits( number, country ) {
		number = String( number || '' ).trim();
		if ( ! number ) {
			return '';
		}
		let digits = number.replace( /\D/g, '' );
		const intl = number.startsWith( '+' ) || digits.startsWith( '00' );
		if ( intl ) {
			digits = digits.replace( /^0+/, '' );
		} else {
			const code = countryCode( country );
			if ( ! code ) {
				digits = digits.replace( /^0+/, '' );
			} else {
				if ( digits.startsWith( '0' ) ) {
					digits = digits.slice( 1 );
				}
				digits = code + digits;
			}
		}
		return digits.length >= 7 && digits.length <= 15 ? digits : '';
	}

	function cleanUrl( value ) {
		value = String( value || '' ).trim();
		if ( ! value ) {
			return '';
		}
		if ( ! /^[a-z][a-z0-9+.\-]*:/i.test( value ) && /^[a-z0-9\-]+(\.[a-z0-9\-]+)+(\/.*)?$/i.test( value ) ) {
			value = 'https://' + value;
		}
		const m = value.match( /^([a-z][a-z0-9+.\-]*):/i );
		if ( ! m || ! [ 'http', 'https', 'mailto', 'tel', 'sms' ].includes( m[ 1 ].toLowerCase() ) ) {
			return '';
		}
		if ( /^https?$/i.test( m[ 1 ] ) ) {
			try {
				const u = new URL( value );
				if ( ! u.hostname ) {
					return '';
				}
			} catch ( e ) {
				return '';
			}
		}
		return value;
	}

	function typeOf( link ) {
		const p = A.platforms && A.platforms[ link.platform ];
		return p ? p.type : 'url';
	}

	function hrefOf( link ) {
		switch ( typeOf( link ) ) {
			case 'whatsapp': {
				const d = intlDigits( link.value, link.country );
				if ( ! d ) {
					return '';
				}
				return 'https://wa.me/' + d + ( link.message && link.message.trim() ? '?text=' + encodeURIComponent( link.message.trim() ) : '' );
			}
			case 'phone': {
				const d = intlDigits( link.value, link.country );
				return d ? 'tel:+' + d : '';
			}
			case 'email': {
				const v = String( link.value || '' ).trim();
				if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( v ) ) {
					return '';
				}
				return 'mailto:' + v + ( link.subject && link.subject.trim() ? '?subject=' + encodeURIComponent( link.subject.trim() ) : '' );
			}
			case 'telegram': {
				const v = String( link.value || '' ).trim();
				const m = v.match( /^(?:https?:\/\/)?(?:www\.)?(?:t\.me|telegram\.me|telegram\.dog)\/(.+)$/i );
				if ( m ) {
					const path = m[ 1 ].replace( /[^A-Za-z0-9_/+\-]/g, '' );
					return path ? 'https://t.me/' + path : '';
				}
				const u = v.replace( /^@/, '' );
				return /^[A-Za-z0-9_]{4,32}$/.test( u ) ? 'https://t.me/' + u : '';
			}
			default:
				return cleanUrl( link.value );
		}
	}

	/* =====================================================================
	 * Manage Links
	 * ================================================================== */

	function linksApp( root ) {
		const P = A.platforms || {};
		const CATS = A.categories || {};

		const state = {
			links: ( A.links || [] ).map( ( l ) => ( { ...l } ) ),
			saved: '',
			q: '',
			cat: new URLSearchParams( location.search ).get( 'category' ) || 'all',
			status: 'all',
			open: null,
			selected: new Set(),
			media: { ...( A.mediaUrls || {} ) },
			dragId: null,
		};
		state.saved = JSON.stringify( state.links );

		const icons = {
			grip: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>',
			trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>',
			chevron: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>',
			warn: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>',
		};

		const dirty = () => JSON.stringify( state.links ) !== state.saved;
		const isCustom = ( l ) => l.platform === 'custom';
		const find = ( id ) => state.links.find( ( l ) => l.id === id );

		const nameOf = ( l ) => ( isCustom( l ) ? l.name || __( 'Custom link', 'linkora-smart-contact-social-links' ) : ( P[ l.platform ] || {} ).name || l.platform );
		const labelOf = ( l ) => l.label || nameOf( l );
		const colorOf = ( l ) => l.color || ( P[ l.platform ] || {} ).color || '#5B45F5';
		const catLabel = ( l ) => CATS[ l.category ] || l.category_label || l.category;

		function iconOf( l ) {
			if ( l.icon_type === 'svg' && l.icon_svg ) {
				return '<img alt="" src="data:image/svg+xml;charset=utf-8,' + encodeURIComponent( l.icon_svg.replace( /currentColor/g, '#ffffff' ) ) + '">';
			}
			if ( l.icon_type === 'media' && l.icon_media && state.media[ l.icon_media ] ) {
				return '<img alt="" src="' + esc( state.media[ l.icon_media ] ) + '">';
			}
			return isCustom( l ) ? A.customIcon : ( P[ l.platform ] || {} ).icon || A.customIcon;
		}

		function summary( l ) {
			const href = hrefOf( l );
			if ( ! href ) {
				return '<span class="lkra-warn">' + icons.warn + esc( l.value ? __( 'Not valid yet — check the value', 'linkora-smart-contact-social-links' ) : __( 'Not set up yet', 'linkora-smart-contact-social-links' ) ) + '</span>';
			}
			return esc( href.replace( /^https?:\/\//, '' ).replace( /^(tel|mailto):/, '' ).slice( 0, 80 ) );
		}

		function visible() {
			const q = state.q.trim().toLowerCase();
			return state.links.filter( ( l ) => {
				if ( state.cat !== 'all' && l.category !== state.cat ) {
					return false;
				}
				const on = l.enabled && !! hrefOf( l );
				if ( state.status === 'active' && ! on ) {
					return false;
				}
				if ( state.status === 'inactive' && on ) {
					return false;
				}
				if ( q ) {
					const hay = ( labelOf( l ) + ' ' + nameOf( l ) + ' ' + ( l.value || '' ) + ' ' + catLabel( l ) ).toLowerCase();
					return hay.includes( q );
				}
				return true;
			} );
		}

		/* ---------- rendering ---------- */

		function shell() {
			root.innerHTML = `
				<div class="lkra-card lkra-toolbar">
					<div class="lkra-toolbar__row">
						<label class="screen-reader-text" for="lkra-q">${ esc( __( 'Search links', 'linkora-smart-contact-social-links' ) ) }</label>
						<input id="lkra-q" type="search" class="lkra-input lkra-input--search" placeholder="${ esc( __( 'Search links…', 'linkora-smart-contact-social-links' ) ) }">
						<label class="screen-reader-text" for="lkra-status">${ esc( __( 'Status', 'linkora-smart-contact-social-links' ) ) }</label>
						<select id="lkra-status" class="lkra-select">
							<option value="all">${ esc( __( 'All statuses', 'linkora-smart-contact-social-links' ) ) }</option>
							<option value="active">${ esc( __( 'Active', 'linkora-smart-contact-social-links' ) ) }</option>
							<option value="inactive">${ esc( __( 'Inactive', 'linkora-smart-contact-social-links' ) ) }</option>
						</select>
					</div>
					<div class="lkra-chips" role="group" aria-label="${ esc( __( 'Filter by category', 'linkora-smart-contact-social-links' ) ) }"></div>
				</div>
				<div class="lkra-bulk" hidden>
					<label class="lkra-check"><input type="checkbox" data-bulk-all> <span data-bulk-count></span></label>
					<button type="button" class="lkra-btn lkra-btn--sm" data-bulk="enable">${ esc( __( 'Enable', 'linkora-smart-contact-social-links' ) ) }</button>
					<button type="button" class="lkra-btn lkra-btn--sm" data-bulk="disable">${ esc( __( 'Disable', 'linkora-smart-contact-social-links' ) ) }</button>
					<button type="button" class="lkra-btn lkra-btn--sm lkra-btn--danger" data-bulk="delete">${ esc( __( 'Delete', 'linkora-smart-contact-social-links' ) ) }</button>
				</div>
				<ul class="lkra-lrows" aria-label="${ esc( __( 'Links', 'linkora-smart-contact-social-links' ) ) }"></ul>
				<div class="lkra-savebar" hidden>
					<span>${ esc( __( 'You have unsaved changes.', 'linkora-smart-contact-social-links' ) ) }</span>
					<button type="button" class="lkra-btn lkra-btn--ghost" data-discard>${ esc( __( 'Discard', 'linkora-smart-contact-social-links' ) ) }</button>
					<button type="button" class="lkra-btn lkra-btn--primary" data-save>${ esc( __( 'Save changes', 'linkora-smart-contact-social-links' ) ) }</button>
				</div>
				<p class="lkra-help lkra-center">${ esc( __( 'Tip: drag the handle, or focus it and use the arrow keys, to reorder. The order here is the order visitors see.', 'linkora-smart-contact-social-links' ) ) }</p>`;
			root.removeAttribute( 'aria-busy' );
		}

		function renderChips() {
			const counts = { all: state.links.length };
			const custom = {};
			state.links.forEach( ( l ) => {
				counts[ l.category ] = ( counts[ l.category ] || 0 ) + 1;
				if ( ! CATS[ l.category ] ) {
					custom[ l.category ] = l.category_label || l.category;
				}
			} );
			const items = [ [ 'all', __( 'All', 'linkora-smart-contact-social-links' ) ], ...Object.entries( CATS ), ...Object.entries( custom ) ];
			$( '.lkra-chips', root ).innerHTML = items
				.map(
					( [ key, label ] ) =>
						`<button type="button" class="lkra-chipbtn${ state.cat === key ? ' is-active' : '' }" data-cat="${ esc( key ) }" aria-pressed="${ state.cat === key }">${ esc( label ) } <span>${ counts[ key ] || 0 }</span></button>`
				)
				.join( '' );
		}

		function rowHtml( l ) {
			const href = hrefOf( l );
			const on = l.enabled && !! href;
			const open = state.open === l.id;
			return `
			<li class="lkra-lrow${ open ? ' is-open' : '' }${ on ? '' : ' is-off' }" data-id="${ esc( l.id ) }">
				<div class="lkra-lrow__main">
					<button type="button" class="lkra-handle" data-handle aria-label="${ esc( sprintf( /* translators: %s: link name */ __( 'Reorder %s. Use the up and down arrow keys.', 'linkora-smart-contact-social-links' ), labelOf( l ) ) ) }">${ icons.grip }</button>
					<input type="checkbox" class="lkra-lrow__check" data-select ${ state.selected.has( l.id ) ? 'checked' : '' } aria-label="${ esc( sprintf( /* translators: %s: link name */ __( 'Select %s', 'linkora-smart-contact-social-links' ), labelOf( l ) ) ) }">
					<span class="lkra-tile" style="--c:${ esc( colorOf( l ) ) }">${ iconOf( l ) }</span>
					<button type="button" class="lkra-lrow__info" data-edit aria-expanded="${ open }">
						<span class="lkra-lrow__title"><strong data-title>${ esc( labelOf( l ) ) }</strong><span class="lkra-pill">${ esc( catLabel( l ) ) }</span>${ isCustom( l ) ? '<span class="lkra-pill lkra-pill--custom">' + esc( __( 'Custom', 'linkora-smart-contact-social-links' ) ) + '</span>' : '' }</span>
						<span class="lkra-lrow__url" data-summary>${ summary( l ) }</span>
					</button>
					<label class="lkra-switch lkra-switch--compact" title="${ esc( href ? '' : __( 'Add a valid URL or number to enable this link', 'linkora-smart-contact-social-links' ) ) }">
						<input type="checkbox" class="lkra-switch__input" data-toggle ${ on ? 'checked' : '' } ${ href ? '' : 'disabled' }>
						<span class="lkra-switch__track" aria-hidden="true"></span>
						<span class="screen-reader-text">${ esc( sprintf( /* translators: %s: link name */ __( 'Enable %s', 'linkora-smart-contact-social-links' ), labelOf( l ) ) ) }</span>
					</label>
					<button type="button" class="lkra-iconbtn" data-edit aria-label="${ esc( sprintf( /* translators: %s: link name */ __( 'Edit %s', 'linkora-smart-contact-social-links' ), labelOf( l ) ) ) }">${ icons.chevron }</button>
					<button type="button" class="lkra-iconbtn lkra-iconbtn--danger" data-delete aria-label="${ esc( sprintf( /* translators: %s: link name */ __( 'Delete %s', 'linkora-smart-contact-social-links' ), labelOf( l ) ) ) }">${ icons.trash }</button>
				</div>
				${ open ? editorHtml( l ) : '' }
			</li>`;
		}

		function field( label, control, help = '', cls = '' ) {
			return `<div class="lkra-field ${ cls }"><span class="lkra-field__label">${ label }</span><div class="lkra-field__control">${ control }${ help ? '<p class="lkra-help">' + help + '</p>' : '' }</div></div>`;
		}

		function input( key, value, attrs = '' ) {
			return `<input type="text" class="lkra-input" data-f="${ key }" value="${ esc( value ) }" ${ attrs }>`;
		}

		function countrySelect( value ) {
			const opts = ( A.countries || [] )
				.map( ( c ) => `<option value="${ c.iso }"${ c.iso === value ? ' selected' : '' }>${ esc( c.name ) } (+${ c.code })</option>` )
				.join( '' );
			return `<select class="lkra-select" data-f="country"><option value="">${ esc( __( 'Number includes country code', 'linkora-smart-contact-social-links' ) ) }</option>${ opts }</select>`;
		}

		function editorHtml( l ) {
			const p = P[ l.platform ] || {};
			const type = typeOf( l );
			const id = ( k ) => 'lkra-' + l.id + '-' + k;
			let main = '';

			if ( isCustom( l ) ) {
				const catOpts = Object.entries( CATS )
					.map( ( [ k, v ] ) => `<option value="${ esc( k ) }"${ l.category === k ? ' selected' : '' }>${ esc( v ) }</option>` )
					.join( '' );
				const isNewCat = ! CATS[ l.category ];
				main += `<div class="lkra-row2">
					${ field( `<label for="${ id( 'name' ) }">${ esc( __( 'Platform name', 'linkora-smart-contact-social-links' ) ) }</label>`, input( 'name', l.name, `id="${ id( 'name' ) }" maxlength="60" placeholder="${ esc( __( 'e.g. TikTok, Calendly, Etsy', 'linkora-smart-contact-social-links' ) ) }"` ) ) }
					${ field(
						`<label for="${ id( 'cat' ) }">${ esc( __( 'Category', 'linkora-smart-contact-social-links' ) ) }</label>`,
						`<select id="${ id( 'cat' ) }" class="lkra-select" data-f="category">${ catOpts }<option value="__new"${ isNewCat ? ' selected' : '' }>${ esc( __( 'New category…', 'linkora-smart-contact-social-links' ) ) }</option></select>
						<input type="text" class="lkra-input lkra-mt" data-f="category_label" value="${ esc( l.category_label ) }" placeholder="${ esc( __( 'Category name', 'linkora-smart-contact-social-links' ) ) }" ${ isNewCat ? '' : 'hidden' } maxlength="40">`
					) }
				</div>`;
			}

			if ( type === 'whatsapp' || type === 'phone' ) {
				main += `<div class="lkra-row2">
					${ field( `<label for="${ id( 'country' ) }">${ esc( __( 'Country code', 'linkora-smart-contact-social-links' ) ) }</label>`, countrySelect( l.country ).replace( 'data-f="country"', `data-f="country" id="${ id( 'country' ) }"` ) ) }
					${ field( `<label for="${ id( 'value' ) }">${ esc( __( 'Phone number', 'linkora-smart-contact-social-links' ) ) }</label>`, input( 'value', l.value, `id="${ id( 'value' ) }" inputmode="tel" autocomplete="off" placeholder="${ esc( p.placeholder || '' ) }"` ) ) }
				</div>`;
				if ( type === 'whatsapp' ) {
					main += field(
						`<label for="${ id( 'message' ) }">${ esc( __( 'Pre-filled message', 'linkora-smart-contact-social-links' ) ) }</label>`,
						`<textarea id="${ id( 'message' ) }" class="lkra-input" rows="2" data-f="message" maxlength="500" placeholder="${ esc( __( 'Hi! I have a question about…', 'linkora-smart-contact-social-links' ) ) }">${ esc( l.message ) }</textarea>`,
						esc( __( 'Optional. Appears in the visitor’s message box, ready to send.', 'linkora-smart-contact-social-links' ) )
					);
				}
			} else if ( type === 'email' ) {
				main += `<div class="lkra-row2">
					${ field( `<label for="${ id( 'value' ) }">${ esc( __( 'Email address', 'linkora-smart-contact-social-links' ) ) }</label>`, `<input type="email" id="${ id( 'value' ) }" class="lkra-input" data-f="value" value="${ esc( l.value ) }" placeholder="${ esc( p.placeholder || '' ) }">` ) }
					${ field( `<label for="${ id( 'subject' ) }">${ esc( __( 'Subject (optional)', 'linkora-smart-contact-social-links' ) ) }</label>`, input( 'subject', l.subject, `id="${ id( 'subject' ) }" maxlength="150"` ) ) }
				</div>`;
			} else {
				const lbl = type === 'telegram' ? __( 'Username or link', 'linkora-smart-contact-social-links' ) : __( 'URL', 'linkora-smart-contact-social-links' );
				main += field(
					`<label for="${ id( 'value' ) }">${ esc( lbl ) }</label>`,
					input( 'value', l.value, `id="${ id( 'value' ) }" autocomplete="off" spellcheck="false" placeholder="${ esc( p.placeholder || 'https://' ) }"` ),
					esc( p.help || '' )
				);
			}
			if ( ( type === 'whatsapp' || type === 'phone' ) && p.help ) {
				main += `<p class="lkra-help">${ esc( p.help ) }</p>`;
			}

			const href = hrefOf( l );
			main += `<div class="lkra-genurl" data-gen>${ genHtml( href ) }</div>`;

			const iconType = l.icon_type || 'default';
			const web = /^https?:/i.test( href ) || ( ! href && [ 'url', 'telegram', 'whatsapp' ].includes( type ) );

			return `
			<div class="lkra-lrow__editor">
				${ main }
				<div class="lkra-row2">
					${ field( `<label for="${ id( 'label' ) }">${ esc( __( 'Label', 'linkora-smart-contact-social-links' ) ) }</label>`, input( 'label', l.label, `id="${ id( 'label' ) }" maxlength="80" placeholder="${ esc( nameOf( l ) ) }"` ), esc( __( 'Shown next to the icon and in popups.', 'linkora-smart-contact-social-links' ) ) ) }
					${ field( `<label for="${ id( 'tooltip' ) }">${ esc( __( 'Tooltip', 'linkora-smart-contact-social-links' ) ) }</label>`, input( 'tooltip', l.tooltip, `id="${ id( 'tooltip' ) }" maxlength="120" placeholder="${ esc( labelOf( l ) ) }"` ), esc( __( 'Shown on hover. Defaults to the label.', 'linkora-smart-contact-social-links' ) ) ) }
				</div>
				${ field( `<label for="${ id( 'desc' ) }">${ esc( __( 'Description', 'linkora-smart-contact-social-links' ) ) }</label>`, `<input type="text" id="${ id( 'desc' ) }" class="lkra-input" data-f="description" value="${ esc( l.description ) }" maxlength="300" placeholder="${ esc( __( 'e.g. Replies within an hour', 'linkora-smart-contact-social-links' ) ) }">`, esc( __( 'Optional second line in popup panels.', 'linkora-smart-contact-social-links' ) ) ) }
				<div class="lkra-row2">
					${ field(
						esc( __( 'Icon', 'linkora-smart-contact-social-links' ) ),
						`<div class="lkra-seg lkra-seg--sm" role="radiogroup" aria-label="${ esc( __( 'Icon', 'linkora-smart-contact-social-links' ) ) }">
							<label class="lkra-seg__opt"><input type="radio" name="icon-${ esc( l.id ) }" data-f="icon_type" value="default" ${ iconType === 'default' ? 'checked' : '' }><span>${ esc( __( 'Default', 'linkora-smart-contact-social-links' ) ) }</span></label>
							<label class="lkra-seg__opt"><input type="radio" name="icon-${ esc( l.id ) }" data-f="icon_type" value="svg" ${ iconType === 'svg' ? 'checked' : '' }><span>${ esc( __( 'Paste SVG', 'linkora-smart-contact-social-links' ) ) }</span></label>
							<label class="lkra-seg__opt"><input type="radio" name="icon-${ esc( l.id ) }" data-f="icon_type" value="media" ${ iconType === 'media' ? 'checked' : '' }><span>${ esc( __( 'Image', 'linkora-smart-contact-social-links' ) ) }</span></label>
						</div>
						<textarea class="lkra-input lkra-input--code lkra-mt" rows="3" data-f="icon_svg" placeholder="&lt;svg viewBox=&quot;0 0 24 24&quot;&gt;…&lt;/svg&gt;" ${ iconType === 'svg' ? '' : 'hidden' } spellcheck="false">${ esc( l.icon_svg ) }</textarea>
						<div class="lkra-mt" data-media-row ${ iconType === 'media' ? '' : 'hidden' }>
							<button type="button" class="lkra-btn lkra-btn--sm" data-media>${ esc( l.icon_media ? __( 'Change image', 'linkora-smart-contact-social-links' ) : __( 'Choose image', 'linkora-smart-contact-social-links' ) ) }</button>
						</div>`,
						iconType === 'svg' ? esc( __( 'Use fill="currentColor" so the icon follows your colours. Unsafe code is removed when you save.', 'linkora-smart-contact-social-links' ) ) : ''
					) }
					${ field(
						`<label for="${ id( 'color' ) }">${ esc( __( 'Brand colour', 'linkora-smart-contact-social-links' ) ) }</label>`,
						`<div class="lkra-color"><input type="color" id="${ id( 'color' ) }" class="lkra-color__swatch" data-f="color" value="${ esc( colorOf( l ) ) }"><button type="button" class="lkra-btn lkra-btn--sm lkra-btn--ghost" data-reset-color ${ l.color ? '' : 'hidden' }>${ esc( __( 'Reset', 'linkora-smart-contact-social-links' ) ) }</button></div>`
					) }
				</div>
				${
					web
						? `<label class="lkra-switch"><input type="checkbox" class="lkra-switch__input" data-f="new_tab" ${ l.new_tab ? 'checked' : '' }><span class="lkra-switch__track" aria-hidden="true"></span><span class="lkra-switch__label">${ esc( __( 'Open in a new tab', 'linkora-smart-contact-social-links' ) ) }</span></label>`
						: ''
				}
				<div class="lkra-lrow__foot">
					<span class="lkra-muted">ID: <code>${ esc( l.id ) }</code></span>
					<button type="button" class="lkra-btn lkra-btn--sm" data-edit>${ esc( __( 'Done', 'linkora-smart-contact-social-links' ) ) }</button>
				</div>
			</div>`;
		}

		function genHtml( href ) {
			if ( ! href ) {
				return `<span class="lkra-warn">${ icons.warn }${ esc( __( 'Enter a valid value to generate the link.', 'linkora-smart-contact-social-links' ) ) }</span>`;
			}
			return `<span class="lkra-genurl__label">${ esc( __( 'Opens:', 'linkora-smart-contact-social-links' ) ) }</span> <code>${ esc( href ) }</code> <a class="lkra-btn lkra-btn--sm lkra-btn--ghost" href="${ esc( href ) }" target="_blank" rel="noopener noreferrer">${ esc( __( 'Test', 'linkora-smart-contact-social-links' ) ) }</a>`;
		}

		function render() {
			renderChips();
			const list = $( '.lkra-lrows', root );
			const items = visible();
			if ( ! items.length ) {
				list.innerHTML = `<li class="lkra-card lkra-empty"><p>${ esc( state.links.length ? __( 'No links match your filters.', 'linkora-smart-contact-social-links' ) : __( 'No links yet. Click “Add link” to get started.', 'linkora-smart-contact-social-links' ) ) }</p></li>`;
			} else {
				list.innerHTML = items.map( rowHtml ).join( '' );
			}
			updateBulk();
			updateSavebar();
		}

		function refreshRow( l ) {
			const row = $( `.lkra-lrow[data-id="${ CSS.escape( l.id ) }"]`, root );
			if ( ! row ) {
				return;
			}
			const href = hrefOf( l );
			if ( ! href && l.enabled ) {
				l.enabled = false;
			}
			const on = l.enabled && !! href;
			row.classList.toggle( 'is-off', ! on );
			$( '[data-title]', row ).textContent = labelOf( l );
			$( '[data-summary]', row ).innerHTML = summary( l );
			$( '.lkra-tile', row ).style.setProperty( '--c', colorOf( l ) );
			$( '.lkra-tile', row ).innerHTML = iconOf( l );
			const tg = $( '[data-toggle]', row );
			tg.disabled = ! href;
			tg.checked = on;
			tg.closest( 'label' ).title = href ? '' : __( 'Add a valid URL or number to enable this link', 'linkora-smart-contact-social-links' );
			const gen = $( '[data-gen]', row );
			if ( gen ) {
				gen.innerHTML = genHtml( href );
			}
			updateSavebar();
		}

		function updateSavebar() {
			const bar = $( '.lkra-savebar', root );
			bar.hidden = ! dirty();
		}

		function updateBulk() {
			const bulk = $( '.lkra-bulk', root );
			const ids = visible().map( ( l ) => l.id );
			[ ...state.selected ].forEach( ( id ) => ! find( id ) && state.selected.delete( id ) );
			bulk.hidden = state.links.length === 0;
			const n = state.selected.size;
			/* translators: placeholders are numbers */
			$( '[data-bulk-count]', bulk ).textContent = n ? sprintf( __( '%d selected', 'linkora-smart-contact-social-links' ), n ) : __( 'Select all', 'linkora-smart-contact-social-links' );
			const all = $( '[data-bulk-all]', bulk );
			all.checked = ids.length > 0 && ids.every( ( id ) => state.selected.has( id ) );
			all.indeterminate = ! all.checked && ids.some( ( id ) => state.selected.has( id ) );
			$$( '[data-bulk]', bulk ).forEach( ( b ) => ( b.disabled = n === 0 ) );
		}

		/* ---------- events ---------- */

		root.addEventListener( 'input', ( e ) => {
			if ( e.target.id === 'lkra-q' ) {
				state.q = e.target.value;
				render();
				return;
			}
			const f = e.target.getAttribute( 'data-f' );
			const row = e.target.closest( '.lkra-lrow' );
			if ( ! f || ! row ) {
				return;
			}
			const l = find( row.dataset.id );
			if ( ! l ) {
				return;
			}
			if ( f === 'new_tab' ) {
				l.new_tab = e.target.checked;
			} else if ( f === 'icon_type' ) {
				l.icon_type = e.target.value;
				$( '[data-f="icon_svg"]', row ).hidden = l.icon_type !== 'svg';
				$( '[data-media-row]', row ).hidden = l.icon_type !== 'media';
				if ( l.icon_type === 'media' && ! l.icon_media ) {
					openMedia( l );
				}
			} else if ( f === 'category' ) {
				const custom = e.target.value === '__new';
				$( '[data-f="category_label"]', row ).hidden = ! custom;
				if ( ! custom ) {
					l.category = e.target.value;
					l.category_label = '';
				} else {
					l.category = 'c-new';
					$( '[data-f="category_label"]', row ).focus();
				}
			} else if ( f === 'category_label' ) {
				l.category_label = e.target.value;
				l.category = 'c-' + ( e.target.value.toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ) || 'new' );
			} else if ( f === 'color' ) {
				l.color = e.target.value.toUpperCase();
				$( '[data-reset-color]', row ).hidden = false;
			} else {
				l[ f ] = e.target.value;
			}
			refreshRow( l );
		} );

		root.addEventListener( 'change', ( e ) => {
			if ( e.target.id === 'lkra-status' ) {
				state.status = e.target.value;
				render();
				return;
			}
			const row = e.target.closest( '.lkra-lrow' );
			if ( e.target.matches( '[data-toggle]' ) && row ) {
				const l = find( row.dataset.id );
				l.enabled = e.target.checked && !! hrefOf( l );
				refreshRow( l );
				renderChips();
				return;
			}
			if ( e.target.matches( '[data-select]' ) && row ) {
				if ( e.target.checked ) {
					state.selected.add( row.dataset.id );
				} else {
					state.selected.delete( row.dataset.id );
				}
				updateBulk();
				return;
			}
			if ( e.target.matches( '[data-bulk-all]' ) ) {
				visible().forEach( ( l ) => ( e.target.checked ? state.selected.add( l.id ) : state.selected.delete( l.id ) ) );
				render();
			}
		} );

		root.addEventListener( 'click', ( e ) => {
			const t = e.target;
			const row = t.closest( '.lkra-lrow' );

			const chip = t.closest( '[data-cat]' );
			if ( chip ) {
				state.cat = chip.dataset.cat;
				render();
				return;
			}
			if ( t.closest( '[data-edit]' ) && row ) {
				state.open = state.open === row.dataset.id ? null : row.dataset.id;
				render();
				if ( state.open ) {
					const r = $( `.lkra-lrow[data-id="${ CSS.escape( state.open ) }"]`, root );
					const first = r && $( '.lkra-lrow__editor input:not([type=hidden]), .lkra-lrow__editor select', r );
					if ( first ) {
						first.focus();
					}
				}
				return;
			}
			if ( t.closest( '[data-delete]' ) && row ) {
				const l = find( row.dataset.id );
				/* translators: %s: link or item name */
				if ( window.confirm( sprintf( __( 'Delete “%s”? You can add it again later with “Add link”.', 'linkora-smart-contact-social-links' ), labelOf( l ) ) ) ) {
					state.links = state.links.filter( ( x ) => x.id !== l.id );
					state.selected.delete( l.id );
					render();
				}
				return;
			}
			if ( t.closest( '[data-reset-color]' ) && row ) {
				const l = find( row.dataset.id );
				l.color = '';
				t.closest( '[data-reset-color]' ).hidden = true;
				const sw = $( '[data-f="color"]', row );
				sw.value = colorOf( l );
				refreshRow( l );
				return;
			}
			if ( t.closest( '[data-media]' ) && row ) {
				openMedia( find( row.dataset.id ) );
				return;
			}
			const bulkBtn = t.closest( '[data-bulk]' );
			if ( bulkBtn ) {
				const act = bulkBtn.dataset.bulk;
				const ids = [ ...state.selected ];
				if ( act === 'delete' ) {
					/* translators: %d: number of selected links */
					if ( ! window.confirm( sprintf( __( 'Delete %d selected links?', 'linkora-smart-contact-social-links' ), ids.length ) ) ) {
						return;
					}
					state.links = state.links.filter( ( l ) => ! state.selected.has( l.id ) );
					state.selected.clear();
				} else {
					let skipped = 0;
					ids.forEach( ( id ) => {
						const l = find( id );
						if ( ! l ) {
							return;
						}
						if ( act === 'enable' ) {
							if ( hrefOf( l ) ) {
								l.enabled = true;
							} else {
								skipped++;
							}
						} else {
							l.enabled = false;
						}
					} );
					if ( skipped ) {
						/* translators: %d: number of links that could not be enabled */
						toast( sprintf( __( '%d links were not enabled because they have no valid URL or number yet.', 'linkora-smart-contact-social-links' ), skipped ), 'warning' );
					}
				}
				render();
				return;
			}
			if ( t.closest( '[data-save]' ) ) {
				save( t.closest( '[data-save]' ) );
				return;
			}
			if ( t.closest( '[data-discard]' ) ) {
				if ( window.confirm( __( 'Discard all unsaved changes?', 'linkora-smart-contact-social-links' ) ) ) {
					state.links = JSON.parse( state.saved );
					render();
				}
			}
		} );

		/* ---------- keyboard reordering ---------- */
		root.addEventListener( 'keydown', ( e ) => {
			const handle = e.target.closest( '[data-handle]' );
			if ( ! handle || ( e.key !== 'ArrowUp' && e.key !== 'ArrowDown' ) ) {
				return;
			}
			e.preventDefault();
			const id = handle.closest( '.lkra-lrow' ).dataset.id;
			const ids = visible().map( ( l ) => l.id );
			const i = ids.indexOf( id );
			const j = e.key === 'ArrowUp' ? i - 1 : i + 1;
			if ( j < 0 || j >= ids.length ) {
				return;
			}
			ids.splice( i, 1 );
			ids.splice( j, 0, id );
			applyVisibleOrder( ids );
			render();
			const again = $( `.lkra-lrow[data-id="${ CSS.escape( id ) }"] [data-handle]`, root );
			if ( again ) {
				again.focus();
			}
		} );

		/* ---------- drag and drop ---------- */
		function applyVisibleOrder( ids ) {
			const set = new Set( ids );
			const slots = [];
			state.links.forEach( ( l, idx ) => set.has( l.id ) && slots.push( idx ) );
			const byId = Object.fromEntries( state.links.map( ( l ) => [ l.id, l ] ) );
			const next = state.links.slice();
			slots.forEach( ( slot, k ) => ( next[ slot ] = byId[ ids[ k ] ] ) );
			state.links = next;
		}

		root.addEventListener( 'pointerdown', ( e ) => {
			const handle = e.target.closest( '[data-handle]' );
			if ( handle ) {
				handle.closest( '.lkra-lrow' ).setAttribute( 'draggable', 'true' );
			}
		} );
		root.addEventListener( 'dragstart', ( e ) => {
			const row = e.target.closest( '.lkra-lrow' );
			if ( ! row ) {
				return;
			}
			state.dragId = row.dataset.id;
			row.classList.add( 'is-dragging' );
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', row.dataset.id );
		} );
		root.addEventListener( 'dragover', ( e ) => {
			const row = e.target.closest( '.lkra-lrow' );
			if ( ! state.dragId || ! row || row.dataset.id === state.dragId ) {
				return;
			}
			e.preventDefault();
			const r = row.getBoundingClientRect();
			const after = e.clientY > r.top + r.height / 2;
			$$( '.lkra-lrow', root ).forEach( ( x ) => x.classList.remove( 'drop-before', 'drop-after' ) );
			row.classList.add( after ? 'drop-after' : 'drop-before' );
		} );
		root.addEventListener( 'drop', ( e ) => {
			const row = e.target.closest( '.lkra-lrow' );
			if ( ! state.dragId || ! row ) {
				return;
			}
			e.preventDefault();
			const after = row.classList.contains( 'drop-after' );
			const ids = visible().map( ( l ) => l.id ).filter( ( id ) => id !== state.dragId );
			let pos = ids.indexOf( row.dataset.id );
			if ( pos < 0 ) {
				return;
			}
			if ( after ) {
				pos++;
			}
			ids.splice( pos, 0, state.dragId );
			applyVisibleOrder( ids );
			state.dragId = null;
			render();
		} );
		root.addEventListener( 'dragend', () => {
			state.dragId = null;
			$$( '.lkra-lrow', root ).forEach( ( x ) => {
				x.classList.remove( 'is-dragging', 'drop-before', 'drop-after' );
				x.removeAttribute( 'draggable' );
			} );
		} );

		/* ---------- media ---------- */
		function openMedia( l ) {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			const frame = window.wp.media( {
				title: __( 'Choose an icon image', 'linkora-smart-contact-social-links' ),
				library: { type: 'image' },
				button: { text: __( 'Use this image', 'linkora-smart-contact-social-links' ) },
				multiple: false,
			} );
			frame.on( 'select', () => {
				const att = frame.state().get( 'selection' ).first().toJSON();
				l.icon_type = 'media';
				l.icon_media = att.id;
				state.media[ att.id ] = ( att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url ) || att.url;
				render();
			} );
			frame.open();
		}

		/* ---------- save ---------- */
		async function save( btn ) {
			btn.disabled = true;
			const old = btn.textContent;
			btn.textContent = __( 'Saving…', 'linkora-smart-contact-social-links' );
			try {
				const data = await api( 'links', { method: 'POST', body: { links: state.links } } );
				state.links = data.links;
				state.saved = JSON.stringify( state.links );
				if ( state.open && ! find( state.open ) ) {
					state.open = null;
				}
				render();
				toast( __( 'Links saved.', 'linkora-smart-contact-social-links' ) );
			} catch ( err ) {
				toast( err.message, 'error' );
			} finally {
				btn.disabled = false;
				btn.textContent = old;
			}
		}

		window.addEventListener( 'beforeunload', ( e ) => {
			if ( dirty() ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );

		/* ---------- add dialog ---------- */
		function openAdd() {
			let dlg = $( '#lkra-add-dialog' );
			if ( ! dlg ) {
				dlg = document.createElement( 'dialog' );
				dlg.id = 'lkra-add-dialog';
				dlg.className = 'lkra-dialog';
				document.body.appendChild( dlg );
				dlg.addEventListener( 'click', ( e ) => {
					if ( e.target === dlg || e.target.closest( '[data-close]' ) ) {
						dlg.close();
						return;
					}
					const pick = e.target.closest( '[data-pick]' );
					if ( pick && ! pick.disabled ) {
						addLink( pick.dataset.pick );
						dlg.close();
					}
				} );
				dlg.addEventListener( 'input', ( e ) => {
					if ( e.target.matches( '[data-dsearch]' ) ) {
						const q = e.target.value.toLowerCase();
						$$( '[data-pick]', dlg ).forEach( ( b ) => ( b.hidden = q && ! b.dataset.name.includes( q ) ) );
						$$( '.lkra-dialog__group', dlg ).forEach( ( g ) => ( g.hidden = ! $$( '[data-pick]:not([hidden])', g ).length ) );
					}
				} );
			}
			const groups = {};
			Object.values( P ).forEach( ( p ) => ( groups[ p.category ] = groups[ p.category ] || [] ).push( p ) );
			const customNote = __( 'Any service', 'linkora-smart-contact-social-links' );

			dlg.innerHTML = `
				<div class="lkra-dialog__head">
					<h2 class="lkra-h2">${ esc( __( 'Add a link', 'linkora-smart-contact-social-links' ) ) }</h2>
					<button type="button" class="lkra-iconbtn" data-close aria-label="${ esc( __( 'Close', 'linkora-smart-contact-social-links' ) ) }">✕</button>
				</div>
				<input type="search" class="lkra-input lkra-input--search" data-dsearch placeholder="${ esc( __( 'Search platforms…', 'linkora-smart-contact-social-links' ) ) }" aria-label="${ esc( __( 'Search platforms', 'linkora-smart-contact-social-links' ) ) }">
				<div class="lkra-dialog__body">
					<div class="lkra-dialog__group">
						<h3>${ esc( __( 'Custom', 'linkora-smart-contact-social-links' ) ) }</h3>
						<div class="lkra-pgrid">
							<button type="button" class="lkra-pcard lkra-pcard--custom" data-pick="custom" data-name="custom platform other">
								<span class="lkra-tile" style="--c:#16133D">${ A.customIcon }</span>
								<span><strong>${ esc( __( 'Custom platform', 'linkora-smart-contact-social-links' ) ) }</strong><small>${ esc( customNote ) }</small></span>
							</button>
						</div>
					</div>
					${ Object.entries( CATS )
						.map(
							( [ key, label ] ) => `
						<div class="lkra-dialog__group">
							<h3>${ esc( label ) }</h3>
							<div class="lkra-pgrid">
								${ ( groups[ key ] || [] )
									.map(
										( p ) => `<button type="button" class="lkra-pcard" data-pick="${ esc( p.id ) }" data-name="${ esc( ( p.name + ' ' + label ).toLowerCase() ) }">
										<span class="lkra-tile" style="--c:${ esc( p.color ) }">${ p.icon }</span>
										<span><strong>${ esc( p.name ) }</strong><small>${ esc( state.links.some( ( l ) => l.platform === p.id ) ? __( 'Add another', 'linkora-smart-contact-social-links' ) : __( 'Add', 'linkora-smart-contact-social-links' ) ) }</small></span>
									</button>`
									)
									.join( '' ) }
							</div>
						</div>`
						)
						.join( '' ) }
				</div>`;
			dlg.showModal();
			$( '[data-dsearch]', dlg ).focus();
		}

		function addLink( platform ) {
			const p = P[ platform ];
			const id = 'lk_' + Math.random().toString( 36 ).slice( 2, 12 ).replace( /[^a-z0-9]/g, '' );
			const link = {
				id,
				platform: p ? platform : 'custom',
				category: p ? p.category : 'other',
				category_label: '',
				name: p ? '' : '',
				label: '',
				tooltip: '',
				description: '',
				value: p ? p.default_url || '' : '',
				country: '',
				message: '',
				subject: '',
				color: '',
				icon_type: 'default',
				icon_svg: '',
				icon_media: 0,
				new_tab: true,
				enabled: false,
			};
			state.links.push( link );
			state.open = id;
			state.cat = 'all';
			state.q = '';
			state.status = 'all';
			$( '#lkra-q', root ).value = '';
			$( '#lkra-status', root ).value = 'all';
			render();
			const row = $( `.lkra-lrow[data-id="${ id }"]`, root );
			if ( row ) {
				row.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				const first = $( '.lkra-lrow__editor input[type=text], .lkra-lrow__editor select', row );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
			}
		}

		$$( '[data-lkra-add]' ).forEach( ( b ) => b.addEventListener( 'click', openAdd ) );

		shell();
		render();
	}

	/* =====================================================================
	 * Widget editor (Display / Design / Visibility)
	 * ================================================================== */

	function widgetEditor( form ) {
		let dirty = false;
		let submitting = false;
		const savebar = $( '[data-lkra-savebar]', form );

		/* ---------- values + conditions ---------- */
		function value( key ) {
			const els = $$( `[name="w[${ key }]"]`, form );
			if ( ! els.length ) {
				return '';
			}
			const radios = els.filter( ( el ) => el.type === 'radio' );
			if ( radios.length ) {
				const c = radios.find( ( r ) => r.checked );
				return c ? c.value : '';
			}
			const box = els.find( ( el ) => el.type === 'checkbox' );
			if ( box ) {
				return box.checked ? '1' : '0';
			}
			return els[ els.length - 1 ].value;
		}

		function applyConditions() {
			$$( '[data-show-if]', form ).forEach( ( el ) => {
				const ok = el
					.getAttribute( 'data-show-if' )
					.split( ';' )
					.every( ( rule ) => {
						const [ key, vals ] = rule.split( ':' );
						return vals.split( ',' ).includes( value( key.trim() ) );
					} );
				el.hidden = ! ok;
			} );
		}

		/* ---------- tabs ---------- */
		$$( '.lkra-tabs__tab', form ).forEach( ( tab ) => {
			tab.addEventListener( 'click', ( e ) => {
				e.preventDefault();
				$$( '.lkra-tabs__tab', form ).forEach( ( t ) => {
					const on = t === tab;
					t.classList.toggle( 'is-active', on );
					t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
					$( '#lkra-panel-' + t.dataset.tab ).hidden = ! on;
				} );
				$( '[data-lkra-return]', form ).value = tab.dataset.page;
				history.replaceState( null, '', tab.href );
				$$( '#adminmenu .wp-submenu a' ).forEach( ( a ) => {
					const li = a.parentElement;
					const match = a.getAttribute( 'href' ) && a.getAttribute( 'href' ).endsWith( 'page=' + tab.dataset.page );
					li.classList.toggle( 'current', !! match );
					a.classList.toggle( 'current', !! match );
				} );
			} );
		} );

		/* ---------- colour inputs ---------- */
		$$( '.lkra-color', form ).forEach( ( wrap ) => {
			const sw = $( '.lkra-color__swatch', wrap );
			const hex = $( '.lkra-color__hex', wrap );
			if ( ! sw || ! hex ) {
				return;
			}
			sw.addEventListener( 'input', () => {
				hex.value = sw.value.toUpperCase();
				hex.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			hex.addEventListener( 'input', () => {
				let v = hex.value.trim();
				if ( /^[0-9a-f]{6}$/i.test( v ) ) {
					v = '#' + v;
				}
				if ( /^#[0-9a-f]{6}$/i.test( v ) ) {
					sw.value = v;
				}
			} );
		} );

		/* ---------- pickers ---------- */
		$$( '.lkra-picker', form ).forEach( ( picker ) => {
			const search = $( 'input[type=search]', picker );
			const results = $( '.lkra-picker__results', picker );
			const tokens = $( '.lkra-picker__tokens', picker );
			const kind = picker.dataset.kind;
			const name = picker.dataset.name;

			tokens.addEventListener( 'click', ( e ) => {
				if ( e.target.closest( '.lkra-token__x' ) ) {
					e.target.closest( '.lkra-token' ).remove();
					markDirty();
				}
			} );
			if ( ! search ) {
				return;
			}
			const run = debounce( async () => {
				const q = search.value.trim();
				if ( q.length < 2 ) {
					results.hidden = true;
					return;
				}
				let url;
				if ( kind === 'category' ) {
					url = 'categories?per_page=10&_fields=id,name&search=' + encodeURIComponent( q );
				} else {
					const sub = kind === 'any' ? 'page,post' : kind;
					url = 'search?per_page=10&type=post&subtype=' + sub + '&_fields=id,title,subtype&search=' + encodeURIComponent( q );
				}
				try {
					const items = await api( url, { base: A.wpRest } );
					results.innerHTML = items.length
						? items
								.map(
									( it ) =>
										`<li><button type="button" role="option" data-id="${ it.id }" data-title="${ esc( it.title || it.name ) }">${ esc( it.title || it.name ) }${ it.subtype ? ' <small>' + esc( it.subtype ) + '</small>' : '' }</button></li>`
								)
								.join( '' )
						: `<li class="lkra-muted">${ esc( __( 'Nothing found', 'linkora-smart-contact-social-links' ) ) }</li>`;
					results.hidden = false;
				} catch ( err ) {
					toast( err.message, 'error' );
				}
			}, 250 );
			search.addEventListener( 'input', run );
			search.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Enter' ) {
					e.preventDefault();
				}
			} );
			results.addEventListener( 'click', ( e ) => {
				const b = e.target.closest( 'button[data-id]' );
				if ( ! b ) {
					return;
				}
				const id = b.dataset.id;
				if ( ! $( `input[value="${ id }"]`, tokens ) ) {
					const li = document.createElement( 'li' );
					li.className = 'lkra-token';
					li.innerHTML = `<input type="hidden" name="${ esc( name ) }" value="${ esc( id ) }"><span>${ esc( b.dataset.title ) }</span><button type="button" class="lkra-token__x" aria-label="${ esc( __( 'Remove', 'linkora-smart-contact-social-links' ) ) }">×</button>`;
					tokens.appendChild( li );
					markDirty();
				}
				search.value = '';
				results.hidden = true;
				search.focus();
			} );
			document.addEventListener( 'click', ( e ) => {
				if ( ! picker.contains( e.target ) ) {
					results.hidden = true;
				}
			} );
		} );

		/* ---------- preview ---------- */
		const frame = $( '.lkra-preview__frame' );
		const stage = $( '.lkra-preview__stage' );
		const note = $( '[data-lkra-preview-note]' );
		const widths = { desktop: 1280, tablet: 820, mobile: 390 };
		let device = 'desktop';
		let lastHtml = '';
		let lastMode = '';
		let assets = null;

		// The preview frame is sandboxed (opaque origin), which may refuse
		// stylesheets and scripts linked from the site. Inline them instead.
		function loadAssets() {
			if ( ! assets ) {
				const get = ( url ) => fetch( url, { credentials: 'same-origin' } ).then( ( r ) => ( r.ok ? r.text() : '' ) ).catch( () => '' );
				const styles = [ A.cssUrl ].concat( A.extraCss || [] ).map( get );
				assets = Promise.all( [ Promise.all( styles ), get( A.jsUrl ) ] ).then( ( [ css, js ] ) => ( {
					css: css.join( '\n' ).replace( /<\/style/gi, '<\\/style' ),
					js: js.replace( /<\/script/gi, '<\\/script' ),
				} ) );
			}
			return assets;
		}

		function collect() {
			const data = {};
			new FormData( form ).forEach( ( v, k ) => {
				const m = k.match( /^w\[([a-z_]+)\](\[\])?$/ );
				if ( ! m ) {
					return;
				}
				if ( m[ 2 ] ) {
					( data[ m[ 1 ] ] = data[ m[ 1 ] ] || [] ).push( v );
				} else {
					data[ m[ 1 ] ] = v;
				}
			} );
			[ 'categories', 'link_ids', 'pages', 'devices' ].forEach( ( k ) => ( data[ k ] = data[ k ] || [] ) );
			return data;
		}

		function fit() {
			if ( ! stage || ! frame ) {
				return;
			}
			const w = widths[ device ];
			const scale = Math.min( 1, stage.clientWidth / w );
			const h = stage.clientHeight / scale;
			frame.style.width = w + 'px';
			frame.style.height = h + 'px';
			frame.style.transform = 'scale(' + scale + ')';
		}

		async function paint() {
			if ( ! frame ) {
				return;
			}
			const { css, js } = await loadAssets();
			const inline = lastMode === 'inline';
			const skeleton = `
				<header class="fp-head"><span class="fp-logo"></span><nav><i></i><i></i><i></i></nav></header>
				<main class="fp-main">
					<div class="fp-hero"><b></b><b class="s"></b><span></span></div>
					<div class="fp-cols"><p></p><p></p><p></p></div>
					${ inline ? '<section class="fp-inline">' + lastHtml + '</section>' : '' }
					<div class="fp-lines"><i></i><i></i><i class="s"></i></div>
				</main>`;
			const doc = `<!doctype html><html dir="${ A.rtl ? 'rtl' : 'ltr' }"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
				<style>${ css }</style>
				<style>
					html,body{margin:0;min-height:100%;background:#f7f7fb;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
					.fp-head{display:flex;justify-content:space-between;align-items:center;padding:22px 5%;background:#fff;border-bottom:1px solid #eceaf5}
					.fp-logo{width:110px;height:22px;border-radius:6px;background:#d9d6ee}
					.fp-head nav{display:flex;gap:18px}.fp-head nav i{width:54px;height:10px;border-radius:5px;background:#e6e4f2}
					.fp-main{padding:5%;max-width:1100px;margin:0 auto}
					.fp-hero b{display:block;height:28px;width:60%;border-radius:8px;background:#dedbf3;margin-bottom:12px}.fp-hero b.s{width:40%}
					.fp-hero span{display:block;height:200px;border-radius:14px;background:linear-gradient(135deg,#ecebfa,#e4f6f3);margin:18px 0 28px}
					.fp-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:18px}.fp-cols p{margin:0;height:110px;border-radius:12px;background:#fff;border:1px solid #eceaf5}
					.fp-inline{margin:28px 0;padding:22px;border-radius:14px;background:#fff;border:1px dashed #c9c4ef}
					.fp-lines i{display:block;height:10px;border-radius:5px;background:#e6e4f2;margin:14px 0}.fp-lines i.s{width:60%}
				</style></head><body>${ skeleton }${ inline ? '' : lastHtml }
				<script>${ js }<\/script>
				<script>window.addEventListener('load',function(){var t=document.querySelector('[data-lkra-toggle]');if(t){setTimeout(function(){t.click();},250);}});<\/script>
				</body></html>`;
			frame.srcdoc = doc;
			fit();
		}

		const refresh = debounce( async () => {
			try {
				const res = await api( 'preview', { method: 'POST', body: { widget: collect() } } );
				lastHtml = res.html || '';
				lastMode = res.mode;
				if ( note ) {
					note.textContent = res.empty ? __( 'No active links to show. Enable links in Manage Links, or check the “Links in this widget” setting.', 'linkora-smart-contact-social-links' ) : '';
				}
				await paint();
			} catch ( err ) {
				if ( note ) {
					note.textContent = err.message;
				}
			}
		}, 280 );

		$$( '[data-device]', $( '.lkra-preview' ) || document ).forEach( ( b ) => {
			if ( b.tagName !== 'BUTTON' ) {
				return;
			}
			b.addEventListener( 'click', () => {
				device = b.dataset.device;
				$$( '.lkra-preview [data-device]' ).forEach( ( x ) => {
					if ( x.tagName === 'BUTTON' ) {
						x.classList.toggle( 'is-active', x === b );
						x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
					}
				} );
				stage.dataset.device = device;
				fit();
			} );
		} );
		window.addEventListener( 'resize', debounce( fit, 100 ) );

		/* ---------- dirty state ---------- */
		function markDirty( e ) {
			if ( e && e.target && e.target.nodeType === 1 && ! e.target.name ) {
				return; // Search boxes, swatches and the widget switcher are not settings.
			}
			dirty = true;
			if ( savebar ) {
				savebar.hidden = false;
			}
			applyConditions();
			refresh();
		}
		form.addEventListener( 'input', markDirty );
		form.addEventListener( 'change', markDirty );
		form.addEventListener( 'submit', () => ( submitting = true ) );
		// The New widget and Delete buttons submit their own forms.
		$$( 'button[form]:not([form="lkra-widget-form"])' ).forEach( ( b ) =>
			b.addEventListener( 'click', () => ( submitting = true ) )
		);
		window.addEventListener( 'beforeunload', ( e ) => {
			if ( dirty && ! submitting ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );

		const sw = $( '[data-lkra-switch]' );
		if ( sw ) {
			sw.addEventListener( 'change', () => {
				const url = new URL( location.href );
				url.searchParams.set( 'widget', sw.value );
				location.href = url.toString();
			} );
		}

		applyConditions();
		refresh();
	}

	/* =====================================================================
	 * Boot
	 * ================================================================== */

	document.addEventListener( 'DOMContentLoaded', () => {
		const links = document.getElementById( 'lkra-links-app' );
		if ( links ) {
			linksApp( links );
		}
		const form = document.getElementById( 'lkra-widget-form' );
		if ( form ) {
			widgetEditor( form );
		}
	} );
}() );
