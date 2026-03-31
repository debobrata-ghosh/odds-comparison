/**
 * Optional client refresh: fetches REST payload (async) and updates the table body.
 */
( function () {
	const roots = document.querySelectorAll(
		'.wp-block-odds-comparison-odds-comparison[data-market][data-event]'
	);
	if ( ! roots.length ) {
		return;
	}

	roots.forEach( ( root ) => {
		const market = root.getAttribute( 'data-market' );
		const event = root.getAttribute( 'data-event' );
		const format = root.getAttribute( 'data-format' ) || 'decimal';
		const base = root.getAttribute( 'data-rest-url' );
		if ( ! market || ! event || ! base ) {
			return;
		}

		const url = new URL( base, window.location.href );
		url.searchParams.set( 'market', market );
		url.searchParams.set( 'event', event );
		url.searchParams.set( 'format', format );

		fetch( url.toString(), { credentials: 'same-origin' } )
			.then( ( r ) => r.json() )
			.then( ( data ) => {
				if ( ! data || ! Array.isArray( data.rows ) ) {
					return;
				}
				const tbody = root.querySelector( 'tbody' );
				if ( ! tbody ) {
					return;
				}
				tbody.innerHTML = '';
				data.rows.forEach( ( row ) => {
					const tr = document.createElement( 'tr' );
					tr.className = row.best
						? 'odds-comparison-row is-best'
						: 'odds-comparison-row';
					const tdName = document.createElement( 'td' );
					const tdOdds = document.createElement( 'td' );
					if ( row.affiliate_url ) {
						const a = document.createElement( 'a' );
						a.href = row.affiliate_url;
						a.rel = 'nofollow sponsored noopener';
						a.target = '_blank';
						a.textContent = row.label;
						tdName.appendChild( a );
					} else {
						tdName.textContent = row.label;
					}
					tdOdds.appendChild(
						document.createTextNode( String( row.display ) )
					);
					if ( row.best ) {
						tdOdds.appendChild( document.createTextNode( ' ' ) );
						const badge = document.createElement( 'span' );
						badge.className = 'odds-comparison-badge';
						badge.textContent = 'Best';
						tdOdds.appendChild( badge );
					}
					tr.appendChild( tdName );
					tr.appendChild( tdOdds );
					tbody.appendChild( tr );
				} );
			} )
			.catch( () => {
				/* keep server-rendered markup */
			} );
	} );
} )();
