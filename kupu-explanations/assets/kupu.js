/* Kupu Explanations: an accessible pop-up explanation for te reo Māori words.
   Opens on tap, click, Enter/Space, or hovering with a mouse. Escape closes it. */
( function () {
	let pop = null;
	let current = null;
	let hoverTimer = null;
	let closeTimer = null;

	function build() {
		pop = document.createElement( 'div' );
		pop.className = 'kupu-pop';
		pop.id = 'kupu-pop';
		pop.setAttribute( 'role', 'dialog' );
		pop.setAttribute( 'aria-label', 'Explanation' );
		pop.hidden = true;
		pop.addEventListener( 'mouseenter', () => clearTimeout( closeTimer ) );
		pop.addEventListener( 'mouseleave', () => {
			if ( current && current.dataset.kupuHover ) {
				closeTimer = setTimeout( close, 300 );
			}
		} );
		document.body.appendChild( pop );
	}

	function place( btn ) {
		const r = btn.getBoundingClientRect();
		const w = Math.min( 320, document.documentElement.clientWidth - 16 );
		pop.style.maxWidth = w + 'px';
		let left = r.left + window.scrollX;
		left = Math.max( window.scrollX + 8, Math.min( left, window.scrollX + document.documentElement.clientWidth - w - 8 ) );
		pop.style.left = left + 'px';
		const below = r.bottom + window.scrollY + 6;
		pop.style.top = below + 'px';
		// Flip above the word if there is no room below.
		const h = pop.offsetHeight;
		if ( r.bottom + h + 12 > window.innerHeight && r.top - h - 12 > 0 ) {
			pop.style.top = ( r.top + window.scrollY - h - 6 ) + 'px';
		}
	}

	function open( btn, byHover ) {
		if ( ! pop ) {
			build();
		}
		if ( current && current !== btn ) {
			close( false );
		}
		clearTimeout( closeTimer );
		current = btn;
		pop.textContent = '';
		const word = document.createElement( 'strong' );
		word.lang = 'mi';
		word.textContent = btn.dataset.word;
		const meaning = document.createElement( 'p' );
		meaning.textContent = btn.dataset.meaning;
		pop.append( word, meaning );
		if ( btn.dataset.link ) {
			const a = document.createElement( 'a' );
			a.href = btn.dataset.link;
			a.target = '_blank';
			a.rel = 'noopener';
			a.textContent = btn.dataset.teaka ? 'Te Aka Māori Dictionary' : 'More';
			pop.append( a );
		}
		pop.hidden = false;
		btn.setAttribute( 'aria-expanded', 'true' );
		btn.setAttribute( 'aria-controls', 'kupu-pop' );
		btn.removeAttribute( 'title' ); // the pop-up replaces the browser tooltip
		if ( byHover ) {
			btn.dataset.kupuHover = '1';
		} else {
			delete btn.dataset.kupuHover;
		}
		place( btn );
	}

	function close( returnFocus ) {
		if ( ! current ) {
			return;
		}
		const btn = current;
		current = null;
		pop.hidden = true;
		btn.setAttribute( 'aria-expanded', 'false' );
		delete btn.dataset.kupuHover;
		if ( returnFocus && pop.contains( document.activeElement ) ) {
			btn.focus();
		}
	}

	document.addEventListener( 'click', ( e ) => {
		const btn = e.target.closest && e.target.closest( '.kupu-term' );
		if ( btn ) {
			e.preventDefault();
			if ( current === btn && ! btn.dataset.kupuHover ) {
				close( false );
			} else {
				open( btn, false );
			}
			return;
		}
		if ( current && pop && ! pop.contains( e.target ) ) {
			close( false );
		}
	} );

	document.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key && current ) {
			const btn = current;
			close( false );
			btn.focus();
		}
	} );

	// Mouse hover (not touch): open after a short pause, close when the pointer leaves.
	document.addEventListener( 'pointerover', ( e ) => {
		if ( 'mouse' !== e.pointerType ) {
			return;
		}
		const btn = e.target.closest && e.target.closest( '.kupu-term' );
		if ( ! btn ) {
			return;
		}
		clearTimeout( closeTimer );
		if ( current === btn ) {
			return;
		}
		clearTimeout( hoverTimer );
		hoverTimer = setTimeout( () => open( btn, true ), 250 );
	} );
	document.addEventListener( 'pointerout', ( e ) => {
		if ( 'mouse' !== e.pointerType ) {
			return;
		}
		const btn = e.target.closest && e.target.closest( '.kupu-term' );
		if ( ! btn ) {
			return;
		}
		clearTimeout( hoverTimer );
		if ( current === btn && btn.dataset.kupuHover ) {
			closeTimer = setTimeout( () => close( false ), 300 );
		}
	} );

	// Close when focus moves somewhere else entirely.
	document.addEventListener( 'focusin', ( e ) => {
		if ( current && pop && e.target !== current && ! pop.contains( e.target ) ) {
			close( false );
		}
	} );

	window.addEventListener( 'resize', () => current && place( current ) );
}() );
