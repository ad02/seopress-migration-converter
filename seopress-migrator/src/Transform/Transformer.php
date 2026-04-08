<?php
/**
 * Base Transformer Class
 * Handles data transformations (URL normalization, robots flags, etc.)
 *
 * @package SPM\Transform
 */

namespace SPM\Transform;

class Transformer {

	/**
	 * Normalize a URL to be fully qualified
	 *
	 * @param string $url URL to normalize
	 * @return string|null Normalized URL or null if invalid
	 */
	public static function normalize_url( $url ) {
		if ( empty( $url ) ) {
			return null;
		}

		$url = trim( $url );

		// Already has scheme
		if ( preg_match( '~^https?://~', $url ) ) {
			return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : null;
		}

		// Relative path - make it absolute
		if ( $url[0] === '/' ) {
			$url = home_url( $url );
		} else {
			// Assume it's missing scheme
			$url = 'https://' . $url;
		}

		return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : null;
	}

	/**
	 * Parse Rank Math robots string into individual flags
	 *
	 * Rank Math stores robots as comma-separated string like "noindex,nofollow"
	 *
	 * @param string $robots_string Robots string from Rank Math
	 * @return array Associative array of robots flags and their boolean values
	 */
	public static function parse_rank_math_robots( $robots_string ) {
		$robots = [
			'index'      => 'yes',
			'follow'     => 'yes',
			'archive'    => 'yes',
			'imageindex' => 'yes',
			'snippet'    => 'yes',
		];

		if ( empty( $robots_string ) ) {
			return $robots;
		}

		$flags = array_map( 'trim', explode( ',', $robots_string ) );

		foreach ( $flags as $flag ) {
			// Handle noindex, nofollow, etc.
			if ( strpos( $flag, 'no' ) === 0 ) {
				$key = substr( $flag, 2 ); // Remove 'no' prefix
				if ( isset( $robots[ $key ] ) ) {
					$robots[ $key ] = 'no';
				}
			}
		}

		return $robots;
	}

	/**
	 * Invert a boolean value
	 *
	 * Used for Yoast meta-robots-noindex which is 0/1 but needs to be inverted to index (yes/no)
	 *
	 * @param mixed $value Value to invert
	 * @return string 'yes' or 'no'
	 */
	public static function invert_boolean( $value ) {
		// Handle various truthy/falsy values
		$is_true = (bool) $value;

		// If value is true (noindex=1), return 'no' (don't index)
		// If value is false (noindex=0), return 'yes' (do index)
		return $is_true ? 'no' : 'yes';
	}

	/**
	 * Normalize Yoast robots flags to SEOPress format
	 *
	 * @param array $yoast_meta Yoast post meta array
	 * @return array Robots flags for SEOPress
	 */
	public static function normalize_yoast_robots( $yoast_meta ) {
		$robots = [
			'index'      => 'yes',
			'follow'     => 'yes',
			'archive'    => 'yes',
			'imageindex' => 'yes',
			'snippet'    => 'yes',
		];

		// Yoast uses meta-robots-noindex and meta-robots-nofollow
		if ( isset( $yoast_meta['_yoast_wpseo_meta-robots-noindex'] ) ) {
			$robots['index'] = self::invert_boolean( $yoast_meta['_yoast_wpseo_meta-robots-noindex'] );
		}

		if ( isset( $yoast_meta['_yoast_wpseo_meta-robots-nofollow'] ) ) {
			$robots['follow'] = self::invert_boolean( $yoast_meta['_yoast_wpseo_meta-robots-nofollow'] );
		}

		return $robots;
	}

