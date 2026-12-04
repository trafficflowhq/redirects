<?php

declare( strict_types=1 );

use Brain\Monkey\Filters;

beforeEach(
	function () {
		require_once dirname( __DIR__, 2 ) . '/kingnature-redirects.php';
	}
);

dataset(
	'queries',
	[
		'no query string'           => [ '/ratgeber/a/', '', '/ratgeber/a/' ],
		'campaign parameters'       => [ '/ratgeber/a/', 'utm_source=x&utm_medium=y', '/ratgeber/a/?utm_source=x&utm_medium=y' ],
		'absolute target'           => [ 'https://www.example.ch/ratgeber/', 'gclid=abc', 'https://www.example.ch/ratgeber/?gclid=abc' ],
		'target with its own query' => [ '/ratgeber/?thema=haut', 'utm_source=x', '/ratgeber/?thema=haut' ],
		'target with a fragment'    => [ '/ratgeber/a/#faq', 'utm_source=x', '/ratgeber/a/?utm_source=x#faq' ],
		'encoded characters stay'   => [ '/ratgeber/', 'q=hund%20futter', '/ratgeber/?q=hund%20futter' ],
	]
);

it( 'keeps the query string of the request on a redirect', fn( string $target, string $query, string $expected ) => expect( kn_redirects_with_query( $target, $query ) )->toBe( $expected ) )->with( 'queries' );

it(
	'drops the query string when a site turns the filter off',
	function () {
		Filters\expectApplied( 'kn_redirects_keep_query' )->once()->with( true, '/neu/', 'utm_source=x' )->andReturn( false );

		expect( kn_redirects_with_query( '/neu/', 'utm_source=x' ) )->toBe( '/neu/' );
	}
);
