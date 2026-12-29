/* Glossary editor: add and remove rows. */
( function () {
	const table = document.getElementById( 'kupu-table' );
	const add = document.getElementById( 'kupu-add' );
	if ( ! table || ! add ) {
		return;
	}
	const body = table.tBodies[0];
	table.addEventListener( 'click', ( e ) => {
		if ( e.target.classList.contains( 'kupu-remove' ) ) {
			const row = e.target.closest( 'tr' );
			if ( body.rows.length > 1 ) {
				row.remove();
			} else {
				row.querySelectorAll( 'input, textarea' ).forEach( ( f ) => ( f.value = '' ) );
			}
		}
	} );
	add.addEventListener( 'click', () => {
		const last = body.rows[ body.rows.length - 1 ];
		const row = last.cloneNode( true );
		const n = Date.now();
		row.querySelectorAll( 'input, textarea' ).forEach( ( f ) => {
			f.value = '';
			f.name = f.name.replace( /\[\d+\]/, '[' + n + ']' );
		} );
		body.appendChild( row );
		row.querySelector( 'input' ).focus();
	} );
}() );
