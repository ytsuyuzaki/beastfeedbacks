<?php
/**
 * CSVデータのエスケープ処理
 *
 * @link       https://beastfeedbacks.com
 * @since      0.1.10
 *
 * @package    BeastFeedbacks
 * @subpackage BeastFeedbacks/includes
 */

/**
 * CSVデータのエスケープロジック
 */
class BeastFeedbacks_CSV_Escaper {

	/**
	 * Self class
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Constructor
	 */
	private function __construct() {
	}

	/**
	 * Instance
	 *
	 * @return self
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Escape a string to be used in a CSV context
	 *
	 * Malicious input can inject formulas into CSV files, opening up the possibility for phishing attacks and
	 * disclosure of sensitive information.
	 *
	 * Additionally, Excel exposes the ability to launch arbitrary commands through the DDE protocol.
	 *
	 * @see https://www.contextis.com/en/blog/comma-separated-vulnerabilities
	 *
	 * @param string|array $field - the CSV field.
	 *
	 * @return string
	 */
	public function esc_csv( $field ) {
		if ( is_array( $field ) ) {
			$field = implode( ',', array_map( 'strval', array_filter( $field, 'is_scalar' ) ) );
		}

		$string_field = (string) $field;

		if ( '' === $string_field ) {
			return $field;
		}

		// Fast path: Check if any active content trigger character is present anywhere in the string.
		if ( false === strpbrk( $string_field, "=+-@|%\t\r\n" ) ) {
			return $field;
		}

		static $active_content_triggers = array(
			'='  => true,
			'+'  => true,
			'-'  => true,
			'@'  => true,
			'|'  => true,
			'%'  => true,
			"\t" => true,
			"\r" => true,
			"\n" => true,
		);

		$needs_escaping = $this->starts_with_formula_trigger( $string_field, $active_content_triggers );

		// Performance optimization: Avoid preg_split() overhead for strings without newlines.
		if ( ! $needs_escaping && false !== strpbrk( $string_field, "\r\n" ) ) {
			$lines = preg_split( '/(\r\n|\r|\n)/', $string_field );
			foreach ( $lines as $line ) {
				if ( $this->starts_with_formula_trigger( $line, $active_content_triggers ) ) {
					$needs_escaping = true;
					break;
				}
			}
		}

		if ( $needs_escaping && 0 !== strpos( $string_field, "' " ) ) {
			$field = "' " . $field;
		}

		return $field;
	}

	/**
	 * Determine whether a line begins with a spreadsheet formula trigger.
	 *
	 * Security: Spreadsheet applications ignore leading BOM and Unicode whitespace/format
	 * characters, so checking only ASCII whitespace lets a formula hide behind them.
	 *
	 * @param string $line                   Single line of the CSV field.
	 * @param array  $active_content_triggers Map of dangerous leading characters.
	 * @return bool True if the line starts with a formula trigger.
	 */
	private function starts_with_formula_trigger( string $line, array $active_content_triggers ): bool {
		// Performance optimization: Using direct byte offset $trimmed[0] avoids expensive mb_substr()
		// overhead because all trigger characters are single-byte ASCII characters.
		$trimmed = ltrim( $line, " \v\0\x0C" );
		if ( '' === $trimmed ) {
			return false;
		}

		if ( isset( $active_content_triggers[ $trimmed[0] ] ) ) {
			return true;
		}

		// Strip UTF-8 BOM, Unicode separators (e.g. NBSP, ideographic space), and
		// format characters (e.g. zero-width space) that spreadsheets skip at line start.
		$normalized = preg_replace( '/^(?:\xEF\xBB\xBF|[\p{Z}\p{Cf}])+/u', '', $trimmed );
		if ( ! is_string( $normalized ) ) {
			return false;
		}

		return '' !== $normalized && isset( $active_content_triggers[ $normalized[0] ] );
	}
}
