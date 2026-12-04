<?php

declare( strict_types=1 );

use Brain\Monkey\Functions;

beforeEach(
	function () {
		require_once dirname( __DIR__, 2 ) . '/kingnature-redirects.php';
	}
);

/**
 * Compile the given rules as if they were stored in the option.
 *
 * @param array<int, array<string, mixed>> $rules Stored rules.
 * @return array{exact: array, regex: array}
 */
function redirects_test_compile( array $rules ): array {
	Functions\when( 'get_option' )->justReturn(
		[
			'next_id' => count( $rules ) + 1,
			'rules'   => $rules,
		]
	);

	return kn_redirects_compiled( true );
}

dataset(
	'paths',
	[
		'full URL'                => [ 'https://www.example.ch/alt/seite/', '/alt/seite/' ],
		'missing leading slash'   => [ 'alt/seite', '/alt/seite' ],
		'double slashes'          => [ '//alt///seite', '/alt/seite' ],
		'blank'                   => [ '   ', '/' ],
		'host only'               => [ 'https://www.example.ch', '/' ],
		'surrounding white space' => [ ' /alt/ ', '/alt/' ],
	]
);

it( 'normalises a path or URL to a path', fn( string $value, string $expected ) => expect( kn_redirects_normalize_path( $value ) )->toBe( $expected ) )->with( 'paths' );

dataset(
	'slashes',
	[
		'plain path'         => [ '/neu', '/neu/' ],
		'already slashed'    => [ '/neu/', '/neu/' ],
		'root'               => [ '/', '/' ],
		'empty'              => [ '', '/' ],
		'file'               => [ '/files/flyer.pdf', '/files/flyer.pdf' ],
		'query string'       => [ '/shop?cat=1', '/shop?cat=1' ],
		'fragment'           => [ '/faq#versand', '/faq#versand' ],
		'regex back-reference' => [ '/neu/$1', '/neu/$1' ],
	]
);

it( 'adds a trailing slash only to plain paths', fn( string $path, string $expected ) => expect( kn_redirects_add_slash( $path ) )->toBe( $expected ) )->with( 'slashes' );

it(
	'treats the shop domains and their subdomains as own hosts',
	function () {
		expect( kn_redirects_is_own_host( 'kingnature.ch' ) )->toBeTrue()
			->and( kn_redirects_is_own_host( 'WWW.KINGNATURE.DE' ) )->toBeTrue()
			->and( kn_redirects_is_own_host( 'niels.dev.kingnature.ch' ) )->toBeTrue()
			->and( kn_redirects_is_own_host( 'notkingnature.ch' ) )->toBeFalse()
			->and( kn_redirects_is_own_host( 'example.com' ) )->toBeFalse();
	}
);

it(
	'compiles plain rules by path without trailing slash, and regex rules in order',
	function () {
		$compiled = redirects_test_compile(
			[
				1 => [
					'source'  => '/alt/',
					'target'  => '/neu/',
					'status'  => 301,
					'regex'   => false,
					'enabled' => true,
				],
				2 => [
					'source'  => '#^/blog/(.*)$#',
					'target'  => '/ratgeber/$1',
					'status'  => '302',
					'regex'   => true,
					'enabled' => true,
				],
				3 => [
					'source'  => '/weg',
					'target'  => '',
					'status'  => 410,
					'regex'   => false,
					'enabled' => true,
				],
			]
		);

		expect( $compiled['exact'] )->toBe(
			[
				'/alt' => [ '/neu/', 301 ],
				'/weg' => [ '', 410 ],
			]
		)->and( $compiled['regex'] )->toBe( [ [ '#^/blog/(.*)$#', '/ratgeber/$1', 302 ] ] );
	}
);

it(
	'skips disabled rules but keeps rules stored without the enabled flag',
	function () {
		$compiled = redirects_test_compile(
			[
				1 => [
					'source'  => '/aus',
					'target'  => '/x/',
					'status'  => 301,
					'enabled' => false,
				],
				2 => [
					'source' => '/alt',
					'target' => '/neu/',
					'status' => 301,
				],
			]
		);

		expect( array_keys( $compiled['exact'] ) )->toBe( [ '/alt' ] );
	}
);

it(
	'starts empty when the option is missing or damaged',
	function () {
		Functions\when( 'get_option' )->justReturn( 'kaputt' );

		expect( kn_redirects_data() )->toBe(
			[
				'next_id' => 1,
				'rules'   => [],
			]
		);
	}
);
