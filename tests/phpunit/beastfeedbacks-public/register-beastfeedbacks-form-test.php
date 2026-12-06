<?php
/**
 * Tests for BeastFeedbacks_Public::register_beastfeedbacks_form().
 *
 * @package BeastFeedbacks
 */

class BeastFeedbacks_Public_Register_Beastfeedbacks_Form_Test extends BeastFeedbacks_TestCase {

	protected function set_up(): void {
		parent::set_up();

		if ( ! defined( 'DOING_AJAX' ) ) {
			define( 'DOING_AJAX', true );
		}

		$this->clear_rate_limit_transients();
	}

	protected function tear_down(): void {
		unset( $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] );
		$_POST    = array();
		$_REQUEST = array();
		$this->clear_rate_limit_transients();

		parent::tear_down();
	}

	/**
	 * Clear rate-limit transients used across tests in this class.
	 */
	private function clear_rate_limit_transients(): void {
		foreach ( array( 'unknown', '127.0.0.1', '192.0.2.10', '192.0.2.20', '198.51.100.42', '198.51.100.43' ) as $ip ) {
			delete_transient( 'bf_rl_' . md5( $ip ) );
		}
	}

	/**
	 * Verify that register_beastfeedbacks_form stores survey response and ignores control fields.
	 */
	public function test_register_beastfeedbacks_form_stores_survey_response_and_ignores_control_fields(): void {
		$parent_id = $this->create_post(
			array(
				'post_title' => 'survey parent',
			)
		);

		$_SERVER['REMOTE_ADDR']     = '192.0.2.10';
		$_SERVER['HTTP_USER_AGENT'] = 'Unit Test Agent';
		$_POST                      = $this->create_ajax_request(
			array(
				'Satisfaction' => 'Very satisfied',
				'Features'     => array( 'Speed', 'Support<script>' ),
				'Comparison'   => 'x < y',
			),
			$parent_id,
			'survey'
		);
		$_REQUEST                   = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertSame( 1, $response['success'] );
		$this->assertSame( 1, $response['count'] );
		$this->assertStringContainsString( 'questionnaire', $response['message'] );

		$stored = get_posts(
			array(
				'post_type'      => 'beastfeedbacks',
				'post_parent'    => $parent_id,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);

		$this->assertCount( 1, $stored );
		$this->created_ids[] = $stored[0]->ID;

		$content = json_decode( $stored[0]->post_content, true );

		$this->assertSame( 'survey', $content['type'] );
		$this->assertSame( '192.0.2.10', $content['ip_address'] );
		$this->assertSame( 'Unit Test Agent', $content['user_agent'] );
		$this->assertSame( 'Very satisfied', $content['post_params']['Satisfaction'] );
		$this->assertSame( array( 'Speed', 'Support' ), $content['post_params']['Features'] );
		$this->assertSame( 'x < y', $content['post_params']['Comparison'] );
		$this->assertArrayNotHasKey( 'action', $content['post_params'] );
		$this->assertArrayNotHasKey( '_wp_http_referer', $content['post_params'] );
		$this->assertSame( 'survey', get_post_meta( $stored[0]->ID, 'beastfeedbacks_type', true ) );
	}

	/**
	 * Verify that register_beastfeedbacks_form returns updated count for like response.
	 */
	public function test_register_beastfeedbacks_form_returns_updated_count_for_like_response(): void {
		$parent_id = $this->create_post(
			array(
				'post_title' => 'like parent',
			)
		);

		$this->create_like_post( $parent_id );

		$_SERVER['REMOTE_ADDR'] = '192.0.2.20';
		$_POST                  = $this->create_ajax_request( array(), $parent_id, 'like' );
		$_REQUEST               = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertSame( 1, $response['success'] );
		$this->assertSame( 2, $response['count'] );
		$this->assertStringContainsString( 'vote', $response['message'] );

		$stored = get_posts(
			array(
				'post_type'      => 'beastfeedbacks',
				'post_parent'    => $parent_id,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_key'       => 'beastfeedbacks_type',
				'meta_value'     => 'like',
			)
		);

		$this->assertCount( 2, $stored );
		foreach ( $stored as $post ) {
			$this->created_ids[] = $post->ID;
		}
	}

	/**
	 * Verify that register_beastfeedbacks_form fails when nonce is invalid or missing.
	 */
	public function test_register_beastfeedbacks_form_fails_when_nonce_is_invalid_or_missing(): void {
		$parent_id = $this->create_post();

		$_POST    = array( // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'action'              => 'register_beastfeedbacks_form',
			'id'                  => (string) $parent_id,
			'beastfeedbacks_type' => 'like',
			'_wpnonce'            => 'invalid_nonce',
		);
		$_REQUEST = $_POST;

		$captured_message = null;
		$captured_status  = null;
		$die_handler      = static function () use ( &$captured_message, &$captured_status ) {
			return static function ( $message, $title = '', $args = array() ) use ( &$captured_message, &$captured_status ) {
				$captured_message = $message;
				$captured_status  = is_array( $args ) && isset( $args['response'] ) ? $args['response'] : null;
				throw new RuntimeException( 'wp_die' );
			};
		};

		add_filter( 'wp_die_ajax_handler', $die_handler );
		add_filter( 'wp_die_handler', $die_handler );
		$caught_exception = false;
		try {
			BeastFeedbacks_Public::get_instance()->register_beastfeedbacks_form();
		} catch ( RuntimeException $e ) {
			$caught_exception = true;
			$this->assertSame( 'wp_die', $e->getMessage() );
		} finally {
			remove_filter( 'wp_die_ajax_handler', $die_handler );
			remove_filter( 'wp_die_handler', $die_handler );
		}

		$this->assertTrue( $caught_exception );
		$this->assertSame( -1, $captured_message );
		$this->assertSame( 403, $captured_status );
	}

	/**
	 * Verify that register_beastfeedbacks_form returns error response when post ID or feedback type is missing.
	 */
	public function test_register_beastfeedbacks_form_returns_error_when_id_or_type_is_missing(): void {
		$parent_id = $this->create_post();

		// Missing beastfeedbacks_type parameter.
		$_POST    = array( // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'_ajax_nonce' => wp_create_nonce( 'register_beastfeedbacks_form' ),
			'action'      => 'register_beastfeedbacks_form',
			'id'          => (string) $parent_id,
		);
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid request', $response['data']['message'] );

		// Missing id parameter.
		$_POST    = array( // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'_ajax_nonce'         => wp_create_nonce( 'register_beastfeedbacks_form' ),
			'action'              => 'register_beastfeedbacks_form',
			'beastfeedbacks_type' => 'like',
		);
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid request', $response['data']['message'] );
	}

	/**
	 * Verify that register_beastfeedbacks_form returns error response for invalid post ID.
	 */
	public function test_register_beastfeedbacks_form_returns_error_for_invalid_post_id(): void {
		// Non-existent post ID.
		$_POST    = $this->create_ajax_request( array(), 999999, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid post ID', $response['data']['message'] );

		// Zero post ID.
		$_POST    = $this->create_ajax_request( array(), 0, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid post ID', $response['data']['message'] );

		// Negative post ID.
		$_POST    = $this->create_ajax_request( array(), -1, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid post ID', $response['data']['message'] );

		// Draft (unpublished) post ID.
		$draft_id = $this->create_post(
			array(
				'post_status' => 'draft',
			)
		);
		$_POST    = $this->create_ajax_request( array(), $draft_id, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid post ID', $response['data']['message'] );

		// Trashed post ID.
		$trash_id = $this->create_post(
			array(
				'post_status' => 'trash',
			)
		);
		$_POST    = $this->create_ajax_request( array(), $trash_id, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid post ID', $response['data']['message'] );

		// Target post is itself a feedback post ('beastfeedbacks' post type).
		$parent_id   = $this->create_post();
		$feedback_id = $this->create_like_post( $parent_id );
		$_POST       = $this->create_ajax_request( array(), $feedback_id, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST    = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid post ID', $response['data']['message'] );
	}

	/**
	 * Verify that register_beastfeedbacks_form returns error for invalid feedback type.
	 */
	public function test_register_beastfeedbacks_form_returns_error_for_invalid_feedback_type(): void {
		$parent_id = $this->create_post();

		// Unsupported string type.
		$_POST    = $this->create_ajax_request( array(), $parent_id, 'invalid_type' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid feedback type', $response['data']['message'] );

		// Empty string type.
		$_POST    = $this->create_ajax_request( array(), $parent_id, '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid feedback type', $response['data']['message'] );
	}

	/**
	 * Verify that register_beastfeedbacks_form returns error response when saving feedback post fails.
	 */
	public function test_register_beastfeedbacks_form_returns_error_on_post_save_failure(): void {
		$parent_id = $this->create_post();

		$_POST    = $this->create_ajax_request( array(), $parent_id, 'like' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_REQUEST = $_POST;

		$fail_insert = static function () {
			return true;
		};
		add_filter( 'wp_insert_post_empty_content', $fail_insert );

		try {
			$response = $this->call_ajax_handler();
		} finally {
			remove_filter( 'wp_insert_post_empty_content', $fail_insert );
		}

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Failed to save feedback', $response['data']['message'] );
	}

	/**
	 * Verify that register_beastfeedbacks_form rate limits requests after threshold is exceeded.
	 */
	public function test_register_beastfeedbacks_form_rate_limiting(): void {
		$parent_id              = $this->create_post();
		$_SERVER['REMOTE_ADDR'] = '198.51.100.42';

		$_POST    = $this->create_ajax_request( array(), $parent_id, 'like' );
		$_REQUEST = $_POST;

		// Make 10 successful requests (up to the limit).
		for ( $i = 0; $i < 10; $i++ ) {
			$response = $this->call_ajax_handler();
			$this->assertSame( 1, $response['success'], "Request {$i} should succeed" );
		}

		// The 11th request should be rate limited.
		$response = $this->call_ajax_handler();
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Too many requests', $response['data']['message'] );

		// A different IP address should not be rate limited.
		$_SERVER['REMOTE_ADDR'] = '198.51.100.43';
		$_POST                  = $this->create_ajax_request( array(), $parent_id, 'like' );
		$_REQUEST               = $_POST;

		$response = $this->call_ajax_handler();
		$this->assertSame( 1, $response['success'] );
	}

	/**
	 * Verify that register_beastfeedbacks_form handles non-scalar array inputs gracefully without throwing TypeError.
	 */
	public function test_register_beastfeedbacks_form_handles_non_scalar_array_inputs(): void {
		$parent_id = $this->create_post();

		// Array passed as 'id' parameter.
		$_POST    = array( // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'_ajax_nonce'         => wp_create_nonce( 'register_beastfeedbacks_form' ),
			'action'              => 'register_beastfeedbacks_form',
			'id'                  => array( (string) $parent_id ),
			'beastfeedbacks_type' => 'like',
		);
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid request', $response['data']['message'] );

		// Array passed as 'beastfeedbacks_type' parameter.
		$_POST    = array( // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'_ajax_nonce'         => wp_create_nonce( 'register_beastfeedbacks_form' ),
			'action'              => 'register_beastfeedbacks_form',
			'id'                  => (string) $parent_id,
			'beastfeedbacks_type' => array( 'like' ),
		);
		$_REQUEST = $_POST;

		$response = $this->call_ajax_handler();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid request', $response['data']['message'] );
	}
}