	/**
	 * Ensure value is not empty before writing
	 *
	 * @param mixed $value Value to check
	 * @return bool True if value should be migrated, false if empty
	 */
	public static function is_empty_value( $value ) {
		if ( is_null( $value ) ) {
			return true;
		}

		if ( is_string( $value ) && empty( trim( $value ) ) ) {
			return true;
		}

		if ( is_array( $value ) && empty( $value ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Escape and sanitize meta value before storage
	 *
	 * @param mixed $value Value to sanitize
	 * @return mixed Sanitized value
	 */
	public static function sanitize_meta_value( $value ) {
		if ( is_array( $value ) ) {
			return array_map( [ self::class, 'sanitize_meta_value' ], $value );
		}

		if ( is_string( $value ) ) {
			// Strip tags but preserve formatting
			return wp_kses_post( $value );
		}

		return $value;
	}

	/**
	 * Translate template variables from vendor to SEOPress format
	 *
	 * @param string $template Template string with vendor variables
	 * @param array  $mappings Variable mappings from config
	 * @return string Translated template with SEOPress variables
	 */
	public static function translate_template_variables( $template, $mappings ) {
		if ( empty( $template ) || empty( $mappings ) ) {
			return $template;
		}

		$translated = $template;

		foreach ( $mappings as $from => $to ) {
			$translated = str_replace( $from, $to, $translated );
		}

		return $translated;
	}

	/**
	 * Validate and extract regex from redirect pattern
	 *
	 * @param string $pattern Regex pattern
	 * @param bool   $is_regex Whether pattern is regex
	 * @return array Validated regex data
	 */
	public static function validate_redirect_regex( $pattern, $is_regex = false ) {
		$result = [
			'valid'   => false,
			'pattern' => $pattern,
			'is_regex' => $is_regex,
			'error'   => null,
		];

		if ( ! $is_regex ) {
			$result['valid'] = true;
			return $result;
		}

		// Test if regex is valid by attempting to match
		// Wrap in delimiters if needed
		$pattern_to_test = $pattern;
		if ( $pattern_to_test[0] !== '/' ) {
			$pattern_to_test = '/' . $pattern . '/i';
		}

		// Suppress warnings for invalid regex
		$test = @preg_match( $pattern_to_test, '' );

		if ( $test === false ) {
			$result['error'] = 'Invalid regex pattern: ' . preg_last_error_msg();
			return $result;
		}

		$result['valid'] = true;
		return $result;
	}

	/**
	 * Normalize redirect status code
	 *
	 * @param mixed $code HTTP status code
	 * @return int Valid HTTP redirect code
	 */
	public static function normalize_redirect_code( $code ) {
		$code = (int) $code;

		// Valid redirect codes
		$valid_codes = [ 301, 302, 303, 307, 308, 410, 451 ];

		if ( in_array( $code, $valid_codes, true ) ) {
			return $code;
		}

		// Default to 301
		return 301;
	}

	/**
	 * Normalize social media image URL
	 *
	 * Checks if image is valid URL or WordPress attachment
	 *
	 * @param mixed $image URL string or attachment ID
	 * @return string|null Valid image URL or null
	 */
	public static function normalize_social_image( $image ) {
		if ( empty( $image ) ) {
			return null;
		}

		// If it's numeric, assume it's an attachment ID
		if ( is_numeric( $image ) ) {
			$attachment = get_post( $image );
			if ( $attachment && 'attachment' === $attachment->post_type ) {
				return wp_get_attachment_url( $image );
			}
			return null;
		}

		// If it's a URL, validate it
		if ( is_string( $image ) ) {
			$normalized = self::normalize_url( $image );
			if ( $normalized ) {
				return $normalized;
			}
		}

		return null;
	}

	/**
	 * Convert value to SEOPress robot flag format (yes/no)
	 *
	 * @param mixed $value Value to convert
	 * @return string 'yes' or 'no'
	 */
	public static function to_seopress_robot_flag( $value ) {
		// Handle various input types
		if ( is_string( $value ) ) {
			$value = strtolower( trim( $value ) );
			if ( in_array( $value, [ 'yes', 'true', '1', 'on' ], true ) ) {
				return 'yes';
			}
			return 'no';
		}

		if ( is_bool( $value ) ) {
			return $value ? 'yes' : 'no';
		}

		// Numeric
		return (int) $value > 0 ? 'yes' : 'no';
	}

	/**
	 * Extract primary category from post
	 *
	 * @param int $post_id Post ID
	 * @return string Category name or empty string
	 */
	public static function get_primary_category( $post_id ) {
		$categories = get_the_category( $post_id );

		if ( empty( $categories ) ) {
			return '';
		}

		// Return first category (primary)
		return $categories[0]->name ?? '';
	}

	/**
	 * Extract primary tag from post
	 *
	 * @param int $post_id Post ID
	 * @return string Tag name or empty string
	 */
	public static function get_primary_tag( $post_id ) {
		$tags = get_the_tags( $post_id );

		if ( empty( $tags ) ) {
			return '';
		}

		// Return first tag (primary)
		return $tags[0]->name ?? '';
	}

	/**
	 * Format date for template variables
	 *
	 * @param string $date Date string
	 * @param string $format Date format (default: Y-m-d)
	 * @return string Formatted date
	 */
	public static function format_date( $date, $format = 'Y-m-d' ) {
		if ( empty( $date ) ) {
			return '';
		}

		$timestamp = strtotime( $date );
		if ( false === $timestamp ) {
			return $date;
		}

		return date( $format, $timestamp );
	}

	/**
	 * Handle overwrite policy decision
	 *
	 * @param mixed  $existing_value Current SEOPress value
	 * @param mixed  $new_value      New value from vendor
	 * @param string $policy         Policy: 'fill-blanks' or 'force'
	 * @return bool True if should overwrite
	 */
	public static function should_overwrite( $existing_value, $new_value, $policy = 'fill-blanks' ) {
		// Always overwrite if force policy
		if ( 'force' === $policy ) {
			return true;
		}

		// fill-blanks: only overwrite if existing is empty
		if ( 'fill-blanks' === $policy ) {
			return self::is_empty_value( $existing_value );
		}

		return false;
	}

	/**
	 * Batch transform an array of values
		 *
	 * @param array    $values Array of values
	 * @param callable $callback Transformation callback
	 * @return array Transformed values
	 */
	public static function batch_transform( $values, $callback ) {
		if ( ! is_callable( $callback ) ) {
			return $values;
		}

		$transformed = [];

		foreach ( $values as $key => $value ) {
			$transformed[ $key ] = call_user_func( $callback, $value );
		}

		return $transformed;
	}
}
