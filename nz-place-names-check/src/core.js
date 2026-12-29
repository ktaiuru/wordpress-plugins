// Core checker: shared by the editor box and the site scan. No DOM needed here.

const MACRON_CHARS = /[āēīōūĀĒĪŌŪ]/;
const REO_SHAPE = /^((ng|wh|[hkmnprtw])?[aeiouāēīōū])+$/i;
const WORD = /[\p{L}\p{M}]+(?:['’][\p{L}\p{M}]+)*(?:-[\p{L}\p{M}]+(?:['’][\p{L}\p{M}]+)*)*/gu;
// Things that are never checked: web and email addresses, domain names, shortcodes.
const MASK = /\[[^\]\n]{1,200}\]|https?:\/\/\S+|www\.\S+|\S+@\S+\.\S+|[\p{L}\d-]+(?:\.[\p{L}\d-]+)+/gu;
let SKIP_TAGS = /^(code|pre|script|style|kbd|samp|var|textarea)$/i;
/** Also leave quotations alone (historical quotes keep their original spelling). */
export function setSkipQuotes( on ) {
	SKIP_TAGS = on ? /^(code|pre|script|style|kbd|samp|var|textarea|blockquote|q|cite)$/i : /^(code|pre|script|style|kbd|samp|var|textarea)$/i;
}

export function applyCase( orig, target ) {
	const letters = orig.replace( /[^\p{L}]/gu, '' );
	if ( letters.length > 1 && letters === letters.toUpperCase() ) {
		return target.toUpperCase();
	}
	if ( target[0] === target[0].toUpperCase() ) {
		return target;
	}
	if ( orig[0] === orig[0].toUpperCase() ) {
		return target[0].toUpperCase() + target.slice( 1 );
	}
	return target;
}

/** Ranges [start, end) of text that must not be checked or changed. */
export function maskedRanges( text ) {
	const out = [];
	MASK.lastIndex = 0;
	let m;
	while ( ( m = MASK.exec( text ) ) ) {
		out.push( [ m.index, m.index + m[0].length ] );
	}
	return out;
}

const inRanges = ( i, ranges ) => ranges.some( ( r ) => i >= r[0] && i < r[1] );

export function decodeEntities( s ) {
	const named = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ', rsquo: '’', lsquo: '‘', ldquo: '“', rdquo: '”', ndash: '–', mdash: '—', hellip: '…', macr: '¯' };
	return s.replace( /&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, ( all, e ) => {
		if ( e[0] === '#' ) {
			const n = e[1].toLowerCase() === 'x' ? parseInt( e.slice( 2 ), 16 ) : parseInt( e.slice( 1 ), 10 );
			return Number.isFinite( n ) ? String.fromCodePoint( n ) : all;
		}
		return named[ e.toLowerCase() ] ?? all;
	} );
}

/**
 * Split HTML into pieces. Text pieces are { text, skip:false } and can be checked;
 * tags, comments and the inside of <code>, <pre> etc. are kept as { raw, skip:true }.
 */
export function splitHtml( html ) {
	const parts = [];
	const re = /<!--[\s\S]*?-->|<\/?([a-zA-Z][\w-]*)\b[^>]*>/g;
	let last = 0;
	let skipDepth = 0;
	let skipTag = '';
	let m;
	while ( ( m = re.exec( html ) ) ) {
		if ( m.index > last ) {
			parts.push( { raw: html.slice( last, m.index ), skip: skipDepth > 0 } );
		}
		parts.push( { raw: m[0], skip: true } );
		const tag = m[1];
		if ( tag ) {
			const closing = m[0][1] === '/';
			if ( ! skipDepth && ! closing && SKIP_TAGS.test( tag ) ) {
				skipDepth = 1;
				skipTag = tag.toLowerCase();
			} else if ( skipDepth && tag.toLowerCase() === skipTag ) {
				skipDepth += closing ? -1 : 1;
			}
		}
		last = re.lastIndex;
	}
	if ( last < html.length ) {
		parts.push( { raw: html.slice( last ), skip: skipDepth > 0 } );
	}
	return parts;
}

/** Plain-text pieces of some HTML that should be checked. */
export function textPieces( html ) {
	return splitHtml( html ).filter( ( p ) => ! p.skip ).map( ( p ) => decodeEntities( p.raw ) );
}

/** Regex that matches one whole word, not part of a longer word. */
export function wordRegex( word ) {
	const esc = word.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
	return new RegExp( '(?<![\\p{L}\\p{M}\\p{N}_])' + esc + '(?![\\p{L}\\p{M}\\p{N}_])', 'gu' );
}

/** The regex used to find a word or name; the place-name checker swaps in its own. */
export let regexFor = wordRegex;
export function setRegexBuilder( fn ) {
	regexFor = fn;
}

/** Replace a whole word in plain text, leaving addresses and shortcodes alone. */
export function replaceInText( text, word, to ) {
	const ranges = maskedRanges( text );
	return text.replace( regexFor( word ), ( m, offset ) => ( inRanges( offset, ranges ) ? m : to ) );
}

/** Replace a whole word in HTML, only in checkable text (never in tags, attributes or code). */
export function replaceInHtml( html, word, to ) {
	// Text pieces are changed in their raw (entity-encoded) form; the words we change never contain entities.
	return splitHtml( html ).map( ( p ) => ( p.skip ? p.raw : replaceInText( p.raw, word, to ) ) ).join( '' );
}

