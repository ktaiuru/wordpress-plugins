// Browser side: the editor box (classic and block editor) and the site scan.
import { setRegexBuilder, setSkipQuotes, replaceInText, replaceInHtml, splitHtml, maskedRanges } from './core.js';
import { isBlockEditor, blockAdapter } from './blocks.js';
import { checkPlaces, placeRegex } from './places.js';

const CFG = window.NZPN || {};
setRegexBuilder( placeRegex );
setSkipQuotes( !! CFG.skipQuotes );

const SKIP = CFG.skipQuotes ? /^(CODE|PRE|SCRIPT|STYLE|KBD|SAMP|VAR|TEXTAREA|BLOCKQUOTE|Q|CITE)$/ : /^(CODE|PRE|SCRIPT|STYLE|KBD|SAMP|VAR|TEXTAREA)$/;
const siteIgnored = new Set( CFG.ignored || [] );

const GROUPS = [
	{ kind: 'fix', title: 'Out-of-date place names', help: 'The official name has changed, or has macrons. Source: NZ Gazetteer.' },
	{ kind: 'check', title: 'Check these place names', help: 'Renamed places and official dual names. The old name can be right, for example in a historical context.' },
];

function el( tag, attrs = {}, ...kids ) {
	const n = document.createElement( tag );
	for ( const [ k, v ] of Object.entries( attrs ) ) {
		if ( k === 'class' ) {
			n.className = v;
		} else if ( k.startsWith( 'on' ) ) {
			n.addEventListener( k.slice( 2 ), v );
		} else {
			n.setAttribute( k, v );
		}
	}
	kids.flat().forEach( ( k ) => k != null && n.append( k ) );
	return n;
}

function ignoreSiteWide( name ) {
	const body = new URLSearchParams( { action: 'nzpn_ignore', nonce: CFG.nonce, name } );
	return fetch( CFG.ajaxUrl, { method: 'POST', credentials: 'same-origin', body } )
		.then( ( r ) => r.json() )
		.then( ( j ) => {
			if ( ! j || ! j.success ) {
				throw new Error( ( j && j.data ) || 'Could not save.' );
			}
			siteIgnored.add( name );
		} );
}

const label = ( i ) => ( i.to.length > 1 ? i.to.join( ' or ' ) : i.to[0] );

/* ---------------- Editor box ---------------- */

