<?php
/**
 * Tests for BeastFeedbacks_Admin_Menu::admin_enqueue_scripts().
 *
 * @package BeastFeedbacks
 */

class Admin_Enqueue_Scripts_Test extends BeastFeedbacks_TestCase {

	/**
	 * Clean up enqueued assets and current screen state.
	 */
	protected function tear_down(): void {
		wp_dequeue_script( BEASTFEEDBACKS_DOMAIN );
		wp_deregister_script( BEASTFEEDBACKS_DOMAIN );
		wp_dequeue_style( BEASTFEEDBACKS_DOMAIN );
		wp_deregister_style( BEASTFEEDBACKS_DOMAIN );
		set_current_screen( 'front' );
		unset( $GLOBALS['current_screen'] );
		parent::tear_down();
	}

	/**
	 * Verify assets are enqueued on the edit-beastfeedbacks screen.
	 */
	public function test_admin_enqueue_scripts(): void {
		set_current_screen( 'edit-beastfeedbacks' );

		$target = BeastFeedbacks_Admin_Menu::get_instance();
		$target->admin_enqueue_scripts();

		$this->assertTrue( wp_script_is( BEASTFEEDBACKS_DOMAIN, 'enqueued' ) );
		$this->assertTrue( wp_style_is( BEASTFEEDBACKS_DOMAIN, 'enqueued' ) );

		global $wp_scripts, $wp_styles;

		$script = $wp_scripts->registered[ BEASTFEEDBACKS_DOMAIN ];
		$this->assertSame( BEASTFEEDBACKS_URL . 'public/js/beastfeedbacks-admin.js', $script->src );
		$this->assertSame( BEASTFEEDBACKS_VERSION, $script->ver );

		$style = $wp_styles->registered[ BEASTFEEDBACKS_DOMAIN ];
		$this->assertSame( BEASTFEEDBACKS_URL . 'public/css/beastfeedbacks-admin.css', $style->src );
		$this->assertSame( BEASTFEEDBACKS_VERSION, $style->ver );
	}

	/**
	 * Verify assets are not enqueued on unrelated admin screens.
	 */
	public function test_admin_enqueue_scripts_other_screen(): void {
		set_current_screen( 'post' );

		$target = BeastFeedbacks_Admin_Menu::get_instance();
		$target->admin_enqueue_scripts();

		$this->assertFalse( wp_script_is( BEASTFEEDBACKS_DOMAIN, 'enqueued' ) );
		$this->assertFalse( wp_style_is( BEASTFEEDBACKS_DOMAIN, 'enqueued' ) );
	}
}
