<?php
/**
 * Transformer Unit Tests
 * Tests all data transformation utility functions
 *
 * @package SPM\Tests\Unit
 */

namespace SPM\Tests\Unit;

use SPM\Transform\Transformer;

class TransformerTest extends \SPM_TestCase {

	/**
	 * Test normalize_url with valid URLs
	 */
	public function test_normalize_url_with_valid_urls() {
		$urls = [
			'https://example.com' => 'https://example.com',
			'http://example.com/' => 'http://example.com/',
			'https://example.com/path' => 'https://example.com/path',
			'/relative/path' => '/relative/path',
		];

		foreach ( $urls as $input => $expected ) {
			$result = Transformer::normalize_url( $input );
			$this->assertEquals( $expected, $result, "Failed for URL: {$input}" );
		}
	}

	/**
	 * Test normalize_url with invalid URLs
	 */
	public function test_normalize_url_with_invalid_urls() {
		$result = Transformer::normalize_url( 'not a url' );
		$this->assertFalse( $result, 'Invalid URL should return false' );

		$result = Transformer::normalize_url( '' );
		$this->assertFalse( $result, 'Empty URL should return false' );
	}

	/**
	 * Test parse_rank_math_robots
	 */
	public function test_parse_rank_math_robots() {
		$cases = [
			'noindex,nofollow' => [ 'noindex' => 'noindex', 'nofollow' => 'nofollow' ],
			'noindex' => [ 'noindex' => 'noindex' ],
			'nofollow' => [ 'nofollow' => 'nofollow' ],
			'' => [],
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::parse_rank_math_robots( $input );
			$this->assertEquals( $expected, $result, "Failed for robots: {$input}" );
		}
	}

	/**
	 * Test invert_boolean
	 */
	public function test_invert_boolean() {
		$cases = [
			[ '0', 'yes' ],
			[ '1', 'no' ],
			[ 0, 'yes' ],
			[ 1, 'no' ],
			[ true, 'no' ],
			[ false, 'yes' ],
		];

		foreach ( $cases as [ $input, $expected ] ) {
			$result = Transformer::invert_boolean( $input );
			$this->assertEquals( $expected, $result, "Failed for boolean: {$input}" );
		}
	}

	/**
	 * Test normalize_yoast_robots
	 */
	public function test_normalize_yoast_robots() {
		$cases = [
			[ [ '_yoast_wpseo_meta-robots-noindex' => '1' ], [ 'noindex' => 'noindex' ] ],
			[ [ '_yoast_wpseo_meta-robots-nofollow' => '1' ], [ 'nofollow' => 'nofollow' ] ],
			[ [ '_yoast_wpseo_meta-robots-noindex' => '0' ], [] ],
			[ [], [] ],
		];

		foreach ( $cases as [ $input, $expected ] ) {
			$result = Transformer::normalize_yoast_robots( $input );
			$this->assertEquals( $expected, $result, "Failed for Yoast robots conversion" );
		}
	}

	/**
	 * Test validate_redirect_regex with valid patterns
	 */
	public function test_validate_redirect_regex_with_valid_patterns() {
		$patterns = [
			'/^\/old-page$/' => true,
			'/^\/blog\/.+$/' => true,
			'/old/' => true,
		];

		foreach ( $patterns as $pattern => $expected ) {
			$result = Transformer::validate_redirect_regex( $pattern, true );
			$this->assertTrue( $result, "Failed to validate regex: {$pattern}" );
		}
	}

	/**
	 * Test validate_redirect_regex with invalid patterns
	 */
	public function test_validate_redirect_regex_with_invalid_patterns() {
		$patterns = [
			'/(?P<invalid>/' => false,
			'/[/' => false,
		];

		foreach ( $patterns as $pattern => $expected ) {
			$result = Transformer::validate_redirect_regex( $pattern, true );
			$this->assertFalse( $result, "Invalid regex should return false: {$pattern}" );
		}
	}

	/**
	 * Test validate_redirect_regex with non-regex
	 */
	public function test_validate_redirect_regex_with_non_regex() {
		$result = Transformer::validate_redirect_regex( '/old-path', false );
		$this->assertTrue( $result, 'Non-regex paths should always be valid' );
	}

	/**
	 * Test normalize_redirect_code
	 */
	public function test_normalize_redirect_code() {
		$cases = [
			'301' => '301',
			'302' => '302',
			'307' => '307',
			'410' => '410',
			'451' => '451',
			'999' => '301', // Invalid code should default to 301
			'' => '301',
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::normalize_redirect_code( $input );
			$this->assertEquals( $expected, $result, "Failed for redirect code: {$input}" );
		}
	}