function editorBox( box ) {
	const out = box.querySelector( '.nzpn-out' );
	const run = box.querySelector( '.nzpn-run' );
	const ignored = new Set();
	const showPos = new Map();
	let blocks = null;
	const gutenberg = () => {
		if ( ! blocks && isBlockEditor() ) {
			blocks = blockAdapter();
		}
		return blocks;
	};
	const tmce = () => {
		const ed = window.tinymce && window.tinymce.get( 'content' );
		return ed && ! ed.isHidden() ? ed : null;
	};
	const textarea = () => document.getElementById( 'content' );

	const getHtml = () => {
		if ( gutenberg() ) {
			return gutenberg().getHtml();
		}
		const ed = tmce();
		const title = ( document.getElementById( 'title' ) || {} ).value || '';
		return '<p>' + title.replace( /</g, '&lt;' ) + '</p>' + ( ed ? ed.getContent() : textarea() ? textarea().value : '' );
	};

	function textNodes( root ) {
		const walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT, {
			acceptNode( n ) {
				for ( let p = n.parentNode; p && p !== root; p = p.parentNode ) {
					if ( SKIP.test( p.nodeName ) ) {
						return NodeFilter.FILTER_REJECT;
					}
				}
				return NodeFilter.FILTER_ACCEPT;
			},
		} );
		const list = [];
		while ( walker.nextNode() ) {
			list.push( walker.currentNode );
		}
		return list;
	}

	function fix( name, to ) {
		if ( gutenberg() ) {
			gutenberg().fix( name, to );
			return;
		}
		const titleEl = document.getElementById( 'title' );
		if ( titleEl ) {
			titleEl.value = replaceInText( titleEl.value, name, to );
		}
		const ed = tmce();
		if ( ed ) {
			textNodes( ed.getBody() ).forEach( ( n ) => {
				const v = replaceInText( n.nodeValue, name, to );
				if ( v !== n.nodeValue ) {
					n.nodeValue = v;
				}
			} );
			ed.undoManager.add();
			ed.setDirty( true );
			ed.fire( 'change' );
		} else if ( textarea() ) {
			textarea().value = replaceInHtml( textarea().value, name, to );
			textarea().dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
	}

	function show( name ) {
		const n = showPos.get( name ) || 0;
		if ( gutenberg() ) {
			if ( gutenberg().show( name, n ) ) {
				showPos.set( name, n + 1 );
			} else if ( n > 0 && gutenberg().show( name, 0 ) ) {
				showPos.set( name, 1 );
			}
			return;
		}
		let i = 0;
		const ed = tmce();
		const each = ( text, cb ) => {
			const ranges = maskedRanges( text );
			const re = placeRegex( name );
			let m;
			while ( ( m = re.exec( text ) ) ) {
				if ( ! ranges.some( ( r ) => m.index >= r[0] && m.index < r[1] ) && cb( m ) ) {
					return true;
				}
			}
			return false;
		};
		if ( ed ) {
			for ( const node of textNodes( ed.getBody() ) ) {
				const done = each( node.nodeValue, ( m ) => {
					if ( i++ !== n ) {
						return false;
					}
					const rng = ed.getDoc().createRange();
					rng.setStart( node, m.index );
					rng.setEnd( node, m.index + m[0].length );
					ed.focus();
					ed.selection.setRng( rng );
					ed.selection.scrollIntoView();
					return true;
				} );
				if ( done ) {
					showPos.set( name, n + 1 );
					return;
				}
			}
		} else if ( textarea() ) {
			let offset = 0;
			for ( const p of splitHtml( textarea().value ) ) {
				if ( ! p.skip ) {
					const base = offset;
					const done = each( p.raw, ( m ) => {
						if ( i++ !== n ) {
							return false;
						}
						const ta = textarea();
						ta.focus();
						ta.setSelectionRange( base + m.index, base + m.index + m[0].length );
						return true;
					} );
					if ( done ) {
						showPos.set( name, n + 1 );
						return;
					}
				}
				offset += p.raw.length;
			}
		}
		showPos.set( name, 0 );
		if ( n > 0 ) {
			show( name );
		}
	}

	function render( issues ) {
		out.textContent = '';
		issues = issues.filter( ( i ) => ! ignored.has( i.word ) && ! siteIgnored.has( i.word ) );
		if ( ! issues.length ) {
			out.append( el( 'p', { class: 'nzpn-ok' }, 'All place names are up to date.' ) );
			return;
		}
		const sure = issues.filter( ( i ) => i.kind === 'fix' && i.to.length === 1 );
		if ( sure.length > 1 ) {
			out.append( el( 'p', {}, el( 'button', { type: 'button', class: 'button button-primary', onclick() {
				sure.forEach( ( i ) => fix( i.word, i.to[0] ) );
				go();
			} }, `Fix all (${ sure.length })` ) ) );
		}
		for ( const g of GROUPS ) {
			const list = issues.filter( ( i ) => i.kind === g.kind );
			if ( ! list.length ) {
				continue;
			}
			out.append( el( 'h4', { class: 'nzpn-h' }, `${ g.title } (${ list.length })` ), el( 'p', { class: 'description' }, g.help ) );
			const ul = el( 'ul', { class: 'nzpn-list' } );
			for ( const i of list ) {
				const li = el( 'li', { class: 'nzpn-item' } );
				const head = el( 'div', { class: 'nzpn-word' }, el( 'strong', {}, i.word ), ' → ', el( 'strong', {}, label( i ) ) );
				if ( i.count > 1 ) {
					head.append( el( 'span', { class: 'nzpn-count' }, ` ×${ i.count }` ) );
				}
				li.append( head, el( 'div', { class: 'nzpn-note' }, `${ i.type }. ${ i.note }` ) );
				const acts = el( 'div', { class: 'nzpn-acts' } );
				i.to.forEach( ( t ) => acts.append( el( 'button', { type: 'button', class: 'button button-small', onclick() {
					fix( i.word, t );
					go();
				} }, i.to.length > 1 || i.kind === 'check' ? `Change to ${ t }` : 'Fix' ) ) );
				acts.append( el( 'button', { type: 'button', class: 'button-link', onclick() {
					show( i.word );
				} }, 'Show' ) );
				acts.append( el( 'button', { type: 'button', class: 'button-link', onclick() {
					ignored.add( i.word );
					li.remove();
				} }, 'Ignore' ) );
				acts.append( el( 'button', { type: 'button', class: 'button-link', onclick( e ) {
					e.target.disabled = true;
					ignoreSiteWide( i.word ).then( () => li.remove(), ( err ) => {
						e.target.disabled = false;
						window.alert( err.message );
					} );
				} }, 'Always ignore' ) );
				li.append( acts );
				ul.append( li );
			}
			out.append( ul );
		}
	}

	function go() {
		render( checkPlaces( getHtml() ) );
	}
	run.addEventListener( 'click', go );
}

