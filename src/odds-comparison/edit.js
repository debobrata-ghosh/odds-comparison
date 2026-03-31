/**
 * Block editor: inspector controls + server-side preview.
 */
import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	FormTokenField,
	Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useMemo, useState } from '@wordpress/element';

import './editor.scss';

const FORMATS = [
	{ label: __( 'Decimal', 'odds-comparison' ), value: 'decimal' },
	{ label: __( 'Fractional', 'odds-comparison' ), value: 'fractional' },
	{ label: __( 'American', 'odds-comparison' ), value: 'american' },
];

export default function Edit( { attributes, setAttributes } ) {
	const { market, eventKey, displayFormat, bookmakerIds } = attributes;

	const [ bookies, setBookies ] = useState( [] );
	const [ isLoadingBookies, setIsLoadingBookies ] = useState( true );

	useEffect( () => {
		let alive = true;
		setIsLoadingBookies( true );
		apiFetch( { path: '/odds-comparison/v1/bookmakers' } )
			.then( ( res ) => {
				if ( ! alive ) return;
				setBookies( Array.isArray( res?.bookmakers ) ? res.bookmakers : [] );
			} )
			.catch( () => {
				if ( ! alive ) return;
				setBookies( [] );
			} )
			.finally( () => {
				if ( ! alive ) return;
				setIsLoadingBookies( false );
			} );
		return () => {
			alive = false;
		};
	}, [] );

	const suggestions = useMemo( () => bookies.map( ( b ) => b.id ), [ bookies ] );
	const enabledHint = useMemo(
		() => bookies.filter( ( b ) => b.enabled ).map( ( b ) => b.id ),
		[ bookies ]
	);

	const bookmakerTokens = Array.isArray( bookmakerIds ) ? bookmakerIds : [];

	const blockProps = useBlockProps( { className: 'odds-comparison-block-editor' } );

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Odds source', 'odds-comparison' ) } initialOpen>
					<TextControl
						label={ __( 'Market slug', 'odds-comparison' ) }
						value={ market }
						onChange={ ( v ) => setAttributes( { market: v || 'football' } ) }
						help={ __(
							'Examples: football, cricket. Must match what your fetchers use.',
							'odds-comparison'
						) }
					/>
					<TextControl
						label={ __( 'Event key', 'odds-comparison' ) }
						value={ eventKey }
						onChange={ ( v ) => setAttributes( { eventKey: v || 'demo-match' } ) }
						help={ __(
							'Stable identifier for the fixture (used for caching).',
							'odds-comparison'
						) }
					/>
					<SelectControl
						label={ __( 'Odds format', 'odds-comparison' ) }
						value={ displayFormat }
						options={ FORMATS }
						onChange={ ( v ) => setAttributes( { displayFormat: v } ) }
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Bookmakers (optional)', 'odds-comparison' ) }
					initialOpen={ false }
				>
					{ isLoadingBookies ? (
						<p className="odds-comparison-ssr-loading">
							<Spinner />
						</p>
					) : null }
					<FormTokenField
						label={ __( 'Limit to these bookmakers', 'odds-comparison' ) }
						value={ bookmakerTokens }
						suggestions={ suggestions }
						onChange={ ( tokens ) =>
							setAttributes( {
								bookmakerIds: tokens.map( ( t ) => t.trim().toLowerCase() ).filter( Boolean ),
							} )
						}
						help={ __(
							'Leave empty to use all bookmakers enabled in Odds Comparison settings.',
							'odds-comparison'
						) }
					/>
					{ ! isLoadingBookies && enabledHint.length ? (
						<p className="description">
							{ __(
								'Enabled in settings:',
								'odds-comparison'
							) }{' '}
							<code>{ enabledHint.join( ', ' ) }</code>
						</p>
					) : null }
				</PanelBody>
			</InspectorControls>

			<ServerSideRender
				block="odds-comparison/odds-comparison"
				attributes={ attributes }
				LoadingResponsePlaceholder={ () => (
					<p className="odds-comparison-ssr-loading">
						<Spinner />
					</p>
				) }
			/>
		</div>
	);
}
