<?php
/**
 * Tests for BeastFeedbacks_Admin_Menu::init().
 *
 * @package BeastFeedbacks
 */

class Init_Test extends BeastFeedbacks_TestCase {

	/**
	 * Clean up hooks registered by init().
	 */
	protected function tear_down(): void {
		$target = BeastFeedbacks_Admin_Menu::get_instance();
		remove_action( 'admin_enqueue_scripts', array( $target, 'admin_enqueue_scripts' ) );
		remove_action( 'admin_menu', array( $target, 'add_menu_page' ) );
		remove_filter( 'bulk_actions-edit-' . $target->post_type, array( $target, 'admin_bulk_actions' ) );
		remove_filter( 'views_edit-' . $target->post_type, array( $target, 'admin_view_tabs' ) );
		parent::tear_down();
	}

	/**
	 * Verify that init registers expected admin menu hooks.
	 */
	public function test_init(): void {
		$target = BeastFeedbacks_Admin_Menu::get_instance();
		$target->init();

		$this->assertSame( 10, has_action( 'admin_enqueue_scripts', array( $target, 'admin_enqueue_scripts' ) ) );
		$this->assertSame( 10, has_action( 'admin_menu', array( $target, 'add_menu_page' ) ) );
		$this->assertSame( 10, has_filter( 'bulk_actions-edit-' . $target->post_type, array( $target, 'admin_bulk_actions' ) ) );
		$this->assertSame( 10, has_filter( 'views_edit-' . $target->post_type, array( $target, 'admin_view_tabs' ) ) );
	}
}