/* ---------------- Site scan ---------------- */

function siteScan( root ) {
	const btn = root.querySelector( '.nzpn-scan' );
	const status = root.querySelector( '.nzpn-status' );
	const out = root.querySelector( '.nzpn-results' );

	async function fetchAll( type ) {
		const items = [];
		for ( let page = 1; ; page++ ) {
			const r = await fetch( `${ CFG.restUrl }wp/v2/${ type }${ CFG.restUrl.includes( '?' ) ? '&' : '?' }context=edit&status=publish&per_page=50&page=${ page }&_fields=id,title,content`, { credentials: 'same-origin', headers: { 'X-WP-Nonce': CFG.restNonce } } );
			if ( ! r.ok ) {
				if ( page > 1 && r.status === 400 ) {
					break;
				}
				throw new Error( `Could not load ${ type } (${ r.status }).` );
			}
			items.push( ...( await r.json() ) );
			status.textContent = `Loading ${ type }… ${ items.length }`;
			if ( page >= parseInt( r.headers.get( 'X-WP-TotalPages' ) || '1', 10 ) ) {
				break;
			}
		}
		return items;
	}

	btn.addEventListener( 'click', async () => {
		btn.disabled = true;
		out.textContent = '';
		try {
			const items = [ ...( await fetchAll( 'posts' ) ), ...( await fetchAll( 'pages' ) ) ];
			const all = new Map();
			for ( const it of items ) {
				const title = ( it.title && ( it.title.raw ?? it.title.rendered ) ) || '';
				const html = '<p>' + title + '</p>' + ( ( it.content && ( it.content.raw ?? it.content.rendered ) ) || '' );
				for ( const i of checkPlaces( html, siteIgnored ) ) {
					if ( ! all.has( i.word ) ) {
						all.set( i.word, { ...i, count: 0, pages: [] } );
					}
					const a = all.get( i.word );
					a.count += i.count;
					a.pages.push( { id: it.id, title: title || '(no title)' } );
				}
			}
			status.textContent = `Checked ${ items.length } published posts and pages.`;
			if ( ! all.size ) {
				out.append( el( 'p', {}, 'All place names are up to date.' ) );
			}
			for ( const g of GROUPS ) {
				const list = [ ...all.values() ].filter( ( i ) => i.kind === g.kind ).sort( ( a, b ) => b.count - a.count );
				if ( ! list.length ) {
					continue;
				}
				const tbody = el( 'tbody' );
				list.forEach( ( i ) => {
					const where = el( 'td' );
					i.pages.forEach( ( p, k ) => {
						if ( k ) {
							where.append( ', ' );
						}
						where.append( el( 'a', { href: `${ CFG.adminUrl }post.php?post=${ p.id }&action=edit`, target: '_blank' }, p.title ) );
					} );
					tbody.append( el( 'tr', {},
						el( 'td', {}, el( 'strong', {}, i.word ) ),
						el( 'td', {}, label( i ), el( 'div', { class: 'description' }, `${ i.type }. ${ i.note }` ) ),
						el( 'td', {}, String( i.count ) ),
						where ) );
				} );
				out.append( el( 'h2', {}, `${ g.title } (${ list.length })` ), el( 'p', { class: 'description' }, g.help ),
					el( 'table', { class: 'widefat striped' },
						el( 'thead', {}, el( 'tr', {}, el( 'th', {}, 'Name used' ), el( 'th', {}, 'Official name' ), el( 'th', {}, 'Times' ), el( 'th', {}, 'Where' ) ) ),
						tbody ) );
			}
		} catch ( e ) {
			status.textContent = e.message;
		}
		btn.disabled = false;
	} );
}

function start() {
	const once = ( fn ) => ( n ) => {
		if ( ! n.dataset.nzpn ) {
			n.dataset.nzpn = '1';
			fn( n );
		}
	};
	document.querySelectorAll( '.nzpn-box' ).forEach( once( editorBox ) );
	document.querySelectorAll( '.nzpn-site' ).forEach( once( siteScan ) );
}
if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', start );
} else {
	start();
}
