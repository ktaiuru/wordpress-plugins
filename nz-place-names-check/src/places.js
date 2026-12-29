// Find out-of-date place names in text, using data from the NZ Gazetteer.
import DATA from './places.json';
import { textPieces, maskedRanges } from './core.js';

// DATA: { "Old name": [ fix (1) or check (0), [ official names ], note, feature type ] }
const NAMES = Object.keys( DATA ).sort( ( a, b ) => b.length - a.length );
const esc = ( s ) => s.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ).replace( / /g, '\\s+' );

const BEFORE = '(?<![\\p{L}\\p{M}\\p{N}_])(?<!\\/\\s?)';
const AFTER = '(?![\\p{L}\\p{M}\\p{N}_])(?!\\s?\\/)';
// For renamed places and dual names: not when part of a longer name, such as "Tongariro National Park".
const NOT_LONGER_BEFORE = '(?<!\\p{Lu}[\\p{L}\\p{M}]*\\s)';
const NOT_LONGER_AFTER = '(?!\\s\\p{Lu})';

const ALL = new RegExp( BEFORE + '(' + NAMES.map( esc ).join( '|' ) + ')' + AFTER, 'gu' );

export const info = ( name ) => {
	const d = DATA[ name.replace( /\s+/g, ' ' ) ];
	return d ? { fix: d[0] === 1, to: d[1], note: d[2], type: d[3] } : null;
};

/** Regex for one old name, with the same rules used when finding it. */
export function placeRegex( name ) {
	const d = info( name );
	const strict = d && ! d.fix;
	return new RegExp(
		BEFORE + ( strict ? NOT_LONGER_BEFORE : '' ) + esc( name ) + AFTER + ( strict ? NOT_LONGER_AFTER : '' ),
		'gu'
	);
}

/** Check HTML. Returns one issue per old name found, with a count. */
export function checkPlaces( html, ignored = new Set() ) {
	const found = new Map();
	for ( const text of textPieces( html ) ) {
		const ranges = maskedRanges( text );
		ALL.lastIndex = 0;
		let m;
		while ( ( m = ALL.exec( text ) ) ) {
			const name = m[1].replace( /\s+/g, ' ' );
			if ( ignored.has( name ) || ranges.some( ( r ) => m.index >= r[0] && m.index < r[1] ) ) {
				continue;
			}
			const d = info( name );
			if ( ! d.fix ) {
				// Re-test with the stricter rules for renamed places and dual names.
				const re = new RegExp( placeRegex( name ).source, 'uy' );
				re.lastIndex = m.index;
				if ( ! re.test( text ) ) {
					continue;
				}
			}
			const cur = found.get( name );
			if ( cur ) {
				cur.count++;
			} else {
				found.set( name, { word: name, kind: d.fix ? 'fix' : 'check', to: d.to, note: d.note, type: d.type, count: 1 } );
			}
		}
	}
	return [ ...found.values() ].sort( ( a, b ) => ( a.kind === b.kind ? a.word.localeCompare( b.word ) : a.kind === 'fix' ? -1 : 1 ) );
}
