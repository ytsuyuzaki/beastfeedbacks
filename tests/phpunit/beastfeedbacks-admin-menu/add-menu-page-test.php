<?php
/**
 * Tests for BeastFeedbacks_Admin_Menu::add_menu_page().
 *
 * @package BeastFeedbacks
 */

class Add_Menu_Page_Test extends BeastFeedbacks_TestCase {

	/**
	 * Verify that add_menu_page registers menu item and custom post type.
	 */
	public function test_add_menu_page(): void {
		global $menu;

		$target = BeastFeedbacks_Admin_Menu::get_instance();
		$target->add_menu_page();

		$post_type_obj = get_post_type_object( 'beastfeedbacks' );
		$this->assertNotNull( $post_type_obj, 'beastfeedbacks post type should be registered' );
		$this->assertFalse( $post_type_obj->public );
		$this->assertTrue( $post_type_obj->show_ui );
		$this->assertFalse( $post_type_obj->show_in_menu );
		$this->assertFalse( $post_type_obj->show_in_admin_bar );
		$this->assertFalse( $post_type_obj->show_in_rest );
		$this->assertSame( 'Beastfeedbacks', $post_type_obj->labels->name );
		$this->assertSame( 'do_not_allow', $post_type_obj->cap->create_posts );

		$found_menu = false;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'edit.php?post_type=beastfeedbacks' === $item[2] ) {
					$found_menu = true;
					$this->assertSame( 'BeastFeedbacks', $item[0] );
					$this->assertSame( 'manage_options', $item[1] );
					$this->assertSame( 'dashicons-feedback', $item[6] ?? '' );
					break;
				}
			}
		}

		$this->assertTrue( $found_menu, 'Admin menu item for beastfeedbacks should be added to $menu' );
	}
}
