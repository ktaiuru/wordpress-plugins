/* Where Data Goes: check pages for outside services, as a logged-out visitor (page HTML)
   and in the browser (everything the page actually loads, including what scripts add). */
( function () {
	const C = window.wherdago || {};
	const btn = document.getElementById( 'wherdago-scan' );
	const status = document.getElementById( 'wherdago-status' );
	const frames = document.getElementById( 'wherdago-frames' );
	if ( ! btn ) {
		return;
	}
	const own = new Set( C.own || [] );
	const WHY = { script: 'Script', link: 'Stylesheet or font', css: 'Font or image (from CSS)', img: 'Image', iframe: 'Embedded frame', xmlhttprequest: 'Data request', fetch: 'Data request', beacon: 'Tracking beacon', video: 'Video', audio: 'Audio', other: 'Other' };
	const hosts = {};

	const add = ( host, why, page ) => {
		host = String( host || '' ).toLowerCase();
		if ( ! host || own.has( host ) || ! /^[a-z0-9.-]+\.[a-z]{2,}$/.test( host ) ) {
			return;
		}
		hosts[ host ] = hosts[ host ] || { whys: new Set(), pages: new Set() };
		hosts[ host ].whys.add( why );
		hosts[ host ].pages.add( page );
	};

	const post = ( action, data ) => {
		const body = new URLSearchParams( Object.assign( { action, nonce: C.nonce }, data ) );
		return fetch( C.ajaxUrl, { method: 'POST', credentials: 'same-origin', body } ).then( ( r ) => r.json() );
	};

	// 1. The page's HTML as a logged-out visitor gets it.
	const fromHtml = ( url ) => post( 'wherdago_fetch_page', { url } ).then( ( j ) => {
		if ( j && j.success ) {
			Object.entries( j.data ).forEach( ( [ h, whys ] ) => whys.forEach( ( w ) => add( h, w, url ) ) );
		}
	} ).catch( () => {} );

	// 2. Everything the page loads in a real browser, read from the browser's own record.
	const fromBrowser = ( url ) => new Promise( ( resolve ) => {
		const f = document.createElement( 'iframe' );
		f.src = url;
		f.setAttribute( 'tabindex', '-1' );
		let done = false;
		const finish = () => {
			if ( done ) {
				return;
			}
			done = true;
			try {
				f.contentWindow.performance.getEntriesByType( 'resource' ).forEach( ( e ) => {
					try {
						add( new URL( e.name ).hostname, WHY[ e.initiatorType ] || 'Other', url );
					} catch ( x ) {}
				} );
			} catch ( x ) {}
			f.remove();
			resolve();
		};
		f.addEventListener( 'load', () => setTimeout( finish, 5000 ) ); // give scripts time to load more
		setTimeout( finish, 25000 );
		frames.appendChild( f );
	} );

	btn.addEventListener( 'click', async () => {
		btn.disabled = true;
		const urls = C.urls || [];
		for ( let i = 0; i < urls.length; i++ ) {
			status.textContent = `Checking page ${ i + 1 } of ${ urls.length }…`;
			await Promise.all( [ fromHtml( urls[ i ] ), fromBrowser( urls[ i ] ) ] );
		}
		status.textContent = 'Saving…';
		const scan = {};
		Object.entries( hosts ).forEach( ( [ h, v ] ) => {
			scan[ h ] = { whys: [ ...v.whys ], pages: [ ...v.pages ] };
		} );
		const j = await post( 'wherdago_save_scan', { scan: JSON.stringify( scan ) } ).catch( () => null );
		if ( j && j.success ) {
			window.location.reload();
		} else {
			status.textContent = 'The results could not be saved. Please try again.';
			btn.disabled = false;
		}
	} );
}() );
