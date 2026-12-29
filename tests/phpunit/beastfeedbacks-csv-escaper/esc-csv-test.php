<?php
/**
 * Tests for BeastFeedbacks_CSV_Escaper.
 *
 * @package BeastFeedbacks
 */

class BeastFeedbacks_CSV_Escaper_Test extends BeastFeedbacks_TestCase {

	/**
	 * Setup.
	 */
	protected function set_up(): void {
		parent::set_up();
	}

	/**
	 * Clean up.
	 */
	protected function tear_down(): void {
		parent::tear_down();
	}

	/** @test */
	public function esc_csv_prefixes_when_dangerous_first_char(): void {
		$escaper = \BeastFeedbacks_CSV_Escaper::get_instance();

		$this->assertSame( "' =SUM(A1:A2)", $escaper->esc_csv( '=SUM(A1:A2)' ) );
		$this->assertSame( "' +1+2", $escaper->esc_csv( '+1+2' ) );
		$this->assertSame( "' -1", $escaper->esc_csv( '-1' ) );
		$this->assertSame( "' @cmd", $escaper->esc_csv( '@cmd' ) );
		$this->assertSame( "' \tcmd", $escaper->esc_csv( "\tcmd" ) );
		$this->assertSame( "' \rcmd", $escaper->esc_csv( "\rcmd" ) );
		$this->assertSame( "'  =SUM(A1:A2)", $escaper->esc_csv( ' =SUM(A1:A2)' ) );
		$this->assertSame( "'   +1+2", $escaper->esc_csv( '  +1+2' ) );
		$this->assertSame( "' \x0C=SUM(A1:A2)", $escaper->esc_csv( "\x0C=SUM(A1:A2)" ) );
		$this->assertSame( "' Line1\n=SUM(A1:A2)", $escaper->esc_csv( "Line1\n=SUM(A1:A2)" ) );

		$this->assertSame( 'safe', $escaper->esc_csv( 'safe' ) );
		$this->assertSame( '  space', $escaper->esc_csv( '  space' ) );
	}

	/** @test */
	public function esc_csv_handles_arrays(): void {
		$escaper = \BeastFeedbacks_CSV_Escaper::get_instance();
		$this->assertSame( '1,2,3', $escaper->esc_csv( array( 1, 2, 3 ) ) );
		$this->assertSame( "' =1,2", $escaper->esc_csv( array( '=1', 2 ) ) );
	}

	/** @test */
	public function esc_csv_handles_empty_string(): void {
		$escaper = \BeastFeedbacks_CSV_Escaper::get_instance();
		$this->assertSame( '', $escaper->esc_csv( '' ) );
	}

	/**
	 * Security: Spreadsheet apps ignore leading BOM / Unicode whitespace, which can
	 * otherwise hide a formula trigger from the ASCII-only trim check.
	 *
	 * @test
	 */
	public function esc_csv_neutralizes_formula_after_invisible_leading_characters(): void {
		$escaper = \BeastFeedbacks_CSV_Escaper::get_instance();

		// UTF-8 BOM (U+FEFF).
		$this->assertSame( "' \xEF\xBB\xBF=SUM(A1:A2)", $escaper->esc_csv( "\xEF\xBB\xBF=SUM(A1:A2)" ) );
		// Non-breaking space (U+00A0) and ideographic space (U+3000).
		$this->assertSame( "' \xC2\xA0+1+2", $escaper->esc_csv( "\xC2\xA0+1+2" ) );
		$this->assertSame( "' \xE3\x80\x80@cmd", $escaper->esc_csv( "\xE3\x80\x80@cmd" ) );
		// Zero-width space (U+200B), a Unicode format character.
		$this->assertSame( "' \xE2\x80\x8B-SUM(1)", $escaper->esc_csv( "\xE2\x80\x8B-SUM(1)" ) );
		// BOM before a formula on a subsequent line.
		$this->assertSame( "' Line1\n\xEF\xBB\xBF=SUM(A1:A2)", $escaper->esc_csv( "Line1\n\xEF\xBB\xBF=SUM(A1:A2)" ) );

		// Invisible prefix without a formula trigger must stay untouched.
		$this->assertSame( "\xEF\xBB\xBFsafe", $escaper->esc_csv( "\xEF\xBB\xBFsafe" ) );
	}

	/**
	 * Security: Ensure a visitor-supplied formula hidden behind a BOM cannot survive
	 * the full submission, storage, extraction, and CSV escaping pipeline.
	 *
	 * @test
	 */
	public function visitor_submitted_formula_after_bom_is_neutralized_in_csv_export(): void {
		$submitted = "\xEF\xBB\xBF=HYPERLINK(\"https://example.com\")";
		$value     = \BeastFeedbacks_Input_Sanitizer::get_instance()->sanitize_param_value( $submitted );
		$this->assertStringStartsWith( "\xEF\xBB\xBF=", $value );

		$content = \BeastFeedbacks_Feedback_Service::get_instance()->format_feedback_content(
			'Agent',
			'192.0.2.1',
			'survey',
			array( 'answer' => $value )
		);

		// wp_insert_post() unslashes post_content before storing it in the database.
		$row = \BeastFeedbacks_Feedback_Formatter::get_instance()->format_post_data(
			(object) array(
				'ID'           => 0,
				'post_parent'  => 0,
				'post_date'    => '2025-01-01 00:00:00',
				'post_content' => wp_unslash( $content ),
			)
		);

		$this->assertSame(
			"' \xEF\xBB\xBF=HYPERLINK(\"https://example.com\")",
			\BeastFeedbacks_CSV_Escaper::get_instance()->esc_csv( $row['answer'] )
		);
	}
}