	/**
	 * Test should_overwrite with fill-blanks policy
	 */
	public function test_should_overwrite_with_fill_blanks_policy() {
		// Should overwrite when existing is empty
		$this->assertTrue(
			Transformer::should_overwrite( '', 'new_value', 'fill-blanks' ),
			'Should overwrite empty existing value'
		);

		// Should not overwrite when existing has value
		$this->assertFalse(
			Transformer::should_overwrite( 'existing_value', 'new_value', 'fill-blanks' ),
			'Should not overwrite existing value with fill-blanks'
		);

		// Should not overwrite null
		$this->assertTrue(
			Transformer::should_overwrite( null, 'new_value', 'fill-blanks' ),
			'Should treat null as empty'
		);
	}

	/**
	 * Test should_overwrite with force policy
	 */
	public function test_should_overwrite_with_force_policy() {
		$this->assertTrue(
			Transformer::should_overwrite( '', 'new_value', 'force' ),
			'Force policy should overwrite empty'
		);

		$this->assertTrue(
			Transformer::should_overwrite( 'existing_value', 'new_value', 'force' ),
			'Force policy should always overwrite'
		);
	}

	/**
	 * Test translate_template_variables
	 */
	public function test_translate_template_variables() {
		$template = '%title% | %sitename%';
		$mappings = [
			'%title%'    => '${post_title}',
			'%sitename%' => '${site_title}',
		];

		$result = Transformer::translate_template_variables( $template, $mappings );
		$this->assertEquals( '${post_title} | ${site_title}', $result );
	}

	/**
	 * Test translate_template_variables with unknown tokens
	 */
	public function test_translate_template_variables_with_unknown_tokens() {
		$template = '%title% | %unknown%';
		$mappings = [
			'%title%' => '${post_title}',
		];

		$result = Transformer::translate_template_variables( $template, $mappings );
		// Unknown tokens should be preserved
		$this->assertStringContainsString( '${post_title}', $result );
		$this->assertStringContainsString( '%unknown%', $result );
	}

	/**
	 * Test translate_template_variables with empty template
	 */
	public function test_translate_template_variables_with_empty_template() {
		$result = Transformer::translate_template_variables( '', [] );
		$this->assertEquals( '', $result );
	}

	/**
	 * Test sanitize_meta_key
	 */
	public function test_sanitize_meta_key() {
		$cases = [
			'_seopress_title' => '_seopress_title',
			'rank_math_title' => 'rank_math_title',
			'Invalid Key!' => 'invalid_key',
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::sanitize_meta_key( $input );
			$this->assertEquals( $expected, $result, "Failed for meta key: {$input}" );
		}
	}

	/**
	 * Test strip_trailing_slash
	 */
	public function test_strip_trailing_slash() {
		$cases = [
			'https://example.com/' => 'https://example.com',
			'https://example.com' => 'https://example.com',
			'/path/' => '/path',
			'/path' => '/path',
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::strip_trailing_slash( $input );
			$this->assertEquals( $expected, $result, "Failed for: {$input}" );
		}
	}

	/**
	 * Test ensure_trailing_slash
	 */
	public function test_ensure_trailing_slash() {
		$cases = [
			'https://example.com' => 'https://example.com/',
			'https://example.com/' => 'https://example.com/',
			'/path' => '/path/',
			'/path/' => '/path/',
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::ensure_trailing_slash( $input );
			$this->assertEquals( $expected, $result, "Failed for: {$input}" );
		}
	}

	/**
	 * Test extract_domain_from_url
	 */
	public function test_extract_domain_from_url() {
		$cases = [
			'https://example.com/path' => 'example.com',
			'https://subdomain.example.com/path' => 'subdomain.example.com',
			'http://example.com:8080/path' => 'example.com:8080',
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::extract_domain_from_url( $input );
			$this->assertEquals( $expected, $result, "Failed for: {$input}" );
		}
	}

	/**
	 * Test is_relative_url
	 */
	public function test_is_relative_url() {
		$cases = [
			'/path/to/page' => true,
			'/path' => true,
			'https://example.com' => false,
			'http://example.com' => false,
		];

		foreach ( $cases as $input => $expected ) {
			$result = Transformer::is_relative_url( $input );
			$this->assertEquals( $expected, $result, "Failed for: {$input}" );
		}
	}
}
